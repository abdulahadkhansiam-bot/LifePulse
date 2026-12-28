<?php

use App\Http\Controllers\Member3_Reehay\MilestoneController;
use App\Http\Controllers\Member3_Reehay\ReliabilityController;
use App\Http\Controllers\Member3_Reehay\VerificationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Member 3 (Reehay Sabah Samama — 23201674) Web Routes
|--------------------------------------------------------------------------
| Features:
|   - R2:  Milestone & Card Generation
|   - R13: Donor Reliability Score
|   - R19: Institutional Verification (Hospital / Blood Bank KYC)
|
| Integration:
|   Paste the contents of this file into routes/web.php (see INTEGRATION_GUIDE_REEHAY.md).
|   Public routes are declared outside the `auth` group; protected routes inside it.
*/

// Public Routes (R2 card verification & R19 verified institutions directory)
Route::get('/milestones/verify/{token}', [MilestoneController::class, 'verifyPublicCard'])
    ->name('milestones.verify-card');
Route::get('/verified-institutions', [VerificationController::class, 'directory'])
    ->name('verification.directory');

// Authenticated Routes
Route::middleware('auth')->group(function () {
    // Feature R2: Milestone & Card Generation
    Route::get('/milestones', [MilestoneController::class, 'index'])->name('milestones.index');
    Route::post('/milestones/donations', [MilestoneController::class, 'storeDonation'])->name('milestones.donations.store');
    Route::post('/milestones/donations/{id}/verify', [MilestoneController::class, 'verifyDonation'])->name('milestones.donations.verify');
    Route::post('/milestones/cards/generate', [MilestoneController::class, 'generateCard'])->name('milestones.card.generate');
    Route::get('/milestones/cards/{id}', [MilestoneController::class, 'showCard'])->name('milestones.card');
    Route::get('/milestones/cards/{id}/download', [MilestoneController::class, 'downloadCardSvg'])->name('milestones.card.download');

    // Feature R13: Donor Reliability Score
    Route::get('/reliability', [ReliabilityController::class, 'index'])->name('reliability.index');
    Route::get('/reliability/donor/{donorId}', [ReliabilityController::class, 'show'])->name('reliability.show');
    Route::post('/reliability/donor/{donorId}/events', [ReliabilityController::class, 'recordEvent'])->name('reliability.events.store');
    Route::post('/reliability/donor/{donorId}/recalculate', [ReliabilityController::class, 'recalculate'])->name('reliability.recalculate');

    // Feature R19: Institutional Verification (KYC)
    Route::get('/verification', [VerificationController::class, 'index'])->name('verification.index');
    Route::get('/verification/create', [VerificationController::class, 'create'])->name('verification.create');
    Route::post('/verification', [VerificationController::class, 'store'])->name('verification.store');
    Route::get('/verification/{id}', [VerificationController::class, 'show'])->name('verification.show');
    Route::get('/verification/{id}/document', [VerificationController::class, 'downloadDocument'])->name('verification.document');
    Route::post('/verification/{id}/review', [VerificationController::class, 'review'])->name('verification.review');
});
