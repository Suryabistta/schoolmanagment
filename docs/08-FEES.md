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
- Takes payment: `cash`, `bank`, `cheque` (eSewa/Khalti receipts come only from verified gateway payments).
- A counter payment can never be more than the dues (partial is fine).
- Generates sequential receipt numbered per fiscal year (e.g., `2083/84-0001`).
- For cash: accepts tendered amount and calculates exact change to return.
- Fine waiver option available for school admins.
- **Closed cash days**: once a collector's cash for a day has been handed over, that collector can no longer record cash dated on that day ("Ask a school admin to record this receipt"). A school admin still can; the cash book then shows the day as reopened.
- The collect page warns when the student has bank deposits still awaiting approval, so the same money is not taken twice.

### E. Receipts & Approvals (`ReceiptController`)
- All payments recorded in `fee_payments` and allocated to invoices oldest first, each invoice's late fine before its fee (`fee_payment_allocations`). The flat late fine is charged once per invoice.
- Bank deposits entered by accountants require approval by school admins when `fees_bank_requires_approval` setting is enabled. The split shown while a deposit is pending is only a preview: **on approval it is planned again against the dues as they are then** (other payments may have arrived meanwhile), so nothing is paid twice and the fine is not charged again.
- **Excess** (`fee_payments.unallocated`): money above the dues it could pay (an approved deposit whose dues were already paid, an online payment that overtook a counter payment) is never absorbed into an invoice. It is shown on the receipt, the admin receipt view, the dues report ("Excess payments: refund or hold as advance") and the collection report; the school refunds it or keeps it as an advance (there is no refund/advance action in the app yet).
- **TEST receipts** (`fee_payments.is_test`): settled through a gateway's sandbox. Marked TEST on the receipt and in every admin list, and left out of every collection total (`FeePayment::counted()`; `FeePayment::settled()` includes them for lists).
- Cancellation: Admins can cancel a receipt with a required reason; cancellation immediately rolls back the invoice's paid amounts and restores status.

### F. Reports & Daily Cash Book (`FeeReportController`)
- **Outstanding Dues**: List of all unpaid invoices with student and class, balance due, and CSV export; plus the list of excess payments to refund or hold as advance.
- **Collection Summary**: Filtered by date range, payment method, and collector, with CSV export. Totals and the CSV count real money only; TEST receipts are listed marked TEST.
- **Cash Book**: Daily cash receipts per counter collector with confirmation of hand-over to admin (`FeeDayClosing`). Hand-overs are **append-only**: each confirmation stores a snapshot (cash total and receipt count at that moment) and a later one adds a row, keeping the history. The cash book compares each collector's latest snapshot with the cash now on the book; a difference (a receipt added or cancelled after the hand-over) shows as "Mismatch" and the day as "Day reopened" until it is handed over again. Receipts entered after the day's cash was handed over are flagged "Entered after hand-over". Confirming again when nothing changed adds no row.
- **Income & Expense Summary** (expenses module, `/admin/expenses/summary`): counted fee receipts (no cancelled, pending, rejected or TEST receipts) against expenses for one Nepali fiscal year (1 Shrawan to end of Asar; current year by default, selector for the last five), both worked in paisa.

### G. Public Online Fee Payment (`/pay-fees`)
- **Self-Service Student Lookup**: Payer enters Admission Number + DOB (AD or BS) or registered guardian phone (compared after `NepalPhone::normalize`, so `+977-98…` matches).
  - Every failed lookup gets the same message, so the form does not reveal which admission numbers exist.
  - Rate limits: per IP (`fee-lookup`: 5/minute, 40/day) and per school + admission number across all IPs (10 failures/hour, then "Too many attempts"; `PayFeeController::MAX_FAILED_LOOKUPS`). There is no captcha (no provider keys).
  - A successful lookup starts a new session id. The looked-up student is forgotten after 30 minutes without activity (`PayFeeController::IDLE_MINUTES`).
- **Dues Display**: Shows outstanding invoice breakdown and total amount due.
- **Gateways Supported**:
  - **eSewa ePay v2**: Form-based HMAC-SHA256 redirect.
  - **Khalti KPG-2**: API-initiated payment redirect with server-side callback verification.
- **Verification** (`OnlinePaymentVerifier`): the payer's return is never trusted; the gateway is asked server to server. Online payment statuses:
  - `completed`: receipt issued; final, no later answer changes it.
  - `pending`: no final answer yet (gateway says pending/ambiguous, or could not be reached). The payer sees "We're confirming your payment" (`/pay-fees/status/{uuid}`), not "failed".
  - `failed`: the gateway said it did not happen. A failed payment can still complete if the gateway later confirms it.
  - `review`: the gateway confirmed a **different amount** than expected. Nothing is settled; it is listed under "Online payments to check" on the admin receipts page (with pending ones still unconfirmed after a day) and audited as `fee.online.amount_mismatch`.
- **Reconciliation**: `php artisan fees:reconcile-online` (scheduled every 15 minutes, without overlapping) re-checks, per school, pending payments from the last 7 days and failed ones from the last 48 hours (older than 10 minutes) and settles confirmed ones. `--failed-hours=N` widens the failed window for a one-off catch-up (for example after deploying this, for payments the old code marked failed while the gateway still had them pending).
- **Idempotent Settlement**: Settle through `PaymentService::settleOnline`, generating official electronic receipt. It refuses a sandbox payment in production and an amount mismatch.
- **Test (sandbox) mode**: gateway mode defaults to sandbox. In production (`APP_ENV=production`) a sandbox gateway is never offered, started or settled: the pay page asks parents to pay at the school office. Elsewhere sandbox payments run, with a TEST MODE banner on the pay pages, and their receipts are TEST receipts (see E).

### H. Fee & Gateway Settings
- Changing a gateway's mode, merchant code or secret key requires the admin's current password (field on the settings form). Billing rules and on/off switches do not.
- Every gateway change is audited as `fee.settings.gateway_changed` with the names of the changed fields only (never merchant codes or secrets).
- While a switched-on gateway is in sandbox the settings page shows a TEST MODE banner.
