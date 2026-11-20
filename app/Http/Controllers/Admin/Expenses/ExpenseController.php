<?php

namespace App\Http\Controllers\Admin\Expenses;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Fees\FeePayment;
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

    public function summary(): View
    {
        $totalIncome = (float) FeePayment::whereNull('cancelled_at')->sum('amount');
        $totalExpense = (float) Expense::sum('amount');
        $netBalance = $totalIncome - $totalExpense;

        $categoryBreakdown = ExpenseCategory::withSum('expenses', 'amount')
            ->get()
            ->filter(fn ($cat) => (float) ($cat->expenses_sum_amount ?? 0) > 0)
            ->sortByDesc('expenses_sum_amount');

        return view('admin.expenses.summary', [
            'totalIncome' => $totalIncome,
            'totalExpense' => $totalExpense,
            'netBalance' => $netBalance,
            'categoryBreakdown' => $categoryBreakdown,
        ]);
    }
}
