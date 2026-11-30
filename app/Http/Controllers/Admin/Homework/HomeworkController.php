<?php

namespace App\Http\Controllers\Admin\Homework;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Homework;
use App\Models\HomeworkSubmission;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StaffMember;
use App\Models\Subject;
use App\Rules\ImagePixelLimit;
use App\Services\Homework\HomeworkService;
use App\Services\Homework\HomeworkSubmissions;
use App\Services\MediaService;
use App\Services\SchoolManagement\Roster;
use App\Support\NepaliDate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class HomeworkController extends Controller
{
    public function __construct(
        protected Roster $roster,
        protected MediaService $media,
    ) {}

    public function index(Request $request): View
    {
        $year = $request->filled('academic_year_id')
            ? AcademicYear::findOrFail($request->integer('academic_year_id'))
            : $this->roster->currentYear();

        $query = Homework::query()->with(['schoolClass', 'section', 'subject', 'teacher']);

        if ($year) {
            $query->where('academic_year_id', $year->id);
        }

        if ($request->filled('school_class_id')) {
            $query->where('school_class_id', $request->integer('school_class_id'));
        }

        if ($request->filled('section_id')) {
            $query->where('section_id', $request->integer('section_id'));
        }

        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->integer('subject_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('search')) {
            $search = '%'.$request->string('search').'%';
            $query->where(fn ($q) => $q->where('title', 'like', $search)->orWhere('description', 'like', $search));
        }

        // If teacher, optionally restrict or show all with indicators
        $classes = SchoolClass::with('sections')->orderBy('sort_order')->get();
        $academicYears = AcademicYear::orderByDesc('starts_on')->get();
        $subjects = Subject::orderBy('name')->get();

        $homeworkList = $query->latest('assigned_on')->latest('id')->paginate(15)->withQueryString();

        return view('admin.homework.index', [
            'homeworkList' => $homeworkList,
            'classes' => $classes,
            'academicYears' => $academicYears,
            'subjects' => $subjects,
            'selectedYear' => $year,
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('manage-homework');

        $year = $this->roster->currentYear();
        abort_if(! $year, 404, __('No active academic year found.'));

        $user = $request->user();
        $sections = $this->roster->sectionsFor($user, $year);

        // If no sections restricted, show all sections
        if ($sections->isEmpty() && $user->isSchoolAdmin()) {
            $sections = Section::with('schoolClass')->get();
        }

        $classes = SchoolClass::with(['sections', 'subjects'])->orderBy('sort_order')->get();
        $todayBs = NepaliDate::bs(Carbon::today(), 'Y-m-d') ?? Carbon::today()->toDateString();
        $tomorrowBs = NepaliDate::bs(Carbon::tomorrow(), 'Y-m-d') ?? Carbon::tomorrow()->toDateString();

        return view('admin.homework.create', [
            'year' => $year,
            'sections' => $sections,
            'classes' => $classes,
            'todayBs' => $todayBs,
            'tomorrowBs' => $tomorrowBs,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('manage-homework');

        $validated = $request->validate([
            'section_id' => ['required', 'integer'],
            'subject_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string'],
            'assigned_on_bs' => ['nullable', 'string'],
            'due_on_bs' => ['required', 'string'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx', 'max:10240', new ImagePixelLimit],
        ]);

        // Convert BS dates to AD
        $assignedOn = (! empty($validated['assigned_on_bs']) ? NepaliDate::toAd($validated['assigned_on_bs']) : null) ?? Carbon::today();
        $dueOn = NepaliDate::toAd($validated['due_on_bs']) ?? Carbon::tomorrow();

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $mime = $file->getMimeType();
            if (str_starts_with($mime, 'image/')) {
                $attachmentPath = $this->media->storeImage($file, 'homework', disk: MediaService::PRIVATE_DISK);
            } else {
                $attachmentPath = $this->media->storeFile($file, 'homework', MediaService::PRIVATE_DISK);
            }
        }

        $homework = app(HomeworkService::class)->assign(
            $request->user(), (int) $validated['section_id'], (int) $validated['subject_id'],
            $validated['title'], $validated['description'], Carbon::instance($assignedOn), Carbon::instance($dueOn), $attachmentPath,
        );

        return redirect()
            ->route('admin.homework.show', $homework)
            ->with('status', 'Homework assigned successfully.');
    }

    public function show(Homework $homework): View
    {
        $homework->load(['schoolClass', 'section', 'subject', 'teacher', 'academicYear']);

        return view('admin.homework.show', [
            'homework' => $homework,
        ]);
    }

    public function edit(Homework $homework): View
    {
        $this->authorize('manage-homework');
        $this->authorizeOwn($homework);

        $homework->load(['schoolClass', 'section', 'subject', 'teacher']);
        $subjects = Subject::where('school_class_id', $homework->school_class_id)->get();

        return view('admin.homework.edit', [
            'homework' => $homework,
            'subjects' => $subjects,
        ]);
    }

    public function update(Homework $homework, Request $request): RedirectResponse
    {
        $this->authorize('manage-homework');
        $this->authorizeOwn($homework);

        $validated = $request->validate([
            'subject_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string'],
            'due_on_bs' => ['required', 'string'],
            'status' => ['required', 'in:assigned,reviewed,closed'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx', 'max:10240', new ImagePixelLimit],
        ]);

        Subject::where('school_class_id', $homework->school_class_id)->findOrFail($validated['subject_id']);
        $dueOn = NepaliDate::toAd($validated['due_on_bs']) ?? $homework->due_on;

        if ($request->hasFile('attachment')) {
            $this->media->delete($homework->attachment, MediaService::PRIVATE_DISK);
            $file = $request->file('attachment');
            $mime = $file->getMimeType();
            $homework->attachment = str_starts_with($mime, 'image/')
                ? $this->media->storeImage($file, 'homework', disk: MediaService::PRIVATE_DISK)
                : $this->media->storeFile($file, 'homework', MediaService::PRIVATE_DISK);
        }

        $homework->update([
            'subject_id' => $validated['subject_id'],
            'title' => $validated['title'],
            'description' => $validated['description'],
            'due_on' => $dueOn,
            'due_on_bs' => $validated['due_on_bs'],
            'status' => $validated['status'],
        ]);

        return redirect()
            ->route('admin.homework.show', $homework)
            ->with('status', 'Homework updated successfully.');
    }

    public function destroy(Homework $homework): RedirectResponse
    {
        $this->authorize('manage-homework');
        $this->authorizeOwn($homework);

        if ($homework->attachment) {
            $this->media->delete($homework->attachment, MediaService::PRIVATE_DISK);
        }
        // Students' photos of this homework go with it (their rows are deleted by the foreign key).
        $photos = HomeworkSubmissions::photoPaths(HomeworkSubmission::where('homework_id', $homework->id)->get());

        $homework->delete();
        array_map(fn (string $path) => $this->media->delete($path, MediaService::PRIVATE_DISK), $photos);

        return redirect()
            ->route('admin.homework.index')
            ->with('status', 'Homework deleted successfully.');
    }

    public function toggleStatus(Homework $homework): RedirectResponse
    {
        $this->authorize('manage-homework');
        $this->authorizeOwn($homework);

        $newStatus = $homework->status === 'reviewed' ? 'assigned' : 'reviewed';
        $homework->update(['status' => $newStatus]);

        return back()->with('status', __('Homework status changed to :status.', ['status' => __(ucfirst($newStatus))]));
    }

    /** School admins manage all homework; teachers only what they assigned themselves. */
    private function authorizeOwn(Homework $homework): void
    {
        $user = request()->user();
        if ($user->isSchoolAdmin()) {
            return;
        }
        $staffId = StaffMember::where('user_id', $user->id)->value('id');
        abort_unless($staffId !== null && $homework->staff_id === $staffId, 403, __('You can only change homework you assigned.'));
    }
}
