<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Unit\Decimal;

use OriolSegura\Decimal\Decimal;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class SignTest extends TestCase
{
    #[Test]
    #[DataProvider('signProvider')]
    public function sign_predicates_match_the_value(
        string $value,
        bool $zero,
        bool $positive,
        bool $negative,
        bool $nonNegative,
        bool $nonPositive,
    ): void {
        $decimal = Decimal::from($value);

        self::assertSame($zero, $decimal->isZero());
        self::assertSame($positive, $decimal->isPositive());
        self::assertSame($negative, $decimal->isNegative());
        self::assertSame($positive, $decimal->isStrictlyPositive());
        self::assertSame($negative, $decimal->isStrictlyNegative());
        self::assertSame($nonNegative, $decimal->isPositiveOrZero());
        self::assertSame($nonNegative, $decimal->isNonNegative());
        self::assertSame($nonPositive, $decimal->isNegativeOrZero());
        self::assertSame($nonPositive, $decimal->isNonPositive());
    }

    /**
     * @return iterable<string, array{string, bool, bool, bool, bool, bool}>
     */
    public static function signProvider(): iterable
    {
        yield 'tiny positive' => ['+0.00000000000000000000000000000000000000000000001', false, true, false, true, false];
        yield 'tiny negative' => ['-0.00000000000000000000000000000000000000000000001', false, false, true, false, true];
        yield 'zero' => ['0', true, false, false, true, true];
        yield 'negative zero normalizes to zero' => ['-0.000', true, false, false, true, true];
    }
}
