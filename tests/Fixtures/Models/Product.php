<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Fixtures\Models;

use Illuminate\Database\Eloquent\Model;
use OriolSegura\Decimal\Decimal;

/**
 * @property-read null|Decimal $price_decimal
 * @property-write null|Decimal|int|string $price_decimal
 */
final class Product extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'price_decimal',
    ];

    protected $casts = [
        'price_decimal' => Decimal::class,
    ];
}
