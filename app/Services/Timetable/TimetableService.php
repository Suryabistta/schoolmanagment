<?php

namespace App\Services\Timetable;

use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StaffMember;
use App\Models\Subject;
use App\Models\TimetableSlot;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class TimetableService
{
    /**
     * Standard periods in a Nepali school day.
     *
     * @return list<array{period: int, starts_at: string, ends_at: string, label: string, is_break?: bool}>
     */
    public function defaultPeriods(): array
    {
        return [
            ['period' => 1, 'starts_at' => '10:00', 'ends_at' => '10:45', 'label' => 'Period 1'],
            ['period' => 2, 'starts_at' => '10:45', 'ends_at' => '11:30', 'label' => 'Period 2'],
            ['period' => 3, 'starts_at' => '11:30', 'ends_at' => '12:15', 'label' => 'Period 3'],
            ['period' => 4, 'starts_at' => '12:15', 'ends_at' => '13:00', 'label' => 'Period 4'],
            ['period' => 5, 'starts_at' => '13:45', 'ends_at' => '14:30', 'label' => 'Period 5'],
            ['period' => 6, 'starts_at' => '14:30', 'ends_at' => '15:15', 'label' => 'Period 6'],
            ['period' => 7, 'starts_at' => '15:15', 'ends_at' => '16:00', 'label' => 'Period 7'],
            ['period' => 8, 'starts_at' => '16:00', 'ends_at' => '16:45', 'label' => 'Period 8'],
        ];
    }

    /**
     * Get timetable slots for a section keyed by "day_period".
     *
     * @return Collection<string, TimetableSlot>
     */
    public function getGridForSection(Section $section, AcademicYear $year): Collection
    {
        return TimetableSlot::where('section_id', $section->id)
            ->where('academic_year_id', $year->id)
            ->with(['subject', 'teacher'])
            ->get()
            ->keyBy(fn (TimetableSlot $slot) => "{$slot->day_of_week}_{$slot->period_number}");
    }

    /**
     * Get timetable slots for a teacher keyed by "day_period".
     *
     * @return Collection<string, TimetableSlot>
     */
    public function getGridForTeacher(StaffMember $staff, AcademicYear $year): Collection
    {
        return TimetableSlot::where('staff_id', $staff->id)
            ->where('academic_year_id', $year->id)
            ->with(['schoolClass', 'section', 'subject'])
            ->get()
            ->keyBy(fn (TimetableSlot $slot) => "{$slot->day_of_week}_{$slot->period_number}");
    }

    /**
     * Save timetable slots for a section, performing clash validation for teachers.
     *
     * @param  array<int, array{
     *     day_of_week: int,
     *     period_number: int,
     *     subject_id: int|null,
     *     staff_id: int|null,
     *     starts_at: string,
     *     ends_at: string,
     *     room_no: string|null,
     *     type?: string
     * }>  $slots
     */
    public function saveSectionRoutine(Section $section, AcademicYear $year, array $slots): void
    {
        // 1. Clash prevention: verify no teacher is assigned elsewhere in the school at the same day & period
        $errors = [];

        foreach ($slots as $index => $slot) {
            $staffId = $slot['staff_id'] ?? null;
            $day = (int) ($slot['day_of_week'] ?? 0);
            $period = (int) ($slot['period_number'] ?? 0);

            if (! $staffId || ! $day || ! $period) {
                continue;
            }

            // Check for clash with another section
            $clash = TimetableSlot::where('academic_year_id', $year->id)
                ->where('staff_id', $staffId)
                ->where('day_of_week', $day)
                ->where('period_number', $period)
                ->where('section_id', '!=', $section->id)
                ->with(['schoolClass', 'section', 'teacher'])
                ->first();

            if ($clash) {
                $teacherName = $clash->teacher?->name ?? 'Teacher';
                $className = $clash->schoolClass?->name ?? 'Class';
                $secName = $clash->section?->name ?? 'Section';
                $dayLabel = TimetableSlot::DAYS[$day]['en'] ?? "Day {$day}";

                $errors["slots.{$index}.staff_id"] = "Scheduling conflict: {$teacherName} is already assigned to {$className} ({$secName}) on {$dayLabel} (Period {$period}).";
            }
        }

        if (! empty($errors)) {
            throw ValidationException::withMessages($errors);
        }

        // 2. Clear existing slots for this section & year
        TimetableSlot::where('section_id', $section->id)
            ->where('academic_year_id', $year->id)
            ->delete();

        // 3. Insert valid new slots
        foreach ($slots as $slot) {
            $subjectId = $slot['subject_id'] ?? null;
            $staffId = $slot['staff_id'] ?? null;

            // Skip empty slots
            if (! $subjectId && ! $staffId && empty($slot['type'])) {
                continue;
            }

            TimetableSlot::create([
                'school_id' => $section->school_id,
                'academic_year_id' => $year->id,
                'school_class_id' => $section->school_class_id,
                'section_id' => $section->id,
                'subject_id' => $subjectId,
                'staff_id' => $staffId,
                'day_of_week' => (int) $slot['day_of_week'],
                'period_number' => (int) $slot['period_number'],
                'type' => $slot['type'] ?? 'class',
                'starts_at' => $slot['starts_at'],
                'ends_at' => $slot['ends_at'],
                'room_no' => $slot['room_no'] ?? null,
            ]);
        }
    }
}
