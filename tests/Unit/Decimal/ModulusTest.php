<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Unit\Decimal;

use OriolSegura\Decimal\Decimal;
use OriolSegura\Decimal\Exceptions\DivisionByZeroException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ModulusTest extends TestCase
{
    #[Test]
    #[DataProvider('modulusProvider')]
    public function modulus_returns_expected_remainder(int|string $value, string $divisor, string $expected): void
    {
        self::assertSame($expected, Decimal::from($value)->mod($divisor)->toString());
    }

    /**
     * @return iterable<string, array{int|string, string, string}>
     */
    public static function modulusProvider(): iterable
    {
        yield 'scientific divisor' => [1050, '1e2', '50'];
        yield 'integer operands' => ['10', '3', '1'];
        yield 'fractional dividend' => ['10.5', '3', '1.5'];
        yield 'fractional operands' => ['5.5', '2.5', '0.5'];
        yield 'positive operands' => ['10.5', '3.2', '0.9'];
        yield 'negative dividend' => ['-10.5', '3.2', '-0.9'];
        yield 'negative divisor' => ['10.5', '-3.2', '0.9'];
        yield 'negative operands' => ['-10.5', '-3.2', '-0.9'];
        yield 'divisor scale exceeds dividend scale' => ['100', '0.000003', '0.000001'];
    }

    #[Test]
    public function throws_exception_on_modulo_by_zero(): void
    {
        $this->expectException(DivisionByZeroException::class);
        Decimal::from(10)->mod(0);
    }
}
