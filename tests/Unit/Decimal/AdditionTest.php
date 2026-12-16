<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Unit\Decimal;

use OriolSegura\Decimal\Decimal;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class AdditionTest extends TestCase
{
    #[Test]
    public function addition_of_tenths_is_exact(): void
    {
        $a = Decimal::from('0.1');
        $b = Decimal::from('0.2');

        // In IEEE 754, 0.1 + 0.2 results in 0.30000000000000004
        $result = $a->plus($b);

        self::assertSame('0.3', (string) $result);
        self::assertSame(1, $result->getScale());
    }

    #[Test]
    public function addition_accepts_variadic_mixed_operands(): void
    {
        $result = Decimal::from('10.5')->plus(2, '3.05', Decimal::from('1.2'));

        self::assertSame('16.75', $result->toString());
        self::assertSame(2, $result->getScale());
    }

    #[Test]
    public function addition_preserves_small_fraction_on_large_integer(): void
    {
        $integer = '1' . str_repeat('0', 40);

        self::assertSame($integer . '.0000000000000000000000000000000000000001', Decimal::from($integer)->plus('0.0000000000000000000000000000000000000001')->toString());
    }

    #[Test]
    public function addition_accepts_scientific_string_operands(): void
    {
        self::assertSame('0.3', Decimal::from('0.2')->plus('1e-1')->toString());
    }
}
