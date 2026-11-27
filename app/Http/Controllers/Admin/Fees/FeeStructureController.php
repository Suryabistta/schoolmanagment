<?php

namespace App\Http\Controllers\Admin\Fees;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Fees\FeeHead;
use App\Models\Fees\FeeStructure;
use App\Models\SchoolClass;
use App\Services\AuditLogger;
use App\Services\Fees\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Fee structure: one amount per fee head for each class in an academic year (grid editor). */
class FeeStructureController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function edit(Request $request): View
    {
        $years = AcademicYear::latestFirst()->get();
        $year = $years->firstWhere('id', $request->integer('year')) ?? $years->firstWhere('is_current', true) ?? $years->first();

        return view('admin.fees.structures.edit', [
            'years' => $years->pluck('name', 'id')->all(),
            'year' => $year,
            'classes' => SchoolClass::ordered()->get(),
            'heads' => FeeHead::ordered()->where('is_active', true)->get(),
            'amounts' => $year ? FeeStructure::where('academic_year_id', $year->id)->get()
                ->mapWithKeys(fn ($s) => [$s->school_class_id.'-'.$s->fee_head_id => $s->amount]) : collect(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate(['academic_year_id' => ['required', 'integer'], 'amounts' => ['array'], 'amounts.*' => ['array'], 'amounts.*.*' => ['nullable', 'string', 'max:20']]);
        $year = AcademicYear::findOrFail($request->integer('academic_year_id'));
        $classIds = SchoolClass::pluck('id')->flip();
        $headIds = FeeHead::pluck('id')->flip();

        $errors = [];
        $rows = [];
        foreach ((array) $request->input('amounts', []) as $classId => $heads) {
            foreach ((array) $heads as $headId => $value) {
                if (! $classIds->has($classId) || ! $headIds->has($headId)) {
                    continue;
                }
                $value = trim((string) $value);
                $paisa = $value === '' ? null : Money::parse($value);
                if ($value !== '' && $paisa === null) {
                    $errors["amounts.{$classId}.{$headId}"] = __('Enter amounts in rupees, e.g. 2500 or 2500.50.');
                }
                $rows[] = [(int) $classId, (int) $headId, $paisa];
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        foreach ($rows as [$classId, $headId, $paisa]) {
            $match = ['academic_year_id' => $year->id, 'school_class_id' => $classId, 'fee_head_id' => $headId];
            $paisa ? FeeStructure::updateOrCreate($match, ['amount' => $paisa]) : FeeStructure::where($match)->delete();
        }
        $this->audit->log('fee.structure.updated', $year, ['year' => $year->name]);

        return redirect()->route('admin.fees.structures.edit', ['year' => $year->id])->with('success', __('Fee structure for :year saved.', ['year' => $year->name]));
    }
}
