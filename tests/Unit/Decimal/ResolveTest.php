<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Unit\Decimal;

use OriolSegura\Decimal\Decimal;
use OriolSegura\Decimal\Exceptions\DecimalRepresentationOverflowException;
use OriolSegura\Decimal\Exceptions\DivisionByZeroException;
use OriolSegura\Decimal\Exceptions\InvalidExpressionException;
use OriolSegura\Decimal\Exceptions\UnknownMathematicalOperatorException;
use OriolSegura\Decimal\Exceptions\WrongDecimalFormatException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

final class ResolveTest extends TestCase
{
    #[Test]
    #[DataProvider('resolveProvider')]
    public function resolves_expression_to_expected_decimal(string $value, string $expected): void
    {
        self::assertSame($expected, Decimal::resolve($value)->toString());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function resolveProvider(): iterable
    {
        yield 'fractional subtraction' => ['10 - 4.5', '5.5'];
        yield 'exact addition of tenths' => ['0.1 + 0.2', '0.3'];
        yield 'integer beyond signed 64-bit range' => ['9223372036854775808 + 17', '9223372036854775825'];
        yield 'fraction beyond floating-point precision' => [
            '9007199254740993.00000000000000000001 - 9007199254740993',
            '0.00000000000000000001',
        ];
        yield 'exact multiplication with a large coefficient' => [
            '100000000000000000003 * 0.00000000000000000002',
            '2.00000000000000000006',
        ];
        yield 'small terminating quotient' => ['1 / 10000000000000', '0.0000000000001'];
        yield 'long terminating quotient stays exact' => ['1 / 1099511627776', '0.0000000000009094947017729282379150390625'];
        yield 'repeating quotient rounds up' => ['2 / 3', '0.666666666667'];
        yield 'small repeating quotient retains significant digits' => ['1 / 30000000000000', '0.0000000000000333333333333'];
    }

    #[Test]
    public function evaluates_expressions_using_decimal_string_interpolation(): void
    {
        $a = Decimal::from('10.5');
        $b = Decimal::from('2');
        $c = Decimal::from('-1.5');

        self::assertSame('-18.75', Decimal::resolve("($a + $b) * $c")->toString());
    }

    /**
     * @param  class-string<Throwable>  $exception
     */
    #[Test]
    #[DataProvider('invalidExpressionProvider')]
    public function resolve_rejects_invalid_expressions(string $expression, string $exception): void
    {
        $this->expectException($exception);

        Decimal::resolve($expression);
    }

    /**
     * @return iterable<string, array{string, class-string<Throwable>}>
     */
    public static function invalidExpressionProvider(): iterable
    {
        yield 'invalid syntax' => ['1 +', InvalidExpressionException::class];
        yield 'unknown operator' => ['5 ^ 3', UnknownMathematicalOperatorException::class];
        yield 'invalid decimal literal' => ['1.2.3 + 4', WrongDecimalFormatException::class];
        yield 'unrepresentable scientific operand' => ['2 + 1e' . str_repeat('9', 400), DecimalRepresentationOverflowException::class];
        yield 'computed divisor is zero' => ['10 / (3 - 3)', DivisionByZeroException::class];
    }
}
