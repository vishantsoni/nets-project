<?php

namespace Tests\Unit;

use App\Services\QuestionMathNormalizer;
use PHPUnit\Framework\TestCase;

class QuestionMathNormalizerTest extends TestCase
{
    public function test_it_repairs_json_control_character_corrupted_latex(): void
    {
        $input = "Find the value of $\x0crac{1}{2} + \x09imes 3$ where $\x09heta = 30^\\circ$.";
        $output = QuestionMathNormalizer::normalize($input);

        $this->assertStringContainsString('\\frac{1}{2}', $output);
        $this->assertStringContainsString('\\times 3', $output);
        $this->assertStringContainsString('\\theta = 30^\\circ', $output);
    }

    public function test_it_normalizes_delimiters_backticks_and_double_escaped_commands(): void
    {
        $this->assertSame(
            'Evaluate $\\frac{a}{b}$ and $x^2 + y^2 = z^2$.',
            QuestionMathNormalizer::normalize('Evaluate `\\(\\\\frac{a}{b}\\)` and $$x^2 + y^2 = z^2$$.'),
        );
    }

    public function test_it_preserves_display_mode_for_multiline_equations(): void
    {
        $input = "$$\n\\begin{pmatrix} 1 & 2 \\\\ 3 & 4 \\end{pmatrix}\n$$";
        $output = QuestionMathNormalizer::normalize($input);

        $this->assertStringStartsWith('\\[', $output);
        $this->assertStringEndsWith('\\]', $output);
        $this->assertStringContainsString('\\\\', $output);
    }

    public function test_it_does_not_treat_plain_currency_as_math(): void
    {
        $input = 'A book costs $5 and a pen costs $10 in total.';

        $this->assertSame($input, QuestionMathNormalizer::normalize($input));
    }

    public function test_it_converts_unicode_math_operators_inside_formulas(): void
    {
        $this->assertSame(
            'If $x \\leq 5$ and $a \\times b = c$, find $x$.',
            QuestionMathNormalizer::normalize('If $x ≤ 5$ and $a × b = c$, find $x$.'),
        );
    }
}
