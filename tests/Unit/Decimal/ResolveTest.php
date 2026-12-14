<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Unit\Decimal;

use OriolSegura\Decimal\Decimal;
use OriolSegura\Decimal\Exceptions\InvalidExpressionException;
use OriolSegura\Decimal\Exceptions\UnknownMathematicalOperatorException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ResolveTest extends TestCase
{
    #[Test]
    #[DataProvider('resolveProvider')]
    public function resolves_expression_to_expected_decimal(string $value, string $expected): void
    {
        self::assertSame($expected, Decimal::resolve($value)->toString());
    }

    public static function resolveProvider(): iterable
    {
        yield 'addition' => ['1 + 2', '3'];
        yield 'fractional subtraction' => ['10 - 4.5', '5.5'];
        yield 'multiplication before addition' => ['2 + 3 * 4', '14'];
        yield 'small quotient uses automatic precision' => ['1 / 10000000000000', '0.0000000000001'];
        yield 'long terminating quotient stays exact' => ['1 / 1099511627776', '0.0000000000009094947017729282379150390625'];
        yield 'division before subtraction' => ['20 - 12 / 2', '14'];
        yield 'grouped addition' => ['(2 + 3) * 4', '20'];
        yield 'group and left associative multiplication and division' => ['(1 + 3.2) * 1 / 4', '1.05'];
        yield 'extra spaces' => ['  5   +     5 ', '10'];
        yield 'negative leading operand' => ['-5 + 3', '-2'];
        yield 'negative multiplier' => ['5 * -3', '-15'];
        yield 'subtracting a negative' => ['-10 - -2', '-8'];
        yield 'exact addition of tenths' => ['0.1 + 0.2', '0.3'];
        yield 'exact addition before multiplication' => ['(0.1 + 0.7) * 10', '8'];
        yield 'nested expressions' => ['((10 + 5) * (2 - -1)) / (3 + 1.5)', '10'];
    }

    #[Test]
    public function evaluates_expressions_using_decimal_string_interpolation(): void
    {
        $a = Decimal::from('10.5');
        $b = Decimal::from('2');
        $c = Decimal::from('-1.5');

        self::assertSame('-18.75', Decimal::resolve("($a + $b) * $c")->toString());
    }

    #[Test]
    #[DataProvider('invalidExpressionProvider')]
    public function resolve_rejects_invalid_expressions(string $expression, string $exception): void
    {
        $this->expectException($exception);

        Decimal::resolve($expression);
    }

    public static function invalidExpressionProvider(): iterable
    {
        yield 'adjacent binary operators' => ['5 + * 3', InvalidExpressionException::class];
        yield 'unclosed parentheses' => ['((5 + 3) * 2', InvalidExpressionException::class];
        yield 'extra closing parenthesis' => ['(5 + 3)) * 2', InvalidExpressionException::class];
        yield 'letter in expression' => ['5 + a * 2', UnknownMathematicalOperatorException::class];
        yield 'unsupported operator' => ['5 ^ 3', UnknownMathematicalOperatorException::class];
        yield 'whitespace only' => ['   ', InvalidExpressionException::class];
    }
}
