<?php

declare(strict_types=1);

namespace OriolSegura;

use Illuminate\Contracts\Support\Arrayable;
use OriolSegura\Decimal\Decimal;
use OriolSegura\Decimal\Exceptions\DecimalRepresentationOverflowException;
use OriolSegura\Decimal\Exceptions\WrongDecimalFormatException;

if (! function_exists(__NAMESPACE__ . '\\sum')) {
    /**
     * Add the values to the initial decimal, ignoring their keys.
     *
     * @template TKey of array-key
     * @template TValue of Decimal|int|string
     *
     * @param  array<TKey, TValue>|Arrayable<TKey, TValue>  $values
     *
     * @throws DecimalRepresentationOverflowException
     * @throws WrongDecimalFormatException
     */
    function sum(array|Arrayable $values, null|Decimal|int|string $initial = null): Decimal
    {
        $items = $values instanceof Arrayable ? $values->toArray() : $values;
        $total = Decimal::parse($initial);

        foreach ($items as $item) {
            $total = $total->plus($item);
        }

        return $total;
    }
}

if (! defined(__NAMESPACE__ . '\\DIV_PRECISION')) {
    /**
     * Minimum significant-digit precision for automatic
     * division of non-terminating decimal quotients.
     */
    define(__NAMESPACE__ . '\\DIV_PRECISION', 12);
}

if (! defined(__NAMESPACE__ . '\\DIV_SCALE')) {
    /**
     * Minimum fractional scale for automatic
     * division of non-terminating decimal quotients.
     */
    define(__NAMESPACE__ . '\\DIV_SCALE', 12);
}

if (! defined('DECIMAL_MIN_DIV_SCALE')) {
    /**
     * Minimum scale used for Decimal divisions.
     *
     * @deprecated 0.11.1 Use OriolSegura\DIV_SCALE instead.
     */
    define('DECIMAL_MIN_DIV_SCALE', DIV_SCALE);
}
