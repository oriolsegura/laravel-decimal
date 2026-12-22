<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Exceptions;

use OverflowException;

class DecimalRepresentationOverflowException extends OverflowException implements DecimalException
{
    public function __construct()
    {
        parent::__construct('Decimal exceeds the runtime limits for a fixed-point representation.');
    }
}
