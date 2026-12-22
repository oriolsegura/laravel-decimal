<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Unit\Decimal;

use OriolSegura\Decimal\Decimal;
use OriolSegura\Decimal\Exceptions\FractionalValueException;
use OriolSegura\Decimal\Exceptions\IntegerOverflowException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ConversionTest extends TestCase
{
    #[Test]
    #[DataProvider('integerPredicateProvider')]
    public function integer_predicate_checks_for_significant_fractional_digits(int|string $value, bool $isInteger): void
    {
        self::assertSame($isInteger, Decimal::from($value)->isInteger());
    }

    /**
     * @return iterable<string, array{int|string, bool}>
     */
    public static function integerPredicateProvider(): iterable
    {
        yield 'integer input' => [5, true];
        yield 'positive integer string' => ['100', true];
        yield 'negative integer string' => ['-50', true];
        yield 'nonzero fractional digit' => ['5.5', false];
        yield 'small nonzero fraction' => ['0.0001', false];
        yield 'all fractional digits are zero' => ['5.00', true];
        yield 'higher input scale with all fractional digits zero' => ['10.00000', true];
    }

    #[Test]
    #[DataProvider('nativeIntegerProvider')]
    public function converts_to_native_integer(int|string $value, int $expected): void
    {
        self::assertSame($expected, Decimal::from($value)->toInt());
    }

    /**
     * @return iterable<string, array{int|string, int}>
     */
    public static function nativeIntegerProvider(): iterable
    {
        yield 'positive integer' => ['123', 123];
        yield 'negative integer' => ['-123', -123];
        yield 'normalized fraction' => ['123.000', 123];
        yield 'zero' => ['0', 0];
        yield 'native maximum' => [PHP_INT_MAX, PHP_INT_MAX];
        yield 'native minimum' => [PHP_INT_MIN, PHP_INT_MIN];
    }

    #[Test]
    #[DataProvider('fractionalValuesProvider')]
    public function rejects_fractional_values(string $value): void
    {
        $this->expectException(FractionalValueException::class);

        Decimal::from($value)->toInt();
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function fractionalValuesProvider(): iterable
    {
        yield 'positive fraction' => ['123.45'];
        yield 'negative fraction' => ['-123.45'];
        yield 'fraction just above the native integer limit' => [PHP_INT_MAX . '.00000000000000000001'];
    }

    #[Test]
    public function rejects_values_above_the_native_integer_range(): void
    {
        $this->expectException(IntegerOverflowException::class);

        Decimal::from(PHP_INT_MAX)->plus(1)->toInt();
    }

    #[Test]
    public function rejects_values_below_the_native_integer_range(): void
    {
        $this->expectException(IntegerOverflowException::class);

        Decimal::from(PHP_INT_MIN)->minus(1)->toInt();
    }

    #[Test]
    #[DataProvider('truncatedIntegerProvider')]
    public function converts_to_native_integer_after_explicit_truncation(string $value, int $expected): void
    {
        self::assertSame($expected, Decimal::from($value)->truncate()->toInt());
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function truncatedIntegerProvider(): iterable
    {
        yield 'positive fraction' => ['12.99', 12];
        yield 'negative fraction' => ['-5.5', -5];
    }

    #[Test]
    public function converts_to_native_float(): void
    {
        self::assertSame(12.5, Decimal::from('12.5')->toFloat());
    }

    #[Test]
    public function addition_after_float_conversion_uses_native_rounding(): void
    {
        self::assertSame(0.30000000000000004, Decimal::from('0.1')->toFloat() + 0.2);
    }
}
