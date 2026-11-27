<?php

namespace App\Http\Controllers\Console;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Services\Privacy\SchoolOffboarding;
use App\Support\NepaliDate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Platform staff: close a school (offboarding) and, during its grace period, reopen it.
 * Closing needs the school's name typed exactly, because the purge that follows cannot be undone.
 */
class SchoolClosureController extends Controller
{
    public function __construct(private SchoolOffboarding $offboarding) {}

    public function store(Request $request, School $school): RedirectResponse
    {
        if ($school->isClosed()) {
            return back()->with('error', __('This school is already closed.'));
        }

        $data = Validator::make($request->all(), [
            'confirm_name' => ['required', 'string', Rule::in([$school->name])],
            'grace_days' => ['required', 'integer', 'between:1,365'],
            'reason' => ['nullable', 'string', 'max:255'],
        ], [
            'confirm_name.in' => __('Type the school\'s name exactly as shown to confirm.'),
        ], [
            'confirm_name' => __('school name'),
            'grace_days' => __('days before deletion'),
        ])->validateWithBag('close');

        $this->offboarding->close($school, $request->user(), (int) $data['grace_days'], $data['reason'] ?? null);

        return redirect()->route('console.schools.show', $school)->with('success', __(':school is closed. Its data will be deleted for good on :date unless you reopen it first. A final export is being prepared for you.', [
            'school' => $school->name,
            'date' => NepaliDate::format($school->purge_after),
        ]));
    }

    public function destroy(School $school): RedirectResponse
    {
        if (! $school->isClosed()) {
            return back()->with('error', __('This school is not closed.'));
        }

        $this->offboarding->reopen($school);

        return redirect()->route('console.schools.show', $school)->with('success', __(':school is open again and will not be deleted. Everyone has to sign in again.', ['school' => $school->name]));
    }
}
