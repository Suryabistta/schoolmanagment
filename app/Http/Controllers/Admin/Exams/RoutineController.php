<?php

namespace App\Http\Controllers\Admin\Exams;

use App\Http\Controllers\Controller;
use App\Models\ExamSchedule;
use App\Models\ExamTerm;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Services\AuditLogger;
use App\Services\Documents\PdfRenderer;
use App\Services\Exams\ExamRoutine;
use App\Services\IdCards\StudentIdLink;
use App\Services\SchoolManagement\Roster;
use App\Support\NepaliDate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** Exam routine per term and class, publishing it to parents, and printing admit cards. */
class RoutineController extends Controller
{
    public function __construct(private Roster $roster, private AuditLogger $audit) {}

    public function edit(Request $request): View
    {
        $year = $this->roster->currentYear();
        $terms = $year ? ExamTerm::where('academic_year_id', $year->id)->ordered()->get() : collect();
        $term = $terms->firstWhere('id', $request->integer('term')) ?? $terms->first();
        $classes = SchoolClass::ordered()->with('sections')->get();
        $class = $classes->firstWhere('id', $request->integer('class'));

        return view('admin.exams.routine.edit', [
            'year' => $year,
            'terms' => $terms,
            'term' => $term,
            'classes' => $classes,
            'class' => $class,
            'subjects' => $class ? Subject::where('school_class_id', $class->id)->ordered()->get() : collect(),
            'rows' => $term && $class ? ExamSchedule::where('exam_term_id', $term->id)->where('school_class_id', $class->id)->get()->keyBy('subject_id') : collect(),
        ]);
    }

    public function update(Request $request, ExamTerm $term, SchoolClass $class): RedirectResponse
    {
        $data = $request->validate([
            'rows' => ['array'],
            'rows.*.date' => ['nullable', 'date'],
            'rows.*.date_bs' => ['nullable', 'regex:/^\d{4}-\d{1,2}-\d{1,2}$/'],
            'rows.*.starts_at' => ['nullable', 'date_format:H:i'],
            'rows.*.ends_at' => ['nullable', 'date_format:H:i'],
            'rows.*.room' => ['nullable', 'string', 'max:50'],
        ]);

        $errors = [];
        foreach (Subject::where('school_class_id', $class->id)->get() as $subject) {
            $row = $data['rows'][$subject->id] ?? [];
            $date = filled($row['date_bs'] ?? null) ? NepaliDate::toAd($row['date_bs']) : (filled($row['date'] ?? null) ? $row['date'] : null);
            $match = ['exam_term_id' => $term->id, 'school_class_id' => $class->id, 'subject_id' => $subject->id];

            if (! $date) {
                if (filled($row['date_bs'] ?? null)) {
                    $errors["rows.{$subject->id}.date_bs"] = __('Check the BS date for :subject.', ['subject' => $subject->name]);
                }
                ExamSchedule::where($match)->delete(); // empty row = no paper for this subject

                continue;
            }
            $start = $row['starts_at'] ?? null;
            $end = $row['ends_at'] ?? null;
            if (! $start || ! $end || $end <= $start) {
                $errors["rows.{$subject->id}.ends_at"] = __('Give :subject a start and a later end time.', ['subject' => $subject->name]);

                continue;
            }
            ExamSchedule::updateOrCreate($match, [
                'exam_date' => Carbon::parse($date)->toDateString(),
                'starts_at' => $start, 'ends_at' => $end, 'room' => $row['room'] ?? null,
            ]);
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
        $this->audit->log('exam_routine.updated', $term, ['class' => $class->name]);

        return redirect()->route('admin.exams.routine.edit', ['term' => $term->id, 'class' => $class->id])->with('success', 'Exam routine saved.');
    }

    public function publish(ExamTerm $term): RedirectResponse
    {
        abort_unless($term->schedules()->exists(), 422, __('Add the routine before publishing it.'));
        $term->forceFill(['routine_published_at' => now()])->save();
        $this->audit->log('exam_routine.published', $term);

        return back()->with('success', 'Routine published. Parents and students can now see it and download admit cards.');
    }

    public function unpublish(ExamTerm $term): RedirectResponse
    {
        $term->forceFill(['routine_published_at' => null])->save();
        $this->audit->log('exam_routine.unpublished', $term);

        return back()->with('success', 'Routine hidden from parents again.');
    }

    /** Admit cards for a whole section, two per A4 page, ready to print. */
    public function admitCards(Request $request, ExamTerm $term, Section $section, PdfRenderer $pdf, StudentIdLink $link, ExamRoutine $routine): Response
    {
        $year = $this->roster->currentYear();
        $enrollments = $this->roster->enrollmentsIn($section, $year)->load('student');
        abort_if($enrollments->isEmpty(), 404, __('No students in this section.'));
        $schedule = ExamSchedule::with('subject')->where('exam_term_id', $term->id)->where('school_class_id', $section->school_class_id)->orderBy('exam_date')->orderBy('starts_at')->get();

        return $pdf->download('pdf.admit-card', [
            'term' => $term,
            // Each card lists only the papers of the subjects that student takes.
            'cards' => $enrollments->map(fn ($e) => ['enrollment' => $e->setRelation('section', $section->load('schoolClass')), 'qr' => $link->url($e), 'schedule' => $routine->onlyTaken($schedule, $e)]),
            'schedule' => $schedule,
        ], 'admit-cards-'.str($term->name)->slug().'-'.str($section->label())->slug());
    }
}
