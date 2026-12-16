<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Integration\Helpers;

use Illuminate\Support\Collection;
use OriolSegura\Decimal\Decimal;
use OriolSegura\Decimal\Exceptions\WrongDecimalFormatException;
use OriolSegura\Decimal\Tests\Fixtures\Dto\OrderTotalDto;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function OriolSegura\sum;

final class SumTest extends TestCase
{
    #[Test]
    public function scientific_operands_accumulate_and_compare_exactly(): void
    {
        $result = sum(collect(['1.25E2', '-3.5e1']), '1e-2');

        self::assertSame('90.01', (string) $result);
        self::assertTrue($result->equals('9001e-2'));
        self::assertSame('180.02', $result->times('2e0')->toString());
    }

    #[Test]
    public function sums_an_illuminate_collection(): void
    {
        $values = new Collection([Decimal::from('10.5'), Decimal::from('-2.25'), Decimal::from('0.75')]);

        self::assertSame('9', sum($values)->toString());
    }

    #[Test]
    public function empty_collection_returns_zero_or_the_initial_value(): void
    {
        /** @var Collection<int, Decimal> $empty */
        $empty = new Collection;

        self::assertSame('0', sum($empty)->toString());
        self::assertSame('10', sum($empty, 10)->toString());
    }

    #[Test]
    public function collection_keys_do_not_affect_the_sum(): void
    {
        $values = collect(['first' => '0.1', 'second' => '0.2']);
        self::assertSame('0.675', sum($values, '0.375')->toString());

        $mixedKeys = collect(['other' => '0.1', 3 => '0.2']);
        self::assertSame('0.675', sum($mixedKeys, '0.375')->toString());
    }

    #[Test]
    public function sums_an_arrayable_dto(): void
    {
        $values = new OrderTotalDto([Decimal::from('10.5'), Decimal::from('2.25'), Decimal::from('-1.75')]);

        self::assertSame('11', sum($values)->toString());
    }

    #[Test]
    public function empty_arrayable_dto_returns_zero_or_the_initial_value(): void
    {
        $empty = new OrderTotalDto([]);

        self::assertSame('0', sum($empty)->toString());
        self::assertSame('-1.25', sum($empty, '-1.250')->toString());
    }

    #[Test]
    public function malformed_collection_item_raises_a_decimal_format_exception(): void
    {
        $this->expectException(WrongDecimalFormatException::class);

        sum(collect(['first' => '10.5', 'second' => 'invalid']));
    }
}
