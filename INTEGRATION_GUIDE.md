# Member 1 (Siam) — LifePulse Integration Guide

This package contains your five features (**R4 Donor Matching, R7 Inventory
Management, R9 Appointment Scheduling, R12 Reminder Schedule, R18 Audit
Trail & Reports**) adapted to drop into the team's existing `LifePulse`
Laravel 11 repo **without overwriting anyone else's work**.

Everything is namespaced under `App\...\Member1_Siam\` and
`resources/views/member1_siam/` so it cannot collide with anyone else's code.

---

## A note on member numbering

The team's README assigns you as **Member 1 (Md Abdul Ahad Khan Siam,
features R4, R7, R9, R12, R18)**. The team's repo folder structure,
however, has a different numbering: there is an empty placeholder folder
`Member2_siam/` waiting for your code, while Rifaat's code lives in
`Member1_Rifaat/`. This is just an inconsistency between the README's
numbering and the folder numbering.

This package uses the README's numbering — your namespace is
`App\...\Member1_Siam\` and your view folder is `resources/views/member1_siam/`.
If your team prefers to use the existing `Member2_siam/` placeholder
folder instead, do a project-wide find-and-replace of `Member1_Siam` →
`Member2_Siam` and `member1_siam` → `member2_siam` before copying the
files in (see "If your team prefers the Member2 folder name" at the bottom
of this guide).

---

## What's in this package

```
lifepulse_member1_siam/
├── app/
│   ├── Console/Commands/
│   │   ├── SendRemindersCommand.php        reminders:send
│   │   └── FlagExpiredUnitsCommand.php     inventory:flag-expired
│   ├── Http/
│   │   ├── Controllers/Member1_Siam/       8 controllers
│   │   ├── Middleware/
│   │   │   └── RoleMiddleware.php          role:admin,hospital,...
│   │   └── Requests/Member1_Siam/          7 form requests
│   ├── Models/Member1_Siam/                9 models (3 adapted to team schema)
│   ├── Services/Member1_Siam/              7 services
│   └── Traits/Member1_Siam/
│       └── Auditable.php
├── database/migrations/
│   ├── 2026_11_18_300000_add_member1_siam_columns_to_donor_profiles_table.php
│   ├── 2026_11_18_310000_add_member1_siam_columns_to_blood_inventory_table.php
│   ├── 2026_11_18_320000_create_blood_centers_table.php
│   ├── 2026_11_18_330000_create_appointment_slots_table.php
│   ├── 2026_11_18_340000_create_appointments_table.php
│   ├── 2026_11_18_350000_create_donor_responses_table.php
│   ├── 2026_11_18_360000_create_reminders_table.php
│   └── 2026_11_18_370000_create_audit_logs_table.php
├── resources/views/member1_siam/           23 Blade views + own Bootstrap layout
├── routes-snippets/
│   ├── web.member1_siam.php                PASTE into routes/web.php
│   └── console.member1_siam.php            PASTE into routes/console.php
├── config-patches/
│   ├── app.php.patch.txt                   Edit config/app.php for dompdf
│   └── bootstrap.app.php.patch.txt         Edit bootstrap/app.php for role middleware
└── INTEGRATION_GUIDE.md                    (this file)
```

---

## How the schema conflicts were resolved

The team's repo already has these tables — your code does NOT recreate them:

| Existing table (created by) | What your code does instead |
|---|---|
| `users` (team + Rifaat's migration adding role/phone/blood_group/city) | Uses the team's `App\Models\User` directly. No User migration, no User model from you. Role checks use `User::ROLE_DONOR` / `ROLE_HOSPITAL` / `ROLE_ADMIN` constants. |
| `donor_profiles` (Rifaat, Feature R1) | Your `DonorProfile` model points at the same table. Your migration `300000_add_member1_siam_columns_to_donor_profiles` ADDS the columns you need (`latitude`, `longitude`, `reliability_score`, `is_available`, `address_line`) without recreating the table. |
| `blood_requests` (Reehay, Feature R3) | Your `BloodRequest` model reads the team's columns (`units_needed`, `component_type`, `deadline_at`, `hospital_name`) directly. Accessor aliases (`getUnitsRequiredAttribute`, `getComponentAttribute`, `getDeadlineAttribute`) let your service code keep using `$req->units_required` etc. |
| `blood_inventory` (Rifaat, Feature R8) | Your `BloodUnit` model is bound to `blood_inventory` (not `blood_units`). Your migration `310000_add_member1_siam_columns_to_blood_inventory` ADDS the columns the FEFO workflow needs (`donor_id`, `reserved_for_request_id`, `issued_at`, `issued_to_request_id`). Component enum values use the team's `'whole_blood' / 'red_cells' / 'plasma' / 'platelets'`; status uses `'transfused'` for issued (aliased via `BloodUnit::STATUS_ISSUED`). |

Your five NEW tables (`blood_centers`, `appointment_slots`, `appointments`,
`donor_responses`, `reminders`, `audit_logs`) are created by your own
migrations with `2026_11_18_*` timestamps, which come AFTER the team's
existing `2026_11_18_200000_create_blood_requests_table` migration, so
foreign-key constraints resolve cleanly.

---

## Step-by-step git workflow

### 0. Prerequisites

You need PHP 8.2+, Composer, MySQL, Git installed on your machine. If you
already have the LifePulse repo cloned locally, you can skip step 1.

### 1. Clone the team's repo (if you haven't already)

```bash
git clone https://github.com/abdulahadkhansiam-bot/LifePulse.git
cd LifePulse
git checkout main
git pull origin main
```

### 2. Create your feature branch

```bash
git checkout -b feature/member1-siam-r4-r7-r9-r12-r18
```

### 3. Copy your files into the repo

Unzip this package somewhere temporary, then copy each folder into the
matching location in the cloned repo:

```bash
# From inside the cloned LifePulse/ directory:

# All your PHP code (controllers, models, services, requests, traits, commands)
cp -r /path/to/lifepulse_member1_siam/app/* app/

# The RoleMiddleware (team doesn't have one yet)
# Already included in the app/ copy above (app/Http/Middleware/RoleMiddleware.php)

# Your migrations
cp /path/to/lifepulse_member1_siam/database/migrations/*.php database/migrations/

# Your views
cp -r /path/to/lifepulse_member1_siam/resources/views/member1_siam resources/views/
```

If the team's repo has an empty placeholder folder `Member2_siam/` or
`member2_siam/`, you can safely delete it — your code lives in
`Member1_Siam/` / `member1_siam/`.

### 4. Wire up the routes

Open `routes/web.php` in the repo. At the top, add these `use` statements
alongside the existing ones:

```php
use App\Http\Controllers\Member1_Siam\AppointmentController;
use App\Http\Controllers\Member1_Siam\AppointmentSlotController;
use App\Http\Controllers\Member1_Siam\AuditLogController;
use App\Http\Controllers\Member1_Siam\BloodInventoryController;
use App\Http\Controllers\Member1_Siam\BloodUnitController;
use App\Http\Controllers\Member1_Siam\DonorMatchingController;
use App\Http\Controllers\Member1_Siam\DonorProfileController;
use App\Http\Controllers\Member1_Siam\ReminderController;
```

Then find the existing `Route::middleware('auth')->group(function () { ... });`
block. Scroll to the END of that block (just before its closing `});`).
Paste the entire contents of `routes-snippets/web.member1_siam.php` there.

### 5. Wire up the scheduler

Open `routes/console.php`. At the bottom of the file, paste the contents
of `routes-snippets/console.member1_siam.php` (the two `Schedule::command(...)`
calls). The `use Illuminate\Support\Facades\Schedule;` import is already
present in the team's file.

### 6. Register the role middleware alias

Open `bootstrap/app.php`. Find the `->withMiddleware(...)` call and add the
`alias()` line as shown in `config-patches/bootstrap.app.php.patch.txt`.

### 7. Install dompdf + run migrations

```bash
composer install                 # if you haven't already
composer require barryvdh/laravel-dompdf:^3.0

# Apply config-patches/app.php.patch.txt edits to config/app.php
# (add the ServiceProvider in 'providers' and Pdf facade in 'aliases')

php artisan migrate              # runs your new migrations + ALTER TABLEs
php artisan view:clear
php artisan route:clear
php artisan config:clear
```

### 8. Test locally

```bash
php artisan serve
```

Open http://localhost:8000 and log in with one of the seeded accounts
(see the team's README). As the hospital staff user, you should now see
a **"Member 1 (Siam) · LifePulse"** nav bar at the top of these pages:

- `/member1_siam/donor-matching` — list open blood requests + "Find donors"
- `/member1_siam/blood-units` — CRUD for blood_inventory rows
- `/member1_siam/inventory` — dashboard with stock grid + low-stock alerts
- `/member1_siam/appointments` — book / reschedule / cancel appointments
- `/member1_siam/reminders` — list pending reminders
- `/member1_siam/audit-logs` (admin only) — audit trail + PDF/CSV export

Quick smoke test: log in as hospital staff → Donor Matching → click
"Find donors" on a request → you should see the Haversine-ranked donor list.

### 9. Commit your work

```bash
git status                         # review what's staged
git add app/Http/Controllers/Member1_Siam/ \
        app/Http/Requests/Member1_Siam/ \
        app/Http/Middleware/RoleMiddleware.php \
        app/Models/Member1_Siam/ \
        app/Services/Member1_Siam/ \
        app/Traits/Member1_Siam/ \
        app/Console/Commands/SendRemindersCommand.php \
        app/Console/Commands/FlagExpiredUnitsCommand.php \
        database/migrations/2026_11_18_300000_*.php \
        database/migrations/2026_11_18_310000_*.php \
        database/migrations/2026_11_18_320000_*.php \
        database/migrations/2026_11_18_330000_*.php \
        database/migrations/2026_11_18_340000_*.php \
        database/migrations/2026_11_18_350000_*.php \
        database/migrations/2026_11_18_360000_*.php \
        database/migrations/2026_11_18_370000_*.php \
        resources/views/member1_siam/ \
        routes/web.php \
        routes/console.php \
        bootstrap/app.php \
        config/app.php \
        composer.json \
        composer.lock

git commit -m "feat(member1_siam): R4 donor matching + R7 inventory FEFO + R9 appointments + R12 reminders + R18 audit trail"
```

### 10. Push and open a PR

```bash
git push origin feature/member1-siam-r4-r7-r9-r12-r18
```

GitHub will print a URL for opening a Pull Request. Use a title like:

> Member 1 (Siam): Features R4, R7, R9, R12, R18

And in the PR description mention:
- All code is namespaced under `App\...\Member1_Siam\` — no edits to other
  members' files (except the 3 small wire-up edits to `routes/web.php`,
  `routes/console.php`, `bootstrap/app.php`, `config/app.php`).
- Two ALTER TABLE migrations add columns to existing tables
  (`donor_profiles`, `blood_inventory`) — non-destructive, idempotent,
  safe to re-run.
- Six new tables created (`blood_centers`, `appointment_slots`,
  `appointments`, `donor_responses`, `reminders`, `audit_logs`).
- Adds `barryvdh/laravel-dompdf` for the audit trail PDF export (R18).
- Adds `RoleMiddleware` (in `app/Http/Middleware/`) — needed for
  role-based access on matching / inventory / audit endpoints.

### 11. After the PR is merged

Once your teammates merge the PR, everyone should:

```bash
git checkout main
git pull origin main
composer install                # picks up laravel-dompdf
php artisan migrate             # applies your ALTER TABLE + CREATE TABLE migrations
php artisan view:clear
```

If anyone hits a "table already exists" error on `migrate`, it means they
have a stale `migrations` table — fix with `php artisan migrate:fresh`
(WARNING: this wipes all data; only do this in dev).

---

## How to demo each feature for your viva / submission

Once you're running locally:

| Feature | Demo flow |
|---|---|
| **R4 Donor Matching** | Log in as hospital staff → Donor Matching → "Find donors" on a request → see Haversine-ranked list → select top 3 donors → "Notify" → check `donor_responses` table populated. Log in as a donor who was notified → "My Responses" → Accept. |
| **R7 Inventory FEFO** | Inventory dashboard → see stock grid by group x component. Add a new blood unit (Blood Units → Create) with an expiry date 1 day from now. Create another expiring in 30 days. Open a blood request → "Issue" form → see the FEFO-sorted list (soonest-expiring first). Issue 1 unit → check `blood_inventory.status` flips to `transfused` and `blood_requests.units_fulfilled` increments. |
| **R9 Appointment Scheduling** | Appointment Slots → Create a slot with max_capacity=2. Try to book 3 appointments in that slot as 3 different donors → the 3rd should be rejected with "This slot is full." Book 2 appointments as the same donor in the same slot → second should be rejected with "You already have an appointment in this slot." Reschedule / cancel / mark no-show and check `donor_profiles.reliability_score` adjusts. |
| **R12 Reminder Schedule** | As a donor, set your `last_donation_date` to 50 days ago via the Donor Profile edit form → `next_eligible_date` auto-computes to 6 days from now. Run `php artisan reminders:send` → a reminder row should be scheduled for 6 days out. Or as admin, Reminders → "Send due reminders now" to flush pending ones. |
| **R18 Audit Trail & Reports** | As admin, Audit Trail → see every create/update/delete on BloodUnit, BloodRequest, Appointment, etc. (auto-logged via the Auditable trait). Filter by action / date range. Click a row → see before/after JSON diff. Export → PDF (landscape A4 via dompdf). Export → CSV (opens in Excel with proper UTF-8). |

---

## If your team prefers the `Member2_siam` folder name

The team's repo has an empty placeholder folder `Member2_siam/` (and
`member2_siam/` for views). If your team wants you to use that folder
name instead of `Member1_Siam`, do a project-wide rename BEFORE copying
the files into the repo:

```bash
# Inside the unzipped package directory:
# Rename folders
mv app/Http/Controllers/Member1_Siam  app/Http/Controllers/Member2_Siam
mv app/Http/Requests/Member1_Siam     app/Http/Requests/Member2_Siam
mv app/Models/Member1_Siam            app/Models/Member2_Siam
mv app/Services/Member1_Siam          app/Services/Member2_Siam
mv app/Traits/Member1_Siam            app/Traits/Member2_Siam
mv resources/views/member1_siam       resources/views/member2_siam

# Rename inside file contents (PHP namespaces, route names, view paths)
find . -type f \( -name "*.php" -o -name "*.blade.php" -o -name "*.md" -o -name "*.txt" \) \
  -exec sed -i 's|Member1_Siam|Member2_Siam|g; s|member1_siam|member2_siam|g' {} +

# Rename migration files
for f in database/migrations/*member1_siam*; do
  mv "$f" "$(echo $f | sed 's|member1_siam|member2_siam|g')"
done

# Rename route-snippet files
mv routes-snippets/web.member1_siam.php    routes-snippets/web.member2_siam.php
mv routes-snippets/console.member1_siam.php routes-snippets/console.member2_siam.php
```

Either naming convention works — pick the one your team agrees on.

---

## If something goes wrong

| Symptom | Fix |
|---|---|
| `Class App\Http\Controllers\Member1_Siam\X not found` | Run `composer dump-autoload`. |
| `Route [member1_siam.foo] not defined` | You missed pasting the routes block into `routes/web.php` — see step 4. Run `php artisan route:list | grep member1_siam` to verify. |
| `Class 'Barryvdh\DomPDF\Facade\Pdf' not found` when exporting PDF | You skipped `composer require barryvdh/laravel-dompdf:^3.0` — see step 7. Also confirm the provider was added to `config/app.php`. |
| `There is no active role middleware` / 403 on every Member 1 page | The `role` alias isn't registered in `bootstrap/app.php` — see step 6. |
| `SQLSTATE[42S21]: Column already exists: 1060 Duplicate column name 'latitude'` on migrate | Your ALTER TABLE migration ran twice. The migration has `hasColumn` guards so this shouldn't happen — but if you manually added the column earlier, drop it: `ALTER TABLE donor_profiles DROP COLUMN latitude;` and re-run. |
| Merge conflict in `routes/web.php` after a teammate's PR merged | Resolve by keeping BOTH route blocks (yours and theirs). They don't overlap because yours is prefixed `member1_siam.`. |
| Teammate added a `role` middleware too | Drop the one from this package and use theirs — the alias name `role` is the same. Update the middleware class reference in `bootstrap/app.php` to point at their class. |
