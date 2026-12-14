<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Unit\Decimal;

use OriolSegura\Decimal\Decimal;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ImmutabilityTest extends TestCase
{
    #[Test]
    public function addition_leaves_the_original_value_unchanged(): void
    {
        $original = Decimal::from('10');

        $new = $original->plus('5');

        self::assertSame('10', (string) $original);
        self::assertSame('15', (string) $new);
    }
}
