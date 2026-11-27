<?php

use App\Models\SchoolClass;
use App\Models\Subject;
use App\Services\Exams\SubjectSetup;
use Illuminate\Http\UploadedFile;

beforeEach(function () {
    $this->s = schoolStructure();
    $this->g9 = SchoolClass::create(['name' => 'Grade 9', 'sort_order' => 9]);
    $this->g11 = SchoolClass::create(['name' => 'Grade 11', 'stream' => 'science', 'sort_order' => 11]);
});

function subjectsCsv(array $rows): UploadedFile
{
    return UploadedFile::fake()->createWithContent('subjects.csv', implode("\n", array_map(fn ($r) => implode(',', $r), $rows))."\n");
}

it('suggests the preset that fits the class and shows it for review', function (string $class, string $preset, string $subject) {
    $id = match ($class) {
        'g5' => $this->s['g5']->id, 'g9' => $this->g9->id, 'g11' => $this->g11->id
    };

    $this->actingAs(schoolAdmin())->get(route('admin.exams.subjects.presets', ['class' => $id]))
        ->assertOk()
        ->assertSee('<option value="'.$preset.'" selected', false)
        ->assertSee($subject)
        ->assertSee('Check against your curriculum.');
})->with([
    'grade 5' => ['g5', 'basic_4_5', 'Science and Technology'],
    'grade 9' => ['g9', 'secondary_9_10', 'Optional Mathematics'],
    'grade 11 science' => ['g11', 'neb_science', 'Physics'],
]);

it('adds the ticked subjects in one go, skipping ones the class already has', function () {
    Subject::create(['school_class_id' => $this->g9->id, 'name' => 'english', 'credit_hours' => 4, 'theory_full_marks' => 100, 'theory_pass_marks' => 35]);
    $rows = collect(app(SubjectSetup::class)->presetRows('secondary_9_10'))->map(fn ($r) => [...$r, 'include' => '1'])->all();
    $rows[] = ['include' => '1', 'name' => '', 'credit_hours' => '', 'theory_full_marks' => 100]; // blank extra row: ignored
    $rows[] = ['name' => 'Moral Education', 'credit_hours' => 2, 'theory_full_marks' => 50];      // not ticked

    $this->actingAs(schoolAdmin())->post(route('admin.exams.subjects.presets.store'), ['school_class_id' => $this->g9->id, 'rows' => $rows])
        ->assertRedirect(route('admin.exams.subjects.index', ['class' => $this->g9->id]))
        ->assertSessionHas('success', 'Added 9 subjects to Grade 9. 1 were already there and were skipped.');

    expect(Subject::where('school_class_id', $this->g9->id)->count())->toBe(10)
        ->and(Subject::where('name', 'Moral Education')->exists())->toBeFalse()
        ->and(Subject::where('name', 'Science and Technology')->first()->only(['theory_full_marks', 'theory_pass_marks', 'practical_full_marks', 'practical_pass_marks', 'credit_hours']))
        ->toBe(['theory_full_marks' => 75.0, 'theory_pass_marks' => 26.25, 'practical_full_marks' => 25.0, 'practical_pass_marks' => 8.75, 'credit_hours' => 5.0])
        ->and(Subject::where('name', 'Optional Mathematics')->first())->isInGroup()->toBeTrue()->elective_group->toBe('Optional I')->elective_picks->toBe(1);
});

it('rejects preset rows with impossible marks, and an empty selection', function () {
    $this->actingAs(schoolAdmin());

    $this->post(route('admin.exams.subjects.presets.store'), ['school_class_id' => $this->g9->id, 'rows' => [
        3 => ['include' => '1', 'name' => 'Maths', 'credit_hours' => 4, 'theory_full_marks' => 0],
    ]])->assertSessionHasErrors('rows.3.theory_full_marks');
    $this->post(route('admin.exams.subjects.presets.store'), ['school_class_id' => $this->g9->id, 'rows' => [
        ['name' => 'Maths', 'credit_hours' => 4, 'theory_full_marks' => 100],
    ]])->assertSessionHasErrors(['rows' => 'Tick at least one subject to add.']);

    expect(Subject::count())->toBe(0);
});

it('copies a class\'s subjects to other classes without duplicating', function () {
    Subject::create(['school_class_id' => $this->s['g5']->id, 'name' => 'English', 'credit_hours' => 4, 'theory_full_marks' => 100, 'theory_pass_marks' => 40, 'sort_order' => 1]);
    Subject::create(['school_class_id' => $this->s['g5']->id, 'name' => 'Optional Mathematics', 'kind' => 'elective', 'elective_group' => 'Optional I', 'elective_picks' => 1, 'credit_hours' => 4, 'theory_full_marks' => 100, 'theory_pass_marks' => 35, 'sort_order' => 2]);
    Subject::create(['school_class_id' => $this->s['g6']->id, 'name' => 'English', 'credit_hours' => 5, 'theory_full_marks' => 100, 'theory_pass_marks' => 35]);
    $this->actingAs(schoolAdmin());

    $this->post(route('admin.exams.subjects.copy.store'), ['from_class_id' => $this->s['g5']->id])->assertSessionHasErrors(['to_class_ids' => 'Choose at least one class to copy to.']);
    $this->post(route('admin.exams.subjects.copy.store'), ['from_class_id' => $this->s['g5']->id, 'to_class_ids' => [$this->s['g5']->id, $this->s['g6']->id, $this->g9->id]])
        ->assertSessionHas('success', 'Copied 3 subjects from Grade 5. 1 already existed and were left as they are.');

    expect(Subject::where('school_class_id', $this->s['g5']->id)->count())->toBe(2)
        ->and(Subject::where('school_class_id', $this->s['g6']->id)->where('name', 'English')->sole()->credit_hours)->toBe(5.0)
        ->and(Subject::where('school_class_id', $this->g9->id)->where('name', 'English')->sole()->theory_pass_marks)->toBe(40.0)
        ->and(Subject::where('school_class_id', $this->g9->id)->where('name', 'Optional Mathematics')->sole()->elective_group)->toBe('Optional I');
});

it('imports subjects from CSV all-or-nothing and skips ones already there', function () {
    Subject::create(['school_class_id' => $this->s['g5']->id, 'name' => 'English Language', 'code' => 'eng', 'credit_hours' => 4, 'theory_full_marks' => 100, 'theory_pass_marks' => 35]);
    $header = ['class', 'name', 'code', 'kind', 'elective_group', 'elective_picks', 'credit_hours', 'theory_full_marks', 'theory_pass_marks', 'practical_full_marks'];
    $this->actingAs(schoolAdmin());

    $this->post(route('admin.exams.subjects.import.store'), ['file' => subjectsCsv([$header,
        ['Grade 9', 'Science and Technology', '', '', '', '', 5, 75, '', 25],
        ['Grade 99', 'Nepali', '', '', '', '', 4, 100, '', 0],
        ['Grade 9', 'Maths', '', '', '', '', 4, 100, 120, 0],
        ['Grade 9', 'science and technology', '', '', '', '', 5, 75, '', 25],
    ])])->assertSessionHas('import_errors', fn ($errors) => in_array('Row 3: no class called "Grade 99".', $errors, true)
        && in_array('Row 5: repeats row 2.', $errors, true)
        && collect($errors)->contains(fn ($e) => str_starts_with($e, 'Row 4: The theory pass marks field must be less than or equal to')));
    expect(Subject::count())->toBe(1);

    $this->post(route('admin.exams.subjects.import.store'), ['file' => subjectsCsv([$header,
        ['Grade 9', 'Science and Technology', '', 'compulsory', '', '', 5, 75, '', 25],
        ['Grade 11 (Science)', 'Biology', '', 'elective', 'Biology or Computer', 1, 5, 75, '', 25],
        ['Grade 5', 'English', 'ENG', '', '', '', 4, 100, '', 0], // same code as English Language
    ])])->assertRedirect(route('admin.exams.subjects.index'))->assertSessionHas('success', 'Imported 2 subjects. 1 already existed and were skipped.');

    expect(Subject::where('school_class_id', $this->g9->id)->sole())->theory_pass_marks->toBe(26.25)->practical_pass_marks->toBe(8.75)
        ->and(Subject::where('name', 'Biology')->sole())->school_class_id->toBe($this->g11->id)->isInGroup()->toBeTrue();
});

it('downloads the subject template and an export in the import format', function () {
    Subject::create(['school_class_id' => $this->s['g5']->id, 'name' => 'English', 'name_np' => 'अङ्ग्रेजी', 'credit_hours' => 4, 'theory_full_marks' => 100, 'theory_pass_marks' => 35]);
    $this->actingAs(schoolAdmin());

    expect($this->get(route('admin.exams.subjects.import', ['template' => 1]))->assertOk()->streamedContent())
        ->toStartWith("\xEF\xBB\xBF".implode(',', SubjectSetup::COLUMNS));
    expect($this->get(route('admin.exams.subjects.import', ['export' => 1]))->assertOk()->streamedContent())
        ->toContain('"Grade 5",English,अङ्ग्रेजी,,compulsory,,,4,100,35,0,0,0');
});

it('keeps subject setup to school admins', function () {
    $this->actingAs(teacher());
    $this->get(route('admin.exams.subjects.presets'))->assertForbidden();
    $this->post(route('admin.exams.subjects.import.store'))->assertForbidden();
    $this->post(route('admin.exams.subjects.copy.store'))->assertForbidden();
});

it('shows elective groups on the subject pages and warns about a group with too few subjects', function () {
    $optional = Subject::create(['school_class_id' => $this->g9->id, 'name' => 'Optional Mathematics', 'kind' => 'elective', 'elective_group' => 'Optional I', 'elective_picks' => 2, 'credit_hours' => 4, 'theory_full_marks' => 100, 'theory_pass_marks' => 35]);
    $this->actingAs(schoolAdmin());

    $this->get(route('admin.exams.subjects.index', ['class' => $this->g9->id]))->assertOk()
        ->assertSee('Optional I · pick 2')->assertSee('0 students take it')
        ->assertSee('Optional I asks students to pick 2 subjects but has only 1.');
    $this->get(route('admin.exams.subjects.edit', $optional))->assertOk()->assertSee('Elective group')->assertSee('value="Optional I"', false);
    $this->get(route('admin.exams.subjects.create'))->assertOk()->assertSee('Students pick');
    $this->get(route('admin.exams.subjects.copy', ['from' => $this->g9->id]))->assertOk()->assertSee('Grade 9 (1 subject)');
    $this->get(route('admin.exams.subjects.import'))->assertOk()->assertSee('elective_picks');
    $this->get(route('admin.exams.subjects.presets'))->assertOk()->assertSee('Pick the class to add subjects to.');
});
