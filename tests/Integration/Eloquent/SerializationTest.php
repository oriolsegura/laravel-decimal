<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Integration\Eloquent;

use OriolSegura\Decimal\Tests\Fixtures\Models\Product;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class SerializationTest extends TestCase
{
    #[Test]
    #[DataProvider('serializedValueProvider')]
    public function array_serialization_preserves_decimal_strings_and_null(null|string $value, null|string $expected): void
    {
        $product = new Product(['price_decimal' => $value]);

        self::assertSame(['price_decimal' => $expected], $product->toArray());
    }

    #[Test]
    #[DataProvider('serializedValueProvider')]
    public function json_serialization_preserves_decimal_strings_and_null(null|string $value, null|string $expected): void
    {
        $product = new Product(['price_decimal' => $value]);

        self::assertSame(['price_decimal' => $expected], json_decode($product->toJson(), true, flags: JSON_THROW_ON_ERROR));
    }

    /**
     * @return iterable<string, array{null|string, null|string}>
     */
    public static function serializedValueProvider(): iterable
    {
        yield 'decimal string' => ['99.99', '99.99'];
        yield 'scientific string' => ['-1.234e2', '-123.4'];
        yield 'null' => [null, null];
    }
}
