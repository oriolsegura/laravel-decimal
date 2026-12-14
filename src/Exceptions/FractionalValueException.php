<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Exceptions;

use DomainException;

class FractionalValueException extends DomainException implements DecimalException
{
    public function __construct(string $value)
    {
        parent::__construct("Cannot convert a fractional decimal to an integer: $value");
    }
}
