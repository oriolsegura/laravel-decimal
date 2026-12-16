<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Unit\Decimal;

use OriolSegura\Decimal\Decimal;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class SubtractionTest extends TestCase
{
    #[Test]
    public function subtraction_removes_small_fraction_from_large_value(): void
    {
        $integer  = '1' . str_repeat('0', 40);
        $fraction = '0000000000000000000000000000000000000001';

        self::assertSame($integer, Decimal::from($integer . '.' . $fraction)->minus('0.' . $fraction)->toString());
    }

    #[Test]
    public function subtraction_returns_the_difference(): void
    {
        self::assertSame('5', Decimal::from(10)->minus(5)->toString());
    }

    #[Test]
    public function subtraction_accepts_scientific_string_operands(): void
    {
        self::assertSame('800', Decimal::from(1000)->minus('2e2')->toString());
    }
}
