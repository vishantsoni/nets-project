<?php

namespace Tests\Feature;

use App\Ai\Agents\QuestionGenerationAgent;
use App\Services\PdfExtraction\PdfContentExtractor;
use App\Services\QuestionAiService;
use Mockery\MockInterface;
use Tests\TestCase;

class QuestionAiServiceTest extends TestCase
{
    public function test_it_generates_exact_question_batches_with_structured_ai_responses(): void
    {
        $batchOne = array_map(
            fn (int $i): array => $this->question("Algebra problem number {$i} for unique testing."),
            range(1, 10),
        );

        QuestionGenerationAgent::fake([
            ['questions' => $batchOne],
            ['questions' => [$this->question('Question eleven about quadratic roots.')]],
        ]);

        $questions = app(QuestionAiService::class)->generateQuestions(
            'algebra',
            'hard',
            11,
            'Hindi',
        );

        $this->assertCount(11, $questions);
        $this->assertSame('A', $questions[0]['correct_option']);
        QuestionGenerationAgent::assertPromptedTimes(2);
        QuestionGenerationAgent::assertNotPrompted(
            fn ($prompt): bool => str_contains($prompt->prompt, 'Chapter context:')
        );
        // Second batch must receive earlier questions as exclusions so they don't repeat.
        QuestionGenerationAgent::assertPrompted(
            fn ($prompt): bool => str_contains($prompt->prompt, 'Do NOT repeat')
                && str_contains($prompt->prompt, 'Algebra problem number 1')
        );
    }

    public function test_it_filters_duplicates_and_retries_for_unique_questions(): void
    {
        QuestionGenerationAgent::fake([
            ['questions' => [
                $this->question('What is the derivative of sin x with respect to x?'),
                $this->question('What is the derivative of sin x with respect to x!'),
            ]],
            ['questions' => [
                $this->question('What is the integral of cos x with respect to x?'),
            ]],
        ]);

        $questions = app(QuestionAiService::class)->generateQuestions(
            'calculus',
            'medium',
            2,
            'English',
            null,
            'Mathematics',
            'Derivatives',
            ['Find the value of $x + 5 = 10$.'],
        );

        $this->assertCount(2, $questions);
        $this->assertSame('What is the derivative of sin x with respect to x?', $questions[0]['question_text']);
        $this->assertSame('What is the integral of cos x with respect to x?', $questions[1]['question_text']);
        QuestionGenerationAgent::assertPromptedTimes(2);
        QuestionGenerationAgent::assertPrompted(
            fn ($prompt): bool => str_contains($prompt->prompt, 'Subject: Mathematics.')
                && str_contains($prompt->prompt, 'Specific topic: Derivatives.')
                && str_contains($prompt->prompt, 'Find the value of $x + 5 = 10$.')
        );
    }

    public function test_it_includes_the_optional_chapter_in_the_generation_prompt(): void
    {
        QuestionGenerationAgent::fake([
            ['questions' => [$this->question('A linear equation question')]],
        ]);

        $questions = app(QuestionAiService::class)->generateQuestions(
            'linear equations',
            'medium',
            1,
            'English',
            'Algebra',
        );

        $this->assertCount(1, $questions);
        QuestionGenerationAgent::assertPrompted(
            fn ($prompt): bool => str_contains($prompt->prompt, 'Chapter context: Algebra.')
        );
    }

    public function test_it_normalizes_equations_returned_by_ai_generation(): void
    {
        QuestionGenerationAgent::fake([
            ['questions' => [[
                'question_text' => 'Solve \\\\(\\\\frac{x}{2} = 4\\\\).',
                'option_a' => '$$x = 8$$',
                'option_b' => "\$x = \x0crac{1}{2}\$",
                'option_c' => '`$x = 4$`',
                'option_d' => '$x = 2$',
                'correct_option' => 'A',
                'explanation' => 'Multiply both sides by $2$ to get $x = 8$.',
            ]]],
        ]);

        $questions = app(QuestionAiService::class)->generateQuestions(
            'linear equations',
            'easy',
            1,
            'English',
        );

        $this->assertSame('Solve $\\frac{x}{2} = 4$.', $questions[0]['question_text']);
        $this->assertSame('$x = 8$', $questions[0]['option_a']);
        $this->assertSame('$x = \\frac{1}{2}$', $questions[0]['option_b']);
        $this->assertSame('$x = 4$', $questions[0]['option_c']);
    }

    public function test_it_splits_pdf_text_into_ai_chunks_and_removes_overlap_duplicates(): void
    {
        $this->mock(PdfContentExtractor::class, function (MockInterface $mock): void {
            $mock->shouldReceive('extract')
                ->once()
                ->with('pdf-extractions/sample.pdf')
                ->andReturn(str_repeat('x', 3201));
        });

        QuestionGenerationAgent::fake([
            ['questions' => [$this->question('भारत का प्रश्न?')]],
            ['questions' => [$this->question('भारत का प्रश्न!')]],
        ]);

        $questions = app(QuestionAiService::class)->extractFromPdf('pdf-extractions/sample.pdf');

        $this->assertCount(1, $questions);
        QuestionGenerationAgent::assertPromptedTimes(2);
    }

    public function test_it_shares_trailing_answer_key_with_earlier_pdf_chunks(): void
    {
        $body = str_repeat("1. Sample question text line for chunking.\n", 85);
        $text = $body."\nAnswer Key\n1. B\n2. C\n3. A\n4. D\n";

        QuestionGenerationAgent::fake([
            ['questions' => [$this->question('First extracted question from chunk one.')]],
            ['questions' => [$this->question('Second extracted question from chunk two.')]],
        ]);

        $questions = app(QuestionAiService::class)->extractQuestionsFromText($text);

        $this->assertCount(2, $questions);
        QuestionGenerationAgent::assertPrompted(
            fn ($prompt): bool => str_contains($prompt->prompt, 'Reference Answer Key')
                && str_contains($prompt->prompt, '1. B')
        );
    }

    public function test_it_preserves_pdf_equations_in_renderable_latex_format(): void
    {
        QuestionGenerationAgent::fake([
            ['questions' => [$this->question('Solve $x^2 + y^2 = z^2$.')]],
        ]);

        $questions = app(QuestionAiService::class)->extractQuestionsFromText(
            "1. Solve x^2 + y^2 = z^2.\nA. 1\nB. 2\nC. 3\nD. 4"
        );

        $this->assertSame('Solve $x^2 + y^2 = z^2$.', $questions[0]['question_text']);
        QuestionGenerationAgent::assertPrompted(
            fn ($prompt): bool => str_contains($prompt->prompt, 'Preserve every mathematical or scientific equation')
                && str_contains($prompt->prompt, 'single-dollar delimiters')
        );
    }

    /**
     * @return array<string, string>
     */
    private function question(string $text): array
    {
        return [
            'question_text' => $text,
            'option_a' => 'पहला',
            'option_b' => 'दूसरा',
            'option_c' => 'तीसरा',
            'option_d' => 'चौथा',
            'correct_option' => 'A',
            'explanation' => 'कारण',
        ];
    }
}
