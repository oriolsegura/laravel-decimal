<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Unit\Decimal;

use OriolSegura\Decimal\Decimal;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TypeError;

final class ConstructionTest extends TestCase
{
    #[Test]
    #[DataProvider('constructionProvider')]
    public function from_constructs_decimal_with_expected_scale(int|string $value, string $expected, int $scale): void
    {
        $decimal = Decimal::from($value);

        self::assertSame($expected, $decimal->toString());
        self::assertSame($scale, $decimal->getScale());
    }

    /**
     * @return iterable<string, array{int|string, string, int}>
     */
    public static function constructionProvider(): iterable
    {
        yield 'integer' => [10, '10', 0];
        yield 'integer zero' => [0, '0', 0];
        yield 'fractional string' => ['10.505', '10.505', 3];
        yield 'trailing fractional zero' => ['12.50', '12.5', 1];
        yield 'surrounding spaces' => ['  10.5  ', '10.5', 1];
    }

    #[Test]
    public function from_preserves_the_value_of_a_decimal(): void
    {
        self::assertSame('10.505', Decimal::from(Decimal::from('10.505'))->toString());
    }

    #[Test]
    #[DataProvider('parseProvider')]
    public function parse_accepts_a_value_or_null(null|string $value, string $expected, int $scale): void
    {
        $decimal = Decimal::parse($value);

        self::assertSame($expected, $decimal->toString());
        self::assertSame($scale, $decimal->getScale());
    }

    /**
     * @return iterable<string, array{null|string, string, int}>
     */
    public static function parseProvider(): iterable
    {
        yield 'null becomes zero' => [null, '0', 0];
        yield 'numeric string' => ['5', '5', 0];
    }

    #[Test]
    public function from_rejects_null(): void
    {
        $this->expectException(TypeError::class);

        // @phpstan-ignore argument.type (Tests the native TypeError for an invalid caller)
        Decimal::from(null);
    }
}
