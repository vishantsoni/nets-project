<?php

namespace App\Services;

class QuestionTextNormalizer
{
    /**
     * Normalized text hash used for fast duplicate lookup in the database.
     * Preserves Unicode letters/numbers and strips punctuation/case differences.
     */
    public static function hash(string $questionText): ?string
    {
        $normalized = self::normalizeLettersAndNumbers($questionText);

        return $normalized === '' ? null : hash('sha256', $normalized);
    }

    /**
     * Math-aware canonical hash that keeps operators, exponents, subscripts, and LaTeX
     * commands so equations like "x + 2 = 5" and "x - 2 = 5" NEVER collide as duplicates.
     */
    public static function canonicalHash(string $questionText): ?string
    {
        $normalized = self::canonicalize($questionText);

        return $normalized === '' ? null : hash('sha256', $normalized);
    }

    /**
     * Determine whether two questions represent the same question while avoiding
     * false collisions between distinct math equations (e.g. "x + 2 = 5" vs "x - 2 = 5").
     */
    public static function areDuplicates(string $first, string $second): bool
    {
        $firstBase = self::normalizeLettersAndNumbers($first);
        $secondBase = self::normalizeLettersAndNumbers($second);

        if ($firstBase === '' || $secondBase === '' || $firstBase !== $secondBase) {
            return false;
        }

        $firstMath = self::extractMathSignature($first);
        $secondMath = self::extractMathSignature($second);

        // If both contain explicit math operators/commands and they differ, they are distinct questions.
        if ($firstMath !== '' && $secondMath !== '' && $firstMath !== $secondMath) {
            return false;
        }

        return true;
    }

    /**
     * Detect near-duplicate questions (e.g. minor paraphrasing or OCR noise)
     * across AI batches or PDF overlap chunks.
     */
    public static function isNearDuplicate(string $candidate, string $existing, float $threshold = 0.86): bool
    {
        if (self::areDuplicates($candidate, $existing)) {
            return true;
        }

        $a = self::canonicalize($candidate);
        $b = self::canonicalize($existing);

        if ($a === '' || $b === '') {
            return false;
        }

        if ($a === $b) {
            return true;
        }

        // Distinct explicit equations are never near-duplicates even if the wording is identical.
        $aMath = self::extractMathSignature($candidate);
        $bMath = self::extractMathSignature($existing);

        if ($aMath !== '' && $bMath !== '' && $aMath !== $bMath) {
            return false;
        }

        // Different numerical values (e.g. "find 5% of 20" vs "find 10% of 20") mean distinct questions.
        if (self::extractNumbers($a) !== self::extractNumbers($b)) {
            return false;
        }

        $tokensA = self::tokens($a);
        $tokensB = self::tokens($b);

        if (count($tokensA) < 4 || count($tokensB) < 4) {
            return false;
        }

        $intersection = count(array_intersect($tokensA, $tokensB));
        $union = count(array_unique(array_merge($tokensA, $tokensB)));

        if ($union === 0) {
            return false;
        }

        $jaccard = $intersection / $union;

        if ($jaccard >= $threshold) {
            return true;
        }

        // Secondary check for very close phrasing (e.g. "known as" vs "called") with similar lengths.
        if ($jaccard >= 0.75) {
            $shorter = min(mb_strlen($a, 'UTF-8'), mb_strlen($b, 'UTF-8'));
            $longer = max(mb_strlen($a, 'UTF-8'), mb_strlen($b, 'UTF-8'));

            if ($longer > 0 && ($shorter / $longer) >= 0.85) {
                similar_text($a, $b, $percent);

                return ($percent / 100) >= max($threshold, 0.88);
            }
        }

        return false;
    }

    /**
     * Extract ordered numeric literals so questions with different numbers are not collapsed.
     */
    private static function extractNumbers(string $text): string
    {
        preg_match_all('/\d+(?:\.\d+)?/u', $text, $matches);

        return implode('|', $matches[0] ?? []);
    }

    /**
     * Normalize question text to lowercase Unicode letters and numbers.
     */
    private static function normalizeLettersAndNumbers(string $questionText): string
    {
        $normalized = mb_strtolower($questionText, 'UTF-8');
        $normalized = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $normalized);

        return trim(preg_replace('/\s+/u', ' ', $normalized ?? ''));
    }

    /**
     * Normalize text while keeping mathematical operators and structural symbols.
     */
    public static function canonicalize(string $questionText): string
    {
        $normalized = QuestionMathNormalizer::normalize($questionText);
        $normalized = mb_strtolower($normalized, 'UTF-8');
        // Unify equivalent Unicode operators for comparison.
        $normalized = str_replace(
            ['−', '×', '÷', '≤', '≥', '≠', '±'],
            ['-', '*', '/', '<=', '>=', '!=', '+-'],
            $normalized,
        );
        // Strip outer prose punctuation and math delimiters, keep operators & numbers/letters.
        $normalized = preg_replace('/[\$?!,.;:"\'()\[\]`।]+/u', ' ', $normalized);
        $normalized = preg_replace('/[^\p{L}\p{N}+\-*\/=^_<>\\\{\}%]+/u', ' ', $normalized ?? '');

        return trim(preg_replace('/\s+/u', ' ', $normalized ?? ''));
    }

    /**
     * Extract an ordered signature of math operators and LaTeX commands in the question.
     */
    private static function extractMathSignature(string $text): string
    {
        $normalized = QuestionMathNormalizer::normalize($text);
        $normalized = mb_strtolower($normalized, 'UTF-8');
        $normalized = str_replace(
            ['−', '×', '÷', '≤', '≥', '≠', '±', '\\times', '\\div', '\\leq', '\\geq', '\\neq', '\\pm'],
            ['-', '*', '/', '<=', '>=', '!=', '+-', '*', '/', '<=', '>=', '!=', '+-'],
            $normalized,
        );

        preg_match_all('/\\\\[a-z]+|\+-|<=|>=|!=|[+\-*\/=^_<>]/u', $normalized, $matches);

        return implode('', $matches[0] ?? []);
    }

    /**
     * @return array<int, string>
     */
    private static function tokens(string $normalized): array
    {
        $parts = preg_split('/\s+/u', $normalized) ?: [];

        return array_values(array_unique(array_filter($parts, fn (string $token): bool => $token !== '')));
    }
}
