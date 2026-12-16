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
        yield 'unsigned exponent' => ['1e3', '1000', 0];
        yield 'two-digit exponent beginning with nine' => ['1e99', '1' . str_repeat('0', 99), 0];
        yield 'uppercase exponent' => ['1E3', '1000', 0];
        yield 'positive exponent' => ['1e+3', '1000', 0];
        yield 'negative exponent' => ['1e-3', '0.001', 3];
        yield 'shift beyond fraction' => ['1.25e3', '1250', 0];
        yield 'shift within fraction' => ['0.000123e4', '1.23', 2];
        yield 'shift within leading fractional zeros' => ['0.000123e2', '0.0123', 4];
        yield 'shift beyond integer' => ['1.25e-3', '0.00125', 5];
        yield 'negative coefficient' => ['-2.5e2', '-250', 0];
        yield 'positive coefficient' => ['+2.5e2', '250', 0];
        yield 'shift within integer' => ['12.50e-1', '1.25', 2];
        yield 'trailing integer zeros cross point' => ['12000e-4', '1.2', 1];
        yield 'fully redundant fraction' => ['12000e-3', '12', 0];
        yield 'redundant coefficient and exponent zeros' => ['001.200e+000000002', '120', 0];
        yield 'zero exponent' => ['123e0', '123', 0];
        yield 'signed zero exponent' => ['1e-0', '1', 0];
        yield 'negative zero with huge exponent' => ['-0.000e999999999999999999999', '0', 0];
        yield 'zero with exponent below native minimum' => ['000.00e-99999999999999999999999', '0', 0];
        yield 'negative exponent with many leading zeros' => ['+42E-000000000000000000000000001', '4.2', 1];
        yield 'explicit positive zero exponent' => ['-001.200E+0000', '-1.2', 1];
        yield 'small value' => ['1e-20', '0.00000000000000000001', 20];
        yield 'beyond double precision' => ['9007199254740993e1', '90071992547409930', 0];
        yield 'beyond native integer range' => ['9223372036854775808123e-2', '92233720368547758081.23', 2];
    }
}
