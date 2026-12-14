<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Unit\Decimal;

use OriolSegura\Decimal\Decimal;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class SerializationTest extends TestCase
{
    #[Test]
    public function serializes_to_a_json_string(): void
    {
        $decimal = Decimal::from('123.45');

        self::assertSame('123.45', $decimal->jsonSerialize());
        self::assertSame('"123.45"', json_encode($decimal));
    }
}
