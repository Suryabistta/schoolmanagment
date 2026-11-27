<?php

use App\Models\AuditLog;
use App\Models\Payroll;
use App\Models\SalaryStructure;
use App\Models\StaffMember;

/** Runs Mangsir 2083 payroll for the given structures (name => attributes). */
function runReportPayroll(array $structures): void
{
    foreach ($structures as $name => $attributes) {
        $staff = StaffMember::create(['name' => $name, 'designation' => 'Teacher', 'status' => 'active']);
        SalaryStructure::create(['staff_id' => $staff->id, 'basic_salary' => 50000, 'status' => 'active', 'tax_assessment' => 'single', ...$attributes]);
    }

    test()->actingAs(schoolAdmin())->post(route('admin.payroll.generate'), ['year_bs' => 2083, 'month_bs' => 8])->assertRedirect();
}

/** @return list<list<string>> CSV rows without the BOM, header first */
function csvRows(string $csv): array
{
    return array_map(fn (string $line) => str_getcsv($line, escape: ''), explode("\n", trim(substr($csv, 3))));
}

describe('bank sheet', function () {
    it('lists the month\'s unpaid net pay with each bank account and logs the export', function () {
        runReportPayroll([
            'Bina Rai' => ['bank_name' => 'Nabil Bank, New Road', 'bank_account_no' => '0123-4567890'],
            'Arjun KC' => [],
            'Paid Already' => ['bank_account_no' => '999'],
        ]);
        Payroll::whereHas('staff', fn ($query) => $query->where('name', 'Paid Already'))->update(['payment_status' => 'paid']);

        $csv = $this->get(route('admin.payroll.bank-sheet.export', ['year_bs' => 2083, 'month_bs' => 8]))
            ->assertOk()
            ->assertDownload('bank-sheet-2083-08.csv')
            ->streamedContent();

        expect(csvRows($csv))->toBe([
            ['staff_name', 'designation', 'bank_name', 'account_number', 'net_pay'],
            ['Arjun KC', 'Teacher', '', '', '49500.00'],
            ['Bina Rai', 'Teacher', 'Nabil Bank, New Road', '0123-4567890', '49500.00'],
        ]);
        expect(AuditLog::where('action', 'payroll.bank_sheet_exported')->sole()->changes)
            ->toBe(['year_bs' => 2083, 'month_bs' => 8, 'rows' => 2, 'total_net_salary' => '99000.00']);
    });

    it('neutralises spreadsheet formulas in names', function () {
        runReportPayroll(['=HYPERLINK("http://evil")' => []]);

        $csv = $this->get(route('admin.payroll.bank-sheet.export', ['year_bs' => 2083, 'month_bs' => 8]))->streamedContent();

        expect(csvRows($csv)[1][0])->toBe('\'=HYPERLINK("http://evil")');
    });

    it('forbids teachers', function () {
        $this->actingAs(teacher())->get(route('admin.payroll.bank-sheet.export'))->assertForbidden();
    });
});

describe('SSF summary', function () {
    it('totals the employee and school shares of enrolled staff', function () {
        runReportPayroll([
            'Bina Rai' => ['ssf_enrolled' => true],
            'Chandra Lama' => ['ssf_enrolled' => true, 'basic_salary' => 40000],
            'Not Enrolled' => [],
        ]);

        $this->get(route('admin.payroll.ssf', ['year_bs' => 2083, 'month_bs' => 8]))->assertOk()
            ->assertViewHas('totals', ['basic' => 9000000, 'employee' => 990000, 'employer' => 1800000])
            ->assertSee('Bina Rai')
            ->assertDontSee('Not Enrolled')
            ->assertSee('रु 27,900.00'); // 9,900 + 18,000
    });

    it('downloads the contributions as CSV', function () {
        runReportPayroll(['Bina Rai' => ['ssf_enrolled' => true]]);

        $csv = $this->get(route('admin.payroll.ssf', ['year_bs' => 2083, 'month_bs' => 8, 'export' => 1]))->assertOk()->streamedContent();

        expect(csvRows($csv))->toBe([
            ['staff_name', 'designation', 'basic_salary', 'employee_contribution', 'employer_contribution', 'total_contribution'],
            ['Bina Rai', 'Teacher', '50000.00', '5500.00', '10000.00', '15500.00'],
        ]);
    });
});
