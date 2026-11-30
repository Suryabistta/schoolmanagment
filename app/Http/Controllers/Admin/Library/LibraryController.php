<?php

namespace App\Http\Controllers\Admin\Library;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Concerns\SchoolRules;
use App\Models\Book;
use App\Models\BookIssue;
use App\Models\StaffMember;
use App\Services\Fees\ChargeService;
use App\Services\Fees\FeeSettings;
use App\Services\Fees\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LibraryController extends Controller
{
    use SchoolRules;

    /** How far back an issue may be dated (a book lent before the library went online, entered late). */
    public const MAX_BACKDATED_DAYS = 180;

    public function index(Request $request): View
    {
        $query = Book::query()->latest('id');

        if ($request->filled('search')) {
            $term = '%'.$request->string('search').'%';
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', $term)
                    ->orWhere('author', 'like', $term)
                    ->orWhere('accession_no', 'like', $term)
                    ->orWhere('isbn', 'like', $term);
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->string('category'));
        }

        $books = $query->paginate(15)->withQueryString();

        $stats = [
            'total_titles' => Book::count(),
            'total_copies' => (int) Book::sum('total_copies'),
            'available_copies' => (int) Book::sum('available_copies'),
            'currently_issued' => BookIssue::where('status', 'issued')->count(),
            'overdue_count' => BookIssue::where('status', 'issued')->where('due_at', '<', today())->count(),
        ];

        return view('admin.library.index', [
            'books' => $books,
            'stats' => $stats,
        ]);
    }

    public function create(): View
    {
        return view('admin.library.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'accession_no' => ['required', 'string', 'max:50'],
            'title' => ['required', 'string', 'max:255'],
            'author' => ['required', 'string', 'max:255'],
            'publisher' => ['nullable', 'string', 'max:255'],
            'isbn' => ['nullable', 'string', 'max:50'],
            'category' => ['required', 'string', 'max:100'],
            'rack_no' => ['nullable', 'string', 'max:50'],
            'total_copies' => ['required', 'integer', 'min:1'],
            'price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $validated['available_copies'] = $validated['total_copies'];

        Book::create($validated);

        return redirect()->route('admin.library.index')->with('status', 'Book added to catalog successfully.');
    }

    public function edit(Book $book): View
    {
        return view('admin.library.edit', ['book' => $book]);
    }

    public function update(Request $request, Book $book): RedirectResponse
    {
        $validated = $request->validate([
            'accession_no' => ['required', 'string', 'max:50'],
            'title' => ['required', 'string', 'max:255'],
            'author' => ['required', 'string', 'max:255'],
            'publisher' => ['nullable', 'string', 'max:255'],
            'isbn' => ['nullable', 'string', 'max:50'],
            'category' => ['required', 'string', 'max:100'],
            'rack_no' => ['nullable', 'string', 'max:50'],
            'total_copies' => ['required', 'integer', 'min:1'],
            'price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $diff = $validated['total_copies'] - $book->total_copies;
        $validated['available_copies'] = max(0, $book->available_copies + $diff);

        $book->update($validated);

        return redirect()->route('admin.library.index')->with('status', 'Book details updated successfully.');
    }

    public function issues(Request $request): View
    {
        $query = BookIssue::with(['book', 'student', 'staff'])->latest('id');

        if ($request->filled('status')) {
            if ($request->status === 'overdue') {
                $query->where('status', 'issued')->where('due_at', '<', today());
            } else {
                $query->where('status', $request->status);
            }
        }

        $issues = $query->paginate(20)->withQueryString();

        return view('admin.library.issues', [
            'issues' => $issues,
        ]);
    }

    public function createIssue(): View
    {
        // Students are searched as you type (x-admin.student-picker), not listed: a school can have thousands.
        $availableBooks = Book::where('available_copies', '>', 0)->orderBy('title')->get();
        $staffMembers = StaffMember::orderBy('name')->get();

        return view('admin.library.issue_create', [
            'books' => $availableBooks,
            'staffMembers' => $staffMembers,
        ]);
    }

    public function storeIssue(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'book_id' => ['required', $this->existsInSchool('books')],
            'borrower_type' => ['required', 'in:student,staff'],
            'student_id' => ['required_if:borrower_type,student', 'nullable', $this->existsInSchool('students')],
            'staff_id' => ['required_if:borrower_type,staff', 'nullable', $this->existsInSchool('staff')],
            // Dates bound the fine a late return can post to a student's fees (see returnBook).
            'issued_at' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:'.today()->subDays(self::MAX_BACKDATED_DAYS)->toDateString()],
            'due_at' => ['required', 'date', 'after_or_equal:issued_at'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'student_id.required_if' => __('Choose a student from the list.'),
            'issued_at.before_or_equal' => __('The issue date cannot be in the future.'),
            'issued_at.after_or_equal' => __('The issue date cannot be more than :days days ago.', ['days' => self::MAX_BACKDATED_DAYS]),
            'due_at.after_or_equal' => __('The return date cannot be before the issue date.'),
        ]);
        if (Carbon::parse($validated['due_at'])->gt(Carbon::parse($validated['issued_at'])->addYear())) {
            throw ValidationException::withMessages(['due_at' => __('The return date must be within a year of the issue date.')]);
        }

        $book = Book::findOrFail($validated['book_id']);
        if ($book->available_copies < 1) {
            return back()->withErrors(['book_id' => __('No copies currently available for this book.')])->withInput();
        }

        BookIssue::create([
            'book_id' => $book->id,
            'student_id' => $validated['borrower_type'] === 'student' ? $validated['student_id'] : null,
            'staff_id' => $validated['borrower_type'] === 'staff' ? $validated['staff_id'] : null,
            'issued_at' => $validated['issued_at'],
            'due_at' => $validated['due_at'],
            'status' => 'issued',
            'notes' => $validated['notes'] ?? null,
        ]);

        $book->decrement('available_copies');

        return redirect()->route('admin.library.issues')->with('status', 'Book issued successfully.');
    }

    public function returnBook(Request $request, BookIssue $issue, FeeSettings $feeSettings, ChargeService $charges): RedirectResponse
    {
        if ($issue->status === 'returned') {
            return back()->with('status', 'Book was already marked returned.');
        }

        $returnedAt = today();
        $overdueDays = 0;
        $fine = 0; // paisa

        // Overdue fine per day and the most one return can be fined are set in fee settings (docs/08-FEES.md).
        if ($returnedAt->gt($issue->due_at)) {
            $overdueDays = abs((int) $returnedAt->diffInDays($issue->due_at));
            $fine = min($overdueDays * $feeSettings->libraryFinePerDay(), $feeSettings->libraryFineMaximum());
        }

        $issue->update([
            'status' => 'returned',
            'returned_at' => $returnedAt,
            'fine_amount' => Money::decimal($fine),
        ]);

        $issue->book->increment('available_copies');

        $msg = __('Book marked returned successfully.');
        if ($fine > 0) {
            // A student's fine goes to their fees as a one-off charge, so it shows in dues and is collected at the counter.
            $charge = $issue->student && module_enabled('fees')
                ? $charges->libraryFine($issue->student, $fine, "{$issue->book->title} returned {$overdueDays} days late", $request->user(), $issue)
                : null;
            $msg .= ' '.($charge
                ? __('Overdue fine of :amount added to the student\'s fees (:number).', ['amount' => Money::format($fine), 'number' => $charge->invoice_no])
                : __('Overdue fine of :amount assessed.', ['amount' => Money::format($fine)]));
        }

        return redirect()->route('admin.library.issues')->with('status', $msg);
    }

    public function destroy(Book $book): RedirectResponse
    {
        if ($book->issues()->whereNull('returned_at')->exists()) {
            return back()->with('error', 'Copies of this book are still lent out. Record their return first.');
        }
        $book->delete();

        return redirect()->route('admin.library.index')->with('status', 'Book removed from the catalogue.');
    }
}
