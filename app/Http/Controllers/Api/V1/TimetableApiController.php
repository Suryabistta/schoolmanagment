<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Section;
use App\Models\TimetableSlot;
use App\Services\Mobile\PortalAccess;
use App\Services\SchoolManagement\Roster;
use App\Services\Timetable\TimetableService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TimetableApiController extends Controller
{
    public function index(Request $request, Roster $roster, TimetableService $service, PortalAccess $access): JsonResponse
    {
        $role = $access->role($request);
        $allowed = $access->sectionIds($request); // null = every section
        $year = $roster->currentYear();
        $childSection = PortalAccess::isFamily($role) && ! $request->filled('section_id')
            ? (int) $access->child($request)?->currentEnrollment?->section_id
            : 0;
        $sectionId = $request->integer('section_id') ?: ($childSection ?: ($allowed[0] ?? 0));
        abort_if($sectionId && $allowed !== null && ! in_array($sectionId, $allowed, true), 403, 'You cannot see this class\'s timetable.');

        if (! $sectionId || ! $year) {
            return response()->json(['data' => []]);
        }

        $section = Section::findOrFail($sectionId);
        $grid = $service->getGridForSection($section, $year);

        return response()->json([
            'data' => $grid->values()->map(fn (TimetableSlot $slot) => [
                'day_of_week' => $slot->day_of_week,
                'day_name' => $slot->dayName(),
                'period_number' => $slot->period_number,
                'subject' => $slot->subject?->name,
                'teacher' => $slot->teacher?->name,
                'room_no' => $slot->room_no,
                'starts_at' => substr((string) $slot->starts_at, 0, 5),
                'ends_at' => substr((string) $slot->ends_at, 0, 5),
                'type' => $slot->type,
            ]),
        ]);
    }
}
