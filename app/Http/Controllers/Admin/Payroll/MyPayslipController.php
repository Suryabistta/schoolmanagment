<?php

namespace App\Http\Controllers\Admin\Payroll;

use App\Http\Controllers\Controller;
use App\Models\Payroll;
use App\Models\SalaryStructure;
use App\Models\StaffMember;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Any staff member's own payslips (teachers included); managing payroll stays with admins/accountants. */
class MyPayslipController extends Controller
{
    public function index(Request $request): View
    {
        $staff = $this->staff($request);

        return view('admin.payroll.mine', [
            'staff' => $staff,
            'payrolls' => Payroll::where('staff_id', $staff->id)->orderByDesc('year_bs')->orderByDesc('month_bs')->paginate(24),
            'months' => PayrollController::MONTHS_BS,
        ]);
    }

    public function show(Request $request, Payroll $payroll): View
    {
        $staff = $this->staff($request);
        abort_unless($payroll->staff_id === $staff->id, 403, 'You can only see your own payslips.');
        $payroll->setRelation('staff', $staff);

        return view('admin.payroll.payslip', [
            'payroll' => $payroll,
            'structure' => SalaryStructure::where('staff_id', $staff->id)->first(),
            'monthName' => PayrollController::MONTHS_BS[$payroll->month_bs] ?? "Month {$payroll->month_bs}",
        ]);
    }

    private function staff(Request $request): StaffMember
    {
        return StaffMember::where('user_id', $request->user()->id)->first()
            ?? abort(404, 'Your account is not linked to a staff record.');
    }
}
