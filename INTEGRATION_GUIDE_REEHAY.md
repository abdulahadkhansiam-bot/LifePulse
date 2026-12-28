# Member 3 (Reehay Sabah Samama — 23201674) Integration Guide

This package adds Reehay's remaining three assigned features (**R2 Milestone & Card Generation**, **R13 Donor Reliability Score**, and **R19 Institutional Verification**) strictly as **new files** under `Member3_Reehay` / `member3_reehay`. **No existing repository files were modified.**

*(Previously delivered features R3 Blood Request Tracking and R6 Emergency Escalation are already merged on `main` under `Member4_Mashud`.)*

---

## Files Added

### Database Migrations (SQLite & MySQL compatible, idempotent)
- `database/migrations/2026_12_28_000001_create_donor_milestones_and_cards_tables.php`
  - `donor_donations`, `donor_milestones`, `donor_cards`
- `database/migrations/2026_12_28_000002_create_donor_reliability_tables.php`
  - `donor_reliability_events`, `donor_reliability_snapshots` (plus guarded check for `donor_profiles.reliability_score`)
- `database/migrations/2026_12_28_000003_create_institutional_verifications_tables.php`
  - `hospital_verifications`, `verification_logs`

### Models (`app/Models/Member3_Reehay/`)
- R2: `DonorDonation.php`, `DonorMilestone.php`, `DonorCard.php`
- R13: `DonorReliabilityEvent.php`, `DonorReliabilitySnapshot.php`
- R19: `HospitalVerification.php`, `VerificationLog.php`

### Services (`app/Services/Member3_Reehay/`)
- `MilestoneService.php` — donation recording/verification, idempotent milestone awarding, digital card generation, XML-safe SVG export, public token lookup, leaderboard, R17 notification hook
- `ReliabilityScoreService.php` — event ledger recording, 0–100 clamping, `donor_profiles.reliability_score` sync, live history recalculation across R2/R4/R5/R9, blood-group filtered rankings
- `VerificationService.php` — KYC submission with private `local` disk upload, state-machine transition validation, unique badge code issuance (`LP-VER-YYYY-XXXXXX`), `hospital_profiles.is_verified` sync, audit timeline, R17 notification hook

### Form Requests (`app/Http/Requests/Member3_Reehay/`)
- `StoreDonationRequest.php`
- `RecordReliabilityEventRequest.php`
- `SubmitVerificationRequest.php`
- `ReviewVerificationRequest.php`

### Controllers (`app/Http/Controllers/Member3_Reehay/`)
- `MilestoneController.php`
- `ReliabilityController.php`
- `VerificationController.php`

### Console Command
- `app/Console/Commands/RecalculateReliabilityScoresCommand.php` (`php artisan reliability:recalculate`)

### Blade Views (`resources/views/member3_reehay/`)
- `milestones/`: `index.blade.php`, `card.blade.php`, `verify.blade.php`
- `reliability/`: `index.blade.php`, `show.blade.php`
- `verification/`: `index.blade.php`, `create.blade.php`, `show.blade.php`, `directory.blade.php`

### Route & Schedule Snippets (`routes-snippets/`)
- `routes-snippets/web.member3_reehay.php`
- `routes-snippets/console.member3_reehay.php`

### Feature Tests (`tests/Feature/`)
- `DonorMilestonesR2Test.php`
- `DonorReliabilityR13Test.php`
- `InstitutionalVerificationR19Test.php`

*(Each test loads `routes-snippets/web.member3_reehay.php` automatically when the routes are not yet registered in `routes/web.php`, so all tests run cleanly standalone.)*

---

## Optional Wire-Up Steps (After PR Approval)

To expose these features in the live navigation bar and web router, apply these small additions:

### 1. Register Web Routes (`routes/web.php`)
Append at the bottom of `routes/web.php` (or require the snippet directly):
```php
require __DIR__ . '/../routes-snippets/web.member3_reehay.php';
```

### 2. Schedule Nightly Reliability Recalculation (`routes/console.php`)
Append at the bottom of `routes/console.php`:
```php
require __DIR__ . '/../routes-snippets/console.member3_reehay.php';
```

### 3. Add Navbar Links (`resources/views/layouts/_nav.blade.php`)
```blade
<a href="{{ route('milestones.index') }}" class="flex items-center px-3 py-2 md:py-1.5 rounded-lg text-sm {{ request()->routeIs('milestones.*') ? 'bg-rose-600/10 text-rose-400 font-semibold border border-rose-500/20' : 'text-slate-300 hover:text-white hover:bg-slate-800' }} transition">
    Milestones
</a>
<a href="{{ route('reliability.index') }}" class="flex items-center px-3 py-2 md:py-1.5 rounded-lg text-sm {{ request()->routeIs('reliability.*') ? 'bg-blue-600/10 text-blue-400 font-semibold border border-blue-500/20' : 'text-slate-300 hover:text-white hover:bg-slate-800' }} transition">
    Reliability
</a>
<a href="{{ route('verification.index') }}" class="flex items-center px-3 py-2 md:py-1.5 rounded-lg text-sm {{ request()->routeIs('verification.*') ? 'bg-emerald-600/10 text-emerald-400 font-semibold border border-emerald-500/20' : 'text-slate-300 hover:text-white hover:bg-slate-800' }} transition">
    KYC Verification
</a>
```

### 4. Run Migrations & Tests
```bash
php artisan migrate
php artisan test --filter="DonorMilestonesR2Test|DonorReliabilityR13Test|InstitutionalVerificationR19Test"
```

---

## Routes Summary

| Feature | Method | URI | Name | Access |
|---|---|---|---|---|
| R2 | GET | `/milestones` | `milestones.index` | Auth |
| R2 | POST | `/milestones/donations` | `milestones.donations.store` | Auth (staff auto-verifies) |
| R2 | POST | `/milestones/donations/{id}/verify` | `milestones.donations.verify` | Hospital / Admin |
| R2 | POST | `/milestones/cards/generate` | `milestones.card.generate` | Auth |
| R2 | GET | `/milestones/cards/{id}` | `milestones.card` | Owner / Staff |
| R2 | GET | `/milestones/cards/{id}/download` | `milestones.card.download` | Owner / Staff |
| R2 | GET | `/milestones/verify/{token}` | `milestones.verify-card` | Public |
| R13 | GET | `/reliability` | `reliability.index` | Auth (staff sees rankings) |
| R13 | GET | `/reliability/donor/{donorId}` | `reliability.show` | Owner / Staff |
| R13 | POST | `/reliability/donor/{donorId}/events` | `reliability.events.store` | Hospital / Admin |
| R13 | POST | `/reliability/donor/{donorId}/recalculate` | `reliability.recalculate` | Owner / Staff |
| R19 | GET | `/verification` | `verification.index` | Auth (admin sees all) |
| R19 | GET | `/verification/create` | `verification.create` | Auth |
| R19 | POST | `/verification` | `verification.store` | Auth |
| R19 | GET | `/verification/{id}` | `verification.show` | Owner / Admin |
| R19 | GET | `/verification/{id}/document` | `verification.document` | Owner / Admin |
| R19 | POST | `/verification/{id}/review` | `verification.review` | Admin |
| R19 | GET | `/verified-institutions` | `verification.directory` | Public |
