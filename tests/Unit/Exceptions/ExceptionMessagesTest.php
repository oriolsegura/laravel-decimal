<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Unit\Exceptions;

use OriolSegura\Decimal\Decimal;
use OriolSegura\Decimal\Exceptions\DecimalRepresentationOverflowException;
use OriolSegura\Decimal\Exceptions\DivisionByZeroException;
use OriolSegura\Decimal\Exceptions\FractionalValueException;
use OriolSegura\Decimal\Exceptions\IntegerOverflowException;
use OriolSegura\Decimal\Exceptions\InvalidExpressionException;
use OriolSegura\Decimal\Exceptions\ScaleCannotBeNegativeException;
use OriolSegura\Decimal\Exceptions\UnknownMathematicalOperatorException;
use OriolSegura\Decimal\Exceptions\WrongDecimalFormatException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ExceptionMessagesTest extends TestCase
{
    /**
     * @param  class-string<\Throwable>  $exception
     * @param  list<array<int, string>|bool|int|string>  $arguments
     */
    #[Test]
    #[DataProvider('exceptionMessageProvider')]
    public function exceptions_describe_the_failure(string $exception, array $arguments, string $expected): void
    {
        self::assertSame($expected, (new $exception(...$arguments))->getMessage());
    }

    /**
     * @return iterable<string, array{class-string<\Throwable>, list<array<int, string>|bool|int|string>, string}>
     */
    public static function exceptionMessageProvider(): iterable
    {
        yield 'division by zero' => [DivisionByZeroException::class, [], 'Attempt to divide by zero'];
        yield 'fractional value' => [FractionalValueException::class, ['1.3'], 'Cannot convert a fractional decimal to an integer: 1.3'];
        yield 'fixed-point representation overflow' => [DecimalRepresentationOverflowException::class, [], 'Decimal exceeds the runtime limits for a fixed-point representation.'];
        yield 'integer overflow' => [IntegerOverflowException::class, ['big_number'], 'Decimal is outside the native PHP integer range: big_number'];
        yield 'invalid expression' => [InvalidExpressionException::class, [], 'Invalid mathematical expression'];
        yield 'unsupported operator' => [UnknownMathematicalOperatorException::class, ['%'], 'Unknown operator: %'];
        yield 'repeated unary minus' => [UnknownMathematicalOperatorException::class, ['--5'], 'Unknown operator: --5'];
        yield 'negative scale' => [ScaleCannotBeNegativeException::class, [-5], 'Scale cannot be negative: -5'];
        yield 'array input' => [WrongDecimalFormatException::class, [['a']], 'Wrong decimal format given: [array]'];
        yield 'false input' => [WrongDecimalFormatException::class, [false], 'Wrong decimal format given: []'];
    }

    #[Test]
    #[DataProvider('invalidDecimalProvider')]
    public function invalid_decimal_messages_include_the_input(string $value): void
    {
        $this->expectException(WrongDecimalFormatException::class);
        $this->expectExceptionMessageMatches('/^Wrong decimal format given: \[' . preg_quote($value, '/') . '\]$/');

        Decimal::from($value);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidDecimalProvider(): iterable
    {
        yield 'nonnumeric input' => ['abc'];
        yield 'invalid leading characters' => ['abc1.23'];
        yield 'invalid trailing characters' => ['1.23abc'];
    }
}
