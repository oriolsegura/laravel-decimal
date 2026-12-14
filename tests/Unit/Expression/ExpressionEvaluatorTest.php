<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Unit\Expression;

use OriolSegura\Decimal\Exceptions\InvalidExpressionException;
use OriolSegura\Decimal\Exceptions\UnknownMathematicalOperatorException;
use OriolSegura\Decimal\ExpressionEvaluator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ExpressionEvaluatorTest extends TestCase
{
    #[Test]
    #[DataProvider('associativityProvider')]
    public function equal_precedence_operators_evaluate_left_to_right(string $value, string $expected): void
    {
        self::assertSame($expected, (new ExpressionEvaluator())->evaluate($value)->toString());
    }

    public static function associativityProvider(): iterable
    {
        yield 'division then multiplication' => ['10 / 5 * 1', '2'];
        yield 'multiplication then division' => ['10 * 1 / 1', '10'];
        yield 'subtraction then addition' => ['1 - 2 + 3', '2'];
        yield 'division then multiplication by nonunit factor' => ['12 / 3 * 2', '8'];
    }

    #[Test]
    #[DataProvider('malformedExpressionProvider')]
    public function evaluator_rejects_malformed_expressions(string $expression, string $exception): void
    {
        $this->expectException($exception);

        (new ExpressionEvaluator())->evaluate($expression);
    }

    public static function malformedExpressionProvider(): iterable
    {
        yield 'repeated unary minus' => ['--5', UnknownMathematicalOperatorException::class];
        yield 'misplaced parenthesis' => ['1 ( 2 + 3', InvalidExpressionException::class];
    }
}
