<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Unit\Decimal;

use OriolSegura\Decimal\Decimal;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class SerializationTest extends TestCase
{
    #[Test]
    public function scientific_literal_serializes_as_a_canonical_fixed_point_string(): void
    {
        $decimal = Decimal::from('-1.2300e-8');

        self::assertSame('-0.0000000123', (string) $decimal);

        self::assertSame('-0.0000000123', $decimal->jsonSerialize());
        self::assertSame('"-0.0000000123"', json_encode($decimal));
    }
}
