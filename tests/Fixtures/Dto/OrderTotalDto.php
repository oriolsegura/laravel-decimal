<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Fixtures\Dto;

use Illuminate\Contracts\Support\Arrayable;

final readonly class OrderTotalDto implements Arrayable
{
    public function __construct(
        private array $items,
    ) {}

    public function toArray(): array
    {
        return $this->items;
    }
}
