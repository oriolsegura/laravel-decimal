<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Integration\Eloquent;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase;
use OriolSegura\Decimal\Decimal;
use OriolSegura\Decimal\Tests\Fixtures\Models\Product;
use PHPUnit\Framework\Attributes\Test;

final class PersistenceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            // TEXT affinity preserves the canonical strings accepted by the caster.
            $table->text('price_decimal')->nullable();
        });
    }

    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite', [
            'driver'   => 'sqlite',
            'database' => ':memory:',
            'prefix'   => '',
        ]);
    }

    #[Test]
    public function fresh_model_hydrates_the_stored_decimal_string(): void
    {
        $product = Product::create(['price_decimal' => '19.99']);

        $fresh = $product->fresh();

        self::assertNotNull($fresh);
        self::assertSame('19.99', $fresh->getRawOriginal('price_decimal'));
        self::assertInstanceOf(Decimal::class, $fresh->price_decimal);
        self::assertSame('19.99', $fresh->price_decimal->toString());
        self::assertSame(2, $fresh->price_decimal->getScale());
    }

    #[Test]
    public function saving_a_decimal_instance_updates_the_stored_value(): void
    {
        $product = Product::create(['price_decimal' => '10.00']);

        $product->price_decimal = Decimal::from('25.50');
        $product->save();

        $fresh = $product->fresh();

        self::assertNotNull($fresh);
        self::assertSame('25.5', $fresh->getRawOriginal('price_decimal'));
        self::assertNotNull($fresh->price_decimal);
        self::assertSame('25.5', $fresh->price_decimal->toString());
    }

    #[Test]
    public function null_survives_persistence_and_hydration(): void
    {
        $product = Product::create(['price_decimal' => null]);

        $fresh = $product->fresh();

        self::assertNotNull($fresh);
        self::assertNull($fresh->getRawOriginal('price_decimal'));
        self::assertNull($fresh->price_decimal);
    }
}
