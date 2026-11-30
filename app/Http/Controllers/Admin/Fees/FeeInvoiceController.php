<?php

namespace App\Http\Controllers\Admin\Fees;

use App\Enums\Fees\InvoiceKind;
use App\Enums\Fees\InvoiceStatus;
use App\Http\Controllers\Controller;
use App\Jobs\GenerateFeeInvoices;
use App\Models\AcademicYear;
use App\Models\Fees\FeeInvoice;
use App\Models\Fees\FeeInvoiceRun;
use App\Models\SchoolClass;
use App\Services\Fees\BsCalendar;
use App\Services\Fees\FeeSettings;
use App\Services\Fees\InvoiceGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class FeeInvoiceController extends Controller
{
    /** Up to this many students are billed during the request; more go to the queue with a progress page. */
    public const INLINE_LIMIT = 300;

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', Rule::enum(InvoiceStatus::class)],
            'kind' => ['nullable', Rule::enum(InvoiceKind::class)],
            'class' => ['nullable', 'integer'],
            'month' => ['nullable', 'integer', 'between:1,12'],
        ]);

        $invoices = FeeInvoice::with(['student', 'enrollment.section.schoolClass'])
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($w) => $w->where('invoice_no', 'like', '%'.addcslashes($term, '%_\\').'%')
                ->orWhereHas('student', fn ($s) => $s->search($term))))
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filters['kind'] ?? null, fn ($q, $k) => $q->where('kind', $k))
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
        $invoice->load(['student', 'enrollment.section.schoolClass', 'items', 'allocations.payment', 'academicYear', 'creator']);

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
            'runs' => FeeInvoiceRun::with(['schoolClass', 'starter'])->latest('id')->limit(5)->get(),
        ]);
    }

    /**
     * Start generating a month's invoices. Small runs finish in this request; larger ones (a whole school)
     * go to the queue and the admin watches the progress page. While a run for the same month and class is
     * still being worked on, that run is shown instead of starting a second one.
     */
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
            ?? throw ValidationException::withMessages(['due_day' => __('That BS date does not exist.')]);
        $yearId = (int) $data['academic_year_id'];
        $classId = isset($data['school_class_id']) ? (int) $data['school_class_id'] : null;

        $running = FeeInvoiceRun::active()->where('academic_year_id', $yearId)
            ->where('bs_year', $data['bs_year'])->where('bs_month', $data['bs_month'])
            ->when($classId, fn ($q) => $q->where('school_class_id', $classId), fn ($q) => $q->whereNull('school_class_id'))
            ->latest('id')->first();
        if ($running) {
            return redirect()->route('admin.fees.invoices.runs.show', $running)
                ->with('info', 'These invoices are already being generated. Progress is shown below.');
        }

        $run = FeeInvoiceRun::create([
            'academic_year_id' => $yearId, 'school_class_id' => $classId,
            'bs_year' => $data['bs_year'], 'bs_month' => $data['bs_month'], 'due_on' => $dueOn,
            'status' => FeeInvoiceRun::QUEUED, 'total' => $generator->enrollments($yearId, $classId)->count(),
            'started_by' => $request->user()->id,
        ]);

        if ($run->total > self::INLINE_LIMIT) {
            GenerateFeeInvoices::dispatch($schoolId, $run->id);

            return redirect()->route('admin.fees.invoices.runs.show', $run);
        }

        try {
            GenerateFeeInvoices::dispatchSync($schoolId, $run->id);
        } catch (Throwable $e) {
            $run->forceFill(['status' => FeeInvoiceRun::FAILED, 'error' => mb_substr($e->getMessage(), 0, 255)])->save();

            throw $e;
        }
        $run->refresh();

        return redirect()->route('admin.fees.invoices.index', ['month' => $data['bs_month']])
            ->with('success', __(':period: :created invoices created, :updated updated with new lines, :skipped skipped (already billed or nothing to bill).', [
                'period' => $run->periodLabel(), 'created' => $run->created_count, 'updated' => $run->updated_count, 'skipped' => $run->skipped_count,
            ]));
    }

    /** Progress of a generation run ("Generating… 640 of 2,000"); the page refreshes itself until the run ends. */
    public function run(FeeInvoiceRun $run): View
    {
        $run->load(['schoolClass', 'academicYear', 'starter']);

        return view('admin.fees.invoices.run', ['run' => $run]);
    }
}
