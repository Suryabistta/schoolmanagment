<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * SSF and slab-based TDS (docs/12-PAYROLL-AND-EXPENSES.md).
 *
 * - salary_structures: SSF opt-in, tax assessment (single/couple) and bank details for the bank sheet.
 *   The flat manual tax_deduction is dropped: TDS is now worked out from the tax slabs each month.
 * - payrolls: every line of the payslip is stored on the payslip itself, so editing a structure later
 *   never changes an old payslip, and an unpaid payslip can be edited line by line.
 *
 * Existing payslips are backfilled from their staff member's salary structure when its amounts still add
 * up to the payslip's totals; otherwise the totals go to "other allowance" / "other deduction".
 *
 * Rollback: tax_deduction comes back as 0 (the old manual amounts cannot be restored) and the new columns
 * with their values are dropped.
 */
return new class extends Migration
{
    private const PAYSLIP_AMOUNTS = ['dearness_allowance', 'hra_allowance', 'other_allowance', 'pf_deduction', 'cit_deduction', 'other_deduction', 'ssf_employee', 'ssf_employer', 'tds_computed', 'tds'];

    public function up(): void
    {
        Schema::table('salary_structures', function (Blueprint $table) {
            $table->boolean('ssf_enrolled')->default(false)->after('cit_deduction');
            $table->string('tax_assessment', 10)->default('single')->after('ssf_enrolled'); // single | couple
            $table->string('bank_name', 100)->nullable()->after('tax_assessment');
            $table->string('bank_account_no', 50)->nullable()->after('bank_name');
        });

        Schema::table('payrolls', function (Blueprint $table) {
            foreach (self::PAYSLIP_AMOUNTS as $column) {
                $table->decimal($column, 12, 2)->default(0);
            }
            $table->boolean('ssf_enrolled')->default(false);
            $table->string('tax_assessment', 10)->default('single');
            $table->string('tds_override_reason', 255)->nullable();
        });

        $this->backfillPayslipLines();

        Schema::table('salary_structures', function (Blueprint $table) {
            $table->dropColumn('tax_deduction');
        });
    }

    public function down(): void
    {
        Schema::table('salary_structures', function (Blueprint $table) {
            $table->decimal('tax_deduction', 12, 2)->default(0);
        });

        Schema::table('salary_structures', function (Blueprint $table) {
            $table->dropColumn(['ssf_enrolled', 'tax_assessment', 'bank_name', 'bank_account_no']);
        });

        Schema::table('payrolls', function (Blueprint $table) {
            $table->dropColumn([...self::PAYSLIP_AMOUNTS, 'ssf_enrolled', 'tax_assessment', 'tds_override_reason']);
        });
    }

    private function backfillPayslipLines(): void
    {
        $paisa = fn (mixed $rupees): int => (int) round((float) $rupees * 100);

        DB::table('payrolls')->orderBy('id')->chunkById(500, function ($payrolls) use ($paisa) {
            $structures = DB::table('salary_structures')
                ->whereIn('staff_id', $payrolls->pluck('staff_id')->unique())
                ->get()
                ->keyBy(fn ($structure) => $structure->school_id.':'.$structure->staff_id);

            foreach ($payrolls as $payroll) {
                $structure = $structures->get($payroll->school_id.':'.$payroll->staff_id);
                $allowancesMatch = $structure
                    && $paisa($structure->dearness_allowance) + $paisa($structure->hra_allowance) + $paisa($structure->other_allowance) === $paisa($payroll->total_allowance);
                $deductionsMatch = $structure
                    && $paisa($structure->pf_deduction) + $paisa($structure->cit_deduction) + $paisa($structure->tax_deduction) === $paisa($payroll->total_deduction);

                DB::table('payrolls')->where('id', $payroll->id)->update([
                    'dearness_allowance' => $allowancesMatch ? $structure->dearness_allowance : 0,
                    'hra_allowance' => $allowancesMatch ? $structure->hra_allowance : 0,
                    'other_allowance' => $allowancesMatch ? $structure->other_allowance : $payroll->total_allowance,
                    'pf_deduction' => $deductionsMatch ? $structure->pf_deduction : 0,
                    'cit_deduction' => $deductionsMatch ? $structure->cit_deduction : 0,
                    'tds_computed' => $deductionsMatch ? $structure->tax_deduction : 0,
                    'tds' => $deductionsMatch ? $structure->tax_deduction : 0,
                    'other_deduction' => $deductionsMatch ? 0 : $payroll->total_deduction,
                ]);
            }
        });
    }
};
