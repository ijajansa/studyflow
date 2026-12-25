# StudyFlow — Study Library / Reading Room Management SaaS

Founder multi-branch study library SaaS for India, by Techuslab Technologies.
An owner takes a 1 BHK on rent, furnishes 50–60 seats (desk, stool, locker,
desk light, charging port), and runs 3–4 branches on the same model:
complete silence, AC, drinking water. Students pay **day-wise / week-wise /
monthly** by **timing slot** — Day 9 AM–9 PM, Night 10 PM–12 AM, some
24 hours — and **the same seat is allocated to different students in
different time slots**.

**Stack:** Laravel 12 + Inertia + React + TypeScript + Tailwind CSS 4 + MySQL
(SQLite also works for local testing).
**Design:** deep green (`#14532d`) + cream (`#fef3c7` / `#fffbeb`), calm focus.
Premium student frontend, gradient-green backend sidebar, full-width backend
content, server-side pagination on all tables, pinned always-visible logout,
descending lists. **No student panel** — students use frontend account pages.

## 6-Phase Roadmap

| Phase | Scope | Status |
|---|---|---|
| **1** | Foundation: owners, branches, seats (bulk + seat map), timing slots + overlap logic, plans/pricing, public frontend | ✅ Done |
| **2** | Admission + seat allocation (slot-conflict-safe), student documents, waiting list, notifications | ✅ Done |
| **3** | Fee ledger, payments & receipts, renewal, grace period, late fee, locker deposit settlement, dues/collections | ✅ Done |
| **4** | Attendance & occupancy: QR/self/manager check-in, breaks, study hours + streak, live seat map, peak hours, absent alerts, notices/holidays, complaints | ✅ Done |
| **5** | Expenses + recurring templates, branch/owner P&L, seat utilisation, slot income breakup, reports CSV | ✅ Done |
| **6** | City SEO pages + sitemap, automations, appearance themes (manager included), audit log, backup/health/remove-demo, security headers, deployment docs | ✅ Final delivery |

## Phase 1 — What's Built

- **Roles:** superadmin, library owner, branch manager, student. Role-based
  redirects; student gets 403 on panel routes and uses `/account` on the
  frontend. **Superadmin parity** — superadmin can do everything an owner
  can, across all owners. Tenant isolation: another owner's
  branch/seat/plan/slot returns **404** (test-verified). Branch managers are
  scoped to their assigned branch (seat-status changes only).
- **Owners (superadmin):** create owner login with a temporary password shown
  once, edit, activate/deactivate, reset password. Branch managers likewise
  (superadmin any branch, owner own branches).
- **Branches:** name, owner, city/area/address, phone, monthly-rent note
  (for phase-5 expenses), facilities toggles (AC / drinking water / locker /
  charging port / complete silence / WiFi / CCTV), opening-model note, photo
  upload (calm built-in illustration otherwise), active/inactive.
  Server-paginated list with search + city/status filters.
- **Seats:** bulk-create per branch (prefix, start number, count, section,
  seats-per-row, standard/premium, locker + auto locker number, charging,
  desk light) — transactional, existing seat numbers skipped and reported,
  never duplicated. Unique seat number per branch (DB + validation).
  Individual add/edit, status active/disabled/maintenance. **Visual seat
  map** grouped by section with legend; click a seat to view/edit.
- **Timing slots:** seeded standard slots — Morning 6 AM–12 PM, Day 9 AM–9 PM,
  Evening 4–10 PM, Night 10 PM–12 AM, 24 Hours — plus custom slots per
  owner/branch (crosses-midnight + 24h flag). `App\Services\SlotOverlap`
  is the phase-2 allocation foundation: non-overlapping slots share a seat,
  touching endpoints don't conflict, 24h conflicts with everything,
  midnight-crossing wraps. Slots page shows each slot's conflicts live.
- **Plans/pricing:** per branch + slot pricing matrix (day/week/month, INR),
  locker deposit + one-time admission fee per branch. Editable matrix in
  backend; live on the public branch page. Empty price = not offered.
- **Public frontend:** home hero with city search, branch listing
  (search/city filter, facilities, seat count, starting monthly price),
  branch detail (facilities, seats by type, plans table per slot, house
  rules), Book Seat → login/register prompt → honest phase-2 placeholder
  (no fake booking). Student account shell with profile. SEO/OG meta.
  Zero horizontal overflow verified at 1440/1024/768/390.
- **Dashboards:** superadmin (owners, branches, seats, cities, slots,
  prices, managers, students), owner (own branches/seats/plans), manager
  (assigned branch). All numbers reconcile with the seed.
- **Seed (fictional, idempotent):** superadmin, 2 owners, 4 branches
  (Pune 60 seats, Indore 52, Patna 55, Delhi 58 = 225 seats), 5 standard
  slots, 60 plan prices (day pass ~₹100, week ~₹500, Day-slot month ~₹1,200,
  Night month ~₹800, 24h month ~₹2,000, locker deposit ₹500, admission ₹200;
  varied slightly per city), 4 branch managers, 1 demo student.
  Safe to re-run — natural keys everywhere.

## Phase 2 — Admission & Seat Allocation (this delivery)

- **Allocation engine** (`MembershipService`): a seat conflicts only when the
  timing slots overlap on the 24h clock **and** date ranges overlap **and**
  both memberships hold the seat (pending/active/paused). Same seat in Day +
  Night for two students works; Morning vs Day blocks; a 24-Hours membership
  blocks every slot; touching endpoints (Evening ends 10 PM, Night starts
  10 PM) are fine. Allocation runs in a transaction with the seat row locked,
  so simultaneous admissions for the same seat+slot cannot both succeed.
- **Walk-in admission (backend):** student profile (name, phone, email,
  exam — UPSC/SSC/Banking/NEET/…, address, optional Aadhaar/ID upload),
  branch + timing slot + day/week/month plan + start date, seat picker map
  (occupied-for-this-slot grey, same seat free in another slot), locker
  assignment, admission fee + plan fee + locker deposit breakup, basic
- **Dedicated locker rule:** a seat may be shared by different students in
  different slots, but a locker is personal storage dedicated to ONE
  student across ALL slots. Admission (online/walk-in), renewal, seat
  change and branch transfer show occupied lockers as unavailable with
  the holder's name; the student takes a different free locker or no
  locker (deposit charged only when a locker is taken). Panel → Lockers
  manages lockers per branch (free/occupied/maintenance, assign/change/
  release); settlement, cancellation and expiry release the locker.
  payment recording (cash/UPI/card/bank, partial balance), membership end
  date auto-calculated, printable student ID card. New students get a login
  with a temporary password shown once; existing email reuses the account.
- **Online admission (frontend):** guests browse the live seat map; login is
  asked only at checkout and returns to booking. Student picks
  branch/slot/plan/start/seat, submits a **pending** request (seat held),
  success popup with membership code; owner/manager/superadmin approve or
  reject with reason from Members (one-click approve in list). My Membership
  frontend page shows seat, slot, validity, days left, fee breakup, balance,
  cancel. No student panel, as before.
- **Membership operations:** seat change, slot change, branch transfer
  (all overlap-rechecked), pause/leave days (end date extends, seat stays
  held, clash with next student blocked), resume, cancel/expire frees the
  seat. Waiting list per branch+slot when full — join from booking page,
  auto-notified (in-app + email) when a seat frees via cancel/reject/expire,
  backend waiting-list page with notify/cancel and live seats-free count.
- **Members backend:** newest-first list, filters branch/slot/status
  (incl. expiring-in-3-days)/search, stat cards (active/pending/expiring/
  waiting), member detail with fees, payment recording, pause history,
  ID-proof view. **Seat map live occupancy** by branch + slot + date:
  occupied red with student name, pending amber, paused blue, free
  green/premium cream; click occupied seat to open the member.
- **Notifications:** database + email (`MembershipNotification`) for
  admission request (to owner+managers), approved/rejected/cancelled,
  seat change, waiting-list seat-open, expiry reminder (3 days) and expired.
  Student notification centre with unread badge in header.
  `php artisan studyflow:membership-lifecycle` (scheduled daily 07:00)
  expires finished memberships and sends reminders.
- **Seed:** 12 demo memberships across Pune/Indore/Patna/Delhi and
  Morning/Day/Evening/Night/24-Hours slots (incl. same seat A-01 Day+Night
  for two students, 2 pending online requests, 1 paused, 1 expiring soon),
  12 extra students, 1 waiting-list entry. Idempotent by membership code.

### Upgrade from phase 1 (keep your `.env`)

```bash
composer install
npm install && npm run build
php artisan migrate --force
php artisan storage:link   # once, for ID proof uploads
php artisan db:seed --force  # optional demo members; idempotent
# scheduler cron for expiry reminders:
# * * * * * cd /path/to/studyflow && php artisan schedule:run
```

### Honest phase-2 gaps

- Payment is recorded at the counter only (amount/mode/balance) — full
  payment ledger, online gateway, renewal flow and locker-deposit refund
  settlement are phase 3. Online admission is pay-at-branch after approval.
- Pending online requests hold the seat until approved/rejected (no
  auto-expiry of stale pending requests yet).
- Email uses the configured mailer (log by default) — set SMTP in `.env`
  for real delivery; in-app notifications always work.
- Attendance/occupancy check-in is phase 4; branch expense/P&L phase 5.


## Phase 3 — Payments & Renewal (this delivery)

- **Fee ledger** (`fee_ledger_entries`, single source of truth): charges
  (admission / plan / locker deposit / renewal / late fee / damage / other),
  payments (cash / UPI / card / bank / online / online-test) and refunds,
  partial payments, running balance after every entry. Balance owed =
  charges + refunds paid out − payments; membership total/paid/status are
  synced caches. Phase-2 memberships are backfilled by the migration.
  Every payment/refund gets a receipt code (`SFR000001`) with a printable
  receipt page and WhatsApp share / send-to-student links.
- **Renewal:** student renews on the frontend (before expiry, in grace, or
  after expiry) with plan/slot change at current pricing, no admission fee,
  locker deposit carries forward; success popup with new validity. Owner /
  manager / superadmin renew from member detail (partial payment allowed,
  balance becomes dues). Same seat continues; if the seat was taken after
  expiry/grace, renewal is blocked with a clear message (conflict re-checked
  under lock). Renewal history recorded per membership.
- **Reminders & grace:** `studyflow:membership-lifecycle` (daily 07:00)
  sends renewal reminders 7 / 3 / 1 days before expiry (once per end date),
  moves expired memberships to **grace** (branch-configurable days, seat
  held, last-day reminder), then expires, releases the seat, marks deposit
  settlement pending and notifies the waiting list.
- **Locker deposit settlement:** on cancel/expiry, branch checks locker
  return + condition, damage deduction, dues adjusted from deposit first,
  remainder refunded (receipt), shortfall stays payable. Ledger returns to
  zero/payable exactly.
- **Dues & collections:** Collections & Dues backend — today/week/month
  collection, branch-wise month collection + dues, pending dues list
  (newest first, branch/overdue/search filters), recent ledger entries,
  payment CSV export, one-click late-fee run. Branch rules (grace days,
  late-fee amount, after-days) configurable by owner/superadmin. Late fee
  applies once per overdue period (lifecycle + manual run + renewal).
- **Online payments:** test gateway (simulated, clearly labelled) works
  today for renewal + dues; **Razorpay-ready** — set `RAZORPAY_KEY`,
  `RAZORPAY_SECRET`, `RAZORPAY_WEBHOOK_SECRET` in `.env` for live checkout
  (order creation, signature-verified verify endpoint, signature-verified
  webhook at `POST /webhooks/razorpay`, idempotent completion). Without
  keys the Razorpay option is honestly disabled.
- **Student frontend:** My Payments (ledger newest first, dues cards with
  online pay, receipts), Renew page (quote, slot/duration change, payment
  methods, renewal history), renewal success popup. No student panel.
- **Seed additions:** branch grace/late-fee rules, opening ledger for all
  members, grace member (seat held, last grace day), settled deposit example
  (₹500 − ₹100 damage = ₹400 refund), Ananya's online renewal today,
  Rohan's part-payment today (dues ₹550). Idempotent; demo numbers reconcile
  (owner Pune: today ₹600, month ₹9,950, dues ₹3,870 across 3 members).

### Upgrade from phase 2 (keep your `.env`)

```bash
composer install
npm install && npm run build
php artisan migrate --force   # ledger/renewals/settlements + backfill
php artisan db:seed --force   # optional demo payments; idempotent
# scheduler cron (reminders/grace/late fee): php artisan schedule:run every minute
# optional live payments: RAZORPAY_KEY / RAZORPAY_SECRET / RAZORPAY_WEBHOOK_SECRET in .env
```

### Honest phase-3 gaps

- Live Razorpay needs the founder's keys + webhook setup; verified here via
  test mode and signature logic, not a live charge.
- WhatsApp is share/send links (wa.me), not WhatsApp Business API sending.
- Email uses the configured mailer (log by default) — SMTP needed for real
  delivery; in-app notifications always work.
- Attendance/occupancy is phase 4; branch expense/P&L phase 5.


## Phases 4–6 — Final Delivery (attendance, reports, launch)

**Phase 4 — Attendance & occupancy.** Student self check-in from the frontend
only inside their membership slot + 30-min early grace (night 10 PM–12 AM and
24-hour slots handled); branch entry QR poster (`/checkin/{token}`) and member
ID-card QR; manager manual check-in by member or ID token with force override;
break in/out excluded from study hours; today/week/month hours + streak;
live occupancy (present now by slot, seat map present/on-break/free, occupancy
%, peak-hours chart, absent-7-days list); daily register with late-entry
(>15 min) and overstay (>15 min) flags + CSV; notices (silence/holiday/
timing) with student notifications; holiday calendar with optional +1-day
membership extension; student complaints (AC/water/noise/charging/locker)
with owner/manager resolution tracking. Holiday blocks check-in.

**Phase 5 — Expenses & P&L.** Branch expenses (rent, electricity, water,
staff salary, maintenance, cleaning, internet, other), recurring monthly
templates that auto-create each month (idempotent), Reports & P&L: income
(collected − refunds) vs expenses vs net profit/margin, per-branch P&L,
seat utilisation, revenue per seat, visits/study hours, charges by type,
plan income by slot+duration, expenses by category, 6-month trend, CSV export.

**Automations** (see `docs/AUTOMATIONS.md`): renewal reminders 7/3/1 days,
grace seat-hold then release + waiting-list notify, late-fee auto-apply,
weekly dues reminders, absent-7-days alert, daily owner summary (collection,
occupancy, expiring, dues), seat-vacancy alert below 60%, birthday wishes,
holiday extension option, recurring expenses, nightly backup. Branch on/off
switches + Run-now buttons under Panel → Automations.

**Appearance.** Panel → Appearance: 7 gradient dashboard themes (Deep Green
Cream default, Indigo Amber, Terracotta Clay, Teal Coral, Royal Purple,
Midnight Blue, Rose Maroon) with live preview, apply and reset. **Manager,
owner and superadmin each save their own theme** — it follows their login.
Demo manager (`manager.pune@studyflow.test`) is preset to Indigo Amber.

**Phase 6 — Launch.** City SEO landing pages (`/study-library/pune` etc.),
`sitemap.xml`, `robots.txt`, security headers, audit log (admissions,
payments, expenses, complaints, automations, appearance), `studyflow:health`,
`studyflow:backup` (nightly, 14 kept), `studyflow:remove-demo` (dry-run by
default, refuses without a real superadmin), deployment + go-live docs in
`docs/DEPLOYMENT.md`.

### Upgrade from phase 3 (keep your `.env`)

```bash
# replace code with studyflow-final.zip contents, keep .env
php artisan migrate --seed
php artisan storage:link
npm install && npm run build
# scheduler cron (one line): * * * * * cd /path/to/studyflow && php artisan schedule:run
php artisan studyflow:health
```

### Honest final gaps

- Live Razorpay needs founder keys + webhook; test/pay-at-branch verified.
- WhatsApp is wa.me share links, not Business API sending.
- Email needs SMTP for real delivery; in-app notifications always work.
- QR poster scanning uses the phone camera/browser (no native app); the
  branch QR link requires student login, then checks in automatically.
- Demo branches have few members vs 50–60 seats, so utilisation/vacancy
  alerts intentionally show low demo occupancy; rent/salary recurring
  templates are set for the 28th, so current-month demo P&L excludes them.
- Verified on MariaDB 10.11 (fresh seed, idempotent re-seed, phase-4/5/6
  rollback → re-migrate upgrade; longest index name 46 chars) and SQLite;
  Ijaj's own MySQL run is still the final confirmation.

## Demo Logins (password: `password`)

| Role | Email |
|---|---|
| Superadmin | `superadmin@studyflow.test` |
| Owner (Pune + Indore) | `owner.pune@studyflow.test` |
| Owner (Patna + Delhi) | `owner.patna@studyflow.test` |
| Branch manager (Pune) | `manager.pune@studyflow.test` (also `.indore` / `.patna` / `.delhi`) |
| Student | `student@studyflow.test` |

## Run Locally (MySQL)

```bash
composer install
npm install
cp .env.example .env        # set DB_CONNECTION=mysql, DB_DATABASE=studyflow, DB_USERNAME, DB_PASSWORD
php artisan key:generate
php artisan migrate --seed  # creates tables + demo data (idempotent seed)
php artisan storage:link    # for branch photo uploads
npm run build
php artisan serve           # http://127.0.0.1:8000
```

Create the MySQL database first: `CREATE DATABASE studyflow;`
For a quick SQLite run instead, set `DB_CONNECTION=sqlite` and
`touch database/database.sqlite` before migrating.

Tests: `php artisan test` (50 tests, 744 assertions at final delivery).

## Honest Gaps (phase 1 notes, superseded above)

- No full payments/renewals (phase 3), attendance (phase 4), expense
  reports (phase 5; rent field is stored only), or launch SEO/sitemap
  (phase 6).
- No password-reset email flow yet; superadmin/owner resets generate a
  one-time temporary password instead.
- Branch imagery is built-in illustration until owners upload real photos.
- Verified on MariaDB 10.11 (fresh seed, idempotent re-seed, phase-2
  rollback → re-migrate upgrade; longest index name 44 chars) and SQLite;
  Ijaj's own MySQL run is still the final confirmation.
