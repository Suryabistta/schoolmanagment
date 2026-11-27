# Payroll and Expenses

Monthly staff payroll by Bikram Sambat month with Social Security Fund (SSF) contributions and income tax (TDS) worked out from the tax slabs, editable and regenerable unpaid payslips, a bank sheet for salary transfers and a monthly SSF summary. Expenses are daily expense vouchers with categories, edit and void, and an income and expense summary per Nepali fiscal year.

All amounts in these two modules are **decimal rupees** (`decimal(12,2)`), unlike fees, which stores integer paisa. Sums are worked in integer paisa (`PayslipCalculator::paisa()`, `Money::parse()`) and shown with `App\Services\Fees\Money::rupees()`: "रु 1,25,000.00", with Nepali lakh grouping. Views do not add their own "Rs." prefix.

## Modules
- `payroll` in `config/modules.php`. Routes are in `routes/admin/payroll.php` behind `module:payroll`. Managing payroll needs `can:manage-payroll`. "My payslips" needs `can:view-own-payslips`.
- `expenses`. Routes are in `routes/admin/expenses.php` behind `module:expenses` and `can:manage-expenses`.

## Roles
| | School admin | Accountant | Teacher / other staff | Editor |
|---|---|---|---|---|
| Salary structures, run, edit and regenerate payroll, mark paid, bank sheet, SSF summary, SSF settings | ✓ | ✓ | | |
| Own payslips (web "My payslips", app, PDF) | if linked to a staff record | if linked | if linked | |
| Expenses, categories, edit, void, income and expense summary | ✓ | ✓ | | |

## Payroll data model
```
salary_structures  staff_id (unique per school), basic_salary, dearness_allowance, hra_allowance,
                   other_allowance, pf_deduction, cit_deduction,
                   ssf_enrolled, tax_assessment (single|couple), bank_name, bank_account_no,
                   status (active|inactive)
payrolls           staff_id, year_bs, month_bs (unique per staff and month),
                   basic_salary, dearness_allowance, hra_allowance, other_allowance,
                   pf_deduction, cit_deduction, other_deduction,
                   ssf_enrolled, ssf_employee, ssf_employer,
                   tax_assessment, tds_computed, tds, tds_override_reason,
                   total_allowance, total_deduction, net_salary,
                   payment_mode, payment_status (unpaid|paid), paid_at, notes
```
Every line of a payslip is stored on the payslip itself, so changing a salary structure never changes a payslip already generated. `total_deduction` = PF + CIT + other deduction + SSF employee share + TDS. The school's SSF share is not a deduction; it is shown on the payslip for information.

Migration `2026_11_27_133621_add_ssf_tds_and_bank_details_to_payroll_tables` added these columns and dropped the old flat `salary_structures.tax_deduction` (TDS is now worked out from the slabs). Existing payslips were split into lines from their staff member's structure when its amounts still added up to the payslip's totals; otherwise the totals went to "other allowance" and "other deduction". Rolling back restores `tax_deduction` as 0.

## SSF (Social Security Fund)
- Opt-in per staff member: tick "Enrolled in the Social Security Fund" on the salary structure.
- Contributions are a percentage of the **basic salary**: employee 11% (deducted from pay) and employer 20% (paid by the school on top), 31% in all.
- The rates are school settings (`payroll_ssf_employee_percent`, `payroll_ssf_employer_percent`) under Payroll → SSF & tax settings. Defaults are in `config/payroll.php` (`ssf.employee_percent`, `ssf.employer_percent`). New rates apply to payslips generated or regenerated after the change. Changes are audited as `payroll.settings_updated` (old → new).
- Payroll → SSF summary (`/admin/payroll/ssf`) lists each enrolled person's basic salary, employee share, school share and total for a month, with totals and a CSV download (`?export=1`).

## Income tax (TDS)
**The slabs must be checked every fiscal year with the school's accountant or the Inland Revenue Department (ird.gov.np).** They live in `config/payroll.php` (`tds.slabs`), set by the platform, and are shown read-only on Payroll → SSF & tax settings with that warning.

Figures in the code (FY 2083/84, from the Finance Act 2083 as summarised in law-firm and payroll briefings, July 2026, not from the gazetted text):

| Annual taxable income | Rate |
|---|---|
| up to रु 10,00,000 | 1% (social security tax; not charged to SSF contributors) |
| रु 10,00,000 – 15,00,000 | 10% |
| रु 15,00,000 – 25,00,000 | 20% |
| रु 25,00,000 – 40,00,000 | 27% |
| above रु 40,00,000 | 29% |

The Finance Act 2083 is reported to use one schedule for single and couple assessment, so the `single` and `couple` tables are the same for FY 2083/84. Both are kept so that a year with separate couple thresholds can be entered. The FY 2082/83 tables are noted in the config file for reference.

How the monthly TDS is worked out (`App\Services\Payroll\PayslipCalculator::monthlyTds()`, `App\Services\Payroll\IncomeTax`):
1. Assessable income for the year = 12 × (basic + allowances + the school's SSF share). The employer's SSF contribution counts as the employee's income.
2. Retirement deduction = the smallest of: 12 × (SSF employee share + SSF school share + PF + CIT), one third of the assessable income, and रु 5,00,000 (`tds.retirement_deduction`).
3. Taxable income = assessable income − retirement deduction.
4. Annual tax from the slabs for the staff member's assessment (single or couple). For SSF contributors the 1% slab is not charged.
5. Monthly TDS = annual tax ÷ 12, rounded to the paisa.

This assumes the same pay in every month of the fiscal year. It does not handle insurance premium deductions, the female taxpayer rebate, remote-area allowances, a festival (Dashain) allowance month or tax already withheld earlier in the year. For those, override the TDS on the payslip (below).

**Per-payslip override.** Editing an unpaid payslip offers "Use a different TDS amount for this payslip" with a required reason. `tds_computed` keeps the slab figure, `tds` is the amount applied and `tds_override_reason` the reason. The payroll list marks the TDS "(adjusted)". The change and reason are in the audit log.

## Running payroll
Payroll → pick a BS year and month.
- **Run Payroll** creates a payslip for each active salary structure that has none for the month yet. Audit: `payroll.generated` with the number of payslips and the total net pay.
- **Edit** (unpaid only): allowances, PF, CIT, other deduction (for example an advance being recovered), the TDS override and notes. Basic salary, SSF and assessment stay as generated; TDS is worked out again from the new amounts. Deductions larger than the gross pay are refused. Audit: `payroll.payslip.updated` with each changed field old → new.
- **Regenerate unpaid** rebuilds every unpaid payslip of the month from the current salary structures (edits and TDS overrides on them are replaced), adds payslips for new active structures and removes unpaid payslips whose structure is no longer active. Paid payslips are never touched. Audit: `payroll.regenerated` with counts, the removed staff ids and the unpaid total.
- **Mark Paid** locks the payslip (`payroll.marked_paid`). A paid payslip cannot be edited or regenerated; the edit page redirects with "This payslip is already paid, so it is locked".
- **Concurrency**: Edit, Regenerate unpaid and Mark Paid each lock the payslip rows (`lockForUpdate`) inside their transaction and check the paid status again there, so a payslip marked paid by someone else meanwhile is never changed, rebuilt or removed, and a double click marks it paid (and audits it) once.
- **Bank sheet (CSV)** (`/admin/payroll/bank-sheet/export?year_bs=&month_bs=`): the month's **unpaid** payslips (the salaries still to transfer), ordered by name: `staff_name, designation, bank_name, account_number, net_pay` (plain decimal rupees, UTF-8 with BOM and formula-injection protection from `App\Support\Csv`). A blank account means the person is paid another way. Audit: `payroll.bank_sheet_exported` with row count and total.

Salary structure changes are audited as `payroll.salary_structure.created` / `.updated` with each changed field old → new, including SSF enrolment, assessment and the bank account, so a changed salary account is traceable.

## Payslips
The printable payslip (`/admin/payroll/{id}/payslip`, "My payslips" on the web, and the app's PDF in `resources/views/pdf/payslip.blade.php`) lists earnings (basic, dearness, HRA, other) and deductions (PF, CIT, SSF employee share, income tax/TDS, other), the totals, net pay and, for SSF members, the school's SSF contribution as information.

The app's payslip list (`GET /api/v1/portal/payslips`, `PortalStaffController::payslips`) takes every figure from the payslip's own stored lines, never from the current salary structure, so it matches the PDF. Each payslip has `basic`, `allowances`, `deductions`, `net` (as before) and, added: `gross`, `breakdown` (label → amount, deductions as "- रु …", lines of zero left out), `lines` (`key`, `label`, `type` earning/deduction, `amount` in paisa, `amount_formatted`, in PDF order), `school_ssf` (SSF members) and `tds_adjusted`. The top-level `breakdown` (shown by older app versions under every payslip) is now the latest payslip's lines.

## Expenses
```
expense_categories  name (unique per school), code, description
expenses            voucher_no (unique per school), date (AD), expense_category_id, amount,
                    payment_mode (cash|bank_transfer|cheque|esewa|khalti), paid_to, notes,
                    created_by, voided_at, voided_by, void_reason
```
- **Record** a voucher (`expense.created` audit). The category must belong to the school; the voucher number must be unique in the school.
- **Edit** a voucher that is not voided (`expense.updated` with each changed field old → new).
- **Void** a voucher with a required reason, from its edit page (`expense.voided` with voucher, amount and reason). A voided voucher stays in the list, struck through and marked "Void" with the date and reason, cannot be edited again, and leaves **every** total: the list's totals and voucher count, the category totals and the income and expense summary (`Expense::counted()`). Vouchers are never deleted.
- **Income & expense summary** (`/admin/expenses/summary`): counted fee receipts, less the advance refunded to payers in the year (its own "Refunds" line), against counted expenses for one Nepali fiscal year (1 Shrawan to the end of Asar; the current one by default, selector for the last five), all worked in paisa. See docs/08-FEES.md for which receipts and refunds count.

## Tests
- `tests/Unit/IncomeTaxTest.php`: slab arithmetic, the SSF waiver of the 1% slab, couple tables.
- `tests/Feature/Payroll/PayslipCalculatorTest.php`: SSF, TDS, retirement deduction and its cap, PF/CIT, school SSF rates, couple assessment.
- `tests/Feature/Payroll/PayrollTest.php`: structures, generation, mark paid, editing (TDS recalculation, override with reason, locked paid payslips, deductions over gross, tenancy, roles), regenerating, audit entries, a payslip marked paid meanwhile (edit, mark paid, regenerate).
- `tests/Feature/Payroll/PayrollReportTest.php`: bank sheet and SSF summary (CSV contents, formula injection, roles).
- `tests/Feature/Payroll/PayrollSettingsTest.php`, `tests/Feature/Payroll/MyPayslipTest.php` (web and app, the app's lines from the payslip).
- `tests/Feature/Expenses/ExpenseTest.php`: categories, recording, editing, voiding, totals and the fiscal-year summary without voided vouchers and with refunds deducted, tenancy.

## Not built yet
- Insurance premium deductions, the female taxpayer rebate, remote-area allowances, festival-allowance months and year-to-date tax balancing (use the TDS override).
- Employer PF contributions (only the employee's PF deduction is recorded).
- Per-school tax slabs (the slabs are platform-wide in `config/payroll.php`).
- Expense receipt uploads (`receipt_path` exists but there is no upload field yet) and an expense CSV export.
- The app (mobile/) still shows the top-level `breakdown` under every payslip; it should switch to each payslip's own `breakdown` or `lines`.
