<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Unit\Decimal;

use OriolSegura\Decimal\Decimal;
use OriolSegura\Decimal\Exceptions\ScaleCannotBeNegativeException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class RoundingTest extends TestCase
{
    /**
     * @param  array{0?: int}  $arguments
     */
    #[Test]
    #[DataProvider('truncateProvider')]
    public function truncation_rounds_toward_zero(string $value, array $arguments, string $expected): void
    {
        self::assertSame($expected, Decimal::from($value)->truncate(...$arguments)->toString());
    }

    /**
     * @return iterable<string, array{string, array{0?: int}, string}>
     */
    public static function truncateProvider(): iterable
    {
        yield 'positive fraction' => ['12.349', [2], '12.34'];
        yield 'positive to integer' => ['12.99', [0], '12'];
        yield 'negative fraction' => ['-12.349', [2], '-12.34'];
        yield 'negative to integer' => ['-12.99', [0], '-12'];
        yield 'fraction below one' => ['0.99', [0], '0'];
        yield 'zero' => ['0', [2], '0'];
        yield 'default scale' => ['10.55', [], '10'];
    }

    /**
     * @param  array{0?: int}  $arguments
     */
    #[Test]
    #[DataProvider('roundProvider')]
    public function round_rounds_half_up(string $value, array $arguments, string $expected): void
    {
        self::assertSame($expected, Decimal::from($value)->round(...$arguments)->toString());
    }

    /**
     * @return iterable<string, array{string, array{0?: int}, string}>
     */
    public static function roundProvider(): iterable
    {
        yield 'positive fraction' => ['12.349', [2], '12.35'];
        yield 'positive to integer' => ['12.99', [0], '13'];
        yield 'negative fraction' => ['-12.349', [2], '-12.35'];
        yield 'negative to integer' => ['-12.99', [0], '-13'];
        yield 'fraction below one' => ['0.99', [0], '1'];
        yield 'zero' => ['0', [2], '0'];
        yield 'default scale' => ['10.55', [], '11'];
    }

    /**
     * @param  array{0?: int}  $arguments
     */
    #[Test]
    #[DataProvider('ceilProvider')]
    public function ceil_rounds_toward_positive_infinity(string $value, array $arguments, string $expected): void
    {
        self::assertSame($expected, Decimal::from($value)->ceil(...$arguments)->toString());
    }

    /**
     * @return iterable<string, array{string, array{0?: int}, string}>
     */
    public static function ceilProvider(): iterable
    {
        yield 'positive to integer' => ['12.01', [0], '13'];
        yield 'positive fraction' => ['12.341', [2], '12.35'];
        yield 'exact positive value' => ['12.340', [2], '12.34'];
        yield 'negative to integer' => ['-12.99', [0], '-12'];
        yield 'negative fraction' => ['-12.349', [2], '-12.34'];
        yield 'exact negative value' => ['-12.340', [2], '-12.34'];
        yield 'zero to integer' => ['0', [0], '0'];
        yield 'zero to fractional scale' => ['0', [2], '0'];
        yield 'default scale' => ['10.55', [], '11'];
        yield 'fraction beyond float precision' => ['10.000000000000000000000000000000000000001', [0], '11'];
        yield 'one fractional digit' => ['10.55', [1], '10.6'];
        yield 'integer increment beyond double precision' => ['9007199254740992.1', [0], '9007199254740993'];
        yield 'integer carry beyond native integer range' => ['99999999999999999999.1', [0], '100000000000000000000'];
        yield 'fractional increment beyond double precision' => ['1.00000000000000000001', [19], '1.0000000000000000001'];
        yield 'fractional carry into integer' => ['0.99999999999999999999', [19], '1'];
    }

    /**
     * @param  array{0?: int}  $arguments
     */
    #[Test]
    #[DataProvider('floorProvider')]
    public function floor_rounds_toward_negative_infinity(string $value, array $arguments, string $expected): void
    {
        self::assertSame($expected, Decimal::from($value)->floor(...$arguments)->toString());
    }

    /**
     * @return iterable<string, array{string, array{0?: int}, string}>
     */
    public static function floorProvider(): iterable
    {
        yield 'positive fraction at default scale' => ['2.7', [], '2'];
        yield 'negative fraction at default scale' => ['-2.7', [], '-3'];
        yield 'negative fraction near zero' => ['-0.1', [], '-1'];
        yield 'negative integer' => ['-2', [], '-2'];
        yield 'positive fraction with explicit zero scale' => ['5.7', ['scale' => 0], '5'];
        yield 'positive fraction at scale two' => ['12.349', ['scale' => 2], '12.34'];
        yield 'negative fraction at scale two' => ['-12.341', ['scale' => 2], '-12.35'];
        yield 'negative fraction smaller than the scale increment' => ['-0.001', ['scale' => 2], '-0.01'];
        yield 'exact value at the requested scale' => ['-12.34', ['scale' => 2], '-12.34'];
        yield 'requested scale exceeds input scale' => ['12.3', ['scale' => 4], '12.3'];
        yield 'integer decrement beyond double precision' => ['-9007199254740992.1', [0], '-9007199254740993'];
        yield 'integer carry beyond native integer range' => ['-99999999999999999999.1', [0], '-100000000000000000000'];
        yield 'fractional decrement beyond double precision' => ['-1.00000000000000000001', [19], '-1.0000000000000000001'];
        yield 'fractional carry into integer' => ['-0.99999999999999999999', [19], '-1'];
    }

    #[Test]
    #[DataProvider('unchangedRoundingProvider')]
    public function rounding_reuses_instance_at_equal_or_greater_scale(string $method, int $scale): void
    {
        $decimal = Decimal::from('10.55');

        self::assertSame($decimal, $decimal->$method($scale));
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function unchangedRoundingProvider(): iterable
    {
        yield 'round at equal scale' => ['round', 2];
        yield 'round at greater scale' => ['round', 5];
        yield 'ceil at equal scale' => ['ceil', 2];
        yield 'ceil at greater scale' => ['ceil', 5];
    }

    #[Test]
    #[DataProvider('negativeRoundingScaleProvider')]
    public function rounding_rejects_negative_scale(string $method): void
    {
        $this->expectException(ScaleCannotBeNegativeException::class);

        Decimal::from('10.5')->$method(-1);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function negativeRoundingScaleProvider(): iterable
    {
        yield 'truncate' => ['truncate'];
        yield 'round' => ['round'];
        yield 'ceil' => ['ceil'];
        yield 'floor' => ['floor'];
    }
}
