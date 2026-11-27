<?php

namespace App\Http\Requests\Admin\Concerns;

use App\Support\NepaliDate;

/**
 * Lets a form send a date either as AD (<input type="date" name="x">) or as Bikram Sambat
 * text in "x_bs" (YYYY-MM-DD, e.g. 2083-01-15). A filled BS value wins and is converted to AD;
 * an invalid one makes the AD field fail its "date" rule. Dates are always stored in AD.
 */
trait AcceptsBsDates
{
    /** @param  list<string>  $fields */
    protected function mergeBsDates(array $fields): void
    {
        foreach ($fields as $field) {
            $bs = trim((string) $this->input($field.'_bs'));
            if ($bs !== '') {
                $this->merge([$field => NepaliDate::toAd($bs)?->toDateString() ?? 'invalid BS date']);
            }
        }
    }

    protected function bsDateMessages(array $fields): array
    {
        return collect($fields)->mapWithKeys(fn ($f) => [$f.'.date' => __('Enter a valid date. BS dates are written YYYY-MM-DD, e.g. 2083-01-15.')])->all();
    }
}
