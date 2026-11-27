<?php

use App\Models\Conversation;
use App\Models\ExamTerm;
use App\Models\Guardian;
use App\Models\Homework;
use App\Models\Section;
use App\Models\StaffMember;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Services\IdCards\StudentIdLink;
use App\Services\Messaging\ConversationService;
use App\Services\SchoolManagement\StudentService;
use App\Tenancy\SchoolScope;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

/** A new Grade 5 A student (in a fresh school structure) with an uploaded passport photo. */
function studentWithPhoto(string $first = 'Asha'): Student
{
    $s = schoolStructure();

    return app(StudentService::class)->create(
        ['first_name' => $first, 'last_name' => 'Testkumar', 'gender' => 'female', 'admitted_on' => '2026-04-20', 'status' => 'active'],
        [],
        ['academic_year_id' => $s['year']->id, 'section_id' => $s['g5a']->id],
        UploadedFile::fake()->image('asha.jpg', 300, 400),
    );
}

/** The class teacher of the section, signed in to the app or the admin panel as a teacher. */
function mediaClassTeacher(Section $section): User
{
    $teacher = teacher();
    $section->update(['class_teacher_id' => StaffMember::create(['name' => 'Gita Miss', 'user_id' => $teacher->id, 'status' => 'active'])->id]);

    return $teacher;
}

/** A guardian of the student who can sign in to the app. */
function guardianOf(Student $student): Guardian
{
    $guardian = Guardian::create(['name' => 'Ram Testkumar', 'phone' => '9811111111']);
    $student->guardians()->attach($guardian->id, ['relation' => 'father', 'is_primary' => true, 'school_id' => $student->school_id]);

    return $guardian;
}

describe('student photos', function () {
    it('stores an uploaded student photo on the private disk only', function () {
        Storage::fake('local');
        Storage::fake('public');

        $student = studentWithPhoto();

        Storage::disk('local')->assertExists($student->photo);
        expect(Storage::disk('public')->allFiles())->toBe([]);
    });

    it('shows the photo in the admin panel to staff who may see the student', function () {
        Storage::fake('local');
        $student = studentWithPhoto();

        $response = $this->actingAs(schoolAdmin())->get($student->photoUrl());

        $response->assertOk()->assertHeader('Content-Type', 'image/webp');
        expect($response->streamedContent())->toBe(Storage::disk('local')->get($student->photo));
    });

    it('sends visitors who are not signed in to the login page', function () {
        Storage::fake('local');
        $student = studentWithPhoto();

        $this->get($student->photoUrl())->assertRedirect(route('admin.login'));
    });

    it('forbids a teacher who does not teach the student', function () {
        Storage::fake('local');
        $student = studentWithPhoto();

        $this->actingAs(teacher())->get($student->photoUrl())->assertForbidden();
    });

    it('does not find another school\'s student photo', function () {
        Storage::fake('local');
        $this->actAsSchool($this->makeSchool('everest'));
        $foreign = studentWithPhoto('Foreign');
        $this->actAsSchool($this->school);

        $this->actingAs(schoolAdmin())->get("/admin/students/{$foreign->id}/photo")->assertNotFound();
    });

    it('serves the photo through a signed link that expires within the hour', function () {
        Storage::fake('local');
        $this->travelTo('2026-11-27 10:10:00');
        $student = studentWithPhoto();
        $url = $student->signedPhotoUrl();

        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->travelTo('2026-11-27 10:59:00');
        $this->get($url)->assertOk();
        $this->travelTo('2026-11-27 11:00:01');
        $this->get($url)->assertForbidden();
        $this->get(route('media.student-photo', $student))->assertForbidden(); // not signed
    });

    it('does not serve a signed link on another school\'s host', function () {
        Storage::fake('local');
        $this->makeSchool('everest');
        $url = studentWithPhoto()->signedPhotoUrl();

        $this->get(str_replace('//test.localhost/', '//everest.localhost/', $url))->assertForbidden(); // its signature is for this school's hosts only
    });

    it('gives the app a signed photo link on the digital ID card', function () {
        Storage::fake('local');
        $student = studentWithPhoto();
        Sanctum::actingAs(guardianOf($student), ['portal']);

        $photoUrl = $this->getJson('/api/v1/portal/id-card?student='.$student->id)->assertOk()->json('data.photo_url');

        expect($photoUrl)->toContain('/media/student-photo/')->toContain('signature=');
        $this->get($photoUrl)->assertOk();
    });

    it('shows the photo on the public ID-card check page through a signed link', function () {
        Storage::fake('local');
        $student = studentWithPhoto();
        $html = $this->get(app(StudentIdLink::class)->url($student->currentEnrollment))->assertOk()->getContent();

        preg_match('/<img src="([^"]+student-photo[^"]+)"/', $html, $match);

        expect($match)->toHaveCount(2);
        $this->get(html_entity_decode($match[1]))->assertOk();
    });

    it('embeds the photo in admit card PDFs as a data URI', function () {
        Storage::fake('local');
        $student = studentWithPhoto();
        $enrollment = $student->currentEnrollment->load(['student', 'section.schoolClass']);

        $html = view('pdf.admit-card', [
            'term' => new ExamTerm(['name' => 'First Terminal']),
            'cards' => collect([['enrollment' => $enrollment, 'qr' => 'https://test.localhost/verify']]),
            'schedule' => collect(),
        ])->render();

        expect($html)->toContain('<img src="data:image/webp;base64,')->not->toContain('/storage/schools/');
    });
});

describe('chat photos', function () {
    beforeEach(function () {
        $this->travelTo(today()->setTime(11, 0)); // outside quiet hours
    });

    it('stores a parent\'s chat photo privately and gives the app a signed link', function () {
        Storage::fake('local');
        Storage::fake('public');
        $s = schoolStructure();
        $child = makeStudent('Sita', $s['g5a'], $s['year']);
        $parent = guardianOf($child);
        mediaClassTeacher($s['g5a']);
        Sanctum::actingAs($parent, ['portal']);

        $id = $this->post('/api/v1/portal/messages', ['student' => $child->id, 'photo' => UploadedFile::fake()->image('note.jpg', 800, 600)], ['Accept' => 'application/json'])
            ->assertCreated()->json('data.id');
        $photoUrl = $this->getJson("/api/v1/portal/messages/{$id}")->assertOk()->json('data.messages.0.photo_url');

        Storage::disk('local')->assertExists(Conversation::findOrFail($id)->messages()->sole()->attachment);
        expect(Storage::disk('public')->allFiles())->toBe([])
            ->and($photoUrl)->toContain('/media/message-photo/')->toContain('signature=');
        $this->get($photoUrl)->assertOk()->assertHeader('Content-Type', 'image/webp');
    });

    it('shows a chat photo in the admin panel only to staff who may read the conversation', function () {
        Storage::fake('local');
        $s = schoolStructure();
        $child = makeStudent('Sita', $s['g5a'], $s['year']);
        $teacher = mediaClassTeacher($s['g5a']);
        $path = "schools/{$this->school->id}/messages/note.webp";
        Storage::disk('local')->put($path, 'photo-bytes');
        $conversation = app(ConversationService::class)->startByGuardian(guardianOf($child), $child, '', null, $path);
        $message = $conversation->messages()->sole();

        $this->actingAs($teacher)->get($message->attachmentUrl())->assertOk();
        $this->actingAs(schoolAdmin())->get($message->attachmentUrl())->assertOk();
        $this->actingAs(teacher())->get($message->attachmentUrl())->assertForbidden();
    });

    it('does not serve a message through another conversation\'s address', function () {
        Storage::fake('local');
        $s = schoolStructure();
        $child = makeStudent('Sita', $s['g5a'], $s['year']);
        $teacher = mediaClassTeacher($s['g5a']);
        $path = "schools/{$this->school->id}/messages/note.webp";
        Storage::disk('local')->put($path, 'photo-bytes');
        $first = app(ConversationService::class)->startByGuardian(guardianOf($child), $child, '', null, $path);
        $sibling = makeStudent('Mina', $s['g5a'], $s['year']);
        $mine = Conversation::create(['student_id' => $sibling->id, 'guardian_id' => $first->guardian_id, 'user_id' => $teacher->id, 'last_message_at' => now()]);

        $this->actingAs($teacher)->get(route('admin.messages.photo', ['conversation' => $mine->id, 'message' => $first->messages()->sole()->id]))->assertNotFound();
    });
});

describe('homework files', function () {
    it('serves homework files to staff in the admin panel and to the app through a signed link', function () {
        Storage::fake('local');
        $s = schoolStructure();
        $child = makeStudent('Sita', $s['g5a'], $s['year']);
        $subject = Subject::create(['school_class_id' => $s['g5']->id, 'name' => 'Maths', 'credit_hours' => 4, 'theory_full_marks' => 100, 'theory_pass_marks' => 35]);
        $path = "schools/{$this->school->id}/homework/sheet.pdf";
        Storage::disk('local')->put($path, '%PDF-1.4 worksheet');
        $homework = Homework::create([
            'academic_year_id' => $s['year']->id, 'school_class_id' => $s['g5']->id, 'section_id' => $s['g5a']->id, 'subject_id' => $subject->id,
            'staff_id' => StaffMember::create(['name' => 'Hari Sir', 'status' => 'active'])->id, 'title' => 'Fractions', 'description' => 'Page 45',
            'assigned_on' => today(), 'due_on' => today()->addDays(2), 'attachment' => $path,
        ]);

        $this->get($homework->attachmentUrl())->assertRedirect(route('admin.login'));
        $this->actingAs(teacher())->get($homework->attachmentUrl())->assertOk()->assertHeader('Content-Type', 'application/pdf');

        Sanctum::actingAs(guardianOf($child), ['portal']);
        $url = $this->getJson("/api/v1/homework/{$homework->id}?student={$child->id}")->assertOk()->json('data.attachment_url');
        expect($url)->toContain('/media/homework/')->toContain('signature=');
        $this->get($url)->assertOk();
    });
});

it('does not serve the private disk at /storage', function () {
    Storage::fake('local');
    Storage::disk('local')->put('firebase.json', '{"private_key": "secret"}');

    $this->get('/storage/firebase.json')->assertNotFound();
});

describe('media:make-private', function () {
    it('moves student, chat and homework files to the private disk and leaves website media public', function () {
        Storage::fake('local');
        Storage::fake('public');
        $s = schoolStructure();
        $student = makeStudent('Asha', $s['g5a'], $s['year']);
        mediaClassTeacher($s['g5a']);
        $dir = "schools/{$this->school->id}";
        Storage::disk('public')->put("{$dir}/students/asha.webp", 'photo');
        $student->forceFill(['photo' => "{$dir}/students/asha.webp"])->save();
        Storage::disk('public')->put("{$dir}/messages/note.webp", 'chat');
        app(ConversationService::class)->startByGuardian(guardianOf($student), $student, '', null, "{$dir}/messages/note.webp");
        Storage::disk('public')->put("{$dir}/gallery/1/day.webp", 'gallery');

        $this->artisan('media:make-private')->expectsOutputToContain('Moved 2 file(s)')->assertSuccessful();

        expect(Storage::disk('local')->get("{$dir}/students/asha.webp"))->toBe('photo')
            ->and(Storage::disk('local')->get("{$dir}/messages/note.webp"))->toBe('chat')
            ->and(Storage::disk('public')->allFiles())->toBe(["{$dir}/gallery/1/day.webp"])
            ->and(Student::withoutGlobalScope(SchoolScope::class)->findOrFail($student->id)->photo)->toBe("{$dir}/students/asha.webp");

        $this->artisan('media:make-private')->expectsOutputToContain('Moved 0 file(s)')->assertSuccessful();
    });

    it('only reports what it would move on a dry run', function () {
        Storage::fake('local');
        Storage::fake('public');
        $s = schoolStructure();
        $student = makeStudent('Asha', $s['g5a'], $s['year']);
        $path = "schools/{$this->school->id}/students/asha.webp";
        Storage::disk('public')->put($path, 'photo');
        $student->forceFill(['photo' => $path])->save();

        $this->artisan('media:make-private', ['--dry-run' => true])->expectsOutputToContain('Would move 1 file(s)')->assertSuccessful();

        Storage::disk('public')->assertExists($path);
        Storage::disk('local')->assertMissing($path);
    });
});
