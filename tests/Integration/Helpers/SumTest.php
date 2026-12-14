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
    public function sums_an_arrayable_dto(): void
    {
        $values = new OrderTotalDto([Decimal::from('10.5'), Decimal::from('2.25'), Decimal::from('-1.75')]);

        self::assertSame('11', sum($values)->toString());
    }
}
