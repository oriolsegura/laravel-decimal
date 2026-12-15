<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Integration\Helpers;

use Illuminate\Support\Collection;
use OriolSegura\Decimal\Decimal;
use OriolSegura\Decimal\Tests\Fixtures\Dto\OrderTotalDto;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function OriolSegura\sum;

final class SumTest extends TestCase
{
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
        self::assertSame('0.3', sum($values)->toString());

        $mixedKeys = collect(['other' => '0.1', 3 => '0.2']);
        self::assertSame('0.3', sum($mixedKeys)->toString());
    }

    #[Test]
    public function sums_an_arrayable_dto(): void
    {
        $values = new OrderTotalDto([Decimal::from('10.5'), Decimal::from('2.25'), Decimal::from('-1.75')]);

        self::assertSame('11', sum($values)->toString());
    }
}
