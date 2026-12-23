<?php

$popplerBinDirectory = null;
$localAppData = getenv('LOCALAPPDATA');

if (PHP_OS_FAMILY === 'Windows' && $localAppData !== false) {
    $popplerDirectories = glob(
        rtrim($localAppData, '\\/').DIRECTORY_SEPARATOR.
            'Microsoft'.DIRECTORY_SEPARATOR.
            'WinGet'.DIRECTORY_SEPARATOR.
            'Packages'.DIRECTORY_SEPARATOR.
            'oschwartz10612.Poppler_*'.DIRECTORY_SEPARATOR.
            'poppler-*'.DIRECTORY_SEPARATOR.
            'Library'.DIRECTORY_SEPARATOR.
            'bin',
        GLOB_ONLYDIR,
    ) ?: [];

    rsort($popplerDirectories, SORT_NATURAL);

    foreach ($popplerDirectories as $directory) {
        if (is_file($directory.DIRECTORY_SEPARATOR.'pdfinfo.exe')
            && is_file($directory.DIRECTORY_SEPARATOR.'pdftoppm.exe')) {
            $popplerBinDirectory = $directory;
            break;
        }
    }
}

$pdfInfoBinary = $popplerBinDirectory
    ? $popplerBinDirectory.DIRECTORY_SEPARATOR.'pdfinfo.exe'
    : 'pdfinfo';
$pdfToPpmBinary = $popplerBinDirectory
    ? $popplerBinDirectory.DIRECTORY_SEPARATOR.'pdftoppm.exe'
    : 'pdftoppm';
$tesseractBinary = PHP_OS_FAMILY === 'Windows'
    && is_file('C:\\Program Files\\Tesseract-OCR\\tesseract.exe')
        ? 'C:\\Program Files\\Tesseract-OCR\\tesseract.exe'
        : 'tesseract';

$defaultOcrLanguage = 'eng';
if (PHP_OS_FAMILY === 'Windows'
    && is_file('C:\\Program Files\\Tesseract-OCR\\tessdata\\hin.traineddata')) {
    $defaultOcrLanguage = 'eng+hin';
}

return [
    /*
     * On Windows, discover the Winget Poppler install and standard Tesseract
     * install automatically. Environment variables override these defaults.
     */
    'pdfinfo_binary' => env('PDFINFO_BINARY', $pdfInfoBinary),
    'pdftoppm_binary' => env('PDFTOPPM_BINARY', $pdfToPpmBinary),
    'tesseract_binary' => env('TESSERACT_BINARY', $tesseractBinary),
    'ocr_language' => env('PDF_OCR_LANGUAGE', $defaultOcrLanguage),
    'ocr_dpi' => (int) env('PDF_OCR_DPI', 300),
    'max_ocr_pages' => (int) env('PDF_OCR_MAX_PAGES', 100),

    /*
     * Use Gemini's multimodal PDF vision directly so scanned, bilingual (Hindi + English),
     * multi-column, and equation-heavy PDFs keep layout and LaTeX accuracy.
     * Falls back to local text/OCR extraction if unavailable.
     */
    'use_gemini_vision' => (bool) env('PDF_USE_GEMINI_VISION', true),
    'gemini_inline_max_bytes' => (int) env('PDF_GEMINI_INLINE_MAX_BYTES', 8 * 1024 * 1024),
    'gemini_pages_per_batch' => (int) env('PDF_GEMINI_PAGES_PER_BATCH', 5),
    'gemini_max_pages' => (int) env('PDF_GEMINI_MAX_PAGES', 60),
];
