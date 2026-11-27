<?php

namespace App\Http\Controllers\Admin\Library;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Concerns\SchoolRules;
use App\Models\Book;
use App\Models\BookIssue;
use App\Models\StaffMember;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LibraryController extends Controller
{
    use SchoolRules;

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
        $availableBooks = Book::where('available_copies', '>', 0)->orderBy('title')->get();
        $students = Student::active()->orderBy('first_name')->get();
        $staffMembers = StaffMember::orderBy('name')->get();

        return view('admin.library.issue_create', [
            'books' => $availableBooks,
            'students' => $students,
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
            'issued_at' => ['required', 'date'],
            'due_at' => ['required', 'date', 'after_or_equal:issued_at'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $book = Book::findOrFail($validated['book_id']);
        if ($book->available_copies < 1) {
            return back()->withErrors(['book_id' => 'No copies currently available for this book.'])->withInput();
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

    public function returnBook(Request $request, BookIssue $issue): RedirectResponse
    {
        if ($issue->status === 'returned') {
            return back()->with('status', 'Book was already marked returned.');
        }

        $returnedAt = today();
        $fineAmount = 0;

        // Daily late return fine (e.g. Rs. 5 per day overdue)
        if ($returnedAt->gt($issue->due_at)) {
            $overdueDays = abs((int) $returnedAt->diffInDays($issue->due_at));
            $finePerDay = (float) setting('library_fine_per_day', 5.0);
            $fineAmount = $overdueDays * $finePerDay;
        }

        $issue->update([
            'status' => 'returned',
            'returned_at' => $returnedAt,
            'fine_amount' => $fineAmount,
        ]);

        $issue->book->increment('available_copies');

        $msg = 'Book marked returned successfully.';
        if ($fineAmount > 0) {
            $msg .= " Overdue fine of Rs. {$fineAmount} assessed.";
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
