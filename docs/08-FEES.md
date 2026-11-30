# Fees & Payments Module

Fee structures per class, individual student scholarships and discounts, monthly invoice generation (class fees, bus fares and hostel room fees) run in the background for large schools, one-off charges, counter collection with cash and change calculation (cash, QR / wallet, bank, cheque), a per-student advance (credit) ledger with refunds, receipt numbering per fiscal year with print layouts for A5, A4 and 80 mm thermal paper, bank deposit approvals, cancellation with audit trail, eSewa and Khalti online payments (full or partial), library fines collected as fees, daily cash book with collector hand-overs, and overdue dues reports.

---

## 1. Module Overview
- Key: `fees` (configured in `config/modules.php`, depends on `students`).
- Routes:
  - Admin: `routes/admin/fees.php` (prefix `/admin/fees`, middleware `auth, active, module:fees, can:manage-fees`).
  - Public: `routes/fees-public.php` (prefix `/pay-fees`, middleware `module:fees`).
- Money: Stored strictly as **integer paisa** (1 Rupee = 100 Paisa) to avoid float rounding errors. Shown with `Money::format()` ("रु 1,23,456.00", Nepali lakh grouping; views never add their own "Rs "). Receipts also print the amount in words with `Money::inWords()` ("Rupees One Lakh Twenty-Three Thousand Four Hundred Fifty-Six and Fifty Paisa Only"). CSV exports use plain decimal rupees (`Money::decimal()`) so spreadsheets can add them up.
- Dates: fee screens show dates through the school's AD/BS setting (`NepaliDate::format()`); date inputs stay as they are.

---

## 2. Capabilities & Role Gating
| Feature | Ability Gate | Allowed Roles |
|---|---|---|
| View fee dashboard, counter collect, receipts (and their own paper choice), invoices, generate invoices, one-off charges, apply advance to dues, heads, structures, discounts, reports, see the online payments to check | `manage-fees` | School Admin, Accountant |
| Cancel receipt, approve/reject a receipt awaiting approval (bank deposit, cheque, QR / wallet), confirm cash hand-over, refund advance, remove a one-off charge (a library fine too), act on online payments to check, fee & gateway settings (the school's receipt paper too) | `administer-fees` | School Admin |
| Teacher, Content Editor | — | ❌ Blocked (403 Forbidden) |

---

## 3. Core Architecture & Workflow

### A. Fee Heads & Structures
- **Fee Heads**: Categories of fees (`App\Models\Fees\FeeHead`) with billing frequency: `monthly`, `annual`, `one_time`.
- **Fee Structure**: Class × Fee Head matrix (`App\Models\Fees\FeeStructure`) for a specific academic year.

### B. Discounts & Scholarships
- Assigned per student per academic year (`App\Models\Fees\FeeDiscount`).
- Can apply to a specific fee head or the whole invoice. "Whole invoice" covers the class fees only: transport and hostel lines get only a discount given for the Transport or Hostel head.
- Type can be `percent` (1–100%) or `fixed` (rupees).
- Automatically deducted during invoice generation.
- The list can be searched by student name, admission number or reason.

### C. Invoice Generation
- Invoices (`App\Models\Fees\FeeInvoice`, kind `monthly`) generated in bulk per academic year and BS Month (e.g., Baisakh 2083) via `InvoiceGenerator`, for the whole school or one class.
- One monthly invoice per student and BS period (`student_id`, `academic_year_id`, `bs_year`, `bs_month`, `charge_no` = 0).
- Statuses: `unpaid`, `partial`, `paid`.
- **Lines**: the class fee structure (monthly heads every month; annual and one-time heads on the first invoice of the year that does not already have them), plus:
  - **Transport** (transport module on): the stop's `monthly_fare` for a student whose transport assignment for that academic year ran at any time in the month. Assignments have no start/end dates, so *assigned* is the row's `created_at` and *discontinued* its `updated_at` once the status is `discontinued`: charged if assigned before the month ended and still active, or discontinued on/after its first day.
  - **Hostel** (hostel module on): the room's `monthly_fee` for a student holding a bed at any time in the month (`allocated_at` on/before its last day, not vacated before its first day); once per month, at the dearest room if they moved.
  - A student assigned or allocated during the month is charged for that whole month; nothing is charged after the month they left. Fee heads "Transport" and "Hostel" are created (monthly, active) the first time they are needed; switching a head off stops that billing. If the class fee structure already has an amount for the same head, that class-wide amount wins (a head is billed once per invoice).
- **Safe to run again**: an existing invoice for the month only gets the lines it is missing (for example a bus assignment made after the first run, or a head added to the structure); lines already on it are never changed or removed, and whole-invoice fixed discounts are not taken again. A paid invoice that gets a new line becomes part paid.
- A student holding an **advance** has it applied to the new or topped-up invoice straight away (see E).
- **At scale**: `FeeInvoiceRun` records each request (period, class, totals, `last_enrollment_id` cursor). Up to `FeeInvoiceController::INLINE_LIMIT` (300) students are billed during the request; larger runs go to the queue (`App\Jobs\GenerateFeeInvoices`, tenant-aware via `RunsForSchool`) and the admin is sent to a progress page ("Generating… 640 of 2,000", refreshing itself; recent runs are listed on the generate page). The job works in chunks of 100 students (one transaction and a handful of bulk queries per chunk), saves progress after each chunk, hands the rest to a follow-up job after 45 seconds, and is retried safely (generation is idempotent). While a run for the same month and class is queued or running (touched in the last 10 minutes), submitting again shows that run instead of starting another. A failed run says so; generating the month again finishes it. Audited as `fee.invoices.generated` when a run completes.

### C2. One-off Charges (`ChargeController`, `ChargeService`)
- Exam form fee, uniform, tour, fine…: a fee head, an amount, a BS month and optionally a due date (default: the month's due day, never before today) and a note, for **one student** (admission number, also from the student's collect page) or **every active student of a section** (current academic year).
- Each charge is its own invoice (kind `charge`, `charge_no` 1, 2, … within the student's BS month, `description` = head and note, `created_by`), so it shows in dues, on the parent's pay page and in the app, and is collected like any invoice. **Charges never get a late fine.** A student holding an advance has it applied at once (except to library fines, see I).
- Listed under Fees → One-off charges (searchable) and with a "One-off" badge in invoices and dues. A school admin can remove a charge added by mistake while nothing has been paid or planned against it (no receipt or pending deposit allocation).
- Audited: `fee.charge.added` (head, amount, period, students), `fee.charge.removed`.

### D. Counter Collection (`CollectController`)
- Search active student by name, admission number, or class filter.
- Displays all outstanding invoices oldest first, calculating balances and late fines.
- Takes payment: `cash`, `qr` (QR / wallet: Fonepay and similar), `bank`, `cheque` (eSewa/Khalti receipts come only from verified gateway payments). Every method but cash needs a reference (voucher, cheque or QR transaction number).
- **QR / wallet**: recorded immediately by default (the collector checks the merchant app first); a school can make QR receipts taken by non-admins wait for approval (see E). It is not cash: it is left out of the cash book's cash and hand-overs and listed apart there, and has its own total in the collection report.
- **Cheque**: a cheque taken by an accountant waits for a school admin's approval by default (a cheque can bounce; see E).
- Partial payment is fine. A counter payment **above the dues** is allowed once the collector ticks "Keep the extra as advance" (the page shows "रु X will be kept as advance" as soon as the amount exceeds the dues); without it the payment is refused. With no dues at all, the whole amount is taken as advance.
- Generates sequential receipt numbered per fiscal year (e.g., `2083/84-00001`), then opens the receipt's print page (see E2).
- For cash: accepts tendered amount and calculates exact change to return.
- The page also shows the student's **advance** with its history, "Apply … of the advance to the dues now", a refund form for school admins, and an "Add a one-off charge" form.
- Fine waiver option available for school admins.
- **Closed cash days**: once a collector's cash for a day has been handed over, that collector can no longer record cash dated on that day ("Ask a school admin to record this receipt"). A school admin still can; the cash book then shows the day as reopened.
- The collect page warns when the student has bank deposits still awaiting approval, so the same money is not taken twice.

### E. Receipts & Approvals (`ReceiptController`)
- All payments recorded in `fee_payments` and allocated to invoices oldest first, each invoice's late fine before its fee (`fee_payment_allocations`). The flat late fine is charged once per invoice.
- **Receipts awaiting approval**: a receipt recorded by someone other than a school admin waits for a school admin's approval (`approval` = `pending`; not counted anywhere, not applied to the dues, no advance kept from it) when fee settings say so for its method (`FeeSettings::requiresApproval`):
  - bank deposit: "Bank deposits require admin approval" (`fees_bank_requires_approval`, off unless switched on);
  - cheque: "Cheque receipts need admin approval" (`fees_cheque_requires_approval`, **on** unless switched off: cheques can bounce);
  - QR / wallet: "QR / wallet receipts need admin approval" (`fees_qr_requires_approval`, off unless switched on).
  A school admin's own receipts never wait. Approve / Reject are on the receipt page (audited `fee.payment.approved` / `fee.payment.rejected`); the collect page warns about the student's receipts still awaiting approval, and the collect dashboard counts them. The split shown while a receipt is pending is only a preview: **on approval it is planned again against the dues as they are then** (other payments may have arrived meanwhile), so nothing is paid twice and the fine is not charged again. Money above the dues on a pending receipt ("Keep the extra as advance") becomes advance only on approval.
- **Advance (credit) ledger** (`fee_credit_entries`, `FeeCreditEntry`): money above the dues a receipt could pay (`fee_payments.unallocated`: a confirmed counter overpayment, an approved deposit whose dues were already paid, an online payment that overtook a counter payment) is never absorbed into an invoice; it becomes the student's advance once the receipt counts (a pending deposit: on approval). Every entry is signed paisa and names the receipt the money came from:
  - `advance` (+): kept from a receipt.
  - `applied` (−): paid an invoice. Applied **automatically** when the student's next invoices are generated or a charge is added (never to a library fine: those wait for the counter), or **manually** from the collect page ("Apply advance", accountants too; this pays library fines as well); oldest dues first (late fines as on that day), drawing on the oldest receipts' advance first. Each part is an allocation of the source receipt marked `from_advance`, so the invoice shows "(from advance)" and cancelling that receipt reverses it too.
  - `refund` (−): a school admin gives advance back (amount up to the advance held, method cash/bank/cheque/QR, reference unless cash, reason). Cash refunds are listed in that day's cash book (paid out by the admin, not taken from collectors' hand-overs).
  - `cancelled` (−): what is left of a receipt's advance when the receipt is cancelled.
  - Balance = sum of entries. Shown on the collect page, the student profile, the receipt ("Kept as advance", and the advance held on the print), the dues report ("Advance held", per student) and the collection report.
  - Audited: `fee.advance.applied`, `fee.advance.refunded`.
  - The migration turned every existing `unallocated` amount on a valid, approved receipt into an `advance` entry dated on the receipt.
- **TEST receipts** (`fee_payments.is_test`): settled through a gateway's sandbox. Marked TEST on the receipt and in every admin list, and left out of every collection total (`FeePayment::counted()`; `FeePayment::settled()` includes them for lists).
- Cancellation: Admins can cancel a receipt with a required reason; cancellation immediately rolls back the invoices' paid amounts (including what its advance paid later) and restores status, and takes back what is left of its advance. A receipt part of whose advance was refunded cannot be cancelled.

### E2. Printing Receipts
- `receipts/{payment}/print` is the receipt alone (no admin layout), with a toolbar that is not printed (paper, Print, back to the student, next student). After saving a receipt the counter lands here and the print dialog opens.
- Paper (`ReceiptPaper`): **A5** (default), **A4** with an office copy and a student copy (cut line between), **80 mm thermal** (narrow, `@page 80mm × 297mm`; thermal drivers stop feeding after the content).
  - The **school's default** is set only in fee settings by a school admin (`fees_receipt_paper`, audited with the other settings as `fee.settings.updated`).
  - Choosing a paper on the receipt page or the print page remembers it **for that collector only** (`users.receipt_paper`, `FeeSettings::receiptPaperFor()`), so each counter keeps its own printer; it overrides the school's default for that person and changes nothing for anyone else.
- Shows school name (and Nepali name), address and phone, receipt no, BS and AD date, student, class and roll, what was paid (period, heads, fine), the part kept as advance, the total, the **amount in words**, payment mode and reference, cash tendered and change, the advance held, and a TEST / CANCELLED / PENDING stamp when it applies. The parents' PDF receipt and the online receipt also show the amount in words.

### F. Reports & Daily Cash Book (`FeeReportController`)
- **Outstanding Dues**: List of all unpaid invoices (monthly and one-off) with student, class, period, balance due, and CSV export; plus **Advance held**: the total and the students holding the most advance.
- **Collection Summary**: Filtered by date range, payment method, and collector, with CSV export. Cards for cash, QR / wallet, bank and cheque, and online. Totals and the CSV count real money only; TEST receipts are listed marked TEST. Money received above the dues in the period is noted as kept as advance (it is part of the total).
- Every filter control on the fee lists and reports has a label (visually hidden where the placeholder says it).
- **Cash Book**: Daily cash receipts per counter collector with confirmation of hand-over to admin (`FeeDayClosing`). Hand-overs are **append-only**: each confirmation stores a snapshot (cash total and receipt count at that moment) and a later one adds a row, keeping the history. The cash book compares each collector's latest snapshot with the cash now on the book; a difference (a receipt added or cancelled after the hand-over) shows as "Mismatch" and the day as "Day reopened" until it is handed over again. Receipts entered after the day's cash was handed over are flagged "Entered after hand-over". Confirming again when nothing changed adds no row.
- **Income & Expense Summary** (expenses module, `/admin/expenses/summary`): counted fee receipts (no cancelled, pending, rejected or TEST receipts) **less advance refunded** to payers in the year (refund entries dated in it, except refunds of TEST receipts' advance; shown as their own "Refunds" line) against expenses for one Nepali fiscal year (1 Shrawan to end of Asar; current year by default, selector for the last five), all worked in paisa.

### G. Public Online Fee Payment (`/pay-fees`)
- **Self-Service Student Lookup**: Payer enters Admission Number + DOB (AD or BS) or registered guardian phone (compared after `NepalPhone::normalize`, so `+977-98…` matches).
  - Every failed lookup gets the same message, so the form does not reveal which admission numbers exist.
  - Rate limits: per IP (`fee-lookup`: 5/minute, 40/day); per school + admission number **from one IP** (10 failures/hour, then "Too many attempts" for that IP only; `PayFeeController::MAX_FAILED_LOOKUPS`); and per school + admission number **across all IPs** (60 failures/hour; `MAX_FAILED_LOOKUPS_ALL_IPS`), much higher so a stranger cannot lock a family out with a few wrong tries while guessing from many IPs stays slow. A successful lookup clears that IP's count, not the all-IPs count. There is no captcha (no provider keys).
  - A successful lookup starts a new session id. The looked-up student is forgotten after 30 minutes without activity (`PayFeeController::IDLE_MINUTES`).
- **Dues Display**: Shows outstanding invoice breakdown and total amount due.
- **What to pay**: the payer ticks months (every overdue month, and at least the oldest, is ticked at first; ticking a month ticks the older ones, unticking one unticks the newer ones) or enters an amount. The amount is always worked out on the server from the dues as they are then (`PayFeeController::chosenAmount`): ticked months must be the oldest unpaid ones ("Choose the months to pay starting from the oldest…"), an amount must be from the minimum up to the dues. The minimum is the school's `fees_online_minimum` if set, otherwise the oldest month's due (never more than the dues). The page never sends amounts per invoice; the payment is allocated oldest first when it settles. A request without a choice pays everything (older app links).
- **Pay fees link**: "Pay fees" is in the public site menu (and a "Pay fees online" button in the homepage contact section) when the fees module is on.
- **From the app** (`fees.pay.app`, a 30-minute signed link that already identifies the child): checked by `ValidateSchoolSignature`, like the app's document links, so a link the app made on the subdomain still opens after the redirect to the school's primary custom domain; an edited or expired link is refused (403).
- **Gateways Supported**:
  - **eSewa ePay v2**: Form-based HMAC-SHA256 redirect.
  - **Khalti KPG-2**: API-initiated payment redirect with server-side callback verification.
- **Verification** (`OnlinePaymentVerifier`): the payer's return is never trusted; the gateway is asked server to server. Online payment statuses:
  - `completed`: receipt issued; final, no later answer changes it.
  - `pending`: no final answer yet (gateway says pending/ambiguous, or could not be reached). The payer sees "We're confirming your payment" (`/pay-fees/status/{uuid}`), not "failed".
  - `failed`: the gateway said it did not happen. A failed payment can still complete if the gateway later confirms it.
  - `review`: the gateway confirmed a **different amount** than expected. Nothing is settled; it is listed under "Online payments to check" on the admin receipts page (with pending ones still unconfirmed after a day) and audited as `fee.online.amount_mismatch`.
- **Online payments to check** (`OnlinePaymentController`, school admins; accountants see the list but not the buttons, and get 403):
  - **Check again now** (both kinds): asks the gateway again (`OnlinePaymentVerifier::recheck`). A pending one follows the usual rules; one under review is settled if the gateway now confirms the expected amount, and otherwise stays under review with the latest answer in its note. Audited `fee.online.rechecked` (from → to).
  - **Settle…** (under review only): the admin types the amount the gateway confirmed and a note (what they checked). The gateway is asked again first: only a payment it reports as completed, for exactly that amount, is settled, through the normal `record()` path (receipt for the money received, oldest dues first, anything above the dues kept as advance; TEST payments never on the live site). Audited `fee.online.settled_by_admin` (expected, confirmed, receipt no, note).
  - **Mark failed…** (both kinds): required reason; status `failed`, note "Marked failed by a school admin: …", audited `fee.online.marked_failed`. Like any failed payment it is still re-checked by the reconcile command for 48 hours after it started, so money the gateway later confirms still gets a receipt (or comes back for review).
- **Reconciliation**: `php artisan fees:reconcile-online` (scheduled every 15 minutes, without overlapping) re-checks, per school, pending payments from the last 7 days and failed ones from the last 48 hours (older than 10 minutes) and settles confirmed ones. `--failed-hours=N` widens the failed window for a one-off catch-up (for example after deploying this, for payments the old code marked failed while the gateway still had them pending).
- **Idempotent Settlement**: Settle through `PaymentService::settleOnline`, generating official electronic receipt. It refuses a sandbox payment in production and an amount mismatch.
- **Test (sandbox) mode**: gateway mode defaults to sandbox. In production (`APP_ENV=production`) a sandbox gateway is never offered, started or settled: the pay page asks parents to pay at the school office. Elsewhere sandbox payments run, with a TEST MODE banner on the pay pages, and their receipts are TEST receipts (see E).

### H. Fee & Gateway Settings
- Billing rules: due day, flat late fine, grace days, approval of bank deposits, cheques (on by default) and QR / wallet receipts taken by non-admins (see E); **receipt paper** (the school's default, see E2); **least amount parents may pay online** (`fees_online_minimum`, empty = the oldest month's due); **library overdue fine per day** (`fees_library_fine_per_day`; until saved here the old `library_fine_per_day` setting, Rs 5 by default, applies); **largest library fine for one book** (`fees_library_fine_maximum`, empty = Rs 500, `FeeSettings::DEFAULT_LIBRARY_FINE_MAXIMUM`). Amount fields take plain rupees. Saving is audited as `fee.settings.updated` (including the approval switches and paper).
- Changing a gateway's mode, merchant code or secret key requires the admin's current password (field on the settings form). Billing rules and on/off switches do not.
- Every gateway change is audited as `fee.settings.gateway_changed` with the names of the changed fields only (never merchant codes or secrets).
- While a switched-on gateway is in sandbox the settings page shows a TEST MODE banner.

### I. Library Fines
- Library staff (teachers too, without any fees access) record issues; the dates are bounded so a late return cannot post an outsized charge: the issue date cannot be in the future or more than 180 days back (`LibraryController::MAX_BACKDATED_DAYS`), and the return date must be from the issue date to one year after it.
- When a book is returned late (`LibraryController::returnBook`), the fine is days overdue × the per-day fine in fee settings, **never more than the largest library fine** in fee settings (Rs 500 unless the school sets its own). For a student borrower with the fees module on, it is posted as a one-off charge (head "Library fine", one-time, created when first needed; this BS month, due today; description "Library fine: <title> returned N days late"; `fee_invoices.book_issue_id` names the issue), so it appears in dues and is collected at the counter. Staff fines, and fines while the fees module is off, are only recorded on the issue (`book_issues.fine_amount`).
- A library fine is **never paid from the student's advance automatically** (not when it is posted, nor when invoices are generated or another charge is added): it waits for normal collection. A collector can still pay it from the advance with "Apply advance" on the collect page.
- A school admin can remove a library fine while nothing is paid on it (Remove this charge, on the invoice page, as for any charge); that also clears the fine on the book issue (audited `fee.charge.removed` with the `book_issue_id`).

### J. Student Profile
- The admin student profile shows a **Fees** card to staff who may collect fees (fees module on): dues now (with late fines), advance held, the last payment that counts (with its date) and a "Collect fee" button.

---

## 4. Deploying
- Migrations: `2026_11_27_133820_add_charges_to_fee_invoices_table` (kind, charge_no, description, created_by; the unique period index now includes charge_no), `2026_11_27_133821_create_fee_credit_entries_table` (advance ledger, `fee_payment_allocations.from_advance`, backfill of existing excess into advance), `2026_11_27_133823_create_fee_invoice_runs_table`, `2026_11_27_154023_add_book_issue_id_to_fee_invoices_table` (library fines name their book issue), `2026_11_27_154024_add_receipt_paper_to_users_table` (each collector's own receipt paper).
- After deploying, cheques taken by accountants wait for approval (the new default); a school that does not want this switches "Cheque receipts need admin approval" off in fee settings.
- A queue worker must run (`php artisan queue:work`, as for SMS and push jobs), or large invoice runs stay "Waiting to start".
- Known limits: transport assignments have no start/end dates (see C). Library fines posted before `book_issue_id` existed are not marked as library fines, so the advance can still pay them automatically.
