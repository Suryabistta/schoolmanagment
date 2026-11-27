<?php

namespace App\Http\Controllers\Admin\Fees;

use App\Enums\Fees\CreditEntryType;
use App\Enums\Fees\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\Fees\FeeCreditEntry;
use App\Models\Fees\FeeDayClosing;
use App\Models\Fees\FeeInvoice;
use App\Models\Fees\FeePayment;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Fees\Money;
use App\Support\Csv;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FeeReportController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function dues(Request $request): View|StreamedResponse
    {
        $classId = $request->integer('class') ?: null;
        $q = trim((string) $request->query('q'));

        $query = FeeInvoice::outstanding()
            ->with(['student', 'enrollment.section.schoolClass', 'academicYear'])
            ->when($classId, fn ($builder) => $builder->whereHas('enrollment', fn ($e) => $e->where('school_class_id', $classId)))
            ->when($q !== '', fn ($builder) => $builder->where(fn ($w) => $w->where('invoice_no', 'like', '%'.addcslashes($q, '%_\\').'%')
                ->orWhereHas('student', fn ($s) => $s->search($q))));

        if ($request->query('export') === 'csv') {
            $invoices = (clone $query)->orderBy('due_on')->get();

            // Plain decimal rupees, so a spreadsheet can add them up.
            return Csv::download('fee-dues-'.today()->format('Y-m-d').'.csv', [
                'Invoice No', 'Admission No', 'Student Name', 'Class', 'Period', 'Due Date', 'Amount (Rs)', 'Late Fine (Rs)', 'Paid (Rs)', 'Balance Due (Rs)',
            ], function ($write) use ($invoices) {
                foreach ($invoices as $inv) {
                    $write([
                        $inv->invoice_no,
                        $inv->student->admission_no,
                        $inv->student->fullName(),
                        $inv->enrollment?->section?->label() ?? '—',
                        $inv->periodLabel(),
                        $inv->due_on->format('Y-m-d'),
                        Money::decimal($inv->amount),
                        Money::decimal($inv->fine),
                        Money::decimal($inv->paid),
                        Money::decimal($inv->balance()),
                    ]);
                }
            });
        }

        $totalDue = (clone $query)->sum('amount') + (clone $query)->sum('fine') - (clone $query)->sum('paid');
        $invoices = $query->latest('due_on')->paginate(30)->withQueryString();

        // Advance held: money received above the dues, kept per student until it pays later invoices or is refunded.
        $balances = FeeCreditEntry::query()->balances()->get()->pluck('balance', 'student_id')->map(fn ($balance) => (int) $balance);
        $advanceStudents = Student::withTrashed()->with('currentEnrollment.section.schoolClass')
            ->whereIn('id', $balances->sortDesc()->keys()->take(100))->get()
            ->sortByDesc(fn (Student $student) => $balances[$student->id])->values();

        return view('admin.fees.reports.dues', [
            'invoices' => $invoices,
            'totalDue' => $totalDue,
            'advanceStudents' => $advanceStudents,
            'advanceBalances' => $balances,
            'advanceTotal' => (int) $balances->sum(),
            'classId' => $classId,
            'q' => $q,
            'classes' => SchoolClass::ordered()->get()->mapWithKeys(fn ($c) => [$c->id => $c->label()])->all(),
        ]);
    }

    public function collection(Request $request): View|StreamedResponse
    {
        $from = $request->filled('from') ? Carbon::parse($request->query('from'))->startOfDay() : today()->subDays(30)->startOfDay();
        $to = $request->filled('to') ? Carbon::parse($request->query('to'))->endOfDay() : today()->endOfDay();
        $method = $request->query('method');
        $collectorId = $request->integer('collector') ?: null;

        // Listed: every applied receipt, TEST ones marked. Totals and the CSV: real money only (counted).
        $query = FeePayment::settled()
            ->with(['student', 'receiver'])
            // whereDate: SQLite keeps date columns as "Y-m-d 00:00:00", which a plain BETWEEN on the last day misses.
            ->whereDate('paid_on', '>=', $from->format('Y-m-d'))
            ->whereDate('paid_on', '<=', $to->format('Y-m-d'))
            ->when($method, fn ($b) => $b->where('method', $method))
            ->when($collectorId, fn ($b) => $b->where('received_by', $collectorId));

        $counted = (clone $query)->where('is_test', false);

        if ($request->query('export') === 'csv') {
            $payments = (clone $counted)->orderBy('paid_on')->orderBy('id')->get();

            return Csv::download('fee-collection-'.$from->format('Y-m-d').'-to-'.$to->format('Y-m-d').'.csv', [
                'Receipt No', 'Date', 'Admission No', 'Student', 'Method', 'Reference', 'Collector', 'Amount (Rs)', 'Kept as advance (Rs)',
            ], function ($write) use ($payments) {
                foreach ($payments as $p) {
                    $write([
                        $p->receipt_no,
                        $p->paid_on->format('Y-m-d'),
                        $p->student->admission_no,
                        $p->student->fullName(),
                        $p->method->label(),
                        $p->reference ?? '—',
                        $p->receiver?->name ?? 'Online',
                        Money::decimal($p->amount),
                        $p->hasExcess() ? Money::decimal($p->unallocated) : '',
                    ]);
                }
            });
        }

        $methodsTotal = (clone $counted)->selectRaw('method, sum(amount) as total')->groupBy('method')->pluck('total', 'method');
        $totalCollected = (clone $counted)->sum('amount');
        $test = (clone $query)->where('is_test', true);
        $payments = $query->latest('id')->paginate(30)->withQueryString();

        return view('admin.fees.reports.collection', [
            'payments' => $payments,
            'from' => $from,
            'to' => $to,
            'method' => $method,
            'collectorId' => $collectorId,
            'methodsTotal' => $methodsTotal,
            'totalCollected' => $totalCollected,
            'excessTotal' => (int) (clone $counted)->sum('unallocated'),
            'excessCount' => (clone $counted)->where('unallocated', '>', 0)->count(),
            'testTotal' => (int) (clone $test)->sum('amount'),
            'testCount' => $test->count(),
            'collectors' => User::where('role', 'accountant')->orWhere('role', 'school_admin')->pluck('name', 'id')->all(),
            'methods' => PaymentMethod::cases(),
        ]);
    }

    /**
     * One day's counter cash per collector, against the hand-over snapshots for that day. A collector's
     * cash differs from their latest snapshot when a receipt was added (an admin can still record one)
     * or cancelled after the hand-over: the day shows as reopened until it is handed over again.
     */
    public function cashBook(Request $request): View
    {
        $date = $request->filled('date') ? Carbon::parse($request->query('date'))->startOfDay() : today();

        $cashPayments = FeePayment::counted()
            ->with(['student', 'receiver'])
            ->whereDate('paid_on', $date)
            ->where('method', PaymentMethod::Cash->value)
            ->orderBy('id')
            ->get();

        $closings = FeeDayClosing::with('receiver')->whereDate('closed_on', $date)
            ->orderBy('handed_over_at')->orderBy('id')->get()->groupBy('user_id');
        // Not cash: QR / wallet receipts go straight to the school's account; listed for checking, never handed over.
        $qrPayments = FeePayment::counted()->with(['student', 'receiver'])->whereDate('paid_on', $date)
            ->where('method', PaymentMethod::Qr->value)->orderBy('id')->get();
        // Advance refunded in cash that day (paid out by a school admin, outside the collectors' hand-overs).
        $cashRefunds = FeeCreditEntry::with(['student', 'creator', 'payment'])->where('type', CreditEntryType::Refund->value)
            ->where('method', PaymentMethod::Cash->value)->whereDate('entry_on', $date)->orderBy('id')->get();

        $collectorIds = $cashPayments->pluck('received_by')->merge($closings->keys())->filter()->unique()->values();
        $users = User::whereIn('id', $collectorIds)->get()->keyBy('id');

        $byCollector = $collectorIds->mapWithKeys(function (int $userId) use ($cashPayments, $closings, $users) {
            $payments = $cashPayments->where('received_by', $userId);
            /** @var Collection<int, FeeDayClosing> $history */
            $history = $closings->get($userId, collect());
            $latest = $history->last();
            $total = (int) $payments->sum('amount');
            $count = $payments->count();

            return [$userId => [
                'user' => $users->get($userId),
                'total' => $total,
                'count' => $count,
                'closing' => $latest,
                'history' => $history,
                'mismatch' => $latest !== null && ($latest->cash_total !== $total || $latest->receipt_count !== $count),
                'difference' => $latest ? $total - $latest->cash_total : 0,
            ]];
        });

        // Receipts entered after cash for this day was handed over: by a collector after their own
        // hand-over, or backdated later into a day someone had already handed over.
        $firstHandOver = $closings->flatten(1)->min('handed_over_at');
        $lateEntries = $cashPayments->filter(function (FeePayment $payment) use ($closings, $firstHandOver) {
            $ownHandOver = $closings->get($payment->received_by)?->first()?->handed_over_at;
            if ($ownHandOver && $payment->created_at->gt($ownHandOver)) {
                return true;
            }

            return $firstHandOver && $payment->created_at->gt($firstHandOver)
                && $payment->created_at->toDateString() > $payment->paid_on->toDateString();
        });

        return view('admin.fees.reports.cash-book', [
            'date' => $date,
            'byCollector' => $byCollector,
            'cashPayments' => $cashPayments,
            'totalCash' => (int) $cashPayments->sum('amount'),
            'qrPayments' => $qrPayments,
            'qrTotal' => (int) $qrPayments->sum('amount'),
            'cashRefunds' => $cashRefunds,
            'lateEntries' => $lateEntries,
            'reopened' => $lateEntries->isNotEmpty() || $byCollector->contains('mismatch', true),
        ]);
    }

    /** Append-only: every hand-over adds a snapshot row; earlier ones are kept as history. */
    public function handOver(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('school_id', current_school()->id)],
            'closed_on' => ['required', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $closedOn = Carbon::parse($data['closed_on'])->startOfDay();

        $payments = FeePayment::counted()
            ->where('received_by', $data['user_id'])
            ->whereDate('paid_on', $closedOn)
            ->where('method', PaymentMethod::Cash->value);

        $cashTotal = (int) $payments->sum('amount');
        $receiptCount = $payments->count();
        $collector = User::find($data['user_id']);

        $previous = FeeDayClosing::where('user_id', $data['user_id'])->whereDate('closed_on', $closedOn)
            ->latest('handed_over_at')->latest('id')->first();
        if ($previous && $previous->cash_total === $cashTotal && $previous->receipt_count === $receiptCount) {
            return back()->with('info', __(':name\'s cash for :date is already handed over; nothing has changed since.', ['name' => $collector?->name, 'date' => $closedOn->format('Y-m-d')]));
        }

        $closing = FeeDayClosing::create([
            'user_id' => $data['user_id'],
            'closed_on' => $closedOn->format('Y-m-d'),
            'cash_total' => $cashTotal,
            'receipt_count' => $receiptCount,
            'handed_over_to' => $request->user()->id,
            'handed_over_at' => now(),
            'note' => $data['note'] ?? null,
        ]);

        $this->audit->log('fee.cash_book.handed_over', $closing, array_filter([
            'collector' => $collector?->name,
            'cash_total' => $cashTotal,
            'closed_on' => $closedOn->format('Y-m-d'),
            'previous_cash_total' => $previous?->cash_total,
        ], fn ($value) => $value !== null));

        $message = __('Cash hand-over of :amount from :name recorded.', ['amount' => Money::format($cashTotal), 'name' => $collector?->name]);
        if ($previous) {
            $message .= ' '.__('Change since the previous hand-over: :amount.', ['amount' => Money::format($cashTotal - $previous->cash_total)]);
        }

        return back()->with('success', $message);
    }
}
