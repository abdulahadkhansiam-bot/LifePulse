<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\ProfileController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Member1_Rifaat\AlertController;
use App\Http\Controllers\Member1_Rifaat\EligibilityController;
use App\Http\Controllers\Member4_Mashud\AbuseController;
use App\Http\Controllers\Member4_Mashud\AllocationController;
use App\Http\Controllers\Member4_Mashud\AnalyticsController;
use App\Http\Controllers\Member4_Mashud\BloodRequestController;
use App\Http\Controllers\Member4_Mashud\CampController;
use App\Http\Controllers\Member4_Mashud\ScreeningController;
use App\Http\Controllers\Member4_Mashud\SOSController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Public Landing Page
Route::get('/', function () {
    return view('welcome');
})->name('home');

// Guest Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');

    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

// Public Routes
Route::get('/camps', [CampController::class, 'index'])->name('camp.index');

// Authenticated Routes
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [LogoutController::class, 'destroy'])->name('logout');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    // Feature R1: Donor Health Evaluation Engine
    Route::get('/donor/eligibility', [EligibilityController::class, 'index'])->name('donor.eligibility');
    Route::post('/donor/eligibility', [EligibilityController::class, 'evaluate'])->name('donor.eligibility.evaluate');

    // Feature R8: Automated Expiry & Low-Stock Alerts
    Route::get('/inventory/alerts', [AlertController::class, 'index'])->name('inventory.alerts');
    Route::post('/inventory/alerts/scan', [AlertController::class, 'scan'])->name('inventory.alerts.scan');
    Route::post('/inventory/alerts/{id}/resolve', [AlertController::class, 'resolve'])->name('inventory.alerts.resolve');
    Route::post('/inventory/alerts/seed', [AlertController::class, 'seedSampleUnits'])->name('inventory.alerts.seed');

    // Feature R4: Blood Request Tracking (Member1_Siam)
    Route::get('/blood/requests', [BloodRequestController::class, 'index'])->name('blood.requests');
    Route::post('/blood/requests', [BloodRequestController::class, 'store'])->name('blood.requests.store');
    Route::post('/blood/requests/{id}/fulfill', [BloodRequestController::class, 'fulfill'])->name('blood.requests.fulfill');
    Route::post('/blood/requests/{id}/expire', [BloodRequestController::class, 'expire'])->name('blood.requests.expire');

    // Feature R5: Emergency Escalation (Member2_Rifaat)
    Route::get('/emergency/broadcast', [SOSController::class, 'index'])->name('emergency.broadcast');
    Route::post('/emergency/{id}/activate', [SOSController::class, 'activate'])->name('emergency.activate');
    Route::post('/emergency/{id}/escalate', [SOSController::class, 'escalate'])->name('emergency.escalate');
    Route::post('/emergency/{id}/deactivate', [SOSController::class, 'deactivate'])->name('emergency.deactivate');
    Route::post('/emergency/create-sos', [SOSController::class, 'createSOS'])->name('emergency.create-sos');

    // ═══════════════════════════════════════════════════════════════
    // Member 4 (Mashud Hasan) — Blood Allocation, Screening & Safety
    // ═══════════════════════════════════════════════════════════════

    // Feature R10: Clinical Donor Screening (Sprint 2)
    Route::get('/screening', [ScreeningController::class, 'index'])->name('screening.index');
    Route::get('/screening/donor/{donorId}/create', [ScreeningController::class, 'create'])->name('screening.create');
    Route::post('/screening/donor/{donorId}', [ScreeningController::class, 'store'])->name('screening.store');
    Route::get('/screening/resets', [ScreeningController::class, 'resets'])->name('screening.resets');
    Route::post('/screening/{screeningId}/reset', [ScreeningController::class, 'reset'])->name('screening.reset');

    // Feature R11: Blood Unit Allocation (Sprint 3)
    Route::get('/allocation', [AllocationController::class, 'index'])->name('allocation.index');
    Route::get('/allocation/request/{requestId}/create', [AllocationController::class, 'create'])->name('allocation.create');
    Route::post('/allocation/request/{requestId}', [AllocationController::class, 'store'])->name('allocation.store');
    Route::post('/allocation/{allocationId}/otp', [AllocationController::class, 'otp'])->name('allocation.otp');
    Route::post('/allocation/{allocationId}/collect', [AllocationController::class, 'collect'])->name('allocation.collect');
    Route::post('/allocation/{allocationId}/release', [AllocationController::class, 'release'])->name('allocation.release');
    Route::post('/allocation/auto-release', [AllocationController::class, 'autoRelease'])->name('allocation.auto-release');

    // Feature R14: Spam and Fraud Prevention (Sprint 4)
    Route::get('/abuse', [AbuseController::class, 'index'])->name('abuse.index');
    Route::post('/abuse/scan', [AbuseController::class, 'scan'])->name('abuse.scan');
    Route::post('/abuse/{flagId}/review', [AbuseController::class, 'review'])->name('abuse.review');

    // Feature R16: Performance Analytics (Sprint 4)
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');

    // Feature R20: Community Event Sourcing (Sprint 3)
    Route::get('/camps/create', [CampController::class, 'create'])->name('camp.create');
    Route::post('/camps', [CampController::class, 'store'])->name('camp.store');
    Route::post('/camps/{eventId}/volunteer', [CampController::class, 'volunteer'])->name('camp.volunteer');
    Route::post('/camps/{eventId}/sync-units', [CampController::class, 'syncUnits'])->name('camp.sync-units');
});

// Public Routes
Route::get('/camps/{eventId}', [CampController::class, 'show'])->name('camp.show');
