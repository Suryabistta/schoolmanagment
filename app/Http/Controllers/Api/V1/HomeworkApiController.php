<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Homework;
use App\Models\Section;
use App\Services\Mobile\PortalAccess;
use App\Services\SchoolManagement\Roster;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HomeworkApiController extends Controller
{
    public function index(Request $request, Roster $roster, PortalAccess $access): JsonResponse
    {
        $role = $access->role($request);
        $allowed = $access->sectionIds($request); // null = every section
        // Parents and students: one child's class (?student=, checked to be theirs).
        if (PortalAccess::isFamily($role) && ! $request->filled('section_id')) {
            $allowed = array_values(array_filter([$access->child($request)?->currentEnrollment?->section_id]));
        }
        $year = $roster->currentYear();
        $query = Homework::query()->with(['schoolClass', 'section', 'subject', 'teacher'])
            ->when($allowed !== null, fn ($q) => $q->whereIn('section_id', $allowed));

        if ($year) {
            $query->where('academic_year_id', $year->id);
        }

        if ($request->filled('section_id')) {
            $query->where('section_id', $request->integer('section_id'));
        }

        if ($request->filled('date')) {
            $query->whereDate('due_on', $request->string('date'));
        }

        $items = $query->latest('assigned_on')->latest('id')->limit(50)->get();

        return response()->json([
            'data' => $items->map(fn (Homework $h) => [
                'id' => $h->id,
                'class' => $h->schoolClass->name,
                'section' => $h->section->name,
                'subject' => $h->subject->name,
                'teacher' => $h->teacher->name,
                'title' => $h->title,
                'description' => $h->description,
                'assigned_on' => $h->assigned_on->toDateString(),
                'due_on' => $h->due_on->toDateString(),
                'due_on_bs' => $h->due_on_bs,
                'status' => $h->status,
                'attachment_url' => $h->signedAttachmentUrl(),
            ]),
        ]);
    }

    public function show(Request $request, Homework $homework, PortalAccess $access): JsonResponse
    {
        $access->role($request);
        $allowed = $access->sectionIds($request);
        abort_if($allowed !== null && ! in_array($homework->section_id, $allowed, true), 403, 'You cannot see this homework.');
        $homework->load(['schoolClass', 'section', 'subject', 'teacher']);

        return response()->json([
            'data' => [
                'id' => $homework->id,
                'class' => $homework->schoolClass->name,
                'section' => $homework->section->name,
                'subject' => $homework->subject->name,
                'teacher' => $homework->teacher->name,
                'title' => $homework->title,
                'description' => $homework->description,
                'assigned_on' => $homework->assigned_on->toDateString(),
                'due_on' => $homework->due_on->toDateString(),
                'due_on_bs' => $homework->due_on_bs,
                'status' => $homework->status,
                'attachment_url' => $homework->signedAttachmentUrl(),
            ],
        ]);
    }
}
