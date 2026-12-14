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
    public function automatic_division_applies_half_up_rounding(
        string $dividend,
        string $divisor,
        string $expected,
    ): void {
        $result = Decimal::from($dividend)->dividedBy($divisor);

        self::assertSame($expected, $result->toString());
    }

    #[Test]
    #[DataProvider('divisionScaleConsistencyProvider')]
    public function automatic_and_explicit_division_are_consistent(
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

    #[Test]
    #[DataProvider('explicitDivisionProvider')]
    public function explicit_scale_rounds_half_up(string $value, string $divisor, int $scale, string $expected): void
    {
        self::assertSame($expected, Decimal::from($value)->dividedBy($divisor, $scale)->toString());
    }

    public static function explicitDivisionProvider(): iterable
    {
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

    #[Test]
    public function automatic_scale_for_a_repeating_fraction_is_twelve(): void
    {
        $result = Decimal::from(1)->dividedBy(3);

        self::assertSame('0.333333333333', $result->toString());
        self::assertSame(12, $result->getScale());
    }

    #[Test]
    #[DataProvider('divisionByOneProvider')]
    public function division_by_one_reuses_existing_instance(array $arguments): void
    {
        $decimal = Decimal::from('10.50');

        self::assertSame($decimal, $decimal->dividedBy(1, ...$arguments));
    }

    public static function divisionByOneProvider(): iterable
    {
        yield 'automatic scale' => [[]];
        yield 'equal scale' => [[1]];
        yield 'larger scale' => [[5]];
    }
}
