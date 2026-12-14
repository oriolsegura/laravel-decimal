<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Integration\Eloquent;

use OriolSegura\Decimal\Decimal;
use OriolSegura\Decimal\Tests\Fixtures\Models\Product;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class DirtyTrackingTest extends TestCase
{
    #[Test]
    public function equivalent_decimal_assignment_keeps_attribute_clean(): void
    {
        $product = new Product(['price_decimal' => '19.99']);
        $product->syncOriginal();

        $product->price_decimal = Decimal::from('019.9900');

        self::assertFalse($product->isDirty('price_decimal'));
    }

    #[Test]
    public function changed_decimal_assignment_marks_attribute_dirty(): void
    {
        $product = new Product(['price_decimal' => '19.99']);
        $product->syncOriginal();

        $product->price_decimal = Decimal::from('25.50');

        self::assertSame(['price_decimal' => '25.5'], $product->getDirty());
    }
}
