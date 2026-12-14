<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Unit\Decimal;

use OriolSegura\Decimal\Decimal;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ExtremumTest extends TestCase
{
    #[Test]
    public function maximum_accepts_mixed_operands(): void
    {
        self::assertSame('50', Decimal::max(Decimal::from(10), Decimal::from(50), Decimal::from(5), 20)->toString());
    }

    #[Test]
    public function minimum_accepts_mixed_operands(): void
    {
        self::assertSame('2.5', Decimal::min(Decimal::from(10), Decimal::from(50), Decimal::from(5), '2.5')->toString());
    }
}
