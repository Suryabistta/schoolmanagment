<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Fees\FeeInvoice;
use App\Models\Fees\FeePayment;
use App\Models\User;
use App\Services\Fees\Money;
use App\Services\Fees\PaymentService;
use App\Services\Mobile\PortalAccess;
use App\Support\NepaliDate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Accountant / admin money screens in the app: defaulters, a day's collection, deposit approvals. */
class PortalAccountsController extends Controller
{
    /** Rows per page of the defaulters list. */
    private const DEFAULTERS_PER_PAGE = 50;

    public function __construct(private PortalAccess $access) {}

    /**
     * Students with overdue fees, biggest first, with a guardian to call. ?q= searches name or admission
     * number on the server; ?page= pages through the list (count and total always cover every match).
     */
    public function defaulters(Request $request): JsonResponse
    {
        $this->guard($request);
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $classId = $request->integer('class') ?: null;
        $term = trim((string) $request->query('q', ''));
        $page = max(1, $request->integer('page', 1));

        $rows = FeeInvoice::outstanding()
            ->whereDate('due_on', '<', today())
            ->when($classId, fn ($q) => $q->whereHas('enrollment', fn ($e) => $e->where('school_class_id', $classId)))
            ->when($term !== '', fn ($q) => $q->whereHas('student', fn ($s) => $s->search($term)))
            ->with(['student.guardians', 'enrollment.section.schoolClass'])
            ->get()
            ->groupBy('student_id')
            ->map(function ($invoices) {
                $student = $invoices->first()->student;
                $enrollment = $invoices->sortByDesc('id')->first()->enrollment;
                $guardian = $student?->guardians->first();
                $oldest = $invoices->min('due_on');

                return [
                    'student_id' => $student?->id,
                    'name' => $student?->fullName(),
                    'class' => $enrollment?->section?->label(),
                    'roll_no' => $enrollment?->roll_no,
                    'due_paisa' => $invoices->sum(fn (FeeInvoice $i) => $i->balance()),
                    'invoices' => $invoices->count(),
                    'oldest_due_bs' => $oldest ? NepaliDate::bs($oldest, 'Y-m-d') : null,
                    'days_overdue' => $oldest ? (int) $oldest->diffInDays(today()) : 0,
                    'guardian' => $guardian?->name,
                    'guardian_phone' => $guardian?->phone,
                ];
            })
            ->filter(fn ($r) => $r['due_paisa'] > 0)
            ->sortByDesc('due_paisa')->values();

        $lastPage = max(1, (int) ceil($rows->count() / self::DEFAULTERS_PER_PAGE));

        return response()->json(['data' => [
            'total' => Money::format((int) $rows->sum('due_paisa')),
            'count' => $rows->count(),
            'page' => $page,
            'last_page' => $lastPage,
            'per_page' => self::DEFAULTERS_PER_PAGE,
            'students' => $rows->forPage($page, self::DEFAULTERS_PER_PAGE)
                ->map(fn ($r) => [...$r, 'due' => Money::format($r['due_paisa'])])->values(),
        ]]);
    }

    /** One day's collection: totals by method, every receipt, and deposits awaiting approval. */
    public function collections(Request $request): JsonResponse
    {
        $role = $this->guard($request);
        $date = $request->filled('date') ? Carbon::parse($request->string('date'))->startOfDay() : today();
        abort_if($date->isFuture(), 422, 'Pick today or an earlier day.');

        $payments = FeePayment::with('student')->valid()->whereDate('paid_on', $date)->latest('id')->get();
        $counted = $payments->where('approval', 'approved')->reject(fn (FeePayment $p) => $p->isTest()); // TEST (sandbox) receipts are not money

        return response()->json(['data' => [
            'date' => $date->toDateString(),
            'date_bs' => NepaliDate::bs($date, 'Y-m-d'),
            'total' => Money::format((int) $counted->sum('amount')),
            'receipts' => $counted->count(),
            'by_method' => $counted->groupBy(fn (FeePayment $p) => $p->method?->label() ?? '–')
                ->map(fn ($g, $method) => ['method' => $method, 'amount' => Money::format((int) $g->sum('amount')), 'count' => $g->count()])
                ->sortByDesc(fn ($r) => $r['count'])->values(),
            'payments' => $payments->map(fn (FeePayment $p) => $this->payment($p))->values(),
            'pending' => FeePayment::with('student')->valid()->where('approval', 'pending')->latest('id')->limit(50)->get()
                ->map(fn (FeePayment $p) => $this->payment($p))->values(),
            'can_approve' => $role === 'admin',
        ]]);
    }

    /** Admins approve or reject a bank deposit / online payment from the phone. */
    public function decide(Request $request, FeePayment $payment, PaymentService $payments): JsonResponse
    {
        abort_unless($this->guard($request) === 'admin', 403, 'Only admins can approve payments.');
        $data = $request->validate(['approve' => ['required', 'boolean']]);
        abort_unless($payment->isPending(), 422, 'This payment has already been decided.');
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $payments->decide($payment, (bool) $data['approve'], $user);

        return response()->json(['data' => $this->payment($payment->fresh('student'))]);
    }

    private function guard(Request $request): string
    {
        $this->access->requireModule('fees');
        $role = $this->access->role($request);
        abort_unless(in_array($role, ['accountant', 'admin'], true), 403, 'Only accountants and admins can see this.');

        return $role;
    }

    private function payment(FeePayment $p): array
    {
        return [
            'id' => $p->id,
            'receipt_no' => $p->receipt_no,
            'student' => $p->student?->fullName(),
            'amount' => Money::format($p->amount),
            'method' => $p->method?->label(),
            'reference' => $p->reference,
            'paid_bs' => $p->paid_on ? NepaliDate::bs($p->paid_on, 'Y-m-d') : null,
            'approval' => $p->approval,
        ];
    }
}
