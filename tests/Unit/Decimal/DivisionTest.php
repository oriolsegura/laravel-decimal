<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Unit\Decimal;

use OriolSegura\Decimal\Decimal;
use OriolSegura\Decimal\Exceptions\DivisionByZeroException;
use OriolSegura\Decimal\Exceptions\ScaleCannotBeNegativeException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use const OriolSegura\DIV_SCALE;

final class DivisionTest extends TestCase
{
    #[Test]
    public function zero_dividend_still_rejects_a_zero_divisor(): void
    {
        $this->expectException(DivisionByZeroException::class);

        Decimal::zero()->dividedBy(0);
    }

    #[Test]
    public function throws_exception_on_division_by_zero(): void
    {
        $this->expectException(DivisionByZeroException::class);

        Decimal::from('10')->dividedBy('0');
    }

    #[Test]
    public function divides_integers_exactly(): void
    {
        $result = Decimal::from(10)->dividedBy(2);

        self::assertSame('5', (string) $result);
        self::assertSame(0, $result->getScale());
    }

    #[Test]
    public function zero_dividend_reuses_the_canonical_zero_instance(): void
    {
        $zero = Decimal::zero();

        self::assertSame('0', $zero->toString());
        self::assertSame(0, $zero->getScale());
        self::assertSame($zero, $zero->dividedBy(3));
    }

    #[Test]
    public function creates_decimals_automatically(): void
    {
        $result = Decimal::from(5)->dividedBy(2);

        self::assertSame('2.5', (string) $result);
        self::assertSame(1, $result->getScale());
    }

    #[Test]
    public function division_by_one_rounds_when_scale_is_reduced(): void
    {
        $d = Decimal::from('10.555');

        $result = $d->dividedBy(1, scale: 2);
        self::assertSame('10.56', (string) $result);
        self::assertSame(2, $result->getScale());
    }

    #[Test]
    public function divided_by_throws_exception_on_negative_scale(): void
    {
        $this->expectException(ScaleCannotBeNegativeException::class);
        Decimal::from('10.5')->dividedBy(0, scale: -1);
    }

    #[Test]
    public function inverse_applies_half_up_rounding(): void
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

    #[Test]
    #[DataProvider('automaticDivisionProvider')]
    public function automatic_division_preserves_exact_values_or_rounds_half_up(
        int|string $dividend,
        string $divisor,
        string $expected,
    ): void {
        $result = Decimal::from($dividend)->dividedBy($divisor);

        self::assertSame($expected, $result->toString());
        self::assertSame(strlen(explode('.', $expected, 2)[1] ?? ''), $result->getScale());
    }

    /**
     * @return iterable<string, array{int|string, string, string}>
     */
    public static function automaticDivisionProvider(): iterable
    {
        yield 'scientific divisor' => [1, '2e3', '0.0005'];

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

        yield 'terminating quotient beyond the baseline' => [
            '1', '10000000000000', '0.0000000000001',
        ];

        yield 'fractional dividend divided by a power of ten' => [
            '0.000000000001', '100', '0.00000000000001',
        ];

        yield 'negative terminating quotient beyond the baseline' => [
            '-1', '2000000000000', '-0.0000000000005',
        ];

        yield 'repeating quotient previously rounded to zero' => [
            '1', '30000000000000', '0.' . str_repeat('0', 13) . '333333333333',
        ];

        yield 'negative repeating quotient with a high-scale dividend' => [
            '0.000000000000001', '-3', '-0.' . str_repeat('0', 15) . '333333333333',
        ];

        yield 'previously nonzero quotient with too few significant digits' => [
            '1', '300000000000', '0.' . str_repeat('0', 11) . '333333333333',
        ];

        yield 'significand ratio above one' => [
            '4', '300', '0.0133333333333',
        ];

        yield 'significand ratio below one' => [
            '2', '300', '0.00666666666667',
        ];

        yield 'negative dividend with significand ratio below one' => [
            '-2', '300', '-0.00666666666667',
        ];

        yield 'terminating quotient within an extended scale' => [
            '1', '8192', '0.0001220703125',
        ];

        yield 'power of two requiring forty decimal places' => [
            '1', '1099511627776', '0.0000000000009094947017729282379150390625',
        ];

        yield 'odd denominator factor cancels against the numerator' => [
            '-3', '3298534883328', '-0.0000000000009094947017729282379150390625',
        ];

        yield 'large coefficients require arbitrary precision for cancellation and factor extraction' => [
            '3', '3626777458843887524118528', // 3 × 2⁸⁰
            '0.00000000000000000000000082718061255302767487140869206996285356581211090087890625',
        ];

        yield 'large power of five requires arbitrary precision for factor extraction' => [
            '1', '9094947017729282379150390625', // 5⁴⁰
            '0.0000000000000000000000000001099511627776',
        ];

        yield 'fractional operand scales shift the exact quotient' => [
            '0.03', '32.98534883328', '0.0009094947017729282379150390625',
        ];

        yield 'power of five' => [
            '1', '95367431640625', '0.00000000000001048576',
        ];

        yield 'operand scale exceeds the significant-digit requirement' => [
            '1', '1.0000000000000001', '0.9999999999999999',
        ];

        yield 'exact small quotient at the former rounding midpoint' => [
            '1999999999999', '2' . str_repeat('0', 25), '0.00000000000009999999999995',
        ];

        yield 'large exact quotient from operands with different scales' => [
            '123456789012345678901234567890', '0.00000000000000000001',
            '123456789012345678901234567890' . str_repeat('0', 20),
        ];

        yield 'exact quotient just below one' => [
            '1999999999999', '2000000000000', '0.9999999999995',
        ];
    }

    #[Test]
    #[DataProvider('divisionScaleConsistencyProvider')]
    public function automatic_division_matches_the_baseline_when_it_has_enough_precision(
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

    /**
     * @return iterable<int, array{string, string}>
     */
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
        yield ['1', '0.000000000000001'];
        yield ['12345678901234567890.123456789', '7'];
    }

    #[Test]
    #[DataProvider('explicitDivisionProvider')]
    public function explicit_scale_rounds_half_up(string $value, string $divisor, int $scale, string $expected): void
    {
        $result = Decimal::from($value)->dividedBy($divisor, $scale);

        self::assertSame($expected, $result->toString());
        self::assertSame(strlen(explode('.', $expected, 2)[1] ?? ''), $result->getScale());
    }

    /**
     * @return iterable<string, array{string, string, int, string}>
     */
    public static function explicitDivisionProvider(): iterable
    {
        yield 'zero scale rounds an exact midpoint to an integer' => ['5', '2', 0, '3'];
        yield 'small value rounds to zero at the requested scale' => ['1', '10000000000000', 12, '0'];
        yield 'long terminating quotient rounds at the requested scale' => ['1', '1099511627776', 24, '0.000000000000909494701773'];
        yield 'rounding carry into an integer' => ['1999999999999', '2000000000000', 12, '1'];
        yield 'negative small value normalizes to zero' => ['-1', '10000000000000', 12, '0'];
        yield 'small positive midpoint' => ['1', '2000000000000', 12, '0.000000000001'];
        yield 'small negative midpoint' => ['-1', '2000000000000', 12, '-0.000000000001'];
        yield 'repeating fraction above midpoint' => ['2', '3', 2, '0.67'];
        yield 'exact midpoint' => ['0.125', '1', 2, '0.13'];
        yield 'repeating fraction below midpoint' => ['1', '3', 2, '0.33'];
        yield 'terminating fraction below midpoint' => ['0.124', '1', 2, '0.12'];
        yield 'carry into integer part' => ['1.99996', '1', 2, '2'];
        yield 'negative fraction above midpoint' => ['-2', '3', 2, '-0.67'];
        yield 'negative fraction below midpoint' => ['-1', '3', 2, '-0.33'];
        yield 'forty fractional digits' => ['1', '3', 40, '0.' . str_repeat('3', 40)];
        yield 'high precision positive carry' => ['1.234567890123456789012345678909', '1', 29, '1.23456789012345678901234567891'];
        yield 'high precision negative carry' => ['-1.234567890123456789012345678909', '1', 29, '-1.23456789012345678901234567891'];
    }

    /**
     * @param  array{0?: string}  $arguments
     */
    #[Test]
    #[DataProvider('automaticDivisionAliasProvider')]
    public function division_aliases_use_automatic_precision(string $method, string $value, array $arguments): void
    {
        $result = Decimal::from($value)->$method(...$arguments);
        self::assertInstanceOf(Decimal::class, $result);

        self::assertSame('0.' . str_repeat('0', 13) . '333333333333', $result->toString());
        self::assertSame(25, $result->getScale());
    }

    /**
     * @return iterable<string, array{string, string, array{0?: string}}>
     */
    public static function automaticDivisionAliasProvider(): iterable
    {
        yield 'division alias' => ['div', '1', ['30000000000000']];
        yield 'inverse' => ['inverse', '30000000000000', []];
        yield 'inverse alias' => ['inv', '30000000000000', []];
        yield 'reciprocal alias' => ['reciprocal', '30000000000000', []];
    }

    #[Test]
    #[DataProvider('globalBcMathScaleProvider')]
    public function automatic_division_is_independent_of_global_bcmath_scale(
        string $dividend,
        string $divisor,
        string $expected,
    ): void {
        $previousScale = bcscale(4);

        try {
            self::assertSame($expected, Decimal::from($dividend)->dividedBy($divisor)->toString());
        } finally {
            bcscale($previousScale);
        }
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function globalBcMathScaleProvider(): iterable
    {
        yield 'repeating quotient' => ['2', '300', '0.00666666666667'];
        yield 'exact quotient after cancellation' => [
            '3', '3298534883328', '0.0000000000009094947017729282379150390625',
        ];
    }

    #[Test]
    public function automatic_scale_for_a_repeating_fraction_is_twelve(): void
    {
        $result = Decimal::from(1)->dividedBy(3);

        self::assertSame('0.333333333333', $result->toString());
        self::assertSame(12, $result->getScale());
    }

    /**
     * @param  array{0?: int}  $arguments
     */
    #[Test]
    #[DataProvider('divisionByOneProvider')]
    public function division_by_one_reuses_existing_instance(array $arguments): void
    {
        $decimal = Decimal::from('10.50');

        self::assertSame($decimal, $decimal->dividedBy(1, ...$arguments));
    }

    /**
     * @return iterable<string, array{array{0?: int}}>
     */
    public static function divisionByOneProvider(): iterable
    {
        yield 'automatic scale' => [[]];
        yield 'equal scale' => [[1]];
        yield 'larger scale' => [[5]];
    }
}
