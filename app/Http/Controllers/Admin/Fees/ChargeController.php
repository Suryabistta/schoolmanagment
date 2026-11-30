<?php

namespace App\Http\Controllers\Admin\Fees;

use App\Enums\StudentStatus;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\Fees\FeeHead;
use App\Models\Fees\FeeInvoice;
use App\Models\Section;
use App\Models\Student;
use App\Services\Fees\BsCalendar;
use App\Services\Fees\ChargeService;
use App\Services\Fees\Money;
use App\Support\NepaliDate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

/** One-off charges (exam form fee, uniform, tour, fine) for one student or a whole section. */
class ChargeController extends Controller
{
    public function __construct(private ChargeService $charges) {}

    public function index(Request $request): View
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:50']]);
        [$bsYear, $bsMonth] = BsCalendar::parts(today()) ?? [null, null];
        $year = AcademicYear::current()->first();

        return view('admin.fees.charges.index', [
            'filters' => $filters,
            'charges' => FeeInvoice::charges()->with(['student', 'enrollment.section.schoolClass', 'creator'])
                ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($w) => $w->where('invoice_no', 'like', '%'.addcslashes($term, '%_\\').'%')
                    ->orWhere('description', 'like', '%'.addcslashes($term, '%_\\').'%')
                    ->orWhereHas('student', fn ($s) => $s->search($term))))
                ->latest('id')->paginate(30)->withQueryString(),
            'heads' => FeeHead::ordered()->where('is_active', true)->pluck('name', 'id')->all(),
            'sections' => $year ? Section::with('schoolClass')->get()->sortBy(fn ($s) => [$s->schoolClass?->sort_order, $s->name])
                ->mapWithKeys(fn ($s) => [$s->id => $s->label()])->all() : [],
            'months' => BsCalendar::MONTHS,
            'bsYear' => $bsYear, 'bsMonth' => $bsMonth,
            'hasYear' => $year !== null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $schoolId = current_school()->id;
        $data = $request->validate([
            'target' => ['required', 'in:student,section'],
            'admission_no' => ['nullable', 'required_if:target,student', 'string', 'max:50'],
            'section_id' => ['nullable', 'required_if:target,section', Rule::exists('sections', 'id')->where('school_id', $schoolId)],
            'fee_head_id' => ['required', Rule::exists('fee_heads', 'id')->where('school_id', $schoolId)],
            'charge_amount' => ['required', 'string', 'max:20'],
            'bs_year' => ['required', 'integer', 'between:2070,2100'],
            'bs_month' => ['required', 'integer', 'between:1,12'],
            'due_on' => ['nullable', 'date'],
            'due_on_bs' => ['nullable', 'string', 'max:10'],
            'note' => ['nullable', 'string', 'max:100'],
        ], [
            'charge_amount.required' => __('Enter the amount to charge.'),
            'admission_no.required_if' => __('Enter the student\'s admission number.'),
            'section_id.required_if' => __('Choose the section to charge.'),
        ]);

        $amount = Money::parse($data['charge_amount']);
        if (! $amount) {
            throw ValidationException::withMessages(['charge_amount' => __('Enter the amount in rupees, e.g. 500 or 1250.50.')]);
        }
        $dueOn = match (true) {
            filled($data['due_on_bs'] ?? null) => NepaliDate::toAd($data['due_on_bs']) ?? throw ValidationException::withMessages(['due_on' => __('Enter a valid BS date (YYYY-MM-DD).')]),
            filled($data['due_on'] ?? null) => Carbon::parse($data['due_on'])->startOfDay(),
            default => null,
        };
        $year = AcademicYear::current()->first() ?? throw ValidationException::withMessages(['target' => __('Set the current academic year first.')]);

        $section = null;
        if ($data['target'] === 'student') {
            $student = Student::where('admission_no', trim($data['admission_no']))->first()
                ?? throw ValidationException::withMessages(['admission_no' => __('No student has this admission number.')]);
            $enrollments = Enrollment::inYear($year)->where('student_id', $student->id)->get();
            if ($enrollments->isEmpty()) {
                throw ValidationException::withMessages(['admission_no' => __(':name is not placed in a class this academic year.', ['name' => $student->fullName()])]);
            }
        } else {
            $section = Section::findOrFail($data['section_id']);
            $enrollments = Enrollment::inYear($year)->where('section_id', $section->id)
                ->whereHas('student', fn ($q) => $q->where('status', StudentStatus::Active->value))->orderBy('id')->get();
            if ($enrollments->isEmpty()) {
                throw ValidationException::withMessages(['section_id' => __('No active students are in this section this academic year.')]);
            }
        }

        $head = FeeHead::findOrFail($data['fee_head_id']);
        try {
            $created = $this->charges->add($enrollments, $head, $amount, (int) $data['bs_year'], (int) $data['bs_month'], $dueOn, $data['note'] ?? null, $request->user(), $section);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['charge_amount' => $e->getMessage()]);
        }

        $message = $section
            ? __(':head of :amount charged to :count students of :section.', ['head' => $head->name, 'amount' => Money::format($amount), 'count' => $created->count(), 'section' => $section->label()])
            : __(':head of :amount charged to :name.', ['head' => $head->name, 'amount' => Money::format($amount), 'name' => $created->first()->student?->fullName()]);

        return back()->with('success', $message);
    }

    public function destroy(FeeInvoice $invoice): RedirectResponse
    {
        try {
            $this->charges->remove($invoice);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Charge :number removed.', ['number' => $invoice->invoice_no]));
    }
}
