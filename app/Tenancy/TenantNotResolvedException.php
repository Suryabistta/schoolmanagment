<?php

namespace App\Tenancy;

use RuntimeException;

/** Thrown when school-owned data is touched without a current school. Fail closed. */
class TenantNotResolvedException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('No current school is set; refusing to query school-owned data.');
    }
}
