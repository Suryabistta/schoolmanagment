<?php

use App\Models\AcademicProgram;
use App\Services\ModuleManager;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => $this->actingAs(editor()));

it('creates a program with an image and shows it on the website', function () {
    Storage::fake('public');

    $this->post('/admin/academic-programs', [
        'name' => 'Primary level', 'grade_range' => 'Grades 1–5', 'summary' => 'Foundations.',
        'description' => '<p>Details</p><script>x</script>', 'status' => 'published',
        'image' => UploadedFile::fake()->image('p.jpg'),
    ])->assertSessionHasNoErrors()->assertRedirect();

    $program = AcademicProgram::firstWhere('slug', 'primary-level');
    expect($program->description)->not->toContain('<script')->and($program->image)->toStartWith("schools/{$this->school->id}/academics/");
    $this->get('/academics')->assertSee('Primary level')->assertSee('Grades 1–5');
    $this->get('/academics/programs/primary-level')->assertOk();
});

it('lists and searches programs', function () {
    AcademicProgram::create(['name' => 'Primary', 'status' => 'published']);
    AcademicProgram::create(['name' => 'Secondary', 'status' => 'draft']);

    $this->get('/admin/academic-programs')->assertOk()->assertSee('Primary')->assertSee('Secondary');
    $this->get('/admin/academic-programs?q=second')->assertSee('Secondary')->assertDontSee('>Primary<', false);
});

it('validates input and rejects non-images', function () {
    $this->post('/admin/academic-programs', [
        'name' => '', 'slug' => 'Not OK', 'status' => 'nope',
        'image' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'),
    ])->assertSessionHasErrors(['name', 'slug', 'status', 'image']);
});

it('updates, toggles status and reorders', function () {
    $a = AcademicProgram::create(['name' => 'Alpha level', 'slug' => 'a', 'status' => 'draft', 'sort_order' => 0]);
    $b = AcademicProgram::create(['name' => 'Beta level', 'status' => 'draft', 'sort_order' => 1]);

    $this->put("/admin/academic-programs/{$a->slug}", ['name' => 'Alpha renamed', 'slug' => 'a', 'status' => 'draft'])->assertSessionHasNoErrors();
    expect($a->fresh()->name)->toBe('Alpha renamed');

    $this->patch("/admin/academic-programs/{$a->slug}/status", ['status' => 'published']);
    expect($a->fresh()->isPublished())->toBeTrue();
    $this->get('/academics')->assertSee('Alpha renamed')->assertDontSee('Beta level');

    $this->patch("/admin/academic-programs/{$b->slug}/move", ['direction' => 'up']);
    expect(AcademicProgram::ordered()->pluck('name')->all())->toBe(['Beta level', 'Alpha renamed']);
});

it('soft-deletes a program', function () {
    $p = AcademicProgram::create(['name' => 'Gone', 'status' => 'published']);
    $this->delete("/admin/academic-programs/{$p->slug}")->assertRedirect('/admin/academic-programs');
    expect(AcademicProgram::withTrashed()->find($p->id)->trashed())->toBeTrue();
});

it('cannot touch another school\'s program', function () {
    $other = $this->makeSchool('other');
    app(CurrentSchool::class)->run($other, fn () => AcademicProgram::create(['name' => 'Theirs']));
    app(CurrentSchool::class)->set($this->school);

    $this->get('/admin/academic-programs/theirs/edit')->assertNotFound();
    $this->put('/admin/academic-programs/theirs', ['name' => 'X', 'status' => 'draft'])->assertNotFound();
    $this->delete('/admin/academic-programs/theirs')->assertNotFound();
});

it('is unavailable when the academics module is off', function () {
    app(ModuleManager::class)->override($this->school, 'academics', false);
    $this->get('/admin/academic-programs')->assertNotFound();
});

it('renders the list, create and edit pages', function () {
    $p = AcademicProgram::create(['name' => 'Primary', 'status' => 'published']);
    $this->get('/admin/academic-programs')->assertOk();
    $this->get('/admin/academic-programs/create')->assertOk()->assertSee('Add a program');
    $this->get("/admin/academic-programs/{$p->slug}/edit")->assertOk()->assertSee('View on website');
});
