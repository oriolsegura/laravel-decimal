<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Unit;

use OriolSegura\Decimal\Decimal;
use OriolSegura\Decimal\Exceptions\FractionalValueException;
use OriolSegura\Decimal\Exceptions\IntegerOverflowException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DecimalConversionTest extends TestCase
{
    public function test_it_identifies_integers_correctly(): void
    {
        $this->assertTrue(Decimal::from(5)->isInteger());
        $this->assertTrue(Decimal::from('100')->isInteger());
        $this->assertTrue(Decimal::from('-50')->isInteger());

        $this->assertFalse(Decimal::from('5.5')->isInteger());
        $this->assertFalse(Decimal::from('0.0001')->isInteger());
    }

    public function test_it_identifies_decimals_normalized_as_integers(): void
    {
        $this->assertTrue(Decimal::from('5.00')->isInteger());
        $this->assertTrue(Decimal::from('10.00000')->isInteger());
    }

    public function test_it_converts_to_native_integer(): void
    {
        $this->assertSame(123, Decimal::from('123')->toInt());
        $this->assertSame(-123, Decimal::from('-123')->toInt());
        $this->assertSame(123, Decimal::from('123.000')->toInt());
        $this->assertSame(0, Decimal::zero()->toInt());
        $this->assertSame(PHP_INT_MAX, Decimal::from(PHP_INT_MAX)->toInt());
        $this->assertSame(PHP_INT_MIN, Decimal::from(PHP_INT_MIN)->toInt());
    }

    #[DataProvider('fractionalValues')]
    public function test_it_rejects_fractional_values(string $value): void
    {
        $this->expectException(FractionalValueException::class);

        Decimal::from($value)->toInt();
    }

    public static function fractionalValues(): array
    {
        return [
            ['123.45'],
            ['-123.45'],
            [PHP_INT_MAX . '.00000000000000000001'],
        ];
    }

    public function test_it_rejects_values_above_the_native_integer_range(): void
    {
        $this->expectException(IntegerOverflowException::class);

        Decimal::from(PHP_INT_MAX)->plus(1)->toInt();
    }

    public function test_it_rejects_values_below_the_native_integer_range(): void
    {
        $this->expectException(IntegerOverflowException::class);

        Decimal::from(PHP_INT_MIN)->minus(1)->toInt();
    }

    public function test_it_converts_to_native_integer_after_explicit_truncation(): void
    {
        $this->assertSame(12, Decimal::from('12.99')->truncate()->toInt());
        $this->assertSame(-5, Decimal::from('-5.5')->truncate()->toInt());
    }

    public function test_it_converts_to_native_float(): void
    {
        $d = Decimal::from('12.5');
        $this->assertSame(12.5, $d->toFloat());
        $this->assertIsFloat($d->toFloat());

        $precise = Decimal::from('0.1');
        $this->assertNotEquals(0.3, $precise->toFloat() + 0.2);
    }
}
