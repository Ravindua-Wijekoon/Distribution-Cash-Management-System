# K.M.S. Distributors — Distribution & Cash Form Management System
## Software Requirements & Technical Specification (Laravel)

**Version:** 1.3
**Prepared for:** K.M.S. DISTRIBUTORS (single operating company; multiple dealerships)
**Target stack:** Laravel (PHP), MySQL/PostgreSQL, Blade/Inertia or API + SPA frontend
**Document status:** Draft for development hand-off

> **v1.1 changes:** Section 8 (Cash Form Import) expanded into a full **Parse → Match → Confirm** flow with a tiered matching pipeline (exact / alias / fuzzy bands), the preview-screen states, an alias-capture learning loop, and guarded new-shop creation.
>
> **v1.2 changes:** Clarified that **K.M.S. DISTRIBUTORS is the single system owner** (a fixed constant, never selected). The former "Company / Principal" dimension is renamed **Brand** (e.g. Manchee). Upload selection simplified to **Dealership → Brand → Route**. One cash form carries **one brand** (form-level `brand_id`), denormalized to lines/payments/ledger so the **shop view breaks down by brand × dealership × payment method**.
>
> **v1.3 changes:** **Dealership = Brand** — the two are one and the same entity, named **Dealership**. The separate `brands` table, `brand_dealership` pivot, and all `brand_id` columns are removed. Each dealership *is* the brand (e.g. the Manchee dealership distributes Manchee). Upload selection is now **Dealership → Route**. The shop view breaks down by **Dealership × payment method**.

---

## 1. Purpose & Background

**K.M.S. DISTRIBUTORS** is a single operating company that runs **several dealerships** (its distribution arms). **Each dealership corresponds to a brand/product line** it distributes (e.g. the Manchee dealership distributes Manchee) — dealership and brand are one and the same. K.M.S. DISTRIBUTORS is the **system owner** — a fixed constant of the system, never a value the user selects. Distribution happens **route-by-route using lorries**, and a single shop can be served by **several dealerships** over time.

Each morning, every lorry is issued a **Cash Form** — a printed sheet listing the outlets (shops) it will visit that day, together with the **bill (invoice) value** for each outlet. The driver/sales rep visits the outlets, delivers goods, and collects payment. When the lorry returns to the office, the rep hands back the **filled cash form**, which now records *how* each outlet paid: **cash, cheque, or credit**, plus any **cancelled or partially cancelled** bills.

Today this is a manual, spreadsheet-based process (see the existing `FS_CASH_FORM.xlsx`). The goal is to replace it with a **Laravel web system** that:

1. Lets the office **upload the morning cash form** (Excel), automatically reading outlet names and bill values into the system.
2. Lets the office **manually enter the returned payment details** per outlet (cash / cheque / credit, cheque metadata, cancellations).
3. **Tracks the full history** of each shop — completed, cancelled, or partially cancelled, by date.
4. Treats **shops as shared/common entities** across all dealerships, so the same shop billed by different dealerships rolls up into one shop view.
5. Provides a **dashboard with analytics** (income by payment method, outstanding credit, cheque pipeline by deposit date, etc.).

---

## 2. Key Business Concepts & Glossary

| Term | Meaning in this system |
|------|------------------------|
| **K.M.S. DISTRIBUTORS (System Owner)** | The single operating company that owns the system. A fixed constant — never selected in any workflow. All dealerships, routes and shops belong under it. |
| **Dealership (= Brand)** | One of the several distribution arms K.M.S. runs; each dealership *is* a brand/product line (e.g. Manchee). A cash form always belongs to one dealership. The same physical shop can be served by multiple dealerships. |
| **Route (Root)** | A predefined geographic delivery path (e.g. *GALLE / ALUTHGAMA*). A set of shops is associated with a route. The user's term "root" = **route**. |
| **Shop / Outlet** | A customer location (hotel, restaurant, hospital, store). **Shared across dealerships** — a single shop record, billed many times. |
| **Cash Form** | The daily document issued to one lorry for one route, for one dealership, on one date. Header carries: Dealership, Date, Route. Body carries outlet lines with bill amounts. |
| **Cash Form Line (Bill / Invoice line)** | One row of the cash form: a shop + an `Amount` (bill value). Optionally a sub-section marker such as `T/C`. |
| **Lorry / Vehicle** | The delivery vehicle assigned the cash form for the day. |
| **Payment** | How a bill line was settled on return: Cash, Cheque, Credit — or some combination. |
| **Cheque detail** | For a cheque payment: cheque number, bank, and deposit (banking) date. |
| **Cancellation** | A bill not taken by the shop. *Full* = whole bill cancelled. *Partial* = shop bought less than the billed value; the un-purchased portion is cancelled. |
| **Credit** | Amount left uncollected — money still owed by the shop (receivable). |

> **Terminology note:** The user writes "root" — throughout this document and the codebase we standardise on **route**. The user writes "ceq" — we standardise on **cheque**.

---

## 3. Source Document Analysis (`FS_CASH_FORM.xlsx`)

The current Excel cash form was analysed to design the import. Observed structure:

**Header row (row 1):** three values in the first cells —
`K.M.S. DISTRIBUTORS` (dealership name) · `2026/05/28` (date) · `GALLE/ALUTHGAMA` (route) — plus a trailing number (line/route count indicator).

**Column header row (row 2):**
`No. | Outlet Name | Amount | Cash | Cheque | Credit`

**Body rows:** numbered lines, each with an **Outlet Name** and an **Amount** (bill value). The `Cash`, `Cheque`, and `Credit` columns are **blank on upload** — they are filled in manually after the lorry returns.

**Observed nuances the importer must handle:**

- **Sub-section markers**: a row containing only `T/C` (e.g. Sheet1 row 40) splits the form into sections. These must be preserved as a line grouping/section label, not imported as a shop.
- **Subtotal rows**: rows where the *Outlet Name* is empty but an *Amount* exists (e.g. `848217.44`, `218948.64`) are **section subtotals** — skip as shop lines, optionally validate against computed totals.
- **Repeated outlets**: the same shop legitimately appears multiple times on one form (multiple invoices) — e.g. `LA FORTERESSE (PVT) LTD` appears 4× in the T/C section. Each is its **own bill line**, not a duplicate to merge.
- **Float artefacts**: amounts like `20474.939999999999` are floating-point noise — round to 2 decimals on import.
- **Trailing/whitespace names**: names like `NOOIT GEDACHT CASTLE O VILLA ` have trailing spaces and are sometimes truncated — trim, and **fuzzy/normalise-match** to the shared shop master.
- **Multiple sheets**: the workbook holds several sheets (Sheet1/2/3). Decide per-import whether each sheet = a separate form or one combined form (configurable; default: one sheet = one form).

> **Design implication:** the importer needs a **column-mapping + preview-and-confirm** step rather than a blind import, because outlet name spelling varies and shops must be matched to the shared master.

---

## 4. Core Workflows

### 4.1 Morning: Plan & Upload
1. User selects **Dealership** (which is the brand), then **Route**. *(K.M.S. DISTRIBUTORS is the system owner and is never selected.)*
2. System pre-creates / confirms the **shops belonging to that route** (route → shop list maintained so filtering is easy).
3. User **uploads the cash form Excel** for that lorry/route/date.
4. System parses the file, **maps columns**, and shows a **preview**: each outlet line matched to a shared shop (with "create new shop" / "match to existing" controls) and its bill amount.
5. User confirms → system creates one **Cash Form** record with status `issued`, and its **bill lines** (status `pending`).

### 4.2 Daytime
- The lorry runs the route. No system action required (optional future: driver mobile app).

### 4.3 Return: Enter Payments
1. User opens the day's cash form.
2. For **each bill line**, user records the outcome:
   - **Cash** amount,
   - **Cheque** amount (+ cheque number, bank, deposit date) — one or more cheques allowed,
   - **Credit** amount (left to collect),
   - **Cancellation**: none / full / partial. If partial, the **purchased amount** and the **cancelled amount**.
3. **Validation rule per line:**
   `cash + cheque_total + credit + cancelled_amount = original_bill_amount`
   (full cancel ⇒ cancelled = full amount, everything else 0).
4. On save, line status becomes `completed`, `cancelled`, or `partially_cancelled`; the form moves toward `reconciled` once all lines are entered.

### 4.4 Reconciliation & History
- Form-level totals computed: total billed, total cash, total cheque, total credit, total cancelled.
- Every line writes to **shop history**, so each shop accumulates a dated ledger of: ordered / completed / cancelled / partially-cancelled, amounts, and payment methods, **across all dealerships**.

---

## 5. Data Model (Entities & Relationships)

> Naming uses Laravel/Eloquent conventions (snake_case tables, plural). All money stored as `DECIMAL(14,2)`. All tables get `created_at`, `updated_at`; use soft deletes where history matters.

### 5.1 Entity list

1. **dealerships** — K.M.S.'s distribution arms; **each dealership is also a brand** (e.g. Manchee). The brand name/code lives here. *(The system owner, K.M.S. DISTRIBUTORS, is a fixed constant — held in config/settings, not a selectable table.)*
   `id, name, code, is_active`

2. **routes** — delivery routes ("roots").
   `id, dealership_id (nullable if route shared), name, code, is_active`
   *(Decide: routes per-dealership, or shared and linked via pivot. Default: route belongs to a dealership.)*

3. **shops** — **shared master of outlets** (one record per real-world outlet).
   `id, name, normalized_name, address, city, phone, is_active`
   *`normalized_name` = upper-cased, trimmed, punctuation-stripped key used for import matching.*

4. **route_shop** (pivot) — shops that belong to a route (for easy filtering/planning).
   `route_id, shop_id, sort_order`

5. **shop_aliases** — alternate spellings seen in uploads, mapped to a shop.
   `id, shop_id, alias_text` *(helps the importer auto-match noisy names).*

6. **vehicles** — lorries.
   `id, dealership_id, registration_no, name, is_active`

7. **cash_forms** — one uploaded/issued form.
   `id, dealership_id, route_id, vehicle_id (nullable), form_date, reference_no, source_filename, status [issued|partially_reconciled|reconciled|closed], total_billed, total_cash, total_cheque, total_credit, total_cancelled, created_by`

8. **cash_form_lines** — each outlet line on a form (a bill/invoice line).
    `id, cash_form_id, shop_id, line_no, section_label (e.g. "T/C", nullable), bill_amount, purchased_amount, cancelled_amount, cash_amount, cheque_amount, credit_amount, status [pending|completed|cancelled|partially_cancelled], note, reconciled_at`

9. **payments** — the settlement records for a line (supports split payments & multiple cheques).
    `id, cash_form_line_id, shop_id, dealership_id, method [cash|cheque|credit], amount, received_date`
    *(`dealership_id`, `shop_id` denormalized from the parent form so the shop view can group without joins.)*

10. **cheque_details** — extends a cheque payment.
    `id, payment_id, cheque_number, bank_name, branch (nullable), deposit_date, status [pending|deposited|cleared|bounced|returned], cleared_date (nullable)`

11. **shop_transactions** (history ledger) — denormalised, append-only per line outcome for fast shop history & analytics.
    `id, shop_id, dealership_id, route_id, cash_form_id, cash_form_line_id, transaction_date, bill_amount, purchased_amount, cancelled_amount, cash_amount, cheque_amount, credit_amount, outcome [completed|cancelled|partially_cancelled]`

12. **users** + roles/permissions (Laravel auth; e.g. spatie/laravel-permission).
    Roles: `admin`, `office_clerk`, `viewer`.

13. **import_batches** (optional but recommended) — audit of each upload.
    `id, cash_form_id, original_filename, row_count, matched_count, new_shop_count, status, error_log, uploaded_by`

### 5.2 Relationship summary
- `dealership` (= brand) → `routes` → (`route_shop`) → `shops` (shops shared, many-to-many to routes).
- `cash_form` belongs to dealership + route (+ vehicle); has many `cash_form_lines`.
- `cash_form_line` belongs to a `shop`; has many `payments`; has many `shop_transactions` (usually one).
- `payment` (method=cheque) has one `cheque_detail`.
- `shop` has many `shop_transactions` across **all** dealerships → powers the consolidated shop view.

### 5.3 Why a separate `shop_transactions` ledger?
The shop view must total income **per dealership, per payment method, plus outstanding credit and cheque pipeline** — fast, and across all forms. A denormalised append-only ledger makes these queries simple and cheap, and gives an immutable audit trail even if a form is later edited.

---

## 6. Status Lifecycles

**Cash form:** `issued` → `partially_reconciled` → `reconciled` → `closed`.

**Cash form line:** `pending` → one of `completed` | `cancelled` | `partially_cancelled`.

**Cheque:** `pending` → `deposited` → `cleared` | `bounced`/`returned`.
*(Cheque status lets the dashboard show "cheques due to deposit", "cheques cleared", "bounced cheques to chase".)*

---

## 7. Key Business Rules (for validation & tests)

1. **Line balance:** for every line,
   `cash_amount + cheque_amount + credit_amount + cancelled_amount = bill_amount`.
2. **Purchased vs cancelled:** `purchased_amount = bill_amount − cancelled_amount`. Full cancel ⇒ `purchased_amount = 0`, `cancelled_amount = bill_amount`, all payment amounts 0.
3. **Partial cancel:** `0 < cancelled_amount < bill_amount`; the purchased portion must be settled by cash/cheque/credit.
4. **Cheque requires detail:** any non-zero `cheque_amount` ⇒ at least one `cheque_details` row with number, bank, deposit_date.
5. **Credit = receivable:** the sum of `credit_amount` for a shop (optionally net of later collections) is "amount to collect".
6. **Shared shop integrity:** imports must match to existing `shops` by `normalized_name`/alias before creating a new shop; new-shop creation is an explicit user action in the preview step.
7. **Immutable history:** edits after reconciliation create adjusting `shop_transactions` rather than silently overwriting (recommended).
8. **Multi-dealership rollup:** a shop's totals are grouped by `dealership_id` and `method`.

---

## 8. Cash Form Import — Detailed Spec

**Library:** `maatwebsite/excel` (Laravel Excel) or `PhpSpreadsheet` directly.

The import is a **three-stage flow: Parse → Match → Confirm**. The system never auto-creates a shop or blindly trusts a parsed name. Every parsed line is assigned a **match confidence**, and the UI forces the user to resolve every uncertain or unknown line before the form can be committed.

### 8.1 Stage 1 — Parse

1. **Upload** `.xlsx` → store file, create `import_batch`.
2. **Detect header**: read the first non-empty row for Dealership / Date / Route; validate against (or pre-fill) the UI selections. The **dealership** (which is the brand) comes from the upload selection (Dealership → Route) and is stamped onto the form.
3. **Locate column header row** (`No. | Outlet Name | Amount | …`) and map columns; allow manual remap in UI.
4. **Iterate body rows**:
   - Skip blank rows.
   - **Section marker** (only text like `T/C`, no amount) → set current `section_label` for following lines.
   - **Outlet name empty but amount present** → treat as **subtotal**, skip (optionally store for validation against computed totals).
   - Otherwise → candidate **bill line**: trim name, round amount to 2 dp.

### 8.2 Stage 2 — Match (the tiered matching pipeline)

Each parsed outlet line runs through tiers, **stopping at the first hit**, producing a status of `matched` | `needs_review` | `new`.

**Name normalization (applied before any comparison):** uppercase, trim, collapse internal whitespace, strip punctuation (`()[].,/`), and standardize legal-entity tokens (`PVT` / `PRIVATE` / `PVT LTD` → one canonical form). This collapses `EMERALD BAY HOTELS [PVT] LTD` and `Emerald Bay Hotels (Pvt) Ltd` to the same `normalized_name` key.

| Tier | Method | Outcome |
|------|--------|---------|
| **1. Exact normalized** | parsed `normalized_name` equals a shop's `normalized_name` | **auto-matched** (high confidence) |
| **2. Alias** | raw parsed text matches a stored `shop_aliases` row from a prior import | **auto-matched** |
| **3a. Fuzzy — high** | similarity score ≥ **92%** (Levenshtein / trigram / `similar_text`) against shop master | **auto-matched** — catches truncation, e.g. `NOOIT GEDACHT CASTLE O VILLA` → `…CASTLE O VILLA RESORT` |
| **3b. Fuzzy — middle** | score **75–92%** | **needs_review** — system suggests best 1–3 candidates for user to confirm |
| **3c. Fuzzy — low** | score < **75%** | **new** — no confident match; user creates or manually finds |

> Thresholds (92 / 75) are configurable and should be tuned against a sample of real imports.

### 8.3 Stage 3 — Confirm (the preview screen)

The user sees a table of parsed lines, one row each, **before anything is saved**:

| Line | Parsed name (from Excel) | Amount | Matched shop | Status | Action |
|------|--------------------------|--------|--------------|--------|--------|
| 1 | THARANKA LANKA ENTERPRISES… | 25,278.79 | Tharanka Lanka Enterprises (Pvt) Ltd | ✅ Matched | — (overridable) |
| 14 | NOOIT GEDACHT CASTLE O VILLA␣ | 5,827.25 | *suggests:* Nooit Gedacht Castle O Villa Resort | ⚠️ Review | Confirm / Pick other |
| 27 | WOK TO BOX | 3,870.91 | — | 🆕 New | Create shop / Match existing |

Three states, three behaviors:
- **✅ Matched** — green; nothing required, but still overridable.
- **⚠️ Needs review** — yellow; dropdown of suggested candidates; user must confirm one or pick another.
- **🆕 New** — user either **creates a new shop** (joins the shared master) or **searches and matches an existing one**.

The **Confirm Import** button is **disabled until zero lines remain unresolved** (no line in `needs_review` or unresolved `new`).

On confirm → transactionally create the `cash_form` + `cash_form_lines` (status `pending`), link any newly-matched shops to the route via `route_shop` if missing, and write the `import_batch` summary.

### 8.4 The learning loop (alias capture)

**Whenever a user manually resolves a line** — confirms a fuzzy suggestion, or maps an odd spelling to an existing shop — the system **saves that raw Excel text as a `shop_alias`** for the chosen shop. The next time the same truncated/odd spelling appears, it auto-matches at **Tier 2**, so manual intervention drops toward zero over successive imports.

### 8.5 Critical rules

- **Repeats are not deduplicated.** When the same shop appears multiple times on one form (e.g. `LA FORTERESSE (PVT) LTD` 4×), all instances match to the **same shop** but remain **distinct bill lines**. The matcher resolves *identity*, never invoice count.
- **New-shop creation is deliberate and guarded.** Because shops are **shared across all dealerships**, an accidental duplicate pollutes everyone's analytics. The "Create new" action must first show *"No confident match found — closest near-misses: […]. Create anyway?"* to discourage duplicating a shop that is merely spelled differently.
- **External key takes precedence (if available).** If outlets carry a stable customer code on the invoice, the matcher should key on that **before** Tier 1, making matching near-exact. *(See open question 5 in Section 14.)*

**Edge cases to cover in tests:** float artefacts, trailing spaces, truncated names, repeated outlets (do **not** dedupe), multiple sheets, missing amount, non-numeric amount, unknown dealership/route in header, near-duplicate shop names at new-shop creation.

---

## 9. Payment Entry (Return) — UI/Logic Spec

A per-form screen listing every line. For each line the clerk enters:

- **Cancellation control:** None / Full / Partial.
  - Partial reveals a **Purchased amount** (or Cancelled amount) field; the other is auto-derived.
- **Cash** amount.
- **Cheque(s):** repeatable sub-form — amount, cheque number, bank, branch (optional), deposit date. (Allows multiple cheques per line.)
- **Credit** amount (auto-suggested as the remaining balance, editable).
- **Note** (free text).

Live, on-screen validation enforces the **line balance rule**. Saving a line writes/refreshes its `payments`, `cheque_details`, updates the line status, appends a `shop_transactions` row, and recomputes `cash_form` totals.

---

## 10. Dashboard & Analytics

**Operational (today / a date range, filterable by dealership, route, vehicle):**
- Forms issued vs reconciled; lines pending vs completed.
- Total billed, total cash, total cheque, total credit, total cancelled.
- Collection rate = (cash + cheque) ÷ purchased.

**Cheque pipeline:**
- Cheques **due to deposit** grouped by `deposit_date` (calendar/list).
- Cheques by status (pending / deposited / cleared / bounced) and value.
- Upcoming deposits this week; overdue/bounced to chase.

**Receivables (credit):**
- Outstanding credit by shop, by dealership, by route — "how much to collect".
- Ageing buckets (0–7, 8–30, 31–60, 60+ days) by `received_date`.

**Cancellations:**
- Full vs partial cancellation counts & value, by shop / route / dealership — to spot problem outlets or over-loading.

**Shop drill-down (the consolidated shop view):**
- Header: shop name, contact, routes it sits on, and the **list of dealerships (brands)** that have served it.
- **Dealership × Payment-method breakdown**: because one shop can be served by several dealerships (each a brand), the view presents totals grouped by **dealership**, and within each by **payment method** (cash / cheque / credit) — total billed, total collected, **outstanding credit**. A summary row rolls all dealerships together.
- **Cheques** from this shop with **deposit dates** and statuses (filterable by dealership).
- **History timeline**: dated list of every bill line — completed / cancelled / partially cancelled — tagged with its **dealership (brand)**, with amounts.

> **Charts:** payment-method split (pie/stacked bar), daily collections (line), cheque deposits by date (calendar/bar), credit ageing (bar). Backend supplies aggregates; frontend (Chart.js / Recharts / ApexCharts) renders.

---

## 11. Suggested Laravel Architecture

- **Routing/UI:** Inertia + Vue/React **or** Blade + Livewire (Livewire pairs well with the form-heavy reconciliation screens).
- **Auth & roles:** Laravel Breeze/Jetstream + `spatie/laravel-permission`.
- **Excel:** `maatwebsite/excel`.
- **Domain layer:** Service classes (`CashFormImporter`, `PaymentReconciler`, `ShopMatcher`, `AnalyticsService`) + Form Requests for validation; keep controllers thin.
- **Money:** `DECIMAL(14,2)` columns; consider `brick/money` or integer-cents internally to avoid float issues (note the float artefacts in the source file).
- **Background jobs:** queue large imports (`ProcessCashFormImport` job) so uploads don't block.
- **Events:** `LineReconciled`, `ChequeStatusChanged` → update ledgers/notifications.
- **Auditing:** `owen-it/laravel-auditing` or the `import_batches` + `shop_transactions` trail.
- **Reporting:** dedicated read-model/aggregation queries or materialised summary tables for the dashboard.

---

## 12. Permissions (indicative)

| Capability | admin | office_clerk | viewer |
|---|---|---|---|
| Manage dealerships/routes/shops | ✅ | ➖ | ➖ |
| Upload cash form | ✅ | ✅ | ➖ |
| Enter/edit payments | ✅ | ✅ | ➖ |
| Update cheque status | ✅ | ✅ | ➖ |
| View dashboard & shop history | ✅ | ✅ | ✅ |
| Edit reconciled forms | ✅ | ➖ | ➖ |

---

## 13. Phased Delivery Plan

**Phase 1 — Foundations:** dealerships (each = a brand), routes, shared shops, route_shop, auth/roles, master-data CRUD. (K.M.S. owner constant in config.)
**Phase 2 — Cash form import:** upload, parse, column-map, shop-match, preview, confirm; create forms + lines.
**Phase 3 — Reconciliation:** payment entry, cheque details, cancellations, line/form status, totals, `shop_transactions` ledger.
**Phase 4 — Dashboard & shop drill-down:** analytics, cheque pipeline, credit ageing, consolidated shop view.
**Phase 5 — Polish:** cheque status workflow, auditing, exports (PDF/Excel), notifications, optional driver mobile capture.

---

## 14. Open Questions to Confirm Before Build

1. Are **routes** owned by a single dealership, or shared across dealerships (like shops)?
2. Is **one Excel sheet = one cash form**, or can a workbook hold several forms (the sample has Sheet1–3)?
3. Should one line support **multiple cheques** (recommended yes) and **split** cash+cheque+credit on the same bill (recommended yes)?
4. Is **credit** later "collected" in a follow-up step that reduces the receivable (i.e. do we need a separate **collections** module), or is credit just recorded as owed?
5. How is a shop's **identity** confirmed on import — purely by name match, or is there an external customer code we can key on?
6. Currency/locale and rounding policy (LKR assumed; 2-decimal rounding).
7. Do you need **per-dealership (brand)** product/stock tracking now, or only bill values at the form level (current scope is bill-value level)?

---

*End of specification.*
