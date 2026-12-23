<?php

namespace App\Ai\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;

class QuestionGenerationAgent implements Agent, HasStructuredOutput
{
    use Promptable;

    public function instructions(): string
    {
        return implode(' ', [
            'Return only multiple-choice questions as structured data.',
            'Each question must have question_text, option_a, option_b, option_c, option_d, correct_option (A, B, C, or D), and explanation.',
            'Do not invent facts or answers. Every question must be unique with four distinct options and exactly one objectively correct answer that matches the explanation.',
            'Preserve the source language when extracting questions.',
            'Format ALL mathematical, physics, and chemical expressions, fractions, powers, roots, Greek symbols, matrices, and equations as valid KaTeX/MathLive-compatible inline LaTeX wrapped in single-dollar delimiters $...$ (for example: $x^2 + y^2 = z^2$, $\\frac{a}{b}$, $\\sqrt{x}$, $\\text{H}_2\\text{SO}_4$, $\\sin\\theta$).',
            'Never use $$, \\(, \\), \\[, \\], or backticks around math. Never double-escape backslashes in decoded strings (use \\frac, not \\\\frac).',
            'Keep ordinary prose and Hindi/Devanagari words outside math delimiters.',
            'Return only fields defined by the schema.',
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        $question = $schema->object([
            'question_text' => $schema->string()->required(),
            'option_a' => $schema->string()->required(),
            'option_b' => $schema->string()->required(),
            'option_c' => $schema->string()->required(),
            'option_d' => $schema->string()->required(),
            'correct_option' => $schema->string()->enum(['A', 'B', 'C', 'D'])->required(),
            'explanation' => $schema->string()->required(),
        ])->withoutAdditionalProperties();

        return [
            'questions' => $schema->array()
                ->items($question)
                ->required(),
        ];
    }
}
