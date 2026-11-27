<?php

namespace App\Services\Fees;

use InvalidArgumentException;

/** A counter payment is more than the dues and the collector has not confirmed keeping the extra as advance. */
class ExcessNotConfirmedException extends InvalidArgumentException
{
    public function __construct(public readonly int $excess, public readonly int $dues)
    {
        parent::__construct('The amount is '.Money::format($excess).' more than the dues ('.Money::format($dues).'). Tick "Keep the extra as advance" to save it.');
    }
}
