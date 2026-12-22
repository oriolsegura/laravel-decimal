<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Unit\Decimal;

use OriolSegura\Decimal\Decimal;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ComparisonTest extends TestCase
{
    #[Test]
    public function equality_ignores_trailing_fractional_zeros(): void
    {
        $decimal = Decimal::from('1.5');

        self::assertTrue($decimal->eq(Decimal::from('1.5000')));
        self::assertTrue($decimal->eq('1.500000000000000000000000000'));
    }

    #[Test]
    public function inequality_distinguishes_different_values(): void
    {
        $decimal = Decimal::from(10);

        self::assertTrue($decimal->doesNotEqual(5));
        self::assertFalse($decimal->doesNotEqual('10.00'));
    }

    #[Test]
    public function ordering_predicates_respect_strict_and_inclusive_bounds(): void
    {
        $ten  = Decimal::from(10);
        $five = Decimal::from(5);

        self::assertTrue($ten->gt($five));
        self::assertTrue($ten->gte($five));
        self::assertTrue($ten->gte(10));
        self::assertFalse($ten->gt(10));

        self::assertTrue($five->lt($ten));
        self::assertTrue($five->lessThanOrEqual($ten));
        self::assertTrue($five->lessThanOrEqual('5.00'));
        self::assertFalse($ten->lessThanOrEqual($five));
        self::assertFalse($five->lt(5));
    }

    #[Test]
    #[DataProvider('orderingProvider')]
    public function comparison_returns_the_numeric_order(string $left, string $right, int $expected): void
    {
        self::assertSame($expected, Decimal::from($left)->cmp($right));
    }

    /**
     * @return iterable<string, array{string, string, int}>
     */
    public static function orderingProvider(): iterable
    {
        yield 'equal despite fractional padding' => ['1.5', '1.500000000000000000000000000', 0];
        yield 'numeric order differs from lexical order' => ['10', '2', 1];
        yield 'values differ beyond float precision' => [
            '1.000000000000000000000000000000000000001',
            '1.000000000000000000000000000000000000002',
            -1,
        ];
    }

    #[Test]
    public function comparison_accepts_scientific_string_operands(): void
    {
        self::assertTrue(Decimal::from('0.001')->equals('1e-3'));
        self::assertTrue(Decimal::from(100)->lessThan('1e3'));
    }
}
