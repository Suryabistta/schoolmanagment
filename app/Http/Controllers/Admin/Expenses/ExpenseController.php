<?php

namespace App\Http\Controllers\Admin\Expenses;

use App\Enums\Fees\CreditEntryType;
use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Fees\FeeCreditEntry;
use App\Models\Fees\FeePayment;
use App\Services\AuditLogger;
use App\Services\Fees\BsCalendar;
use App\Services\Fees\Money;
use DateTimeInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public const PAYMENT_MODES = ['cash', 'bank_transfer', 'cheque', 'esewa', 'khalti'];

    /** Voucher fields recorded old -> new in the audit log when an expense is edited. */
    private const AUDITED_FIELDS = ['voucher_no', 'date', 'expense_category_id', 'amount', 'payment_mode', 'paid_to', 'notes'];

    public function __construct(private AuditLogger $audit) {}

    public function index(Request $request): View
    {
        $query = Expense::with('category')->latest('date')->latest('id');

        if ($request->filled('category_id')) {
            $query->where('expense_category_id', $request->integer('category_id'));
        }

        if ($request->filled('payment_mode')) {
            $query->where('payment_mode', $request->string('payment_mode'));
        }

        if ($request->filled('search')) {
            $term = '%'.$request->string('search').'%';
            $query->where(function ($q) use ($term) {
                $q->where('voucher_no', 'like', $term)
                    ->orWhere('paid_to', 'like', $term)
                    ->orWhere('notes', 'like', $term);
            });
        }

        $expenses = $query->paginate(20)->withQueryString();
        $categories = ExpenseCategory::orderBy('name')->get();

        // Voided vouchers stay listed but never count.
        $stats = [
            'total_expenses_amount' => Expense::counted()->sum('amount'),
            'total_vouchers' => Expense::counted()->count(),
            'voided_vouchers' => Expense::whereNotNull('voided_at')->count(),
            'this_month_amount' => Expense::counted()
                ->whereDate('date', '>=', today()->startOfMonth()->toDateString())
                ->whereDate('date', '<=', today()->endOfMonth()->toDateString())
                ->sum('amount'),
        ];

        return view('admin.expenses.index', [
            'expenses' => $expenses,
            'categories' => $categories,
            'stats' => $stats,
        ]);
    }

    public function create(): View
    {
        $categories = ExpenseCategory::orderBy('name')->get();
        $nextVoucher = 'EXP-'.date('Y').'-'.str_pad((string) (Expense::count() + 1), 4, '0', STR_PAD_LEFT);

        return view('admin.expenses.create', [
            'categories' => $categories,
            'expense' => new Expense(['voucher_no' => $nextVoucher]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $expense = Expense::create([...$this->validated($request), 'created_by' => $request->user()->id]);

        $this->audit->log('expense.created', $expense, $expense->only(['voucher_no', 'date', 'amount', 'paid_to']));

        return redirect()->route('admin.expenses.index')->with('status', 'Expense recorded successfully.');
    }

    public function edit(Expense $expense): View|RedirectResponse
    {
        if ($expense->isVoided()) {
            return $this->voidedVoucher();
        }

        return view('admin.expenses.edit', [
            'expense' => $expense,
            'categories' => ExpenseCategory::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Expense $expense): RedirectResponse
    {
        if ($expense->isVoided()) {
            return $this->voidedVoucher();
        }

        $before = $expense->only(self::AUDITED_FIELDS);
        $expense->update($this->validated($request, $expense));

        $changes = collect($expense->only(self::AUDITED_FIELDS))
            ->map(fn ($value, string $field) => ['from' => $this->auditValue($before[$field]), 'to' => $this->auditValue($value)])
            ->reject(fn (array $change) => $change['from'] === $change['to']);

        if ($changes->isNotEmpty()) {
            $this->audit->log('expense.updated', $expense, ['voucher_no' => $expense->voucher_no, ...$changes->all()]);
        }

        return redirect()->route('admin.expenses.index')->with('status', __('Expense voucher :voucher saved.', ['voucher' => $expense->voucher_no]));
    }

    /** Voids a voucher with a reason: it stays visible (struck through) and leaves every total. */
    public function void(Request $request, Expense $expense): RedirectResponse
    {
        $validated = $request->validate([
            'void_reason' => ['required', 'string', 'max:255'],
        ], [
            'void_reason.required' => __('Say why this voucher is being voided.'),
        ]);

        if ($expense->isVoided()) {
            return redirect()->route('admin.expenses.index')->with('status', __('This voucher was already voided.'));
        }

        $expense->forceFill([
            'voided_at' => now(),
            'voided_by' => $request->user()->id,
            'void_reason' => trim($validated['void_reason']),
        ])->save();

        $this->audit->log('expense.voided', $expense, [
            'voucher_no' => $expense->voucher_no,
            'amount' => $expense->amount,
            'reason' => $expense->void_reason,
        ]);

        return redirect()->route('admin.expenses.index')->with('status', __('Voucher :voucher voided. It stays in the list but no longer counts in totals.', ['voucher' => $expense->voucher_no]));
    }

    public function categories(): View
    {
        $counted = fn ($query) => $query->counted();
        $categories = ExpenseCategory::withCount(['expenses' => $counted])->withSum(['expenses' => $counted], 'amount')->orderBy('name')->get();

        return view('admin.expenses.categories', [
            'categories' => $categories,
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('expense_categories', 'name')->where('school_id', current_school()->id)],
            'code' => ['nullable', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        ExpenseCategory::create($validated);

        return redirect()->route('admin.expenses.categories')->with('status', 'Expense category created successfully.');
    }

    /**
     * Fee income against expenses for one Nepali fiscal year (from 1 Shrawan; the current one by default).
     * Both sides are worked in integer paisa: fee receipts are stored in paisa, expenses in decimal rupees.
     * Voided expense vouchers are left out.
     */
    public function summary(Request $request): View
    {
        $fiscalYears = BsCalendar::recentFiscalYears();
        $fiscalYear = in_array($request->query('fiscal_year'), $fiscalYears, true) ? $request->query('fiscal_year') : $fiscalYears[0];
        [$from, $to] = BsCalendar::fiscalYearRange($fiscalYear) ?? [today()->startOfYear(), today()->endOfYear()];
        // whereDate: SQLite keeps date columns as "Y-m-d 00:00:00", which a plain BETWEEN on the last day misses.
        $countedInPeriod = fn ($query) => $query->counted()->whereDate('date', '>=', $from->toDateString())->whereDate('date', '<=', $to->toDateString());

        // Only money really received: no cancelled, pending, rejected or TEST (sandbox) receipts.
        $feeReceipts = (int) FeePayment::counted()->where('fiscal_year', $fiscalYear)->sum('amount');
        // Advance given back to payers in the year (refund entries are negative), except from TEST receipts.
        $refunds = -(int) FeeCreditEntry::where('type', CreditEntryType::Refund->value)
            ->whereDate('entry_on', '>=', $from->toDateString())->whereDate('entry_on', '<=', $to->toDateString())
            ->whereHas('payment', fn ($payment) => $payment->where('is_test', false))
            ->sum('amount');
        $totalIncome = $feeReceipts - $refunds;
        $totalExpense = $this->paisa(Expense::where($countedInPeriod)->sum('amount'));

        $categoryBreakdown = ExpenseCategory::withSum(['expenses' => $countedInPeriod], 'amount')
            ->get()
            ->map(fn (ExpenseCategory $category) => ['name' => $category->name, 'amount' => $this->paisa($category->expenses_sum_amount)])
            ->filter(fn (array $row) => $row['amount'] > 0)
            ->sortByDesc('amount')
            ->values();

        return view('admin.expenses.summary', [
            'fiscalYear' => $fiscalYear,
            'fiscalYears' => $fiscalYears,
            'from' => $from,
            'to' => $to,
            'feeReceipts' => $feeReceipts,
            'refunds' => $refunds,
            'totalIncome' => $totalIncome,
            'totalExpense' => $totalExpense,
            'netBalance' => $totalIncome - $totalExpense,
            'categoryBreakdown' => $categoryBreakdown,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Expense $expense = null): array
    {
        return $request->validate([
            'voucher_no' => ['required', 'string', 'max:50', Rule::unique('expenses', 'voucher_no')->where('school_id', current_school()->id)->ignore($expense?->id)],
            'date' => ['required', 'date'],
            'expense_category_id' => ['required', 'integer', Rule::exists('expense_categories', 'id')->where('school_id', current_school()->id)],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:1', 'max:9999999999'],
            'payment_mode' => ['required', Rule::in(self::PAYMENT_MODES)],
            'paid_to' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
    }

    /** Dates as Y-m-d so an unchanged date is not logged as a change. */
    private function auditValue(mixed $value): mixed
    {
        return $value instanceof DateTimeInterface ? $value->format('Y-m-d') : $value;
    }

    private function voidedVoucher(): RedirectResponse
    {
        return redirect()->route('admin.expenses.index')->with('error', __('This voucher is voided, so it can no longer be edited.'));
    }

    /** A decimal-rupee sum from the database ("8000.50", or a float on SQLite) as integer paisa. */
    private function paisa(mixed $rupees): int
    {
        return Money::parse(is_float($rupees) ? number_format($rupees, 2, '.', '') : (string) ($rupees ?? '0')) ?? 0;
    }
}
