<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Unit\Decimal;

use OriolSegura\Decimal\Decimal;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class NormalizationTest extends TestCase
{
    #[Test]
    #[DataProvider('normalizationProvider')]
    public function representation_and_scale_are_canonical(string $value, string $expected, int $scale): void
    {
        $decimal = Decimal::from($value);

        self::assertSame($expected, $decimal->toString());
        self::assertSame($scale, $decimal->getScale());
    }

    /**
     * @return iterable<string, array{string, string, int}>
     */
    public static function normalizationProvider(): iterable
    {
        yield 'leading zeros' => ['000123', '123', 0];
        yield 'signed value with redundant zeros' => ['-000123.4500', '-123.45', 2];
        yield 'negative zero' => ['-0.000', '0', 0];
        yield 'integer with fractional zeros' => ['001.00', '1', 0];
    }
}
