<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

abstract class ApiController extends Controller
{
    /** ?per_page=1..50, default 15. */
    protected function perPage(Request $request, int $default = 15): int
    {
        return max(1, min(50, (int) $request->query('per_page', $default)));
    }
}
