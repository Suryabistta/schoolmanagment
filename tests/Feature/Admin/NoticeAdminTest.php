<?php

use App\Models\Notice;
use App\Models\NoticeCategory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => $this->actingAs(editor()));

function pdfUpload(string $name = 'notice.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << >>\n%%EOF");
}

it('posts a pinned notice with a PDF that the public can download', function () {
    Storage::fake('public');
    $category = NoticeCategory::firstWhere('name', 'Examination');

    $this->post('/admin/notices', [
        'title' => 'Exam routine', 'category_id' => $category->id, 'status' => 'published', 'is_pinned' => 1,
        'attachment' => pdfUpload(),
    ])->assertSessionHasNoErrors();

    $notice = Notice::firstWhere('slug', 'exam-routine');
    expect($notice->is_pinned)->toBeTrue()->and($notice->attachment)->toStartWith("schools/{$this->school->id}/notices/");
    $this->get('/notices/exam-routine/download')->assertOk()->assertDownload('exam-routine.pdf');
});

it('rejects files that are not real PDFs', function (UploadedFile $file) {
    Storage::fake('public');

    $this->post('/admin/notices', ['title' => 'Bad', 'status' => 'draft', 'attachment' => $file])->assertSessionHasErrors('attachment');
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
})->with([
    'php renamed to pdf' => fn () => UploadedFile::fake()->createWithContent('evil.pdf', '<?php system($_GET["c"]); ?>'),
    'image' => fn () => UploadedFile::fake()->image('photo.jpg'),
    'html' => fn () => UploadedFile::fake()->createWithContent('page.html', '<html><script>alert(1)</script></html>'),
]);

it('removes an attachment', function () {
    Storage::fake('public');
    $this->post('/admin/notices', ['title' => 'With file', 'status' => 'draft', 'attachment' => pdfUpload()]);
    $notice = Notice::firstWhere('slug', 'with-file');
    $path = $notice->attachment;

    $this->put("/admin/notices/{$notice->slug}", ['title' => 'With file', 'status' => 'draft', 'remove_attachment' => 1]);

    expect($notice->fresh()->attachment)->toBeNull();
    Storage::disk('public')->assertMissing($path);
});

it('filters expired notices in the admin list', function () {
    Notice::create(['title' => 'Old one', 'status' => 'published', 'published_at' => now()->subMonth(), 'expires_at' => today()->subDay()]);
    Notice::create(['title' => 'Current one', 'status' => 'published', 'published_at' => now()->subDay()]);

    $this->get('/admin/notices?status=expired')->assertSee('Old one')->assertDontSee('Current one');
    $this->get('/admin/notices')->assertSee('Expired');
});

it('publishes a draft from the list', function () {
    $notice = Notice::create(['title' => 'Holiday', 'status' => 'draft']);

    $this->patch("/admin/notices/{$notice->slug}/status", ['status' => 'published']);

    expect($notice->fresh()->isPublished())->toBeTrue();
    $this->get('/notices')->assertSee('Holiday');
});
