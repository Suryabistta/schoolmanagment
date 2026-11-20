<?php

namespace App\Http\Controllers\Admin\School;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\StaffMember;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StaffIdCardController extends Controller
{
    public function index(Request $request): View
    {
        $year = AcademicYear::current()->first() ?? AcademicYear::latestFirst()->first();
        $departments = StaffMember::active()->whereNotNull('department')->distinct()->pluck('department')->all();
        $selectedDepartment = $request->query('department');

        $query = StaffMember::active()->with(['user', 'teacherProfile']);
        if ($selectedDepartment) {
            $query->where('department', $selectedDepartment);
        }

        $selectedIds = $request->input('selected_staff');
        if (! empty($selectedIds) && is_array($selectedIds)) {
            $query->whereIn('id', array_map('intval', $selectedIds));
        }

        $staffList = $query->orderBy('name')->get();
        $layout = in_array($request->query('layout'), ['portrait', 'landscape'], true) ? $request->query('layout') : 'portrait';
        $side = in_array($request->query('side'), ['front', 'back', 'both'], true) ? $request->query('side') : 'front';

        return view('admin.staff.id_cards', [
            'staffList' => $staffList,
            'departments' => $departments,
            'selectedDepartment' => $selectedDepartment,
            'layout' => $layout,
            'side' => $side,
            'year' => $year,
        ]);
    }

    public function show(StaffMember $staffMember, Request $request): View
    {
        $year = AcademicYear::current()->first() ?? AcademicYear::latestFirst()->first();
        $layout = in_array($request->query('layout'), ['portrait', 'landscape'], true) ? $request->query('layout') : 'portrait';

        return view('admin.staff.id_card_single', [
            'staff' => $staffMember,
            'layout' => $layout,
            'year' => $year,
        ]);
    }
}
