<?php

namespace App\Services\Fees;

use InvalidArgumentException;

/** A collector tried to add cash to a day whose cash has already been handed over. */
class CashDayClosedException extends InvalidArgumentException {}
