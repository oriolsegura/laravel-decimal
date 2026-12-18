<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Integration\Eloquent;

use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use OriolSegura\Decimal\Decimal;
use OriolSegura\Decimal\Tests\Fixtures\Models\Product;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TypeError;

final class PersistenceTest extends DatabaseTestCase
{
    private function createProductsTable(bool $numeric = false): void
    {
        Schema::create('products', static function (Blueprint $table) use ($numeric): void {
            $table->id();

            if ($numeric) {
                $table->decimal('price_decimal', total: 50, places: 24)->nullable();
            } else {
                $table->text('price_decimal')->nullable();
            }
        });

        $this->beforeApplicationDestroyed(static fn () => Schema::drop('products'));
    }

    #[Test]
    #[DataProvider('textValues')]
    public function text_columns_preserve_the_exact_decimal(string $input, string $expected, int $scale): void
    {
        $this->createProductsTable();
        $product = Product::create(['price_decimal' => $input]);

        $fresh = $product->fresh();

        self::assertNotNull($fresh);
        self::assertSame($expected, $fresh->getRawOriginal('price_decimal'));
        self::assertInstanceOf(Decimal::class, $fresh->price_decimal);
        self::assertSame($expected, $fresh->price_decimal->toString());
        self::assertSame($scale, $fresh->price_decimal->getScale());
        self::assertSame($expected, $fresh->toArray()['price_decimal']);
        self::assertSame($fresh->toArray(), json_decode($fresh->toJson(), associative: true, flags: JSON_THROW_ON_ERROR));
    }

    /** @return iterable<string, array{string, string, int}> */
    public static function textValues(): iterable
    {
        yield 'zero' => ['0', '0', 0];
        yield 'negative zero' => ['-000.000', '0', 0];
        yield 'positive fraction' => ['0.00125', '0.00125', 5];
        yield 'negative integer' => ['-42', '-42', 0];
        yield 'noncanonical input' => ['+00019.9900', '19.99', 2];
        yield '70-digit integer' => [
            '1234567890' . str_repeat('0', 60), '1234567890' . str_repeat('0', 60), 0,
        ];
        yield 'negative scientific value with high scale' => [
            '-1.2500e-40', '-0.' . str_repeat('0', 39) . '125', 42,
        ];
    }

    #[Test]
    public function saving_a_decimal_instance_updates_the_stored_value(): void
    {
        $this->createProductsTable();
        $product = Product::create(['price_decimal' => '10.00'])->fresh();
        self::assertNotNull($product);

        $product->price_decimal = '1e1';
        self::assertFalse($product->isDirty('price_decimal'));
        $product->price_decimal = Decimal::from('25.50');
        self::assertTrue($product->isDirty('price_decimal'));
        $product->save();
        self::assertFalse($product->isDirty('price_decimal'));

        $fresh = $product->fresh();

        self::assertNotNull($fresh);
        self::assertSame('25.5', $fresh->getRawOriginal('price_decimal'));
        self::assertNotNull($fresh->price_decimal);
        self::assertSame('25.5', $fresh->price_decimal->toString());
    }

    #[Test]
    public function null_survives_persistence_and_hydration(): void
    {
        $this->createProductsTable();
        $product = Product::create(['price_decimal' => null]);

        $fresh = $product->fresh();

        self::assertNotNull($fresh);
        self::assertNull($fresh->getRawOriginal('price_decimal'));
        self::assertNull($fresh->price_decimal);
        self::assertNull($fresh->toArray()['price_decimal']);
    }

    #[Test]
    #[DataProvider('nativeDecimalValues')]
    public function server_decimal_columns_return_strings_at_the_declared_scale(string $input, string $stored, string $expected): void
    {
        $this->requireServerDecimal();
        $this->createProductsTable(numeric: true);

        $fresh = Product::create(['price_decimal' => $input])->fresh();

        self::assertNotNull($fresh);
        self::assertSame($stored, $fresh->getRawOriginal('price_decimal'));
        self::assertNotNull($fresh->price_decimal);
        self::assertSame($expected, $fresh->price_decimal->toString());
        self::assertSame(strlen(explode('.', $expected, 2)[1] ?? ''), $fresh->price_decimal->getScale());
        self::assertSame($expected, $fresh->toArray()['price_decimal']);
        self::assertSame($fresh->toArray(), json_decode($fresh->toJson(), associative: true, flags: JSON_THROW_ON_ERROR));
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function nativeDecimalValues(): iterable
    {
        $large = '-12345678901234567890123456.123456789012345678901234';
        yield 'all 50 digits are preserved' => [$large, $large, $large];
        yield 'padded zero hydrates as canonical zero' => ['-000.000', '0.' . str_repeat('0', 24), '0'];
        yield 'server pads fractional zeros' => ['1.23e-6', '0.00000123' . str_repeat('0', 16), '0.00000123'];
        yield 'server rounds a negative fractional midpoint away from zero' => [
            '-1.2345678901234567890123455', '-1.234567890123456789012346', '-1.234567890123456789012346',
        ];
        yield 'server rounds a positive fractional midpoint away from zero' => [
            '1.2345678901234567890123455', '1.234567890123456789012346', '1.234567890123456789012346',
        ];
    }

    #[Test]
    public function server_decimal_columns_reject_values_that_exceed_the_integer_capacity(): void
    {
        $this->requireServerDecimal();
        $this->createProductsTable(numeric: true);

        $this->expectException(QueryException::class);
        $this->expectExceptionCode('22003');

        Product::create(['price_decimal' => str_repeat('9', 27)]);
    }

    #[Test]
    public function sqlite_numeric_affinity_hydrates_a_whole_number_as_an_integer(): void
    {
        if (! $this->usesSqlite()) {
            self::markTestSkipped('SQLite NUMERIC affinity only.');
        }

        $this->createProductsTable(numeric: true);
        $fresh = Product::create(['price_decimal' => '1.25e2'])->fresh();

        self::assertNotNull($fresh);
        self::assertSame(125, $fresh->getRawOriginal('price_decimal'));
        self::assertNotNull($fresh->price_decimal);
        self::assertSame('125', $fresh->price_decimal->toString());
    }

    #[Test]
    public function sqlite_float_is_rejected_when_reading_the_attribute(): void
    {
        $fresh = $this->freshProductWithSqliteFloat();

        $this->expectException(TypeError::class);

        $fresh->getAttribute('price_decimal');
    }

    #[Test]
    public function sqlite_float_is_rejected_when_serializing_the_model(): void
    {
        $fresh = $this->freshProductWithSqliteFloat();

        $this->expectException(TypeError::class);

        $fresh->toArray();
    }

    private function freshProductWithSqliteFloat(): Product
    {
        if (! $this->usesSqlite()) {
            self::markTestSkipped('SQLite NUMERIC affinity only.');
        }

        $this->createProductsTable(numeric: true);
        $product = Product::create(['price_decimal' => '0.10000000000000000001']);
        self::assertSame('0.10000000000000000001', $product->getRawOriginal('price_decimal'));

        $fresh = $product->fresh();
        self::assertNotNull($fresh);
        self::assertSame(0.1, $fresh->getRawOriginal('price_decimal'));

        return $fresh;
    }

    private function requireServerDecimal(): void
    {
        if ($this->usesSqlite()) {
            self::markTestSkipped('Requires a server with exact DECIMAL or NUMERIC storage.');
        }
    }
}
