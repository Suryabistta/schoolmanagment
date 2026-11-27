<?php

use App\Enums\Gender;
use App\Enums\StudentStatus;
use App\Models\Book;
use App\Models\BookIssue;
use App\Models\StaffMember;
use App\Models\Student;
use App\Services\ModuleManager;

beforeEach(function () {
    $this->s = schoolStructure();
});

it('blocks access when library module is disabled', function () {
    app(ModuleManager::class)->override(current_school(), 'library', false);
    $this->actingAs(schoolAdmin());

    $this->get(route('admin.library.index'))->assertNotFound();
});

it('allows admin to view catalog and create a new book', function () {
    $this->actingAs(schoolAdmin());

    $this->get(route('admin.library.index'))
        ->assertOk()
        ->assertSee('Library Management')
        ->assertSee('Add Book');

    $this->post(route('admin.library.store'), [
        'accession_no' => 'LIB-1001',
        'title' => 'Muna Madan',
        'author' => 'Laxmi Prasad Devkota',
        'category' => 'Nepali Literature',
        'rack_no' => 'R-1',
        'total_copies' => 5,
        'price' => 350.00,
    ])->assertRedirect(route('admin.library.index'))
        ->assertSessionHas('status');

    $this->assertDatabaseHas('books', [
        'accession_no' => 'LIB-1001',
        'title' => 'Muna Madan',
        'total_copies' => 5,
        'available_copies' => 5,
    ]);
});

it('issues a book to a student and decrements available copies', function () {
    $this->actingAs(schoolAdmin());

    $book = Book::create([
        'accession_no' => 'LIB-1002',
        'title' => 'Basic Science Grade 9',
        'author' => 'CDC Nepal',
        'category' => 'Textbook',
        'total_copies' => 3,
        'available_copies' => 3,
    ]);

    $student = Student::create([
        'admission_no' => 'ADM-500',
        'first_name' => 'Dipesh',
        'last_name' => 'Tamang',
        'gender' => Gender::Male,
        'status' => StudentStatus::Active,
        'admitted_on' => '2026-04-14',
    ]);

    $this->post(route('admin.library.issues.store'), [
        'book_id' => $book->id,
        'borrower_type' => 'student',
        'student_id' => $student->id,
        'issued_at' => today()->toDateString(),
        'due_at' => today()->addDays(14)->toDateString(),
    ])->assertRedirect(route('admin.library.issues'))
        ->assertSessionHas('status');

    expect($book->fresh()->available_copies)->toBe(2);

    $this->assertDatabaseHas('book_issues', [
        'book_id' => $book->id,
        'student_id' => $student->id,
        'status' => 'issued',
    ]);
});

it('marks a book returned and calculates overdue fine if late', function () {
    $this->actingAs(schoolAdmin());

    $book = Book::create([
        'accession_no' => 'LIB-1003',
        'title' => 'Advanced Mathematics',
        'author' => 'Sukunda Pustak',
        'category' => 'Reference',
        'total_copies' => 2,
        'available_copies' => 1,
    ]);

    $student = Student::create([
        'admission_no' => 'ADM-501',
        'first_name' => 'Suman',
        'last_name' => 'Karki',
        'gender' => Gender::Male,
        'status' => StudentStatus::Active,
        'admitted_on' => '2026-04-14',
    ]);

    // Issued 20 days ago, due 6 days ago (overdue by 6 days)
    $issue = BookIssue::create([
        'book_id' => $book->id,
        'student_id' => $student->id,
        'issued_at' => today()->subDays(20),
        'due_at' => today()->subDays(6),
        'status' => 'issued',
    ]);

    $this->post(route('admin.library.issues.return', $issue))
        ->assertRedirect(route('admin.library.issues'))
        ->assertSessionHas('status');

    $freshIssue = $issue->fresh();
    expect($freshIssue->status)->toBe('returned');
    expect((float) $freshIssue->fine_amount)->toBe(30.0); // 6 days * 5 Rs = 30 Rs
    expect($book->fresh()->available_copies)->toBe(2);
});

it('issues a book to a staff member', function () {
    $this->actingAs(schoolAdmin());
    $book = Book::create(['accession_no' => 'LIB-2001', 'title' => 'Teaching Methods', 'author' => 'CDC Nepal', 'category' => 'Reference', 'total_copies' => 1, 'available_copies' => 1]);
    $staff = StaffMember::create(['name' => 'Gita Karki', 'designation' => 'Teacher', 'status' => 'active']);

    $this->post(route('admin.library.issues.store'), [
        'book_id' => $book->id,
        'borrower_type' => 'staff',
        'staff_id' => $staff->id,
        'issued_at' => today()->toDateString(),
        'due_at' => today()->addDays(30)->toDateString(),
    ])->assertRedirect(route('admin.library.issues'))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('book_issues', ['book_id' => $book->id, 'staff_id' => $staff->id, 'student_id' => null, 'status' => 'issued']);
    expect($book->fresh()->available_copies)->toBe(0);
});

it('rejects issuing a book to another school\'s borrower or from its catalogue', function (string $borrowerType, string $field, string $message) {
    $other = $this->makeSchool('everest');
    $this->actAsSchool($other);
    $os = schoolStructure();
    $foreign = [
        'student_id' => makeStudent('Foreign', $os['g5a'], $os['year'])->id,
        'staff_id' => StaffMember::create(['name' => 'Foreign Staff', 'status' => 'active'])->id,
        'book_id' => Book::create(['accession_no' => 'EV-1', 'title' => 'Foreign Book', 'author' => 'X', 'category' => 'Y', 'total_copies' => 1, 'available_copies' => 1])->id,
    ];
    $this->actAsSchool($this->school);
    $book = Book::create(['accession_no' => 'LIB-2002', 'title' => 'Our Book', 'author' => 'X', 'category' => 'Y', 'total_copies' => 1, 'available_copies' => 1]);
    $borrower = [
        'student_id' => makeStudent('Asha', $this->s['g5a'], $this->s['year'])->id,
        'staff_id' => StaffMember::create(['name' => 'Our Staff', 'status' => 'active'])->id,
    ];

    $this->actingAs(schoolAdmin())->post(route('admin.library.issues.store'), [
        'book_id' => $book->id,
        'borrower_type' => $borrowerType,
        $borrowerType.'_id' => $borrower[$borrowerType.'_id'],
        'issued_at' => today()->toDateString(),
        'due_at' => today()->addDays(14)->toDateString(),
        ...[$field => $foreign[$field]],
    ])->assertSessionHasErrors([$field => $message]);

    expect(BookIssue::withoutGlobalScopes()->count())->toBe(0);
})->with([
    'student' => ['student', 'student_id', 'The selected student is invalid.'],
    'staff' => ['staff', 'staff_id', 'The selected staff member is invalid.'],
    'book' => ['student', 'book_id', 'The selected book id is invalid.'],
]);

it('refuses issue and return dates that would let a late return post an outsized fine', function (Closure $dates, string $field, string $message) {
    $book = Book::create(['accession_no' => 'LIB-3001', 'title' => 'Muna Madan', 'author' => 'Laxmi Prasad Devkota', 'category' => 'Nepali Literature', 'total_copies' => 1, 'available_copies' => 1]);
    $student = makeStudent('Asha', $this->s['g5a'], $this->s['year']);

    $this->actingAs(teacher())->post(route('admin.library.issues.store'), [
        'book_id' => $book->id, 'borrower_type' => 'student', 'student_id' => $student->id, ...$dates(),
    ])->assertSessionHasErrors([$field => $message]);

    expect(BookIssue::count())->toBe(0)
        ->and($book->fresh()->available_copies)->toBe(1);
})->with([
    'backdated years (the review probe)' => [fn () => ['issued_at' => '2000-01-01', 'due_at' => '2000-01-01'], 'issued_at', 'The issue date cannot be more than 180 days ago.'],
    'issued 181 days ago' => [fn () => ['issued_at' => today()->subDays(181)->toDateString(), 'due_at' => today()->toDateString()], 'issued_at', 'The issue date cannot be more than 180 days ago.'],
    'issued tomorrow' => [fn () => ['issued_at' => today()->addDay()->toDateString(), 'due_at' => today()->addDays(14)->toDateString()], 'issued_at', 'The issue date cannot be in the future.'],
    'due before it was issued' => [fn () => ['issued_at' => today()->toDateString(), 'due_at' => today()->subDay()->toDateString()], 'due_at', 'The return date cannot be before the issue date.'],
    'due more than a year after it was issued' => [fn () => ['issued_at' => today()->toDateString(), 'due_at' => today()->addYear()->addDay()->toDateString()], 'due_at', 'The return date must be within a year of the issue date.'],
]);

it('accepts an issue dated 180 days back and due a year after it was issued', function () {
    $book = Book::create(['accession_no' => 'LIB-3002', 'title' => 'Muna Madan', 'author' => 'Laxmi Prasad Devkota', 'category' => 'Nepali Literature', 'total_copies' => 1, 'available_copies' => 1]);
    $student = makeStudent('Asha', $this->s['g5a'], $this->s['year']);
    $issuedAt = today()->subDays(180);

    $this->actingAs(teacher())->post(route('admin.library.issues.store'), [
        'book_id' => $book->id, 'borrower_type' => 'student', 'student_id' => $student->id,
        'issued_at' => $issuedAt->toDateString(), 'due_at' => $issuedAt->copy()->addYear()->toDateString(),
    ])->assertRedirect(route('admin.library.issues'))->assertSessionHasNoErrors();

    expect(BookIssue::sole()->due_at->toDateString())->toBe($issuedAt->copy()->addYear()->toDateString());
});
