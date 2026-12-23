<?php

namespace App\Services;

use App\Ai\Agents\QuestionGenerationAgent;
use App\Services\PdfExtraction\PdfContentExtractor;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Files;
use Laravel\Ai\Files\Document;
use Laravel\Ai\Responses\StructuredAgentResponse;
use RuntimeException;
use Throwable;

class QuestionAiService
{
    private const CHUNK_SIZE = 3000;

    private const CHUNK_OVERLAP = 450;

    private const MAX_EXCLUSION_LINES = 60;

    private const MAX_RETRY_ATTEMPTS = 3;

    public function __construct(private PdfContentExtractor $pdfContentExtractor) {}

    /**
     * @return array<int, array{question_text: string, option_a: string, option_b: string, option_c: string, option_d: string, correct_option: string, explanation: string}>
     */
    public function extractFromPdf(string $filePath): array
    {
        return $this->extractAndParsePdf($filePath)['questions'];
    }

    /**
     * @return array{text: string, questions: array<int, array<string, string>>}
     */
    public function extractAndParsePdf(string $filePath): array
    {
        $disk = Storage::disk('public');

        if (config('pdf_extraction.use_gemini_vision', true) && $disk->exists($filePath)) {
            try {
                return $this->extractWithGeminiVision($filePath, $disk->path($filePath));
            } catch (Throwable $exception) {
                Log::warning('Gemini PDF vision extraction failed; falling back to text/OCR extraction.', [
                    'file_path' => $filePath,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        $text = $this->pdfContentExtractor->extract($filePath);

        return [
            'text' => $text,
            'questions' => $this->extractQuestionsFromText($text),
        ];
    }

    /**
     * Extract MCQs directly from the PDF document using Gemini's multimodal vision.
     * Handles scanned PDFs, Hindi/bilingual text, multi-column layouts, and equations accurately.
     *
     * @return array{text: string, questions: array<int, array<string, string>>}
     */
    private function extractWithGeminiVision(string $filePath, string $localPath): array
    {
        $fileSize = @filesize($localPath);

        if ($fileSize === false || $fileSize === 0) {
            throw new RuntimeException('The uploaded PDF file is empty or unreadable.');
        }

        $pageCount = $this->pdfContentExtractor->pageCount($filePath);
        $maxPages = max(1, (int) config('pdf_extraction.gemini_max_pages', 60));

        if ($pageCount !== null && $pageCount > $maxPages) {
            throw new RuntimeException("This PDF has {$pageCount} pages; AI vision extraction is limited to {$maxPages} pages.");
        }

        $inlineMaxBytes = max(1024 * 1024, (int) config('pdf_extraction.gemini_inline_max_bytes', 8 * 1024 * 1024));
        $uploadedFileId = null;

        try {
            if ($fileSize <= $inlineMaxBytes) {
                $attachment = Document::fromPath($localPath);
            } else {
                $stored = Files::put(
                    Document::fromPath($localPath),
                    mimeType: 'application/pdf',
                    name: basename($localPath),
                    provider: Lab::Gemini->value,
                );
                $uploadedFileId = $stored->id;
                $attachment = Document::fromId($uploadedFileId);
            }

            $pagesPerBatch = max(1, (int) config('pdf_extraction.gemini_pages_per_batch', 5));
            $pageRanges = $this->buildPageRanges($pageCount, $pagesPerBatch);
            $questions = [];
            $seenTexts = [];

            foreach ($pageRanges as [$startPage, $endPage]) {
                $rangeInstruction = ($startPage !== null && $endPage !== null)
                    ? "Extract ONLY the multiple-choice questions that appear on pages {$startPage} through {$endPage} of the attached PDF. "
                    : 'Extract ALL multiple-choice questions from the attached PDF. ';

                $prompt = $rangeInstruction.
                    'If there is a separate Answer Key table anywhere in the PDF (for example on the final pages), use it to match each question number to its correct option. '.
                    'The PDF may be scanned, multi-column, or bilingual (Hindi and English). Preserve the original language and wording accurately without translating bilingual content. '.
                    'Preserve every mathematical, physics, and chemical equation from the source in the question, options, and explanation where it appears. Format equations as inline LaTeX using single-dollar delimiters, such as $x^2 + y^2 = z^2$, $\frac{a}{b}$, $\sqrt{x}$, $\text{H}_2\text{SO}_4$, so they render properly in the review preview. Do not omit, simplify, or invent equations; do not use $$, \(, \), \[, \], or backticks around math. '.
                    'Include a question only when four options (A, B, C, D) and exactly one correct answer can be identified; otherwise omit it. Do not guess answers. Preserve explanations when present; otherwise return an empty explanation string. '.
                    'Return an empty questions array if this page range contains no eligible questions.';

                $response = $this->prompt($prompt, [$attachment]);
                $this->collectUniqueQuestions($response, $questions, $seenTexts);
            }

            $digitalText = $this->pdfContentExtractor->extractDigitalText($filePath);
            $previewText = $digitalText !== ''
                ? $digitalText
                : $this->formatExtractedQuestionsSummary($questions);

            return [
                'text' => $previewText,
                'questions' => array_values($questions),
            ];
        } finally {
            if ($uploadedFileId !== null) {
                try {
                    Files::delete($uploadedFileId, provider: Lab::Gemini->value);
                } catch (Throwable $cleanupException) {
                    Log::warning('Could not delete temporary uploaded PDF from Gemini Files API.', [
                        'file_id' => $uploadedFileId,
                        'error' => $cleanupException->getMessage(),
                    ]);
                }
            }
        }
    }

    /**
     * @return array<int, array{question_text: string, option_a: string, option_b: string, option_c: string, option_d: string, correct_option: string, explanation: string}>
     */
    public function extractQuestionsFromText(string $text): array
    {
        if (trim($text) === '') {
            throw new RuntimeException('No readable text was found in the PDF.');
        }

        $answerKeySection = $this->extractAnswerKeySection($text);
        $questions = [];
        $seenTexts = [];

        foreach ($this->splitIntoChunks($text) as $chunk) {
            $answerKeyContext = ($answerKeySection !== '' && ! str_contains($chunk, $answerKeySection))
                ? "\n\nReference Answer Key from the document (match by question number if answers are missing in this chunk):\n".$answerKeySection
                : '';

            $response = $this->prompt(
                'Extract only multiple-choice questions that are present in this PDF text. The text may be messy or bilingual (Hindi and English). Preserve the original language and wording as closely as possible. Do not translate bilingual content. '.
                'Preserve every mathematical or scientific equation from the source in the question, options, and explanation where it appears. Format equations as inline LaTeX using single-dollar delimiters, such as $x^2 + y^2 = z^2$, so they render in the review preview. Do not omit, simplify, or invent equations; if symbols are unclear, keep only what can be read without guessing. '.
                'Do not use $$, \\(, \\), \\[, \\], or backticks around math. '.
                'Include a question only when four options and exactly one correct answer can be identified (either inline or from the reference answer key); otherwise omit it. Do not infer an answer. Preserve explanations only when present; otherwise return an empty explanation string. Return an empty questions array if this chunk contains no eligible questions.'.
                $answerKeyContext.
                "\n\nPDF text:\n".$chunk
            );

            $this->collectUniqueQuestions($response, $questions, $seenTexts);
        }

        return array_values($questions);
    }

    /**
     * @param  array<int, string>  $excludeQuestions
     * @return array<int, array{question_text: string, option_a: string, option_b: string, option_c: string, option_d: string, correct_option: string, explanation: string}>
     */
    public function generateQuestions(
        string $topic,
        string $difficulty,
        int $count,
        string $language,
        ?string $chapter = null,
        ?string $subject = null,
        ?string $topicContext = null,
        array $excludeQuestions = [],
    ): array {
        $topic = trim($topic);
        $chapter = trim($chapter ?? '');
        $subject = trim($subject ?? '');
        $topicContext = trim($topicContext ?? '');

        if ($topic === '') {
            throw new RuntimeException('Enter a topic or syllabus before generating questions.');
        }

        if ($count < 1 || $count > 50) {
            throw new RuntimeException('Question count must be between 1 and 50.');
        }

        if (! in_array($difficulty, ['easy', 'medium', 'hard'], true)) {
            throw new RuntimeException('Choose a valid question difficulty.');
        }

        if (! in_array($language, ['English', 'Hindi', 'Bilingual'], true)) {
            throw new RuntimeException('Choose a valid question language.');
        }

        $questions = [];
        $seenHashes = [];
        $seenTexts = [];

        foreach ($excludeQuestions as $existing) {
            if (! is_string($existing)) {
                continue;
            }

            $normalizedExisting = QuestionMathNormalizer::normalize($existing);
            $hash = QuestionTextNormalizer::canonicalHash($normalizedExisting);

            if ($hash !== null && ! isset($seenHashes[$hash])) {
                $seenHashes[$hash] = true;
                $seenTexts[] = $normalizedExisting;
            }
        }

        $batchSizes = array_map('count', array_chunk(range(1, $count), 10));
        $totalBatches = count($batchSizes);
        $retryAttempts = 0;

        foreach ($batchSizes as $batchIndex => $batchCount) {
            $batchCollected = 0;

            while ($batchCollected < $batchCount) {
                $needed = $batchCount - $batchCollected;
                $batchLabel = $totalBatches > 1
                    ? 'Batch '.($batchIndex + 1)." of {$totalBatches}. Cover different subtopics, concepts, formulas, and numerical values than earlier batches.\n"
                    : '';

                $exclusionBlock = $this->buildExclusionBlock($seenTexts);

                $response = $this->prompt(
                    "Generate exactly {$needed} original, distinct, competitive-exam-level MCQs about the following topic or syllabus: {$topic}\n".
                    ($subject !== '' ? "Subject: {$subject}.\n" : '').
                    ($chapter !== '' ? "Chapter context: {$chapter}. Keep the questions relevant to this chapter.\n" : '').
                    ($topicContext !== '' ? "Specific topic: {$topicContext}.\n" : '').
                    "Difficulty: {$difficulty}.\n".
                    "Language: {$language}. For Bilingual, write each question and option in both Hindi and English.\n".
                    $batchLabel.
                    'Every question must have four distinct plausible options and exactly one correct option that matches the explanation. '.
                    'Use valid KaTeX/MathLive inline LaTeX wrapped in single-dollar delimiters $...$ for all mathematical, physics, and chemical equations (e.g., $x^2 + y^2 = z^2$, $\\frac{a}{b}$, $\\sqrt{x}$, $\\text{H}_2\\text{SO}_4$). Never use $$, \\(, \\), \\[, \\], or backticks around math. Keep Hindi/English prose outside math delimiters. '.
                    "Do not repeat or closely paraphrase any question. Return exactly {$needed} unique questions.".
                    $exclusionBlock
                );

                if (count($response) === 0) {
                    throw new RuntimeException('The AI returned 0 questions. Please try again.');
                }

                $addedThisCall = 0;

                foreach ($response as $rawQuestion) {
                    $normalized = $this->normalizeQuestion($rawQuestion);
                    $hash = QuestionTextNormalizer::canonicalHash($normalized['question_text']);

                    if ($hash === null || isset($seenHashes[$hash]) || $this->isDuplicateOfAny($normalized['question_text'], $seenTexts)) {
                        continue;
                    }

                    $seenHashes[$hash] = true;
                    $seenTexts[] = $normalized['question_text'];
                    $questions[] = $normalized;
                    $batchCollected++;
                    $addedThisCall++;

                    if ($batchCollected >= $batchCount) {
                        break;
                    }
                }

                if ($batchCollected < $batchCount) {
                    $retryAttempts++;

                    if ($retryAttempts > self::MAX_RETRY_ATTEMPTS || $addedThisCall === 0 && $retryAttempts >= self::MAX_RETRY_ATTEMPTS) {
                        break 2;
                    }
                }
            }
        }

        if ($questions === []) {
            throw new RuntimeException('The AI returned only duplicate questions. Try refining the topic or syllabus.');
        }

        return $questions;
    }

    /**
     * @param  array<int, array<string, string>>  $rawQuestions
     * @param  array<string, array{question_text: string, option_a: string, option_b: string, option_c: string, option_d: string, correct_option: string, explanation: string}>  $questions
     * @param  array<int, string>  $seenTexts
     */
    private function collectUniqueQuestions(array $rawQuestions, array &$questions, array &$seenTexts): void
    {
        foreach ($rawQuestions as $question) {
            try {
                $normalized = $this->normalizeQuestion($question);
            } catch (RuntimeException) {
                continue;
            }

            $hash = QuestionTextNormalizer::canonicalHash($normalized['question_text']);

            if ($hash === null || isset($questions[$hash]) || $this->isDuplicateOfAny($normalized['question_text'], $seenTexts)) {
                continue;
            }

            $questions[$hash] = $normalized;
            $seenTexts[] = $normalized['question_text'];
        }
    }

    /**
     * @param  array<int, string>  $seenTexts
     */
    private function isDuplicateOfAny(string $candidate, array $seenTexts): bool
    {
        foreach ($seenTexts as $existing) {
            if (QuestionTextNormalizer::isNearDuplicate($candidate, $existing)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Build a compact exclusion list so subsequent batches never repeat earlier questions.
     *
     * @param  array<int, string>  $seenTexts
     */
    private function buildExclusionBlock(array $seenTexts): string
    {
        if ($seenTexts === []) {
            return '';
        }

        $recent = array_slice($seenTexts, -self::MAX_EXCLUSION_LINES);
        $lines = array_map(
            fn (string $text): string => '- '.mb_substr(preg_replace('/\s+/u', ' ', $text) ?? $text, 0, 140, 'UTF-8'),
            $recent,
        );

        return "\n\nDo NOT repeat, reuse the exact same numbers/scenario from, or closely paraphrase any of these already used questions:\n"
            .implode("\n", $lines);
    }

    /**
     * Detect a trailing or standalone Answer Key section inside extracted PDF text so it
     * can be included with every chunk sent to the AI.
     */
    private function extractAnswerKeySection(string $text): string
    {
        if (preg_match('/(?:^|\R)\s*(?:answer\s*key|answers?\s*key|correct\s+answers?|उत्तरमाला|उत्तर\s*कुंजी)\s*:?\s*\R([\s\S]{10,4000})$/iu', $text, $match) === 1) {
            return trim($match[1]);
        }

        return '';
    }

    /**
     * @return array<int, array{0: int|null, 1: int|null}>
     */
    private function buildPageRanges(?int $pageCount, int $pagesPerBatch): array
    {
        if ($pageCount === null || $pageCount <= $pagesPerBatch) {
            return [[null, null]];
        }

        $ranges = [];

        for ($start = 1; $start <= $pageCount; $start += $pagesPerBatch) {
            $ranges[] = [$start, min($pageCount, $start + $pagesPerBatch - 1)];
        }

        return $ranges;
    }

    /**
     * @param  array<string, array<string, string>>  $questions
     */
    private function formatExtractedQuestionsSummary(array $questions): string
    {
        if ($questions === []) {
            return '';
        }

        $blocks = [];
        $number = 1;

        foreach ($questions as $question) {
            $blocks[] = implode("\n", [
                "{$number}. {$question['question_text']}",
                "A) {$question['option_a']}",
                "B) {$question['option_b']}",
                "C) {$question['option_c']}",
                "D) {$question['option_d']}",
                "Answer: {$question['correct_option']}",
            ]);
            $number++;
        }

        return implode("\n\n", $blocks);
    }

    /**
     * @return array<int, string>
     */
    private function splitIntoChunks(string $text): array
    {
        $text = trim($text);
        $chunks = [];

        while ($text !== '') {
            if (mb_strlen($text, 'UTF-8') <= self::CHUNK_SIZE) {
                $chunks[] = $text;

                break;
            }

            $candidate = mb_substr($text, 0, self::CHUNK_SIZE, 'UTF-8');
            $breakAt = mb_strrpos($candidate, "\n", 0, 'UTF-8');

            if ($breakAt === false || $breakAt < self::CHUNK_SIZE / 2) {
                $breakAt = mb_strrpos($candidate, ' ', 0, 'UTF-8');
            }

            $length = $breakAt === false || $breakAt < self::CHUNK_SIZE / 2
                ? self::CHUNK_SIZE
                : $breakAt;

            $chunk = trim(mb_substr($text, 0, $length, 'UTF-8'));

            if ($chunk === '') {
                $length = self::CHUNK_SIZE;
                $chunk = trim(mb_substr($text, 0, $length, 'UTF-8'));
            }

            $chunks[] = $chunk;
            $text = trim(mb_substr(
                $text,
                max(1, $length - self::CHUNK_OVERLAP),
                null,
                'UTF-8',
            ));
        }

        return $chunks;
    }

    /**
     * @param  array<int, mixed>  $attachments
     * @return array<int, array<string, string>>
     */
    private function prompt(string $prompt, array $attachments = []): array
    {
        $agent = QuestionGenerationAgent::make();
        $response = $agent->prompt(
            $prompt,
            attachments: $attachments,
            provider: Lab::Gemini,
            model: config('question_ai.model'),
            timeout: 180,
        );

        if (! $response instanceof StructuredAgentResponse) {
            throw new RuntimeException('The AI provider did not return structured question data.');
        }

        $questions = $response->structured['questions'] ?? null;

        if (! is_array($questions)) {
            throw new RuntimeException('The AI response did not contain a valid questions array.');
        }

        return $questions;
    }

    /**
     * @param  array<string, mixed>  $question
     * @return array{question_text: string, option_a: string, option_b: string, option_c: string, option_d: string, correct_option: string, explanation: string}
     */
    private function normalizeQuestion(array $question): array
    {
        $normalized = [];

        foreach (['question_text', 'option_a', 'option_b', 'option_c', 'option_d', 'explanation'] as $field) {
            if (! isset($question[$field]) || ! is_string($question[$field])) {
                throw new RuntimeException("The AI response contains an invalid {$field} field.");
            }

            $normalized[$field] = QuestionMathNormalizer::normalize($question[$field]);
        }

        $correctOption = strtoupper(trim((string) ($question['correct_option'] ?? '')));

        if (! in_array($correctOption, ['A', 'B', 'C', 'D'], true)) {
            throw new RuntimeException('The AI response contains an invalid correct_option value.');
        }

        if ($normalized['question_text'] === '' || in_array('', [
            $normalized['option_a'],
            $normalized['option_b'],
            $normalized['option_c'],
            $normalized['option_d'],
        ], true)) {
            throw new RuntimeException('The AI response contains a question with missing text or options.');
        }

        $normalized['correct_option'] = $correctOption;

        return $normalized;
    }
}
