<?php

namespace App\Http\Controllers\Admin\Fees;

use App\Enums\Fees\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Fees\FeeDayClosing;
use App\Models\Fees\FeeInvoice;
use App\Models\Fees\FeePayment;
use App\Models\SchoolClass;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Fees\Money;
use App\Support\Csv;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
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
            ->with(['student.currentEnrollment.section.schoolClass', 'academicYear'])
            ->when($classId, fn ($builder) => $builder->whereHas('enrollment', fn ($e) => $e->where('school_class_id', $classId)))
            ->when($q !== '', fn ($builder) => $builder->where(fn ($w) => $w->where('invoice_no', 'like', '%'.$q.'%')
                ->orWhereHas('student', fn ($s) => $s->search($q))));

        if ($request->query('export') === 'csv') {
            $invoices = (clone $query)->orderBy('due_on')->get();

            return Csv::download('fee-dues-'.today()->format('Y-m-d').'.csv', [
                'Invoice No', 'Admission No', 'Student Name', 'Class', 'Due Date', 'Amount (Rs)', 'Late Fine (Rs)', 'Paid (Rs)', 'Balance Due (Rs)',
            ], function ($write) use ($invoices) {
                foreach ($invoices as $inv) {
                    $write([
                        $inv->invoice_no,
                        $inv->student->admission_no,
                        $inv->student->fullName(),
                        $inv->enrollment?->section?->label() ?? '—',
                        $inv->due_on->format('Y-m-d'),
                        Money::format($inv->amount),
                        Money::format($inv->fine),
                        Money::format($inv->paid),
                        Money::format($inv->balance() + $inv->fine),
                    ]);
                }
            });
        }

        $totalDue = (clone $query)->sum('amount') + (clone $query)->sum('fine') - (clone $query)->sum('paid');
        $invoices = $query->latest('due_on')->paginate(30)->withQueryString();

        return view('admin.fees.reports.dues', [
            'invoices' => $invoices,
            'totalDue' => $totalDue,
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

        $query = FeePayment::counted()
            ->with(['student', 'receiver'])
            ->whereBetween('paid_on', [$from->format('Y-m-d'), $to->format('Y-m-d')])
            ->when($method, fn ($b) => $b->where('method', $method))
            ->when($collectorId, fn ($b) => $b->where('received_by', $collectorId));

        if ($request->query('export') === 'csv') {
            $payments = (clone $query)->orderBy('paid_on')->orderBy('id')->get();

            return Csv::download('fee-collection-'.$from->format('Y-m-d').'-to-'.$to->format('Y-m-d').'.csv', [
                'Receipt No', 'Date', 'Admission No', 'Student', 'Method', 'Reference', 'Collector', 'Amount (Rs)',
            ], function ($write) use ($payments) {
                foreach ($payments as $p) {
                    $write([
                        $p->receipt_no,
                        $p->paid_on->format('Y-m-d'),
                        $p->student->admission_no,
                        $p->student->fullName(),
                        ucfirst($p->method),
                        $p->reference ?? '—',
                        $p->receiver?->name ?? 'Online',
                        Money::format($p->amount),
                    ]);
                }
            });
        }

        $methodsTotal = (clone $query)->selectRaw('method, sum(amount) as total')->groupBy('method')->pluck('total', 'method');
        $totalCollected = (clone $query)->sum('amount');
        $payments = $query->latest('id')->paginate(30)->withQueryString();

        return view('admin.fees.reports.collection', [
            'payments' => $payments,
            'from' => $from,
            'to' => $to,
            'method' => $method,
            'collectorId' => $collectorId,
            'methodsTotal' => $methodsTotal,
            'totalCollected' => $totalCollected,
            'collectors' => User::where('role', 'accountant')->orWhere('role', 'school_admin')->pluck('name', 'id')->all(),
            'methods' => PaymentMethod::cases(),
        ]);
    }

    public function cashBook(Request $request): View
    {
        $date = $request->filled('date') ? Carbon::parse($request->query('date'))->startOfDay() : today();

        $cashPayments = FeePayment::counted()
            ->with(['student', 'receiver'])
            ->whereDate('paid_on', $date)
            ->where('method', PaymentMethod::Cash->value)
            ->get();

        $byCollector = $cashPayments->groupBy('received_by')->map(function ($payments, $userId) use ($date) {
            $user = User::find($userId);
            $closing = FeeDayClosing::where('user_id', $userId)->whereDate('closed_on', $date)->first();

            return [
                'user' => $user,
                'total' => $payments->sum('amount'),
                'count' => $payments->count(),
                'closing' => $closing,
            ];
        });

        $totalCash = $cashPayments->sum('amount');

        return view('admin.fees.reports.cash-book', [
            'date' => $date,
            'byCollector' => $byCollector,
            'cashPayments' => $cashPayments,
            'totalCash' => $totalCash,
        ]);
    }

    public function handOver(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'closed_on' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $closedOn = Carbon::parse($data['closed_on'])->startOfDay();

        $payments = FeePayment::counted()
            ->where('received_by', $data['user_id'])
            ->whereDate('paid_on', $closedOn)
            ->where('method', PaymentMethod::Cash->value);

        $cashTotal = $payments->sum('amount');
        $receiptCount = $payments->count();

        $closing = FeeDayClosing::updateOrCreate(
            ['user_id' => $data['user_id'], 'closed_on' => $closedOn->format('Y-m-d')],
            [
                'cash_total' => $cashTotal,
                'receipt_count' => $receiptCount,
                'handed_over_to' => $request->user()->id,
                'handed_over_at' => now(),
                'note' => $data['note'] ?? null,
            ]
        );

        $collector = User::find($data['user_id']);
        $this->audit->log('fee.cash_book.handed_over', $closing, [
            'collector' => $collector?->name,
            'cash_total' => $cashTotal,
            'closed_on' => $closedOn->format('Y-m-d'),
        ]);

        return back()->with('success', "Cash hand-over of Rs ".Money::format($cashTotal)." from {$collector?->name} recorded.");
    }
}
