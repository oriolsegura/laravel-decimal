<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Feature;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase;
use OriolSegura\Decimal\Decimal;
use OriolSegura\Decimal\Exceptions\WrongDecimalFormatException;
use PHPUnit\Framework\Attributes\DataProvider;
use TypeError;

class DecimalCastTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->decimal('price_decimal', total: 20, places: 4)->nullable();
            $table->double('price_double')->nullable();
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

    public function test_it_casts_stored_value_to_decimal_object(): void
    {
        $product = Product::create([
            'price_decimal' => '19.99',
        ]);

        // Assert that the price is cast to a Decimal instance
        $this->assertInstanceOf(Decimal::class, $product->price_decimal);

        // Assert that the value is correct
        $this->assertSame('19.99', (string) $product->price_decimal);

        // Assert that the scale is correct
        $this->assertSame(2, $product->price_decimal->getScale());
    }

    public function test_it_can_perform_operations_directly_on_eloquent_attributes(): void
    {
        $product = Product::create([
            'price_decimal' => '10.00',
        ]);

        // Perform an addition operation directly on the price attribute
        $newPrice = $product->price_decimal->add('5.50');

        // Assert that the result is a Decimal instance
        $this->assertInstanceOf(Decimal::class, $newPrice);

        // Assert that the value is correct
        $this->assertSame('15.5', (string) $newPrice);

        // Assert that the scale is correct
        $this->assertSame(1, $newPrice->getScale());
    }

    public function test_it_saves_decimal_object_back_to_database(): void
    {
        $product = Product::create([
            'price_decimal' => '10.00',
        ]);

        $product->price_decimal = Decimal::from('25.50');
        $product->save();

        $this->assertDatabaseHas('products', [
            'id'            => $product->id,
            'price_decimal' => '25.5000',
        ]);
    }

    public function test_it_handles_null_values(): void
    {
        $product = Product::create([
            'price_decimal' => null,
        ]);

        $this->assertNull($product->price_decimal);
    }

    public function test_it_serializes_to_json_correctly(): void
    {
        $product = Product::create([
            'price_decimal' => '99.99',
        ]);

        $json = $product->toJson();
        $this->assertStringContainsString('"price_decimal":"99.99"', $json);

        $array = $product->toArray();
        $this->assertSame('99.99', $array['price_decimal']);
    }

    public function test_it_proves_superiority_over_native_doubles(): void
    {
        $product = Product::create([
            'price_decimal' => '0.1',
            'price_double'  => 0.1,
        ]);

        // IEEE 754 cannot represent 0.1 exactly, so adding 0.2 does not give 0.3, but 0.30000000000000004
        $doubleResult = $product->price_double + 0.2;
        $this->assertNotEquals(0.3, $doubleResult);
        $this->assertEquals(0.30000000000000004, $doubleResult);

        $decimalResult = $product->price_decimal->add('0.2');
        $this->assertEquals('0.3', (string) $decimalResult);
        $this->assertSame(1, $decimalResult->getScale());
    }

    #[DataProvider('validCastInputProvider')]
    public function test_caster_accepts_valid_values(
        Decimal|int|string|null $value,
        null|string $expected,
    ): void {
        $caster = Decimal::castUsing([]);
        $model  = new class extends Model {};

        self::assertSame(
            $expected,
            $caster->set($model, 'amount', $value, []),
        );
    }

    #[DataProvider('castNormalizationProvider')]
    public function test_caster_normalizes_valid_values(
        string $value,
        string $expected,
    ): void {
        $caster = Decimal::castUsing([]);
        $model  = new class extends Model {};

        self::assertSame(
            $expected,
            $caster->set($model, 'amount', $value, []),
        );
    }

    #[DataProvider('invalidCastFormatProvider')]
    public function test_caster_rejects_invalid_decimal_formats(
        string $value,
    ): void {
        $caster = Decimal::castUsing([]);
        $model  = new class extends Model {};

        $this->expectException(WrongDecimalFormatException::class);

        $caster->set($model, 'amount', $value, []);
    }

    #[DataProvider('unsupportedCastTypeProvider')]
    public function test_caster_rejects_unsupported_input_types(
        mixed $value,
    ): void {
        $caster = Decimal::castUsing([]);
        $model  = new class extends Model {};

        $this->expectException(TypeError::class);

        $caster->set($model, 'amount', $value, []);
    }

    public static function validCastInputProvider(): iterable
    {
        yield 'null' => [null, null];

        yield 'integer zero' => [0, '0'];
        yield 'positive integer' => [123, '123'];
        yield 'negative integer' => [-123, '-123'];

        yield 'string zero' => ['0', '0'];
        yield 'positive integer string' => ['123', '123'];
        yield 'negative integer string' => ['-123', '-123'];

        yield 'positive decimal' => ['123.45', '123.45'];
        yield 'negative decimal' => ['-123.45', '-123.45'];

        yield 'decimal instance' => [
            Decimal::from('123.45'),
            '123.45',
        ];

        yield 'zero instance' => [
            Decimal::zero(),
            '0',
        ];

        yield 'high precision decimal' => [
            '123.45678901234567890123456789',
            '123.45678901234567890123456789',
        ];

        yield 'large integer' => [
            '123456789012345678901234567890',
            '123456789012345678901234567890',
        ];

        yield 'small decimal' => [
            '0.00000000000000000001',
            '0.00000000000000000001',
        ];
    }

    public static function castNormalizationProvider(): iterable
    {
        yield 'leading zeros' => ['000123', '123'];

        yield 'trailing zeros' => ['123.4500', '123.45'];

        yield 'leading and trailing zeros' => [
            '000123.4500',
            '123.45',
        ];

        yield 'positive sign' => ['+123.45', '123.45'];

        yield 'negative decimal' => [
            '-000123.4500',
            '-123.45',
        ];

        yield 'negative zero' => ['-0', '0'];

        yield 'negative decimal zero' => ['-000.000', '0'];

        yield 'surrounding whitespace' => [
            '  123.45  ',
            '123.45',
        ];

        yield 'fractional leading zeros' => [
            '000.0001000',
            '0.0001',
        ];
    }

    public static function invalidCastFormatProvider(): iterable
    {
        yield 'empty string' => [''];
        yield 'whitespace' => ['   '];
        yield 'alphabetic string' => ['invalid'];
        yield 'alphanumeric string' => ['123abc'];
        yield 'multiple decimal points' => ['1.2.3'];
        yield 'scientific notation' => ['1e5'];
        yield 'decimal comma' => ['123,45'];
        yield 'thousands separator' => ['1,234.56'];
        yield 'internal whitespace' => ['12 34'];
        yield 'positive sign only' => ['+'];
        yield 'negative sign only' => ['-'];
        yield 'decimal point only' => ['.'];
        yield 'multiple positive signs' => ['++123'];
        yield 'multiple negative signs' => ['--123'];
        yield 'conflicting signs' => ['+-123'];
        yield 'reversed conflicting signs' => ['-+123'];
        yield 'NaN string' => ['NaN'];
        yield 'infinity string' => ['INF'];
    }

    public static function unsupportedCastTypeProvider(): iterable
    {
        yield 'positive float' => [123.45];
        yield 'negative float' => [-123.45];
        yield 'integer-valued float' => [123.0];
        yield 'zero float' => [0.0];
        yield 'small float' => [0.000001];

        yield 'positive infinity' => [INF];
        yield 'negative infinity' => [-INF];
        yield 'NaN' => [NAN];

        yield 'boolean true' => [true];
        yield 'boolean false' => [false];

        yield 'empty array' => [[]];
        yield 'non-empty array' => [[123]];

        yield 'generic object' => [new \stdClass];

        yield 'stringable object' => [
            new class implements \Stringable
            {
                public function __toString(): string
                {
                    return '123.45';
                }
            },
        ];
    }
}

class Product extends Model
{
    protected $guarded = [];

    public $timestamps = false;

    protected $fillable = [
        'price_double',
        'price_decimal',
    ];

    protected $casts = [
        'price_decimal' => Decimal::class,
        'price_double'  => 'double',
    ];
}
