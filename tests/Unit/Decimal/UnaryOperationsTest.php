<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Unit\Decimal;

use OriolSegura\Decimal\Decimal;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class UnaryOperationsTest extends TestCase
{
    #[Test]
    #[DataProvider('absProvider')]
    public function absolute_value_removes_the_sign(string $value, string $expected): void
    {
        self::assertSame($expected, Decimal::from($value)->abs()->toString());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function absProvider(): iterable
    {
        yield 'negative' => ['-42.75', '42.75'];
        yield 'positive' => ['42.75', '42.75'];
        yield 'zero' => ['0', '0'];
        yield 'negative zero' => ['-0', '0'];
    }
}
