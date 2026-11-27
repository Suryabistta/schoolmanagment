<?php

namespace App\Http\Controllers\Admin\Attendance;

use App\Support\NepaliDate;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Throwable;

/** Reads the day from "date" (AD, Y-m-d) or "date_bs" (BS, wins when filled); defaults to today. */
trait ResolvesDate
{
    protected function resolveDate(Request $request): Carbon
    {
        $bs = trim((string) $request->input('date_bs'));
        if ($bs !== '') {
            return NepaliDate::toAd($bs) ?? abort(422, __('Enter a valid BS date, e.g. 2083-08-03.'));
        }

        try {
            $date = $request->filled('date') ? Carbon::createFromFormat('!Y-m-d', (string) $request->input('date')) : today();
        } catch (Throwable) {
            abort(422, __('Enter a valid date.'));
        }

        return $date ?: abort(422, __('Enter a valid date.'));
    }
}
