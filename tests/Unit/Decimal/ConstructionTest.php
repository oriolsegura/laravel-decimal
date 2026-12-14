<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Unit\Decimal;

use OriolSegura\Decimal\Decimal;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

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

    public static function constructionProvider(): iterable
    {
        yield 'integer' => [10, '10', 0];
        yield 'fractional string' => ['10.505', '10.505', 3];
        yield 'surrounding spaces' => ['  10.5  ', '10.5', 1];
    }

    #[Test]
    public function from_preserves_the_value_of_a_decimal(): void
    {
        self::assertSame('10.505', Decimal::from(Decimal::from('10.505'))->toString());
    }

    #[Test]
    #[DataProvider('parseProvider')]
    public function parse_accepts_a_value_or_null(null|string $value, string $expected): void
    {
        self::assertSame($expected, Decimal::parse($value)->toString());
    }

    public static function parseProvider(): iterable
    {
        yield 'null becomes zero' => [null, '0'];
        yield 'numeric string' => ['5', '5'];
    }

    #[Test]
    public function from_null_returns_zero_and_emits_a_deprecation(): void
    {
        $message = null;
        $handler = set_error_handler(static function (int $level, string $text) use (&$message, &$handler): bool {
            if ($level === E_USER_DEPRECATED && str_contains($text, 'Passing null to Decimal::from() is deprecated')) {
                $message = $text;

                return true;
            }

            return $handler === null ? false : $handler($level, $text);
        });

        try {
            $decimal = Decimal::from(null);
        } finally {
            restore_error_handler();
        }

        self::assertSame('0', $decimal->toString());
        self::assertNotNull($message);
    }
}
