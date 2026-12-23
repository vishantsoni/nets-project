<?php

namespace App\Services\PdfExtraction;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Smalot\PdfParser\Parser;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Exception\ProcessStartFailedException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Throwable;

class PdfContentExtractor
{
    public function extract(string $path): string
    {
        $disk = Storage::disk('public');

        if (! $disk->exists($path)) {
            throw new RuntimeException('The uploaded PDF could not be found in public storage.');
        }

        $localPath = $disk->path($path);

        try {
            $content = (new Parser)->parseFile($localPath)->getText();
        } catch (Throwable $exception) {
            throw new RuntimeException(
                'The PDF could not be read. Check that it is a valid, unencrypted PDF.',
                previous: $exception,
            );
        }

        if ($this->containsReadableText($content)) {
            return trim($content);
        }

        return $this->extractWithOcr($localPath);
    }

    /**
     * Extract embedded digital text without running slow OCR.
     * Returns an empty string when the PDF cannot be parsed as text.
     */
    public function extractDigitalText(string $path): string
    {
        $disk = Storage::disk('public');

        if (! $disk->exists($path)) {
            return '';
        }

        try {
            $content = (new Parser)->parseFile($disk->path($path))->getText();

            return $this->containsReadableText($content) ? trim($content) : '';
        } catch (Throwable) {
            return '';
        }
    }

    /**
     * Return the PDF page count using Poppler pdfinfo, or null if unavailable.
     */
    public function pageCount(string $path): ?int
    {
        $disk = Storage::disk('public');

        if (! $disk->exists($path)) {
            return null;
        }

        $finder = new ExecutableFinder;
        $pdfInfoPath = $this->resolveExecutable((string) config('pdf_extraction.pdfinfo_binary'), $finder);

        if ($pdfInfoPath === null) {
            return null;
        }

        try {
            $pageInfo = new Process([$pdfInfoPath, $disk->path($path)]);
            $pageInfo->setTimeout(30);
            $pageInfo->mustRun();
        } catch (ProcessStartFailedException|ProcessFailedException) {
            return null;
        }

        if (preg_match('/^Pages:\s*(\d+)/mi', $pageInfo->getOutput(), $matches) !== 1) {
            return null;
        }

        return (int) $matches[1];
    }

    /**
     * Detect meaningful readable text instead of short headers/watermarks on scanned PDFs.
     */
    private function containsReadableText(string $content): bool
    {
        $trimmed = trim($content);

        if ($trimmed === '') {
            return false;
        }

        preg_match_all('/[\p{L}\p{N}]+/u', $trimmed, $words);
        $wordCount = count($words[0] ?? []);
        $alnumLength = mb_strlen(implode('', $words[0] ?? []), 'UTF-8');

        // A scanned PDF often contains a stray watermark or "Page 1" text layer.
        return $wordCount >= 15 && $alnumLength >= 80;
    }

    private function extractWithOcr(string $pdfPath): string
    {
        $pdfInfoBinary = (string) config('pdf_extraction.pdfinfo_binary');
        $pdfToPpmBinary = (string) config('pdf_extraction.pdftoppm_binary');
        $tesseractBinary = (string) config('pdf_extraction.tesseract_binary');
        $finder = new ExecutableFinder;

        $pdfInfoPath = $this->resolveExecutable($pdfInfoBinary, $finder);
        $pdfToPpmPath = $this->resolveExecutable($pdfToPpmBinary, $finder);
        $tesseractPath = $this->resolveExecutable($tesseractBinary, $finder);
        $missingTools = [];

        foreach ([
            [$pdfInfoPath, 'Poppler pdfinfo'],
            [$pdfToPpmPath, 'Poppler pdftoppm'],
            [$tesseractPath, 'Tesseract OCR'],
        ] as [$binary, $name]) {
            if ($binary === null) {
                $missingTools[] = $name;
            }
        }

        if ($missingTools !== []) {
            throw new RuntimeException(
                'This PDF appears to be scanned and needs OCR. Install '.implode(', ', $missingTools).' and configure their executable paths in config/pdf_extraction.php.',
            );
        }

        try {
            $pageInfo = new Process([$pdfInfoPath, $pdfPath]);
            $pageInfo->setTimeout(30);
            $pageInfo->mustRun();
        } catch (ProcessStartFailedException|ProcessFailedException $exception) {
            throw new RuntimeException('Could not inspect the scanned PDF before OCR.', previous: $exception);
        }

        if (preg_match('/^Pages:\s*(\d+)/mi', $pageInfo->getOutput(), $matches) !== 1) {
            throw new RuntimeException('Could not determine the scanned PDF page count for OCR.');
        }

        $pageCount = (int) $matches[1];
        $maxPages = max(1, (int) config('pdf_extraction.max_ocr_pages', 100));

        if ($pageCount > $maxPages) {
            throw new RuntimeException("The scanned PDF has {$pageCount} pages; OCR is limited to {$maxPages} pages.");
        }

        $dpi = max(150, min(400, (int) config('pdf_extraction.ocr_dpi', 300)));
        $language = $this->resolveOcrLanguage($tesseractPath, (string) config('pdf_extraction.ocr_language', 'eng'));
        $temporaryDirectory = storage_path('app/pdf-extraction-ocr/'.Str::uuid());
        File::ensureDirectoryExists($temporaryDirectory);
        $pages = [];

        try {
            for ($page = 1; $page <= $pageCount; $page++) {
                $imagePrefix = $temporaryDirectory.DIRECTORY_SEPARATOR.'page-'.$page;
                $render = new Process([
                    $pdfToPpmPath,
                    '-f',
                    (string) $page,
                    '-l',
                    (string) $page,
                    '-r',
                    (string) $dpi,
                    '-png',
                    '-singlefile',
                    $pdfPath,
                    $imagePrefix,
                ]);
                $render->setTimeout(120);

                try {
                    $render->mustRun();
                } catch (ProcessStartFailedException|ProcessFailedException $exception) {
                    throw new RuntimeException("Could not render PDF page {$page} for OCR.", previous: $exception);
                }

                $imagePath = $imagePrefix.'.png';

                if (! is_file($imagePath)) {
                    throw new RuntimeException("The PDF renderer did not produce an image for page {$page}.");
                }

                // Use --psm 3 (automatic page segmentation) so multi-column exam papers
                // and mixed equations/tables are segmented properly instead of merged horizontally.
                $ocr = new Process([
                    $tesseractPath,
                    $imagePath,
                    'stdout',
                    '-l',
                    $language,
                    '--psm',
                    '3',
                ]);
                $ocr->setTimeout(180);

                try {
                    $ocr->mustRun();
                } catch (ProcessStartFailedException|ProcessFailedException $exception) {
                    throw new RuntimeException("Tesseract could not read PDF page {$page}.", previous: $exception);
                }

                $pages[] = $ocr->getOutput();
            }
        } finally {
            File::deleteDirectory($temporaryDirectory);
        }

        $content = trim(implode("\n\n", $pages));

        if (! $this->containsReadableText($content)) {
            throw new RuntimeException('OCR completed, but no readable text was found in the scanned PDF.');
        }

        return $content;
    }

    /**
     * Filter configured Tesseract languages down to those actually installed,
     * preventing hard crashes when e.g. Hindi tessdata is missing.
     */
    private function resolveOcrLanguage(string $tesseractPath, string $requested): string
    {
        $requestedParts = array_values(array_filter(array_map('trim', explode('+', $requested))));

        if ($requestedParts === []) {
            return 'eng';
        }

        try {
            $process = new Process([$tesseractPath, '--list-langs']);
            $process->setTimeout(15);
            $process->mustRun();
            $output = preg_split('/\R/u', $process->getOutput()) ?: [];
            $installed = [];

            foreach ($output as $line) {
                $lang = trim($line);
                if ($lang !== '' && ! str_contains($lang, ' ') && ! str_contains($lang, ':')) {
                    $installed[] = $lang;
                }
            }

            $valid = array_values(array_intersect($requestedParts, $installed));

            return $valid !== [] ? implode('+', $valid) : 'eng';
        } catch (Throwable) {
            return 'eng';
        }
    }

    private function resolveExecutable(string $binary, ExecutableFinder $finder): ?string
    {
        return is_file($binary) ? $binary : $finder->find($binary);
    }
}
