<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Exceptions;

use OverflowException;

class IntegerOverflowException extends OverflowException implements DecimalException
{
    public function __construct(string $value)
    {
        parent::__construct("Decimal is outside the native PHP integer range: $value");
    }
}
