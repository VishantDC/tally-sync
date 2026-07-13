# Laravel ↔ Tally ERP 9 Integration

Automate entry of students, fee receipts, and expenses created in a Laravel app into Tally ERP 9, instead of manually re-entering them, and allow managing Tally company info (create/rename) directly from the Laravel app.

## 1. Architecture

### Approach

**A. Direct connection** — Laravel talks straight to Tally's local XML/HTTP gateway via an ngrok redirect URL  
Laravel and Tally are on different networks; a tunnel (ngrok) exposes the local Tally gateway to the internet so a cloud-hosted Laravel app can reach it.

**B. Same-machine connection** — Laravel app and Tally's local server run on the same PC, communicating over localhost  
Laravel is hosted locally, with no need to cross the internet to reach Tally at all.

Both approaches use the same underlying protocol — Tally's built-in XML/HTTP gateway (enabled via **F12 → Configuration → Tally acts as Server**). The only difference is how the request reaches that gateway: over a public tunnel URL (A) or directly over localhost (B). No code changes are needed to switch between them — only the `tally_url` value stored in session changes.

## 2. Current setup in use

Tally ERP 9 is running locally with its XML server enabled. The Tally Configuration panel shows:

- **Gateway:** localhost:9999  
- **ODBC Server:** 9000  

The app currently talks to Tally through the gateway, reached via the ngrok tunnel below — not necessarily the ODBC Server port (9000), which is a separate interface. Ports are configurable per machine; confirm against your own Tally install.

An ngrok tunnel (e.g. `https://coastland-mastiff-cried.ngrok-free.dev`) exposes the local Tally gateway to the internet, allowing the Laravel app to reach it directly (Approach A).

The tunnel URL is stored in the Laravel session (`tally_url`) once a successful connection is made, and reused by every subsequent request (company info, student ledger sync, receipt voucher sync, etc.) via `TallyService::resolveUrl()`.

Because ngrok's free-tier URLs are not permanent, this tunnel address will change if ngrok is restarted — the **Connect to Tally** step needs to be repeated with the new URL whenever that happens.

### Environment configuration (`.env`)

| Variable | Purpose | Example |
|----------|---------|---------|
| `TALLY_URL` | Default Tally gateway URL | `http://127.0.0.1:9000` |
| `TALLY_FINANCIAL_YEAR` | Reference FY for the deployment (static) | `2026-27` |
| `TALLY_LEDGER_PARENT` | Parent group for student ledgers | `Sundry Debtors` |
| `TALLY_CASH_LEDGER` | Cash ledger name in Tally | `Cash` |
| `TALLY_BANK_LEDGER` | Bank ledger name in Tally | `Bank Account` |
| `TALLY_COMPANY_STATE` | State on company REMOTECMPINFO block | `Gujarat` |
| `TALLY_RECEIPT_VOUCHER_TYPE` | Voucher type name | `Receipt` |

A Tally company must be **connected** and **selected** on the dashboard before student or receipt sync will run. Session keys used: `tally_url`, `tally_company_name`, `tally_companies`.

## 3. What's implemented

### 3.1 "Connect to Tally" panel

**Form field:** `tally_url` (text input, pre-filled from `$tallyUrl`)

**Submits to:** `POST /tally/connect` → `TallyConnectionController::connect()`

**What it does:**

- Sends a **List of Companies** Collection-type XML export request to the given Tally URL.
- Parses the XML response to extract company names.
- Stores the parsed company list in `session('tally_companies')` as an array of `['company_name' => ...]`.
- Stores the working URL in `session('tally_url')`, so later requests do not require re-entering it.
- Validates that the connection is live and the URL is reachable before anything else can act on it.

### 3.2 "Company Info" panel

**Form fields:**

- `old_company_name` — hidden input, only populated when editing an existing company (set via the **Edit** link: `GET /tally/companies/{name}/edit`)
- **Company name**

**Submits to:** `POST /tally/company-info` → `TallyConnectionController::updateCompany()`

**What it does:**

- Determines intent from whether `old_company_name` is present and different from `company_name`:
  - Empty `old_company_name` → create new company (`ACTION="Create"`)
  - `old_company_name` present and different → rename (`ACTION="Alter"`)
- Builds Tally **Import Data** XML for `<COMPANY>` under **All Masters**.
- POSTs to the Tally gateway and reads back `<CREATED>` / `<ALTERED>` / `<ERRORS>` from the `<RESPONSE>` block.
- Updates the local session company list and clears `editing_company_old_name`.

**Select company:** `POST /tally/select-company` sets `session('tally_company_name')` — required before ledger/voucher sync.

### 3.3 Student → Tally Ledger (Sundry Debtor)

When a student is created or updated in Laravel, the app automatically creates or alters a matching **ledger** in Tally under **Sundry Debtors**.

**Routes:** `Route::resource('students', StudentController::class)`

**Triggers:**

| Action | Route | Tally call |
|--------|-------|------------|
| Create student | `POST /students` | `TallyService::syncStudentLedger($student, true)` |
| Update student | `PUT/PATCH /students/{id}` | `TallyService::syncStudentLedger($student, false)` |

**Flow:**

1. Student record saved locally (`students` table: name, admission no, fees, course, etc.).
2. A related `student_tally_syncs` row is created/loaded (one-to-one with student) to track Tally sync state separately from core student data.
3. `syncStudentLedger()` builds **Import Data → All Masters** XML:

```xml
<LEDGER NAME="{lookup_name}" ACTION="Create|Alter">
  <NAME>{student_name}</NAME>
  <PARENT>Sundry Debtors</PARENT>
  <OPENINGBALANCE>{balance_due} Dr</OPENINGBALANCE>
</LEDGER>
```

- **Ledger name** = student name (on create, lookup and new name are the same; on rename, lookup uses the previous `ledger_name` from `student_tally_syncs`).
- **Opening balance** = outstanding fees (`total_fees − paid`), formatted as `Dr` (amount receivable from student).
- **Parent group** = `TALLY_LEDGER_PARENT` (default `Sundry Debtors`).

4. On success, `student_tally_syncs` is updated: `ledger_name`, `synced_at`, `last_response`.
5. On failure, student remains saved locally; `sync_error` is stored and shown in the UI.

**Prerequisites in Tally:**

- Active company selected in Laravel session.
- `Sundry Debtors` group must exist.
- Tally gateway reachable (`tally_url` in session).

**Verify in Tally:** Gateway of Tally → Accounts Info → Ledgers → find student name under Sundry Debtors.

### 3.4 Fee Receipt → Tally Receipt Voucher

When a fee receipt is recorded against a student, the app creates a **Receipt** voucher in Tally (cash/bank received from student).

**Routes:** `Route::resource('fee-receipts', FeeReceiptController::class)` (create, store, show, destroy)

**Trigger:** `POST /fee-receipts` → `TallyService::createReceiptVoucher($receipt)`

**Flow:**

1. Receipt saved locally (`fee_receipts` table: student, receipt number, date, amount, payment mode).
2. `payment_ledger` resolved from config: `cash` → `Cash`, `bank` → `Bank Account`.
3. `createReceiptVoucher()` builds **Import Data → Vouchers** XML using Tally's full voucher envelope (same structure as a Tally export), with dynamic values:

| XML field | Source |
|-----------|--------|
| `SVCURRENTCOMPANY` | `session('tally_company_name')` |
| `VCHTYPE` / `VOUCHERTYPENAME` | `Receipt` (configurable) |
| `DATE` / `EFFECTIVEDATE` | Receipt date (`Ymd`, e.g. `20260701`) |
| `VOUCHERNUMBER` | `receipt_number` |
| `REMOTEID` / `GUID` / `VCHKEY` | Generated UUID per receipt |
| Debit line | Cash or Bank ledger, `ISDEEMEDPOSITIVE=Yes`, negative amount |
| Credit line | Student ledger (`student_tally_syncs.ledger_name`), `ISPARTYLEDGER=Yes`, positive amount |

**Accounting entry (Receipt):**

- **Debit** Cash/Bank (money in)
- **Credit** Student party ledger (fees received)

4. On success (`CREATED=1`, `ERRORS=0`), `fee_receipts.tally_synced_at` is set and raw Tally response stored.
5. On failure, receipt remains saved locally; `tally_sync_error` stores the message.

**Prerequisites:**

- Tally connected and company selected.
- Student ledger already synced to Tally (section 3.3).
- `Cash` / bank ledger exists in Tally with exact names from `.env`.
- Receipt date must fall within Tally's **open period** (e.g. 1-Apr-2026 to 31-Mar-2027).
- **Tally Educational:** transactions only allowed on the **1st, 2nd, or last day** of the month — other dates are rejected (blank `Date:` in `tally.imp`).

**Verify in Tally:** Display → Day Book → set period to receipt date → find Receipt voucher with matching voucher number and student name.

**Validation (local, before Tally):**

- Receipt amount cannot exceed student's outstanding balance.
- `receipt_number` must be unique.

### 3.5 Sync status in the UI

- **Students list/detail:** Tally column shows Synced / Pending from `student_tally_syncs.synced_at` / `sync_error`.
- **Fee receipts list/detail:** Tally column shows sync status from `tally_synced_at` / `tally_sync_error`.
- **Logs:** `storage/logs/laravel.log` — full outgoing XML and Tally `<RESPONSE>` (`CREATED`, `ALTERED`, `ERRORS`).

## 4. Tally response handling

`TallyService::sendXml()` parses both response shapes:

- `<ENVELOPE><BODY><DATA>...` (older export style)
- `<RESPONSE><CREATED>...` (import summary style)

Success for vouchers: `CREATED >= 1` and `ERRORS = 0`.  
Failure: `ERRORS >= 1` or `CREATED = 0` and `ALTERED = 0` — error message logged; for Prime 3.0+ the XML may not include `LINEERROR` (check **Gateway of Tally → Import → Exceptions** and `tally.imp` in the Tally install folder).

## 5. End-to-end workflow

```
1. Dashboard → Connect to Tally (enter ngrok/local URL)
2. Dashboard → Select active company
3. Students → Add Student        → Ledger created in Tally (Sundry Debtors)
4. Fee Receipts → Add Receipt    → Receipt voucher created in Tally
5. Tally → Day Book              → Confirm ledger + voucher
```

## 6. Known limitations / notes

- Student **delete** in Laravel does not delete the Tally ledger.
- Renaming a student triggers `ACTION="Alter"` on the existing ledger name in Tally.
- ngrok URL must be updated in session after tunnel restart.
- Financial year is configured statically in `.env` (`TALLY_FINANCIAL_YEAR`) for reference; Tally's open books period is authoritative for voucher dates.
- Company rename via XML has not been conclusively verified on all Tally versions — confirm with a real rename test if needed.
