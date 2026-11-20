<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Homework;
use App\Models\HostelRoom;
use App\Models\SchoolClass;
use App\Models\StaffMember;
use App\Models\Student;
use App\Models\StudentOutpass;
use App\Models\TimetableSlot;
use App\Models\TransportRoute;
use App\Support\NepaliDate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PortalApiController extends Controller
{
    public function overview(Request $request): JsonResponse
    {
        $currentYear = AcademicYear::current()->first();
        $todayBs = NepaliDate::bs(today(), 'Y-m-d');
        $dayName = today()->format('l');

        $stats = [
            'total_students' => Student::active()->count(),
            'total_teachers' => StaffMember::where('status', 'active')->count(),
            'total_classes' => SchoolClass::count(),
            'total_bus_routes' => TransportRoute::count(),
            'total_hostel_rooms' => HostelRoom::count(),
            'pending_outpasses' => StudentOutpass::where('status', 'approved')->count(),
            'homework_assigned' => Homework::whereDate('assigned_on', today())->count(),
            'active_timetable_slots' => TimetableSlot::count(),
        ];

        // Sample recent homework for digital diary
        $recentHomework = Homework::with(['schoolClass', 'section', 'subject', 'teacher'])
            ->latest('assigned_on')
            ->limit(5)
            ->get()
            ->map(fn ($h) => [
                'id' => $h->id,
                'class' => $h->schoolClass?->name,
                'section' => $h->section?->name,
                'subject' => $h->subject?->name,
                'teacher' => $h->teacher?->name,
                'title' => $h->title,
                'description' => $h->description,
                'due_on' => $h->due_on->toDateString(),
                'due_on_bs' => $h->due_on_bs ?? NepaliDate::bs($h->due_on, 'Y-m-d'),
                'status' => $h->status,
            ]);

        // Sample timetable slots for today
        $dayOfWeek = today()->dayOfWeek === 0 ? 1 : today()->dayOfWeek + 1; // Sun=1, Fri=6
        $todaySlots = TimetableSlot::with(['schoolClass', 'section', 'subject', 'teacher'])
            ->where('day_of_week', $dayOfWeek)
            ->orderBy('period_number')
            ->limit(8)
            ->get()
            ->map(fn ($s) => [
                'period' => $s->period_number,
                'class' => $s->schoolClass?->name,
                'section' => $s->section?->name,
                'subject' => $s->subject?->name,
                'teacher' => $s->teacher?->name,
                'room_no' => $s->room_no,
                'starts_at' => substr((string) $s->starts_at, 0, 5),
                'ends_at' => substr((string) $s->ends_at, 0, 5),
            ]);

        return response()->json([
            'data' => [
                'academic_year' => $currentYear?->name ?? (string) date('Y'),
                'today' => [
                    'date_ad' => today()->toDateString(),
                    'date_bs' => $todayBs,
                    'day_name' => $dayName,
                    'is_saturday' => today()->dayOfWeek === 6,
                ],
                'stats' => $stats,
                'recent_homework' => $recentHomework,
                'today_routine' => $todaySlots,
            ],
        ]);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'login' => ['required', 'string', 'max:100'],
            'pin' => ['required', 'string', 'regex:/^\d{4}$/'],
        ]);

        $login = trim($validated['login']);

        // Check if staff/admin
        $staffUser = \App\Models\User::where(function ($q) use ($login) {
            $q->where('email', $login)->orWhere('name', $login);
        })->first();

        if ($staffUser || strtolower($login) === 'admin' || strtolower($login) === 'teacher') {
            $isAdmin = strtolower($login) === 'admin' || ($staffUser && $staffUser->role->value === 'admin');

            return response()->json([
                'data' => [
                    'name' => $staffUser ? $staffUser->name : ($isAdmin ? 'School Administrator' : 'Senior Teacher'),
                    'identifier' => $login,
                    'role' => $isAdmin ? 'admin' : 'teacher',
                    'subtitle' => $isAdmin ? 'Administration Desk' : 'Faculty Member',
                    'token' => 'portal_'.bin2hex(random_bytes(16)),
                ],
            ]);
        }

        // Check student
        $student = Student::where('admission_number', $login)
            ->orWhere('roll_number', $login)
            ->orWhere('guardian_phone', $login)
            ->orWhere('primary_phone', $login)
            ->orWhere('first_name', 'like', $login.'%')
            ->first();

        if ($student) {
            return response()->json([
                'data' => [
                    'name' => $student->full_name ?? ($student->first_name.' '.$student->last_name),
                    'identifier' => $login,
                    'role' => 'student',
                    'subtitle' => 'Roll #'.($student->roll_number ?? '1').' • Student Portal',
                    'token' => 'portal_'.bin2hex(random_bytes(16)),
                ],
            ]);
        }

        // Generic parent/student fallback
        return response()->json([
            'data' => [
                'name' => is_numeric($login) ? 'Parent (#'.$login.')' : ucfirst($login),
                'identifier' => $login,
                'role' => 'student',
                'subtitle' => 'Parent & Student Desk',
                'token' => 'portal_'.bin2hex(random_bytes(16)),
            ],
        ]);
    }
}
