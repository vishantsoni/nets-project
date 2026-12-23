<?php

namespace Tests\Unit;

use App\Services\QuestionTextNormalizer;
use PHPUnit\Framework\TestCase;

class QuestionTextNormalizerTest extends TestCase
{
    public function test_it_hashes_question_text_independently_of_case_and_punctuation(): void
    {
        $first = QuestionTextNormalizer::hash('What is 2 + 2?');
        $second = QuestionTextNormalizer::hash('  WHAT   IS 2, 2! ');

        $this->assertSame($first, $second);
    }

    public function test_it_preserves_unicode_letters_when_normalizing_questions(): void
    {
        $this->assertSame(
            QuestionTextNormalizer::hash('भारत की राजधानी क्या है?'),
            QuestionTextNormalizer::hash('भारत की राजधानी क्या है।'),
        );
    }

    public function test_it_distinguishes_equations_with_different_operators(): void
    {
        $plus = 'Solve $x + 2 = 5$ for $x$.';
        $minus = 'Solve $x - 2 = 5$ for $x$.';

        $this->assertNotSame(
            QuestionTextNormalizer::canonicalHash($plus),
            QuestionTextNormalizer::canonicalHash($minus),
        );
        $this->assertFalse(QuestionTextNormalizer::areDuplicates($plus, $minus));
        $this->assertFalse(QuestionTextNormalizer::isNearDuplicate($plus, $minus));
    }

    public function test_it_treats_identical_formulas_with_different_delimiters_as_duplicates(): void
    {
        $dollar = 'Solve $x^2 + 1 = 0$';
        $paren = 'Solve \\(x^2 + 1 = 0\\)';

        $this->assertSame(
            QuestionTextNormalizer::canonicalHash($dollar),
            QuestionTextNormalizer::canonicalHash($paren),
        );
        $this->assertTrue(QuestionTextNormalizer::areDuplicates($dollar, $paren));
    }

    public function test_it_detects_near_duplicate_questions_across_batches(): void
    {
        $first = 'Which planet in our solar system is known as the Red Planet?';
        $second = 'Which planet in our solar system is called the Red Planet?';

        $this->assertTrue(QuestionTextNormalizer::isNearDuplicate($first, $second));
    }
}
