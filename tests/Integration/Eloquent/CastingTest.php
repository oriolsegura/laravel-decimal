<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Integration\Eloquent;

use OriolSegura\Decimal\Decimal;
use OriolSegura\Decimal\Exceptions\WrongDecimalFormatException;
use OriolSegura\Decimal\Tests\Fixtures\Models\Product;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CastingTest extends TestCase
{
    #[Test]
    public function assigned_value_is_stored_in_canonical_form(): void
    {
        $product = new Product(['price_decimal' => '019.9900']);

        self::assertSame('19.99', $product->getAttributes()['price_decimal']);
        self::assertInstanceOf(Decimal::class, $product->price_decimal);
        self::assertSame('19.99', $product->price_decimal->toString());
        self::assertSame(2, $product->price_decimal->getScale());
    }

    #[Test]
    public function nullable_attribute_accepts_null(): void
    {
        $product = new Product(['price_decimal' => null]);

        self::assertNull($product->getAttributes()['price_decimal']);
        self::assertNull($product->price_decimal);
    }

    #[Test]
    public function invalid_assignment_preserves_the_previous_value(): void
    {
        $product = new Product(['price_decimal' => '19.99']);

        $this->expectException(WrongDecimalFormatException::class);

        try {
            $product->price_decimal = 'invalid';
        } finally {
            self::assertSame('19.99', $product->getAttributes()['price_decimal']);
            self::assertInstanceOf(Decimal::class, $product->price_decimal);
            self::assertSame('19.99', $product->price_decimal->toString());
        }
    }

    #[Test]
    public function decimal_attributes_support_arithmetic(): void
    {
        $product = new Product(['price_decimal' => '10.00']);
        self::assertNotNull($product->price_decimal);
        $result = $product->price_decimal->add('5.50');

        self::assertSame('15.5', $result->toString());
        self::assertSame(1, $result->getScale());
    }
}
