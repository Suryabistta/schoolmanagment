<?php

namespace App\Http\Controllers\Admin\Exams;

use App\Enums\SubjectKind;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Services\AuditLogger;
use App\Services\Exams\Electives;
use App\Services\Exams\SubjectSetup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Subjects per class with theory/practical full and pass marks and credit hours,
 * compulsory or elective (optionally in a group students pick N from).
 * Quick setup (presets, copy between classes, CSV import) is SubjectSetupController.
 */
class SubjectController extends Controller
{
    public function __construct(private AuditLogger $audit, private Electives $electives, private SubjectSetup $setup) {}

    public function index(Request $request): View
    {
        $classes = SchoolClass::ordered()->get();
        $classId = $request->integer('class') ?: null;
        $currentYearId = AcademicYear::current()->value('id');
        $subjects = Subject::query()->when($classId, fn ($q) => $q->where('school_class_id', $classId))
            ->withCount(['marks', 'electiveChoices' => fn ($q) => $q->whereHas('enrollment', fn ($e) => $e->where('academic_year_id', $currentYearId))])
            ->ordered()->get()->groupBy('school_class_id');

        return view('admin.exams.subjects.index', [
            'classes' => $classes->filter(fn ($c) => ! $classId || $c->id === $classId),
            'allClasses' => $classes->mapWithKeys(fn ($c) => [$c->id => $c->label()])->all(),
            'classId' => $classId,
            'subjects' => $subjects,
            'groups' => $subjects->map(fn ($list) => $this->electives->groups($list)),
        ]);
    }

    public function create(Request $request): View
    {
        $pass = (float) config('exams.pass_percentage', 35);

        return $this->form(new Subject([
            'school_class_id' => $request->integer('class') ?: null, 'credit_hours' => 4,
            'theory_full_marks' => 100, 'theory_pass_marks' => $pass, 'practical_full_marks' => 0, 'practical_pass_marks' => 0,
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        $subject = DB::transaction(function () use ($request) {
            $subject = Subject::create($this->validated($request));
            $this->setup->syncGroupPicks($subject);

            return $subject;
        });
        $this->audit->log('subject.created', $subject, ['name' => $subject->name]);

        return redirect()->route('admin.exams.subjects.index', ['class' => $subject->school_class_id])->with('success', __('Subject :subject added.', ['subject' => $subject->name]));
    }

    public function edit(Subject $subject): View
    {
        return $this->form($subject);
    }

    public function update(Request $request, Subject $subject): RedirectResponse
    {
        $data = $this->validated($request, $subject);
        $wasElective = $subject->isElective();
        $kept = DB::transaction(function () use ($subject, $data, $wasElective) {
            $subject->update($data);
            $this->setup->syncGroupPicks($subject);
            if ($wasElective && ! $subject->isElective()) {
                $subject->electiveChoices()->delete(); // compulsory: the whole class takes it now
            }

            // Newly elective: students with marks keep it, so nobody's results change by surprise.
            return ! $wasElective && $subject->isElective() ? $this->electives->keepForStudentsWithMarks($subject) : 0;
        });
        $this->audit->log('subject.updated', $subject, array_keys($subject->getChanges()));

        $message = $kept ? __('Subject saved. :count students who already have marks in it keep it as their elective; check the choices under Electives.', ['count' => $kept]) : __('Subject saved.');

        return redirect()->route('admin.exams.subjects.index', ['class' => $subject->school_class_id])->with('success', $message);
    }

    public function destroy(Subject $subject): RedirectResponse
    {
        if ($subject->marks()->exists()) {
            return back()->with('error', 'This subject has marks entered and cannot be deleted.');
        }
        $subject->delete();
        $this->audit->log('subject.deleted', $subject, ['name' => $subject->name]);

        return redirect()->route('admin.exams.subjects.index', ['class' => $subject->school_class_id])->with('success', 'Subject deleted.');
    }

    private function form(Subject $subject): View
    {
        return view('admin.exams.subjects.form', [
            'subject' => $subject,
            'classes' => SchoolClass::ordered()->get()->mapWithKeys(fn ($c) => [$c->id => $c->label()])->all(),
            'kinds' => SubjectKind::options(),
            'groupNames' => Subject::whereNotNull('elective_group')->distinct()->orderBy('elective_group')->pluck('elective_group')->all(),
        ]);
    }

    private function validated(Request $request, ?Subject $subject = null): array
    {
        $data = $request->validate([
            'school_class_id' => ['required', 'integer', Rule::exists('school_classes', 'id')->where('school_id', current_school()->id)],
            'name' => ['required', 'string', 'max:100', Rule::unique('subjects')->where('school_id', current_school()->id)->where('school_class_id', $request->integer('school_class_id'))->ignore($subject)],
            'name_np' => ['nullable', 'string', 'max:100'],
            'code' => ['nullable', 'string', 'max:20'],
            'credit_hours' => ['required', 'numeric', 'min:0.5', 'max:20'],
            'theory_full_marks' => ['required', 'numeric', 'min:1', 'max:1000'],
            'theory_pass_marks' => ['required', 'numeric', 'min:0', 'lte:theory_full_marks'],
            'practical_full_marks' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'practical_pass_marks' => ['nullable', 'numeric', 'min:0', 'lte:practical_full_marks'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'kind' => ['nullable', Rule::enum(SubjectKind::class)],
            'elective_group' => ['nullable', 'string', 'max:50'],
            'elective_picks' => ['nullable', 'integer', 'min:1', 'max:10'],
        ]);
        $data['practical_full_marks'] = (float) ($data['practical_full_marks'] ?? 0);
        $data['practical_pass_marks'] = $data['practical_full_marks'] > 0 ? (float) ($data['practical_pass_marks'] ?? 0) : 0;
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return [...$data, ...$this->setup->electiveFields((int) $data['school_class_id'], $data['kind'] ?? null, $data['elective_group'] ?? null, $data['elective_picks'] ?? null, $subject)];
    }
}
