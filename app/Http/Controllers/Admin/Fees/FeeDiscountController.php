<?php

namespace App\Http\Controllers\Admin\Fees;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Fees\FeeDiscount;
use App\Models\Fees\FeeHead;
use App\Models\Student;
use App\Services\AuditLogger;
use App\Services\Fees\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Student discounts and scholarships. They apply to invoices generated after they are added. */
class FeeDiscountController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function index(Request $request): View
    {
        $years = AcademicYear::latestFirst()->get();
        $year = $years->firstWhere('id', $request->integer('year')) ?? $years->firstWhere('is_current', true) ?? $years->first();
        $q = mb_substr(trim((string) $request->query('q')), 0, 50);

        return view('admin.fees.discounts.index', [
            'years' => $years->pluck('name', 'id')->all(),
            'year' => $year,
            'q' => $q,
            'discounts' => $year ? FeeDiscount::with(['student', 'feeHead'])->where('academic_year_id', $year->id)
                ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->whereHas('student', fn ($s) => $s->search($q))
                    ->orWhere('reason', 'like', '%'.addcslashes($q, '%_\\').'%')))
                ->latest('id')->get() : collect(),
            'heads' => FeeHead::ordered()->pluck('name', 'id')->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $schoolId = current_school()->id;
        $data = $request->validate([
            'admission_no' => ['required', 'string', 'max:30'],
            'academic_year_id' => ['required', Rule::exists('academic_years', 'id')->where('school_id', $schoolId)],
            'fee_head_id' => ['nullable', Rule::exists('fee_heads', 'id')->where('school_id', $schoolId)],
            'kind' => ['required', Rule::in(array_keys(FeeDiscount::KINDS))],
            'type' => ['required', Rule::in(array_keys(FeeDiscount::TYPES))],
            'value' => ['required', 'string', 'max:20'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $student = Student::where('admission_no', trim($data['admission_no']))->first()
            ?? throw ValidationException::withMessages(['admission_no' => __('No student has this admission number.')]);
        $value = $data['type'] === 'percent'
            ? (ctype_digit($data['value']) && (int) $data['value'] >= 1 && (int) $data['value'] <= 100 ? (int) $data['value'] : null)
            : Money::parse($data['value']);
        if (! $value) {
            throw ValidationException::withMessages(['value' => $data['type'] === 'percent' ? __('Enter a whole percentage from 1 to 100.') : __('Enter the amount in rupees.')]);
        }

        $discount = FeeDiscount::create([...collect($data)->except('admission_no')->all(), 'student_id' => $student->id, 'value' => $value]);
        $this->audit->log('fee.discount.created', $discount, ['student_id' => $student->id, 'kind' => $discount->kind]);

        return redirect()->route('admin.fees.discounts.index', ['year' => $discount->academic_year_id])
            ->with('success', __(':kind added for :name.', ['kind' => __(FeeDiscount::KINDS[$discount->kind]), 'name' => $student->fullName()]));
    }

    public function destroy(FeeDiscount $feeDiscount): RedirectResponse
    {
        $feeDiscount->delete();
        $this->audit->log('fee.discount.deleted', $feeDiscount, ['student_id' => $feeDiscount->student_id]);

        return back()->with('success', 'Removed. Invoices already generated are not changed.');
    }
}
