<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Unit\Helpers;

use OriolSegura\Decimal\Decimal;
use OriolSegura\Decimal\Exceptions\WrongDecimalFormatException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function OriolSegura\sum;

final class SumTest extends TestCase
{
    /**
     * @param  array{0?: int}  $arguments
     */
    #[Test]
    #[DataProvider('initialValueProvider')]
    public function array_inputs_are_summed_from_the_given_initial_value(array $arguments, string $expected): void
    {
        $values = [Decimal::from('10.5'), Decimal::from('2.25'), Decimal::from('-1.75'), Decimal::zero()];

        self::assertSame($expected, sum($values, ...$arguments)->toString());
    }

    /**
     * @return iterable<string, array{array{0?: int}, string}>
     */
    public static function initialValueProvider(): iterable
    {
        yield 'implicit zero' => [[], '11'];
        yield 'explicit integer' => [[54], '65'];
    }

    /**
     * @param  array{0?: null|Decimal|int|string}  $arguments
     */
    #[Test]
    #[DataProvider('emptyArrayProvider')]
    public function empty_array_returns_the_normalized_initial_value(array $arguments, string $expected): void
    {
        self::assertSame($expected, sum([], ...$arguments)->toString());
    }

    /**
     * @return iterable<string, array{array{0?: null|Decimal|int|string}, string}>
     */
    public static function emptyArrayProvider(): iterable
    {
        yield 'omitted' => [[], '0'];
        yield 'explicit null' => [[null], '0'];
        yield 'positive integer' => [[10], '10'];
        yield 'negative string' => [['-5'], '-5'];
        yield 'fractional string' => [['10.50'], '10.5'];
        yield 'signed zero' => [['-0.00'], '0'];
        yield 'decimal' => [[Decimal::from('2.5')], '2.5'];
    }

    #[Test]
    public function sums_values_regardless_of_argument_names_or_key_types(): void
    {
        self::assertSame('30', sum(['other' => 10, 'others' => 20])->toString());

        $values = ['others' => '9223372036854775808.10', 0 => '0.020', 'other' => -2];

        self::assertSame('9223372036854775806.12', sum($values)->toString());
    }

    #[Test]
    public function invalid_item_raises_a_decimal_format_exception(): void
    {
        $this->expectException(WrongDecimalFormatException::class);

        sum(['first' => 1, 'second' => 'invalid']);
    }

    #[Test]
    public function invalid_initial_value_is_rejected_even_for_an_empty_array(): void
    {
        $this->expectException(WrongDecimalFormatException::class);

        sum([], 'invalid');
    }
}
