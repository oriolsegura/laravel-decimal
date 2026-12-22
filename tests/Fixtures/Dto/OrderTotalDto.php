<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Fixtures\Dto;

use Illuminate\Contracts\Support\Arrayable;
use OriolSegura\Decimal\Decimal;

/** @implements Arrayable<int, Decimal> */
final readonly class OrderTotalDto implements Arrayable
{
    /** @param list<Decimal> $items */
    public function __construct(
        private array $items,
    ) {}

    public function toArray(): array
    {
        return $this->items;
    }
}
