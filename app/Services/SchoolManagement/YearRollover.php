<?php

namespace App\Services\SchoolManagement;

use App\Models\AcademicYear;
use App\Models\Fees\FeeStructure;
use App\Models\TimetableSlot;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Starting a new academic year: copy fee structures and/or the timetable from another year.
 * Never overwrites: rows the target year already has (same class+fee head, same section+day+period) are kept.
 */
class YearRollover
{
    public function __construct(private AuditLogger $audit) {}

    /** @return array{fees: int, timetable: int} rows copied */
    public function copy(AcademicYear $from, AcademicYear $to, bool $fees, bool $timetable): array
    {
        abort_if($from->is($to), 422, 'Choose a different year to copy from.');
        $copied = ['fees' => 0, 'timetable' => 0];

        DB::transaction(function () use ($from, $to, $fees, $timetable, &$copied) {
            if ($fees) {
                $have = FeeStructure::where('academic_year_id', $to->id)->get()->map(fn ($f) => $f->school_class_id.':'.$f->fee_head_id)->flip();
                foreach (FeeStructure::where('academic_year_id', $from->id)->get() as $row) {
                    if (! $have->has($row->school_class_id.':'.$row->fee_head_id)) {
                        FeeStructure::create(['academic_year_id' => $to->id, 'school_class_id' => $row->school_class_id, 'fee_head_id' => $row->fee_head_id, 'amount' => $row->amount]);
                        $copied['fees']++;
                    }
                }
            }
            if ($timetable) {
                $have = TimetableSlot::where('academic_year_id', $to->id)->get()->map(fn ($s) => "{$s->section_id}:{$s->day_of_week}:{$s->period_number}")->flip();
                foreach (TimetableSlot::where('academic_year_id', $from->id)->get() as $slot) {
                    if (! $have->has("{$slot->section_id}:{$slot->day_of_week}:{$slot->period_number}")) {
                        $copy = $slot->replicate(['id', 'created_at', 'updated_at']);
                        $copy->academic_year_id = $to->id;
                        $copy->save();
                        $copied['timetable']++;
                    }
                }
            }
        });
        $this->audit->log('academic_year.rolled_over', $to, ['from' => $from->name, ...$copied]);

        return $copied;
    }
}
