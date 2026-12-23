<?php

namespace App\Services;

class QuestionMathNormalizer
{
    /**
     * Known LaTeX commands that frequently appear double-escaped (e.g. "\\frac")
     * inside JSON/LLM responses.
     */
    private const LATEX_COMMAND_PATTERN = 'frac|dfrac|tfrac|sqrt|sin|cos|tan|cot|sec|csc|arcsin|arccos|arctan|sinh|cosh|tanh|log|ln|exp|lim|sum|prod|int|iint|iiint|oint|infty|alpha|beta|gamma|delta|epsilon|varepsilon|zeta|eta|theta|vartheta|iota|kappa|lambda|mu|nu|xi|pi|varpi|rho|varrho|sigma|varsigma|tau|upsilon|phi|varphi|chi|psi|omega|Gamma|Delta|Theta|Lambda|Xi|Pi|Sigma|Upsilon|Phi|Psi|Omega|times|div|cdot|pm|mp|leq|le|geq|ge|neq|ne|approx|equiv|propto|perp|parallel|angle|triangle|degree|circ|subset|subseteq|supset|supseteq|in|notin|cup|cap|emptyset|forall|exists|rightarrow|leftarrow|leftrightarrow|Rightarrow|Leftarrow|Leftrightarrow|to|vec|hat|bar|tilde|dot|ddot|overline|underline|text|mathrm|mathbf|mathit|mathbb|mathcal|left|right|binom|choose|partial|nabla|cdotp|ldots|cdots|dots|quad|qquad|begin|end|matrix|pmatrix|bmatrix|vmatrix|cases|aligned';

    /**
     * Normalize mathematical and scientific LaTeX expressions in question text,
     * options, or explanations so they render consistently with MathLive/KaTeX.
     */
    public static function normalize(string $text): string
    {
        $text = trim($text);

        if ($text === '') {
            return '';
        }

        // Build unambiguous delimiter regexes with preg_quote (zero backslash-counting bugs).
        $openBracket = preg_quote('\\[', '/');
        $closeBracket = preg_quote('\\]', '/');
        $openParen = preg_quote('\\(', '/');
        $closeParen = preg_quote('\\)', '/');

        // 1. Repair control characters produced by unescaped JSON backslashes (\f, \b, \t, \r).
        $text = self::repairControlCharacters($text);

        // 2. Unescape double-escaped math delimiters: \\( ... \\) -> \( ... \), \\[ ... \\] -> \[ ... \].
        $text = str_replace(['\\\\(', '\\\\)', '\\\\[', '\\\\]'], ['\\(', '\\)', '\\[', '\\]'], $text);

        // 3. Unwrap backticks that LLMs sometimes put around inline/display math: `$x^2$` -> $x^2$.
        $backtickPattern = '/`('
            .'\$\$[\s\S]+?\$\$'
            .'|\$[^$\n]+\$'
            .'|'.$openParen.'[\s\S]+?'.$closeParen
            .'|'.$openBracket.'[\s\S]+?'.$closeBracket
            .')`/u';
        $text = preg_replace($backtickPattern, '$1', $text) ?? $text;

        // 4. Standardize \[ ... \], $$ ... $$, and \( ... \) to clean inline $...$ (or \[...\] for multiline).
        $text = preg_replace_callback(
            '/'.$openBracket.'([\s\S]+?)'.$closeBracket.'/u',
            fn (array $match): string => self::formatMathSegment($match[1], preferDisplay: true),
            $text,
        ) ?? $text;

        $text = preg_replace_callback(
            '/\$\$([\s\S]+?)\$\$/u',
            fn (array $match): string => self::formatMathSegment($match[1], preferDisplay: true),
            $text,
        ) ?? $text;

        $text = preg_replace_callback(
            '/'.$openParen.'([\s\S]+?)'.$closeParen.'/u',
            fn (array $match): string => self::formatMathSegment($match[1], preferDisplay: false),
            $text,
        ) ?? $text;

        // 5. Normalize inline $ ... $ segments (skip plain currency like "$5 and $10").
        $escapedBackslash = preg_quote('\\', '/');
        $inlineDollarPattern = '/(?<!'.$escapedBackslash.')\$(?!\$)(?!\s)((?:'.$escapedBackslash.'.|[^$'.$escapedBackslash.'\n])+?)(?<!\s)\$(?!\$)/u';
        $text = preg_replace_callback(
            $inlineDollarPattern,
            function (array $match): string {
                $inner = $match[1];

                if (self::looksLikeCurrency($inner)) {
                    return $match[0];
                }

                return '$'.self::normalizeLatexBody($inner).'$';
            },
            $text,
        ) ?? $text;

        // 6. Collapse accidental wrapped math delimiters like $($x^2$)$ -> $x^2$.
        $text = preg_replace_callback(
            '/\$\s*\(\s*\$([^$\n]+?)\$\s*\)\s*\$/u',
            fn (array $match): string => '$'.trim($match[1]).'$',
            $text,
        ) ?? $text;

        return trim($text);
    }

    /**
     * Repair ASCII control characters where a LaTeX backslash command lost escaping.
     */
    private static function repairControlCharacters(string $text): string
    {
        $replacements = [
            "/\x0c(rac|orall)\\b/u" => fn (array $m): string => '\\f'.$m[1],
            "/\x08(eta|inom|egin|ullet|ar|ig)\\b/u" => fn (array $m): string => '\\b'.$m[1],
            "/\x09(imes|heta|ext|au|riangle|ilde)\\b/u" => fn (array $m): string => '\\t'.$m[1],
            "/\x0d(ight|ho|angle|ceil|floor)\\b/u" => fn (array $m): string => '\\r'.$m[1],
        ];

        foreach ($replacements as $pattern => $callback) {
            $text = preg_replace_callback($pattern, $callback, $text) ?? $text;
        }

        return $text;
    }

    private static function formatMathSegment(string $rawFormula, bool $preferDisplay): string
    {
        $body = self::normalizeLatexBody($rawFormula);

        if ($body === '') {
            return '';
        }

        if ($preferDisplay && (str_contains($body, "\n") || str_contains($body, '\\begin{'))) {
            return '\\['.$body.'\\]';
        }

        // Flatten internal newlines for inline formulas.
        $body = trim(preg_replace('/\s*\R\s*/u', ' ', $body) ?? $body);

        return '$'.$body.'$';
    }

    /**
     * Clean up a LaTeX expression body inside delimiters.
     */
    private static function normalizeLatexBody(string $latex): string
    {
        $latex = trim($latex);

        if ($latex === '') {
            return '';
        }

        // Fix double-escaped known LaTeX commands: \\frac -> \frac (without touching matrix row breaks "\\ ").
        $doubleBackslash = preg_quote('\\\\', '/');
        $latex = preg_replace_callback(
            '/'.$doubleBackslash.'('.self::LATEX_COMMAND_PATTERN.')\b/u',
            fn (array $m): string => '\\'.$m[1],
            $latex,
        ) ?? $latex;

        // Fix Unicode math operators commonly emitted raw inside LaTeX blocks.
        $latex = str_replace([
            '×',
            '÷',
            '−',
            '≤',
            '≥',
            '≠',
            '±',
            '∞',
            'π',
            'θ',
            'α',
            'β',
            'γ',
            'Δ',
            'λ',
            'μ',
            'Ω',
            '→',
            '°',
        ], [
            '\\times ',
            '\\div ',
            '-',
            '\\leq ',
            '\\geq ',
            '\\neq ',
            '\\pm ',
            '\\infty',
            '\\pi',
            '\\theta',
            '\\alpha',
            '\\beta',
            '\\gamma',
            '\\Delta',
            '\\lambda',
            '\\mu',
            '\\Omega',
            '\\rightarrow ',
            '^\\circ',
        ], $latex);

        // Collapse excessive spaces before commands or around braces.
        $latex = preg_replace('/[ \t]{2,}/u', ' ', $latex) ?? $latex;

        return trim($latex);
    }

    /**
     * Avoid treating plain English currency prose (e.g. "$5 and $10") as LaTeX math.
     */
    private static function looksLikeCurrency(string $inner): bool
    {
        if (preg_match('/[\\\\^_=+\-*\/{}<>]/', $inner) === 1) {
            return false;
        }

        return preg_match('/^\d[\d,.]*\s+[a-zA-Z]{2,}/u', $inner) === 1;
    }
}
