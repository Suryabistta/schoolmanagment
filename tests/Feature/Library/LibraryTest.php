<?php

use App\Models\Book;
use App\Models\BookIssue;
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
        'gender' => \App\Enums\Gender::Male,
        'status' => \App\Enums\StudentStatus::Active,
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
        'gender' => \App\Enums\Gender::Male,
        'status' => \App\Enums\StudentStatus::Active,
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
