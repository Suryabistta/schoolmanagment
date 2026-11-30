<?php

namespace App\Services\Exams;

use App\Models\Enrollment;
use App\Models\ExamSchedule;
use App\Models\ExamTerm;
use App\Support\NepaliDate;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\URL;

/**
 * A student's published exam routines, the next paper (for the countdown) and admit card links.
 * Papers of electives the student does not take are left out.
 */
class ExamRoutine
{
    public function __construct(private Electives $electives) {}

    /** @return list<array<string, mixed>> published terms with papers for the student's class, soonest first */
    public function forEnrollment(Enrollment $enrollment): array
    {
        $papers = $this->papers($enrollment)->groupBy('exam_term_id');

        return ExamTerm::whereIn('id', $papers->keys())->get()
            ->map(function (ExamTerm $term) use ($papers, $enrollment) {
                $rows = $papers[$term->id];

                return [
                    'id' => $term->id,
                    'name' => $term->name,
                    'name_np' => $term->name_np,
                    'starts_on' => $rows->first()->exam_date->toDateString(),
                    'ends_on' => $rows->last()->exam_date->toDateString(),
                    'finished' => $rows->last()->exam_date->lt(today()),
                    'admit_card_url' => URL::temporarySignedRoute('documents.admit-card', now()->addMinutes(30), ['enrollment' => $enrollment->id, 'term' => $term->id]),
                    'papers' => $rows->map(fn (ExamSchedule $p) => $this->paper($p))->values()->all(),
                ];
            })
            ->sortBy([['finished', 'asc'], ['starts_on', 'asc']])
            ->values()->all();
    }

    /** The next paper from today on, or null: drives the "exams in N days" countdown. */
    public function next(Enrollment $enrollment): ?array
    {
        $p = $this->papers($enrollment)->first(fn (ExamSchedule $p) => $p->exam_date->gte(today()));

        return $p ? [
            ...$this->paper($p),
            'term' => $p->term->name,
            'term_np' => $p->term->name_np,
            'days_left' => (int) today()->diffInDays($p->exam_date),
        ] : null;
    }

    /**
     * Only the papers of subjects the student takes (compulsory ones and their chosen electives).
     *
     * @param  Collection<int, ExamSchedule>  $papers  with subject loaded
     * @return Collection<int, ExamSchedule>
     */
    public function onlyTaken(Collection $papers, Enrollment $enrollment): Collection
    {
        if (! $papers->contains(fn (ExamSchedule $p) => $p->subject?->isElective())) {
            return $papers;
        }
        $chosen = $this->electives->choicesFor([$enrollment->id])[$enrollment->id] ?? [];

        return $papers->filter(fn (ExamSchedule $p) => ! $p->subject?->isElective() || in_array($p->subject_id, $chosen, true))->values();
    }

    /** @return Collection<int, ExamSchedule> */
    private function papers(Enrollment $enrollment)
    {
        return $this->onlyTaken(ExamSchedule::with(['subject', 'term'])
            ->where('school_class_id', $enrollment->school_class_id)
            ->whereHas('term', fn ($q) => $q->where('academic_year_id', $enrollment->academic_year_id)->whereNotNull('routine_published_at'))
            ->orderBy('exam_date')->orderBy('starts_at')
            ->get(), $enrollment);
    }

    private function paper(ExamSchedule $p): array
    {
        return [
            'date' => $p->exam_date->toDateString(),
            'date_bs' => NepaliDate::bs($p->exam_date, 'Y-m-d'),
            'day' => $p->exam_date->format('l'),
            'subject' => $p->subject?->name,
            'starts_at' => $p->startTime(),
            'ends_at' => $p->endTime(),
            'room' => $p->room,
        ];
    }
}
