<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Unit\Decimal;

use OriolSegura\Decimal\Decimal;
use OriolSegura\Decimal\Exceptions\DecimalRepresentationOverflowException;
use OriolSegura\Decimal\Exceptions\WrongDecimalFormatException;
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
        yield 'scientific literal' => ['-3.10E-2', '-0.031', 3];
        yield 'numeric string' => ['5', '5', 0];
    }

    #[Test]
    #[DataProvider('largeExponentProvider')]
    public function scientific_and_fixed_point_literals_are_equivalent(int $magnitude): void
    {
        $largeFixed = '1' . str_repeat('0', $magnitude);
        $large      = Decimal::from('1e+' . $magnitude);
        self::assertSame($largeFixed, $large->toString());
        self::assertTrue($large->equals($largeFixed));
        self::assertSame(0, $large->getScale());

        $smallFixed = '0.' . str_repeat('0', $magnitude - 1) . '1';
        $small      = Decimal::from('1e-' . $magnitude);
        self::assertSame($smallFixed, $small->toString());
        self::assertTrue($small->equals($smallFixed));
        self::assertSame($magnitude, $small->getScale());
    }

    /** @return iterable<string, array{int}> */
    public static function largeExponentProvider(): iterable
    {
        yield 'previous limit' => [100000];
        yield 'beyond previous limit' => [100001];
    }

    #[Test]
    #[DataProvider('representationOverflowProvider')]
    public function rejects_unrepresentable_fixed_point_values(string $literal): void
    {
        $this->expectException(DecimalRepresentationOverflowException::class);

        Decimal::from($literal);
    }

    /** @return iterable<string, array{string}> */
    public static function representationOverflowProvider(): iterable
    {
        yield 'positive exponent outside native range' => ['1e9223372036854775808'];
        yield 'negative exponent outside native range' => ['1e-9223372036854775809'];
        yield 'decimal point exceeds native maximum' => ['1e' . PHP_INT_MAX];
        yield 'decimal point below native minimum' => ['0.01e' . PHP_INT_MIN];
        yield 'scale exceeds native maximum' => ['1e' . PHP_INT_MIN];
        yield 'fractional prefix exceeds maximum length' => ['1e-' . PHP_INT_MAX];
        yield 'negative fractional prefix exceeds maximum length by one' => ['-1e-' . (PHP_INT_MAX - 2)];
        yield 'negative sign exceeds maximum length' => ['-1e' . (PHP_INT_MAX - 1)];
    }

    #[Test]
    #[DataProvider('invalidScientificProvider')]
    public function rejects_invalid_scientific_literals(string $value): void
    {
        $this->expectException(WrongDecimalFormatException::class);

        Decimal::from($value);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidScientificProvider(): iterable
    {
        yield 'missing exponent' => ['1e'];
        yield 'missing coefficient' => ['e3'];
        yield 'positive exponent sign without digits' => ['1e+'];
        yield 'negative exponent sign without digits' => ['1e-'];
        yield 'fractional exponent' => ['1e2.5'];
        yield 'repeated exponent minus sign' => ['1e--3'];
        yield 'mixed exponent signs' => ['1e+-3'];
        yield 'multiple exponent markers' => ['1e3e2'];
        yield 'multiple decimal points in coefficient' => ['1.2.3e4'];
        yield 'space before exponent marker' => ['1 e3'];
        yield 'space after exponent marker' => ['1e 3'];
        yield 'missing coefficient integer digits' => ['.5e3'];
        yield 'missing coefficient fractional digits' => ['5.e3'];
        yield 'NaN literal' => ['NaN'];
        yield 'infinity literal' => ['Infinity'];
        yield 'zero coefficient with incomplete exponent' => ['0e+'];
    }

    #[Test]
    public function from_rejects_null(): void
    {
        $this->expectException(TypeError::class);

        // @phpstan-ignore argument.type (Tests the native TypeError for an invalid caller)
        Decimal::from(null);
    }
}
