# Fees & Payments Module

Fee structures per class, individual student scholarships and discounts, monthly invoice generation, counter collection with cash and change calculation, receipt numbering per fiscal year, bank deposit approvals, cancellation with audit trail, eSewa and Khalti online payments, daily cash book with collector hand-overs, and overdue dues reports.

---

## 1. Module Overview
- Key: `fees` (configured in `config/modules.php`, depends on `students`).
- Routes:
  - Admin: `routes/admin/fees.php` (prefix `/admin/fees`, middleware `auth, active, module:fees, can:manage-fees`).
  - Public: `routes/fees-public.php` (prefix `/pay-fees`, middleware `module:fees`).
- Money: Stored strictly as **integer paisa** (1 Rupee = 100 Paisa) to avoid float rounding errors.

---

## 2. Capabilities & Role Gating
| Feature | Ability Gate | Allowed Roles |
|---|---|---|
| View fee dashboard, counter collect, receipts, invoices, heads, structures, discounts, reports | `manage-fees` | School Admin, Accountant |
| Cancel receipt, approve/reject bank deposit, confirm cash hand-over, fee & gateway settings | `administer-fees` | School Admin |
| Teacher, Content Editor | — | ❌ Blocked (403 Forbidden) |

---

## 3. Core Architecture & Workflow

### A. Fee Heads & Structures
- **Fee Heads**: Categories of fees (`App\Models\Fees\FeeHead`) with billing frequency: `monthly`, `annual`, `one_time`.
- **Fee Structure**: Class × Fee Head matrix (`App\Models\Fees\FeeStructure`) for a specific academic year.

### B. Discounts & Scholarships
- Assigned per student per academic year (`App\Models\Fees\FeeDiscount`).
- Can apply to a specific fee head or the whole invoice.
- Type can be `percent` (1–100%) or `fixed` (rupees).
- Automatically deducted during invoice generation.

### C. Invoice Generation
- Invoices (`App\Models\Fees\FeeInvoice`) generated in bulk per academic year and BS Month (e.g., Baisakh 2083) via `InvoiceGenerator`.
- Invoices are unique per student and BS period (`student_id`, `academic_year_id`, `bs_year`, `bs_month`).
- Statuses: `unpaid`, `partial`, `paid`.

### D. Counter Collection (`CollectController`)
- Search active student by name, admission number, or class filter.
- Displays all outstanding invoices oldest first, calculating balances and late fines.
- Takes payment: `cash`, `bank`, `cheque`, `esewa`, `khalti`.
- Generates sequential receipt numbered per fiscal year (e.g., `2083/84-0001`).
- For cash: accepts tendered amount and calculates exact change to return.
- Fine waiver option available for school admins.

### E. Receipts & Approvals (`ReceiptController`)
- All payments recorded in `fee_payments` and allocated to invoices oldest first (`fee_payment_allocations`).
- Bank deposits entered by accountants require approval by school admins when `fees_bank_requires_approval` setting is enabled.
- Cancellation: Admins can cancel a receipt with a required reason; cancellation immediately rolls back the invoice's paid amounts and restores status.

### F. Reports & Daily Cash Book (`FeeReportController`)
- **Outstanding Dues**: List of all unpaid invoices with student and class, balance due, and CSV export.
- **Collection Summary**: Filtered by date range, payment method, and collector, with CSV export.
- **Cash Book**: Daily cash receipts per counter collector with confirmation of hand-over to admin (`FeeDayClosing`).

### G. Public Online Fee Payment (`/pay-fees`)
- **Self-Service Student Lookup**: Payer enters Admission Number + DOB (AD or BS) or registered guardian phone.
- **Dues Display**: Shows outstanding invoice breakdown and total amount due.
- **Gateways Supported**:
  - **eSewa ePay v2**: Form-based HMAC-SHA256 redirect.
  - **Khalti KPG-2**: API-initiated payment redirect with server-side callback verification.
- **Idempotent Settlement**: Settle through `PaymentService::settleOnline`, generating official electronic receipt.
