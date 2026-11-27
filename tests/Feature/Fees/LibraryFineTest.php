<?php

use App\Enums\Fees\InvoiceKind;
use App\Models\Book;
use App\Models\BookIssue;
use App\Models\Fees\FeeInvoice;
use App\Services\Fees\FeeSettings;
use App\Services\ModuleManager;

beforeEach(function () {
    $this->travelTo('2026-11-27 10:00:00');
    app(ModuleManager::class)->override($this->school, 'fees', true);
});

/** Asha borrowed a book due back 3 days ago. */
function lateBookIssue(): BookIssue
{
    $s = schoolStructure();
    $student = makeStudent('Asha', $s['g5a'], $s['year'], 1);
    $book = Book::create(['accession_no' => 'LIB-77', 'title' => 'Hamro Nepal', 'author' => 'CDC Nepal', 'category' => 'Textbook', 'total_copies' => 1, 'available_copies' => 0]);

    return BookIssue::create(['book_id' => $book->id, 'student_id' => $student->id, 'issued_at' => '2026-11-10', 'due_at' => '2026-11-24', 'status' => 'issued']);
}

it('posts a late return fine at the fee settings rate to the student\'s dues', function () {
    $issue = lateBookIssue();
    app(FeeSettings::class)->save(['fees_library_fine_per_day' => '1000']);

    $this->actingAs(schoolAdmin())->post(route('admin.library.issues.return', $issue))->assertRedirect();

    $charge = FeeInvoice::sole();
    expect((float) $issue->fresh()->fine_amount)->toBe(30.0)
        ->and($charge)->kind->toBe(InvoiceKind::Charge)->amount->toBe(3000)->student_id->toBe($issue->student_id)
        ->description->toBe('Library fine: Hamro Nepal returned 3 days late')
        ->and($charge->items()->sole()->description)->toBe('Library fine: Hamro Nepal returned 3 days late');
});

it('only assesses the fine while the fees module is off', function () {
    $issue = lateBookIssue();
    app(ModuleManager::class)->override($this->school, 'fees', false);

    $this->actingAs(schoolAdmin())->post(route('admin.library.issues.return', $issue))
        ->assertSessionHas('status', 'Book marked returned successfully. Overdue fine of रु 15.00 assessed.');

    expect(FeeInvoice::count())->toBe(0);
});
