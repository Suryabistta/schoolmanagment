<?php

namespace App\Http\Controllers\Admin\Fees;

use App\Enums\Fees\InvoiceStatus;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Fees\FeeInvoice;
use App\Models\SchoolClass;
use App\Services\AuditLogger;
use App\Services\Fees\BsCalendar;
use App\Services\Fees\FeeSettings;
use App\Services\Fees\InvoiceGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class FeeInvoiceController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', Rule::enum(InvoiceStatus::class)],
            'class' => ['nullable', 'integer'],
            'month' => ['nullable', 'integer', 'between:1,12'],
        ]);

        $invoices = FeeInvoice::with(['student', 'enrollment.section.schoolClass'])
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($w) => $w->where('invoice_no', 'like', '%'.addcslashes($term, '%_\\').'%')
                ->orWhereHas('student', fn ($s) => $s->search($term))))
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filters['class'] ?? null, fn ($q, $c) => $q->whereHas('enrollment', fn ($e) => $e->where('school_class_id', $c)))
            ->when($filters['month'] ?? null, fn ($q, $m) => $q->where('bs_month', $m))
            ->latest('id')->paginate(30)->withQueryString();

        return view('admin.fees.invoices.index', [
            'invoices' => $invoices, 'filters' => $filters,
            'classes' => SchoolClass::ordered()->get()->mapWithKeys(fn ($c) => [$c->id => $c->label()])->all(),
        ]);
    }

    public function show(FeeInvoice $invoice): View
    {
        $invoice->load(['student', 'enrollment.section.schoolClass', 'items', 'allocations.payment', 'academicYear']);

        return view('admin.fees.invoices.show', ['invoice' => $invoice]);
    }

    public function create(FeeSettings $settings): View
    {
        [$bsYear, $bsMonth] = BsCalendar::parts(today()) ?? throw new \RuntimeException('Today is outside the supported BS calendar range.');

        return view('admin.fees.invoices.generate', [
            'years' => AcademicYear::latestFirst()->pluck('name', 'id')->all(),
            'currentYearId' => AcademicYear::current()->value('id'),
            'classes' => SchoolClass::ordered()->get()->mapWithKeys(fn ($c) => [$c->id => $c->label()])->all(),
            'months' => BsCalendar::MONTHS,
            'bsYear' => $bsYear, 'bsMonth' => $bsMonth, 'dueDay' => $settings->dueDay(),
        ]);
    }

    public function store(Request $request, InvoiceGenerator $generator): RedirectResponse
    {
        $schoolId = current_school()->id;
        $data = $request->validate([
            'academic_year_id' => ['required', Rule::exists('academic_years', 'id')->where('school_id', $schoolId)],
            'school_class_id' => ['nullable', Rule::exists('school_classes', 'id')->where('school_id', $schoolId)],
            'bs_year' => ['required', 'integer', 'between:2070,2100'],
            'bs_month' => ['required', 'integer', 'between:1,12'],
            'due_day' => ['required', 'integer', 'between:1,32'],
        ]);
        $dueOn = BsCalendar::toAd($data['bs_year'], $data['bs_month'], $data['due_day'])
            ?? throw ValidationException::withMessages(['due_day' => 'That BS date does not exist.']);
        $year = AcademicYear::findOrFail($data['academic_year_id']);

        $result = $generator->generate($year, $data['bs_year'], $data['bs_month'], $dueOn, $data['school_class_id'] ?? null);
        $period = BsCalendar::monthName($data['bs_month']).' '.$data['bs_year'];
        $this->audit->log('fee.invoices.generated', $year, ['period' => $period, ...$result]);

        return redirect()->route('admin.fees.invoices.index', ['month' => $data['bs_month']])
            ->with('success', "{$period}: {$result['created']} invoices created, {$result['skipped']} skipped (already billed or nothing to bill).");
    }
}
