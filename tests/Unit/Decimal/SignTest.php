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
    public function sign_predicates_match_the_value(string $value, bool $positive, bool $negative, bool $strictlyPositive, bool $strictlyNegative, bool $zero): void
    {
        $decimal = Decimal::from($value);

        self::assertSame($positive, $decimal->isPositive());
        self::assertSame($negative, $decimal->isNegative());
        self::assertSame($strictlyPositive, $decimal->isStrictlyPositive());
        self::assertSame($strictlyNegative, $decimal->isStrictlyNegative());
        self::assertSame($zero, $decimal->isZero());
    }

    public static function signProvider(): iterable
    {
        yield 'tiny positive' => ['+0.00000000000000000000000000000000000000000000001', true, false, true, false, false];
        yield 'tiny negative' => ['-0.00000000000000000000000000000000000000000000001', false, true, false, true, false];
        yield 'zero' => ['0', true, true, false, false, true];
    }
}
