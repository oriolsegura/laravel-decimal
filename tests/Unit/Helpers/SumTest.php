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
     * @param  array{0?: null|Decimal|int|string}  $arguments
     */
    #[Test]
    #[DataProvider('initialValueProvider')]
    public function array_inputs_are_summed_from_the_given_initial_value(array $arguments, string $expected): void
    {
        $values = [Decimal::from('10.5'), Decimal::from('2.25'), Decimal::from('-1.75'), Decimal::zero()];

        self::assertSame($expected, sum($values, ...$arguments)->toString());
    }

    /**
     * @return iterable<string, array{array{0?: null|Decimal|int|string}, string}>
     */
    public static function initialValueProvider(): iterable
    {
        yield 'implicit zero' => [[], '11'];
        yield 'explicit null' => [[null], '11'];
        yield 'integer zero' => [[0], '11'];
        yield 'positive integer' => [[54], '65'];
        yield 'negative integer' => [[-5], '6'];
        yield 'positive decimal string' => [['2.50'], '13.5'];
        yield 'negative decimal string' => [['-2.50'], '8.5'];
        yield 'decimal instance' => [[Decimal::from('0.25')], '11.25'];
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

    /**
     * @param  array<array-key, int>  $values
     */
    #[Test]
    #[DataProvider('keyProvider')]
    public function array_keys_do_not_affect_the_sum(array $values): void
    {
        self::assertSame('33', sum($values, 3)->toString());
    }

    /**
     * @return iterable<string, array{array<array-key, int>}>
     */
    public static function keyProvider(): iterable
    {
        yield 'sequential integers' => [[10, 20]];
        yield 'non-sequential integers' => [[7 => 10, 2 => 20]];
        yield 'ordinary strings' => [['first' => 10, 'second' => 20]];
        yield 'integer before string' => [[4 => 10, 'second' => 20]];
        yield 'string before integer' => [['others' => 10, 0 => 20]];
        yield 'arithmetic parameter names' => [['other' => 10, 'others' => 20]];
    }

    /**
     * @param  list<Decimal|int|string>  $values
     */
    #[Test]
    #[DataProvider('operandProvider')]
    public function sums_operands_to_an_exact_canonical_value(array $values, string $expected): void
    {
        self::assertSame($expected, sum($values)->toString());
    }

    /**
     * @return iterable<string, array{list<Decimal|int|string>, string}>
     */
    public static function operandProvider(): iterable
    {
        yield 'single small non-zero fraction' => [['0.0000000000000000000100'], '0.00000000000000000001'];
        yield 'fractional sum beyond native integer range' => [['9223372036854775808.10', '0.020', -2], '9223372036854775806.12'];
        yield 'mixed operands cancel exactly' => [[Decimal::from('-3.25'), 3, '0.250'], '0'];
    }

    #[Test]
    public function invalid_item_raises_a_decimal_format_exception(): void
    {
        $this->expectException(WrongDecimalFormatException::class);

        sum(['first' => 1, 'second' => 'invalid']);
    }

    /** @param list<int> $values */
    #[Test]
    #[DataProvider('invalidInitialInputProvider')]
    public function invalid_initial_value_is_rejected(array $values): void
    {
        $this->expectException(WrongDecimalFormatException::class);

        sum($values, 'invalid');
    }

    /** @return iterable<string, array{list<int>}> */
    public static function invalidInitialInputProvider(): iterable
    {
        yield 'empty input' => [[]];
        yield 'non-empty input' => [[2, 5]];
    }
}
