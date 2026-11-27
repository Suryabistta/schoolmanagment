<?php

namespace App\Http\Controllers\Admin\Expenses;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Fees\FeePayment;
use App\Services\Fees\BsCalendar;
use App\Services\Fees\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExpenseController extends Controller
{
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

        $stats = [
            'total_expenses_amount' => (float) Expense::sum('amount'),
            'total_vouchers' => Expense::count(),
            'this_month_amount' => (float) Expense::whereBetween('date', [today()->startOfMonth(), today()->endOfMonth()])->sum('amount'),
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
            'nextVoucher' => $nextVoucher,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'voucher_no' => ['required', 'string', 'max:50'],
            'date' => ['required', 'date'],
            'expense_category_id' => ['required', 'exists:expense_categories,id'],
            'amount' => ['required', 'numeric', 'min:1'],
            'payment_mode' => ['required', 'in:cash,bank_transfer,cheque,esewa,khalti'],
            'paid_to' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $validated['created_by'] = $request->user()->id;

        Expense::create($validated);

        return redirect()->route('admin.expenses.index')->with('status', 'Expense recorded successfully.');
    }

    public function categories(): View
    {
        $categories = ExpenseCategory::withCount('expenses')->withSum('expenses', 'amount')->orderBy('name')->get();

        return view('admin.expenses.categories', [
            'categories' => $categories,
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['nullable', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        ExpenseCategory::create($validated);

        return redirect()->route('admin.expenses.categories')->with('status', 'Expense category created successfully.');
    }

    /**
     * Fee income against expenses for one Nepali fiscal year (from 1 Shrawan; the current one by default).
     * Both sides are worked in integer paisa: fee receipts are stored in paisa, expenses in decimal rupees.
     */
    public function summary(Request $request): View
    {
        $fiscalYears = BsCalendar::recentFiscalYears();
        $fiscalYear = in_array($request->query('fiscal_year'), $fiscalYears, true) ? $request->query('fiscal_year') : $fiscalYears[0];
        [$from, $to] = BsCalendar::fiscalYearRange($fiscalYear) ?? [today()->startOfYear(), today()->endOfYear()];
        // whereDate: SQLite keeps date columns as "Y-m-d 00:00:00", which a plain BETWEEN on the last day misses.
        $inPeriod = fn ($query) => $query->whereDate('date', '>=', $from->toDateString())->whereDate('date', '<=', $to->toDateString());

        // Only money really received: no cancelled, pending, rejected or TEST (sandbox) receipts.
        $totalIncome = (int) FeePayment::counted()->where('fiscal_year', $fiscalYear)->sum('amount');
        $totalExpense = $this->paisa(Expense::where($inPeriod)->sum('amount'));

        $categoryBreakdown = ExpenseCategory::withSum(['expenses' => $inPeriod], 'amount')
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
            'totalIncome' => $totalIncome,
            'totalExpense' => $totalExpense,
            'netBalance' => $totalIncome - $totalExpense,
            'categoryBreakdown' => $categoryBreakdown,
        ]);
    }

    /** A decimal-rupee sum from the database ("8000.50", or a float on SQLite) as integer paisa. */
    private function paisa(mixed $rupees): int
    {
        return Money::parse(is_float($rupees) ? number_format($rupees, 2, '.', '') : (string) ($rupees ?? '0')) ?? 0;
    }
}
