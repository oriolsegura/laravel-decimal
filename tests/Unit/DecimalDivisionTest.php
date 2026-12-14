<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Unit;

use OriolSegura\Decimal\Decimal;
use OriolSegura\Decimal\Exceptions\DivisionByZeroException;
use OriolSegura\Decimal\Exceptions\ScaleCannotBeNegativeException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use const OriolSegura\DIV_SCALE;

class DecimalDivisionTest extends TestCase
{
    public function test_it_throws_exception_on_division_by_zero(): void
    {
        $this->expectException(DivisionByZeroException::class);

        Decimal::from('10')->dividedBy('0');
    }

    public function test_it_divides_integers_exactly(): void
    {
        $result = Decimal::from(10)->dividedBy(2);

        $this->assertSame('5', (string) $result);
        $this->assertSame(0, $result->getScale());
    }

    public function test_it_creates_decimals_automatically(): void
    {
        $result = Decimal::from(5)->dividedBy(2);

        $this->assertSame('2.5', (string) $result);
        $this->assertSame(1, $result->getScale());
    }

    public function test_it_uses_min_scale_for_infinite_fractions(): void
    {
        // We do not set scale here, so it should default to MIN_DIV_SCALE (12)
        $result = Decimal::from(1)->dividedBy(3);

        $this->assertTrue(str_starts_with((string) $result, '0.333333333333'));
        $this->assertGreaterThanOrEqual(12, $result->getScale());
    }

    public function test_it_optimizes_division_by_one(): void
    {
        $d = Decimal::from('10.50');

        // Division by 1 without scale, returns the same object
        $resultA = $d->dividedBy(1);
        $this->assertSame($d, $resultA);

        // Division by 1 with greater scale, returns the same object
        $resultB = $d->dividedBy(1, scale: 5);
        $this->assertSame($d, $resultB);

        // Division by 1 with equal scale, returns the same object
        $resultC = $d->dividedBy(1, scale: 1);
        $this->assertSame($d, $resultC);
    }

    public function test_it_bypasses_optimization_when_rounding_is_needed(): void
    {
        // Tenim 3 decimals: 10.555
        $d = Decimal::from('10.555');

        // Division by 1 with smaller scale, returns a new object (because it needs to truncate)
        $result = $d->dividedBy(1, scale: 2);
        $this->assertSame('10.56', (string) $result);
        $this->assertNotSame($d, $result); // Ha de ser un objecte nou
    }

    public function test_it_rounds_half_up_correctly(): void
    {
        $result = Decimal::from(2)->dividedBy(3, scale: 2);
        $this->assertSame('0.67', (string) $result);

        $result5 = Decimal::from('0.125')->dividedBy(1, scale: 2);
        $this->assertSame('0.13', (string) $result5);
    }

    public function test_it_truncates_correctly_when_below_five(): void
    {
        $result = Decimal::from(1)->dividedBy(3, scale: 2);
        $this->assertSame('0.33', (string) $result);

        $result4 = Decimal::from('0.124')->dividedBy(1, scale: 2);
        $this->assertSame('0.12', (string) $result4);
    }

    public function test_it_handles_carry_over_rounding(): void
    {
        $d      = Decimal::from('1.99996');
        $result = $d->dividedBy(1, scale: 2);

        $this->assertSame('2', (string) $result);
    }

    public function test_it_handles_negative_rounding_symmetrically(): void
    {
        $result = Decimal::from(-2)->dividedBy(3, scale: 2);
        $this->assertSame('-0.67', (string) $result);

        $result2 = Decimal::from(-1)->dividedBy(3, scale: 2);
        $this->assertSame('-0.33', (string) $result2);
    }

    public function test_it_performs_arithmetic_precisely_on_large_numbers(): void
    {
        $n1 = '1' . str_repeat('0', 40);
        $n2 = '0.0000000000000000000000000000000000000001';

        $d1 = Decimal::from($n1);
        $d2 = Decimal::from($n2);

        // Addition
        $sum = $d1->plus($d2);
        $this->assertSame($n1 . '.0000000000000000000000000000000000000001', $sum->toString());

        // Subtraction
        $diff = $sum->minus($d2);
        $this->assertSame($n1, $diff->toString());

        // Multiplication
        $m1  = Decimal::from('1' . str_repeat('0', 30));
        $m2  = Decimal::from('1' . str_repeat('0', 30));
        $mul = $m1->mul($m2);
        $this->assertSame('1' . str_repeat('0', 60), $mul->toString());

        // Division with scale
        $div = Decimal::from('1')->dividedBy('3', 40);
        $this->assertSame('0.' . str_repeat('3', 40), $div->toString());

        // Division without scale (uses OriolSegura\DIV_SCALE = 12)
        $div2 = Decimal::from('1')->dividedBy('3');
        $this->assertSame('0.333333333333', $div2->toString());
        $this->assertSame(DIV_SCALE, $div2->getScale());
    }

    public function test_rounding_carry_precision(): void
    {
        // Use over 30 digits to ensure float addition loses precision
        // base has 29 decimals, ends in 0.
        $base = '1.23456789012345678901234567890';
        $d    = Decimal::from($base . '9'); // scale 30, last digit is 9

        // Round to scale 29. Digit at 30 is 9 (>= 5).
        // Truncated is $base (scale 29). Unit is 10^-29.
        // Result should be 1.23456789012345678901234567891
        $result = $d->dividedBy(1, 29);
        $this->assertSame('1.23456789012345678901234567891', $result->toString());

        $negative  = Decimal::from('-' . $base . '9');
        $resultNeg = $negative->dividedBy(1, 29);
        $this->assertSame('-1.23456789012345678901234567891', $resultNeg->toString());
    }

    public function test_divided_by_throws_exception_on_negative_scale(): void
    {
        $this->expectException(ScaleCannotBeNegativeException::class);
        Decimal::from('10.5')->dividedBy(0, scale: -1);
    }

    public function test_inverse_applies_half_up_rounding(): void
    {
        $decimal = Decimal::from(6);

        self::assertSame(
            '0.166666666667',
            $decimal->inverse()->toString(),
        );

        self::assertSame(
            $decimal->inverse(scale: DIV_SCALE)->toString(),
            $decimal->inverse()->toString(),
        );
    }

    #[DataProvider('automaticDivisionProvider')]
    public function test_automatic_division_applies_half_up_rounding(
        string $dividend,
        string $divisor,
        string $expected,
    ): void {
        $result = Decimal::from($dividend)->dividedBy($divisor);

        self::assertSame($expected, $result->toString());
    }

    #[DataProvider('divisionScaleConsistencyProvider')]
    public function test_automatic_and_explicit_division_are_consistent(
        string $dividend,
        string $divisor,
    ): void {
        $dividend = Decimal::from($dividend);
        $divisor  = Decimal::from($divisor);

        $scale = max(
            $dividend->getScale(),
            $divisor->getScale(),
            DIV_SCALE,
        );

        $automatic = $dividend->dividedBy($divisor);
        $explicit  = $dividend->dividedBy($divisor, scale: $scale);

        self::assertSame(
            $explicit->toString(),
            $automatic->toString(),
        );

        self::assertSame(
            $explicit->getScale(),
            $automatic->getScale(),
        );
    }

    public static function automaticDivisionProvider(): iterable
    {
        yield 'round down' => [
            '1', '3', '0.333333333333',
        ];

        yield 'round up' => [
            '2', '3', '0.666666666667',
        ];

        yield 'round up one sixth' => [
            '1', '6', '0.166666666667',
        ];

        yield 'negative dividend' => [
            '-2', '3', '-0.666666666667',
        ];

        yield 'negative divisor' => [
            '2', '-3', '-0.666666666667',
        ];

        yield 'both operands negative' => [
            '-2', '-3', '0.666666666667',
        ];

        yield 'exact division' => [
            '1', '8', '0.125',
        ];

        yield 'integer result' => [
            '10', '2', '5',
        ];

        yield 'zero dividend' => [
            '0', '3', '0',
        ];

        yield 'exact rounding midpoint' => [
            '1', '2000000000000', '0.000000000001',
        ];

        yield 'negative rounding midpoint' => [
            '-1', '2000000000000', '-0.000000000001',
        ];

        yield 'below rounding midpoint' => [
            '1', '3000000000000', '0',
        ];

        yield 'rounding carry' => [
            '1999999999999', '2000000000000', '1',
        ];
    }

    public static function divisionScaleConsistencyProvider(): iterable
    {
        yield ['1', '3'];
        yield ['2', '3'];
        yield ['-2', '3'];
        yield ['2', '-3'];
        yield ['-2', '-3'];
        yield ['1', '6'];
        yield ['1', '7'];
        yield ['1', '8'];
        yield ['0', '3'];
        yield ['123.45', '1'];
        yield ['123.45', '0.7'];
        yield ['0.000000000000001', '3'];
        yield ['1', '0.000000000000001'];
        yield ['12345678901234567890.123456789', '7'];
    }
}
