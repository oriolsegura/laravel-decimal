<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Unit\Casting;

use Illuminate\Contracts\Database\Eloquent\Castable;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Database\Eloquent\SerializesCastableAttributes;
use Illuminate\Database\Eloquent\Model;
use OriolSegura\Decimal\Decimal;
use OriolSegura\Decimal\Exceptions\WrongDecimalFormatException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TypeError;

final class DecimalCasterTest extends TestCase
{
    #[Test]
    public function castable_returns_a_caster_with_eloquent_contracts(): void
    {
        $caster = Decimal::castUsing([]);

        self::assertInstanceOf(Castable::class, Decimal::from(1));
        self::assertInstanceOf(CastsAttributes::class, $caster);
        self::assertInstanceOf(SerializesCastableAttributes::class, $caster);
    }

    #[Test]
    #[DataProvider('validCastInputProvider')]
    public function caster_accepts_valid_values(
        null|Decimal|int|string $value,
        null|string $expected,
    ): void {
        $caster = Decimal::castUsing([]);
        $model  = new class extends Model {};

        self::assertSame(
            $expected,
            $caster->set($model, 'amount', $value, []),
        );
    }

    /**
     * @return iterable<string, array{null|Decimal|int|string, null|string}>
     */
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

    #[Test]
    #[DataProvider('castNormalizationProvider')]
    public function caster_normalizes_valid_values(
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

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function castNormalizationProvider(): iterable
    {
        yield 'leading zeros' => ['000123', '123'];

        yield 'scientific notation' => ['+001.2300E+3', '1230'];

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

    #[Test]
    public function caster_reads_a_scientific_literal_as_a_decimal(): void
    {
        $caster = Decimal::castUsing([]);
        $model  = new class extends Model {};

        $decimal = $caster->get($model, 'amount', '-2.50e-3', []);

        self::assertNotNull($decimal);
        self::assertSame('-0.0025', $decimal->toString());
    }

    #[Test]
    public function caster_rejects_a_malformed_stored_exponent(): void
    {
        $caster = Decimal::castUsing([]);
        $model  = new class extends Model {};

        $this->expectException(WrongDecimalFormatException::class);

        $caster->get($model, 'amount', '2E-', []);
    }

    #[Test]
    #[DataProvider('invalidCastFormatProvider')]
    public function caster_rejects_invalid_decimal_formats(
        string $value,
    ): void {
        $caster = Decimal::castUsing([]);
        $model  = new class extends Model {};

        $this->expectException(WrongDecimalFormatException::class);

        $caster->set($model, 'amount', $value, []);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidCastFormatProvider(): iterable
    {
        yield 'empty string' => [''];
        yield 'whitespace' => ['   '];
        yield 'alphabetic string' => ['invalid'];
        yield 'alphanumeric string' => ['123abc'];
        yield 'multiple decimal points' => ['1.2.3'];
        yield 'malformed exponent' => ['1e+'];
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

    #[Test]
    #[DataProvider('unsupportedCastTypeProvider')]
    public function caster_rejects_unsupported_input_types(
        mixed $value,
    ): void {
        $caster = Decimal::castUsing([]);
        $model  = new class extends Model {};

        $this->expectException(TypeError::class);

        // @phpstan-ignore argument.type (Exercises invalid input at the Eloquent cast boundary)
        $caster->set($model, 'amount', $value, []);
    }

    /**
     * @return iterable<string, array{mixed}>
     */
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
