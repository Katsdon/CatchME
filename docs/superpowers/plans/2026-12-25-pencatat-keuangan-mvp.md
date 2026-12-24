# Pencatat Keuangan MVP Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** A single-user-per-account PHP expense tracker (registrasi/login, dashboard, transaksi, kategori, dompet, profil) per PRD v1.0 and the 8 confirmed decisions.

**Architecture:** Native PHP 8.1 (no framework), one PDO MySQL connection shared via config.php, each feature is a self-posting page (GET shows form/list, POST processes), shared Bootstrap 5/Tailwind/Alpine/Chart.js via CDN, CSRF token in every form, balance updated via transaksi only (reversal on edit/delete, restrict on dompet/kategori with existing transaksi).

**Tech Stack:** PHP 8.1+, MySQL/MariaDB (PDO), Apache/Nginx (XAMPP dev), Bootstrap 5 + Tailwind + Alpine.js + Chart.js (CDN), PHP sessions, password_hash/password_verify.

**Spec:** `D:/PHP/PHPSAYA/CatchME/PRD-pencatat-keuangan.md` (v1.0, 2026-12-25) + `docs/superpowers/plans/.../memory` decisions (not a file; decisions below).

## Global Constraints

- PHP 8.1+ native, no framework, no npm/build step; all frontend libs via CDN.
- MySQL/MariaDB, single database, one table per entity: users, dompet, kategori, transaksi.
- IDR only, format `Rp 1.000.000`; tipe transaksi only `pemasukan`/`pengeluaran`; Saldo = pemasukan − pengeluaran.
- Password stored as `password_hash`, verified with `password_verify`; SQL injection prevented with prepared statements.
- User only sees/edits own data (WHERE user_id = login user_id on every query).
- CSRF token on every form. No dark mode, no export, no monthly report/line chart, no budget, no recurring, no attachment, no reset-password via email, no activity log.
- Saldo dompet starts at 0, changes only via transaksi (no saldo-awal field). Edit/delete uses balance reversal. Delete dompet/kategori restricted while transaksi reference them. Donut chart = all time, all user's dompets. Seed on register: dompet Tunai; kategori Gaji (pemasukan), Makanan & Transportasi (pengeluaran). No pagination (show all / cap 100 terbaru). Lupa password out of scope (note as limitation).

## Review Focus

1. Empty/negative/invalid jumlah in transaksi form → rejected, no saldo mutation.
2. Edit transaksi changing tipe/dompet/jumlah → old dompet balance reversed, new dompet balance applied; atomic-ish (both updates or none).
3. Delete transaksi → its dompet balance reversed.
4. Delete dompet/kategori still referenced by transaksi → blocked (restrict), user sees error, data kept.
5. CSRF missing/invalid token on any POST → request rejected, no state change.
6. Another user's id guessed in URL (e.g. transaksi/edit/5 owned by user B) → 403/redirect, data not exposed.
7. Donut chart with zero transaksi → renders empty/zero state, no JS error.
8. Double-submit / concurrent same-transaction edits → last write wins with reversal applied to current balances (documented shortcut).

## File Structure

Create:
- `config.php` — PDO DSN/connection, session_start, BASE_URL, CSRF generate/validate, flash set/get, requireLogin()
- `functions.php` — formatRupiah(int):string, tipeLabel(string):string, h(string):string escape, redirect(string):void
- `database.sql` — schema: users, dompet, kategori, transaksi + indexes + FKs
- `auth/login.php` — GET form, POST authenticate (password_verify), set session user_id/nama/email
- `auth/register.php` — GET form, POST insert user (password_hash), then seed default dompet + kategori
- `auth/logout.php` — session_destroy, redirect login
- `dompet/index.php` — list dompet, create/edit/delete (restrict if transaksi exists), self-posting
- `kategori/index.php` — list kategori, create/edit/delete (restrict if transaksi exists), self-posting
- `transaksi/index.php` — list with filter (tanggal, tipe, kategori) + pencarian, cap 100
- `transaksi/store.php` — POST create transaksi + update dompet saldo
- `transaksi/update.php` — POST update transaksi + reversal on old dompet + apply on new dompet
- `transaksi/delete.php` — POST delete transaksi + reversal on its dompet
- `dashboard/index.php` — 3 saldo cards, donut chart (Chart.js, all time/all dompet), daftar transaksi terbaru
- `profil/index.php` — show nama/email, logout link
- `includes/header.php` — HTML head, nav, Bootstrap/Tailwind/Alpine CDN, CSRF meta
- `includes/sidebar.php` — collapsible nav links
- `includes/footer.php` — closing tags, Chart.js CDN
- `includes/flash.php` — render success/error flash
- `includes/csrf-field.php` — hidden CSRF input
- `tests/self-check.php` — assert-based self-check for formatRupiah, tipeLabel, csrf, reversal logic

Modify: none (fresh project)

## Tasks

### Task 1: Schema & config foundation

**Files:**
- Create: `database.sql`
- Create: `config.php`
- Create: `functions.php`

**Interfaces:**
- Consumes: none
- Produces: `pdo()` PDO connection, `session_start()`ed, `BASE_URL`, `csrfToken()`, `csrfValid(string):bool`, `flashSet(string,string)`, `flashGet(string):string|null`, `requireLogin():void` (redirects to login if not authed), `formatRupiah(int):string`, `tipeLabel(string):string`, `h(string):string`

- [ ] **Step 1: Write the failing test**

```php
// tests/self-check.php
require 'functions.php';
assert(formatRupiah(1000000) === 'Rp 1.000.000', formatRupiah(1000000));
assert(formatRupiah(0) === 'Rp 0', formatRupiah(0));
assert(tipeLabel('pemasukan') === 'Pemasukan');
assert(tipeLabel('pengeluaran') === 'Pengeluaran');
assert(h('<script>') === '&lt;script&gt;');
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php tests/self-check.php`
Expected: fails with "functions.php not found" / undefined functions

- [ ] **Step 3: Implement `config.php` + `functions.php`**

Implement PDO connection (dsn from env or localhost XAMPP defaults), session_start, CSRF generate/validate via $_SESSION, requireLogin, formatRupiah, tipeLabel, h. database.sql with users/dompet/kategori/transaksi tables, FKs, indexes.

- [ ] **Step 4: Run test to verify it passes**

Run: `php tests/self-check.php` and `php -l config.php functions.php`
Expected: all asserts pass, no syntax errors

- [ ] **Step 5: Commit**

```bash
git add database.sql config.php functions.php tests/self-check.php
git commit -m "feat: database schema, config, and helper functions"
```

---

### Task 2: Authentication (register, login, logout)

**Files:**
- Create: `auth/login.php`
- Create: `auth/register.php`
- Create: `auth/logout.php`

**Interfaces:**
- Consumes: `pdo()`, `requireLogin()`, `csrfToken()`, `csrfValid()`, `formatRupiah()`, password_hash/password_verify
- Produces: session `$_SESSION['user_id']`, `$_SESSION['nama']`, `$_SESSION['email']`; register seeds dompet Tunai + kategori Gaji/Makanan/Transportasi for new user

- [ ] **Step 1: Write the failing test**

Manual browser test: register new user → login → see dashboard; wrong password → error; register duplicate email → error. Self-check: assert seed row counts via pdo() for a throwaway user (delete after).

- [ ] **Step 2: Run test to verify it fails**

Run: open `auth/register.php` in browser
Expected: file not found (404)

- [ ] **Step 3: Implement auth pages**

login.php: GET form; POST verify email exists + password_verify, set session, redirect dashboard. register.php: GET form; POST validate unique email, password_hash, insert user, insert seed dompet/kategori, auto-login, redirect dashboard. logout.php: session_destroy, redirect login.

- [ ] **Step 4: Run test to verify it passes**

Run: register → login → dashboard loads with user's name; wrong password shows error; duplicate email blocked.
Expected: all pass

- [ ] **Step 5: Commit**

```bash
git add auth/login.php auth/register.php auth/logout.php
git commit -m "feat: authentication register login logout with default seed"
```

---

### Task 3: Shared layout (header, sidebar, footer, flash, csrf field)

**Files:**
- Create: `includes/header.php`
- Create: `includes/sidebar.php`
- Create: `includes/footer.php`
- Create: `includes/flash.php`
- Create: `includes/csrf-field.php`

**Interfaces:**
- Consumes: `BASE_URL`, `csrfToken()`, `flashGet()`, session user data
- Produces: included HTML partials used by every page

- [ ] **Step 1: Write the failing test**

Self-check: `php -l` on each include; open any page → renders nav without error.

- [ ] **Step 2: Run test to verify it fails**

Run: `php -l includes/*.php`
Expected: file not found errors

- [ ] **Step 3: Implement includes**

header.php: doctoo, head, Bootstrap/Tailwind/Alpine CDN links, CSRF meta, navbar. sidebar.php: collapsible links (Dashboard, Transaksi, Kategori, Dompet, Profil, Logout), highlight active. footer.php: close body/html, Chart.js CDN. flash.php: render success/error alerts. csrf-field.php: hidden input name=csrf_token value.

- [ ] **Step 4: Run test to verify it passes**

Run: `php -l includes/*.php`; load a page → nav renders.
Expected: no syntax errors, nav renders

- [ ] **Step 5: Commit**

```bash
git add includes/header.php includes/sidebar.php includes/footer.php includes/flash.php includes/csrf-field.php
git commit -m "feat: shared layout partials with CSRF field and flash"
```

---

### Task 4: Dompet management (list, create, edit, delete with restrict)

**Files:**
- Create: `dompet/index.php` (self-posting: list + create/edit/delete)

**Interfaces:**
- Consumes: `pdo()`, `requireLogin()`, `csrfValid()`, `formatRupiah()`, user_id from session
- Produces: dompet rows scoped to user_id; create sets saldo=0; delete blocked (restrict) when transaksi references dompet_id

- [ ] **Step 1: Write the failing test**

Manual: create dompet "BCA" → appears in list, saldo Rp 0; edit name → updated; delete empty dompet → removed; delete dompet with transaksi → blocked with error.

- [ ] **Step 2: Run test to verify it fails**

Run: open `dompet/index.php` (requires login first)
Expected: file not found (404)

- [ ] **Step 3: Implement `dompet/index.php`**

GET: list dompet WHERE user_id, show form. POST action=create: insert nama, saldo=0. POST action=update: update nama. POST action=delete: check COUNT(transaksi) where dompet_id = ? and user_id; if >0 reject, else delete. All scoped to user_id. CSRF validated on every POST.

- [ ] **Step 4: Run test to verify it passes**

Run: create/edit/delete scenarios above.
Expected: create shows Rp 0; edit updates; delete empty succeeds; delete with transaksi blocked.

- [ ] **Step 5: Commit**

```bash
git add dompet/index.php
git commit -m "feat: dompet kelola with restrict delete"
```

---

### Task 5: Kategori management (list, create, edit, delete with restrict)

**Files:**
- Create: `kategori/index.php` (self-posting)

**Interfaces:**
- Consumes: `pdo()`, `requireLogin()`, `csrfValid()`, user_id from session
- Produces: kategori rows scoped to user_id with tipe pemasukan/pengeluaran; delete blocked when transaksi references kategori_id

- [ ] **Step 1: Write the failing test**

Manual: create kategori "Makanan" (pengeluaran) → appears; edit tipe → updated; delete empty kategori → removed; delete kategori with transaksi → blocked.

- [ ] **Step 2: Run test to verify it fails**

Run: open `kategori/index.php`
Expected: file not found (404)

- [ ] **Step 3: Implement `kategori/index.php`**

Same CRUD pattern as dompet, with tipe field validated to pemasukan/pengeluaran, restrict delete on transaksi reference.

- [ ] **Step 4: Run test to verify it passes**

Run: create/edit/delete scenarios.
Expected: all behave as dompet with tipe validation.

- [ ] **Step 5: Commit**

```bash
git add kategori/index.php
git commit -m "feat: kategori kelola with restrict delete"
```

---

### Task 6: Transaksi CRUD (list/filter/search, create, update with reversal, delete with reversal)

**Files:**
- Create: `transaksi/index.php`
- Create: `transaksi/store.php`
- Create: `transaksi/update.php`
- Create: `transaksi/delete.php`

**Interfaces:**
- Consumes: `pdo()`, `requireLogin()`, `csrfValid()`, `formatRupiah()`, `tipeLabel()`, user_id from session
- Produces: transaksi rows; create/store → dompet.saldo += jumlah (pemasukan) or −= jumlah (pengeluaran); update → reverse old dompet by old tipe/jumlah, apply new dompet by new tipe/jumlah; delete → reverse its dompet by tipe/jumlah

- [ ] **Step 1: Write the failing test**

Self-check reversal logic: assert apply(+100000 pemasukan) adds 100000; apply(−50000 pengeluaran) subtracts 50000; reverse undoes apply. Manual: create transaksi → dompet saldo updates; edit jumlah/tipe/dompet → old & new dompet saldos correct; delete → dompet saldo restored; invalid jumlah (negative/empty) → rejected.

- [ ] **Step 2: Run test to verify it fails**

Run: `php -l transaksi/*.php`; open `transaksi/index.php`
Expected: file not found

- [ ] **Step 3: Implement transaksi pages**

index.php: list WHERE user_id, filter tanggal/tipe/kategori, pencarian catatan, cap 100, order tanggal desc. store.php: validate jumlah>0, tipe in set, dompet_id & kategori_id exist & belong to user, insert transaksi, update dompet.saldo. update.php: fetch old transaksi (belongs to user), reverse old dompet (old tipe/jumlah), apply new dompet (new tipe/jumlah), update transaksi row. delete.php: fetch transaksi (belongs to user), reverse dompet, delete row. All in PDO transaction where two dompets touched (update cross-dompet).

- [ ] **Step 4: Run test to verify it passes**

Run: reversal self-check asserts pass; manual create/edit/delete scenarios with saldo correctness; invalid jumlah rejected; cross-user id guess → 403/redirect.

- [ ] **Step 5: Commit**

```bash
git add transaksi/index.php transaksi/store.php transaksi/update.php transaksi/delete.php
git commit -m "feat: transaksi CRUD with balance reversal"
```

---

### Task 7: Dashboard & profil

**Files:**
- Create: `dashboard/index.php`
- Create: `profil/index.php`

**Interfaces:**
- Consumes: `pdo()`, `requireLogin()`, `formatRupiah()`, Chart.js (CDN), user_id from session
- Produces: 3 cards (total pemasukan, total pengeluaran, saldo), donut chart proporsi pemasukan vs pengeluaran (all time, all user dompet), daftar transaksi terbaru; profil shows nama/email + logout

- [ ] **Step 1: Write the failing test**

Manual: dashboard loads → cards match DB sums; donut renders correct proporsi; zero transaksi → chart shows empty state no JS error; profil shows own nama/email only.

- [ ] **Step 2: Run test to verify it fails**

Run: open `dashboard/index.php`, `profil/index.php`
Expected: file not found (404)

- [ ] **Step 3: Implement dashboard & profil**

dashboard.php: SUM(CASE tipe pemasukan) etc WHERE user_id; donut data labels Pemasukan/Pengeluaran; recent 10 transaksi. profil.php: select nama,email WHERE user_id. Chart.js via CDN; if both totals 0 render "Belum ada transaksi".

- [ ] **Step 4: Run test to verify it passes**

Run: dashboard numbers correct; donut proporsi correct; zero-state no JS error; profil shows own data only.

- [ ] **Step 5: Commit**

```bash
git add dashboard/index.php profil/index.php
git commit -m "feat: dashboard cards donut chart and profil"
```

---

### Task 8: Access control & security hardening (final)

**Files:**
- Modify: every page to call `requireLogin()` and scope queries by user_id
- Modify: all POST endpoints validate CSRF

**Interfaces:**
- Consumes: `requireLogin()`, `csrfValid()`, user_id from session
- Produces: no page accessible without login; every data query filtered by user_id; every POST CSRF-validated

- [ ] **Step 1: Write the failing test**

Manual: access any page logged out → redirected to login; POST without CSRF token → rejected; guess another user's transaksi id → 403/redirect; session expired → login required.

- [ ] **Step 2: Run test to verify it fails**

Run: navigate pages logged out
Expected: no redirect yet (pages load without login)

- [ ] **Step 3: Implement access control**

Add `requireLogin()` at top of every feature page; add `WHERE user_id = ?` to every SELECT/UPDATE/DELETE; add `csrfValid($_POST['csrf_token'] ?? '')` check to every POST handler before mutating.

- [ ] **Step 4: Run test to verify it passes**

Run: all access-control scenarios above.
Expected: all pass

- [ ] **Step 5: Commit**

```bash
git add -A
git commit -m "feat: access control requireLogin user scoping CSRF on all POST"
```

---

## Self-Review

1. **Spec coverage:** MVP sections 3.1 (1-8) each map to a task: auth=T2, dashboard=T7, tambah transaksi=T6, daftar=T6, ubah/hapus=T6, kategori=T5, dompet=T4, profil=T7. Non-MVP explicitly excluded per Global Constraints. All 8 confirmed decisions encoded (no saldo-awal, reversal on edit/delete, restrict delete, all-time donut, seed on register, no pagination, CSRF, no reset-password).

2. **Step scan:** Every step writes exactly one reasonable thing (one file, one test, one commit). No TBD lines. Function bodies left to implementer except where spec fixes exact values (formatRupiah output, seed names, reversal rule).

3. **Type consistency:** `pdo()`, `requireLogin()`, `csrfValid()`, `formatRupiah()`, `user_id` from session used consistently across tasks T2–T7. `tipe` values `pemasukan`/`pengeluaran` consistent.

4. **Review Focus:** Each of the 8 focus items has a test in its owning task (T6 reversal, T4/T5 restrict, T2/T8 auth+CSRF, T7 zero-state, T8 cross-user scoping).

5. **Proportion:** Plan ~matches spec size; code bodies replaced with signatures/tests, no transcript.

## Execution Handoff

Plan complete and saved to `docs/superpowers/plans/2026-12-25-pencatat-keuangan-mvp.md`. Please review the plan. Does it capture what you want, and which execution approach should we use?

- **Subagent-driven** — A fresh subagent implements each task and a fresh reviewer checks it before the next starts, then a whole-branch review at the end. Most thorough; fresh context per task/review.
- **Native** — I implement every task myself in this session, then one fresh reviewer on the most capable model checks the whole branch. Cheapest and fastest; no independent review until the end.

For this plan I recommend **Native**, because tasks are small, tightly coupled through shared interfaces (pdo/requireLogin/csrf), and a shipped mistake (balance reversal, access control) is cheap to catch in one end-to-end reviewer pass.
