<?php

/**
 * ===========================================================================
 * Member 1 (Siam) - Routes for Features R4, R7, R9, R12, R18
 * ===========================================================================
 *
 * Paste this entire block INSIDE the existing `Route::middleware('auth')`
 * group in routes/web.php - between the existing routes and the closing
 * `});` of that group.
 *
 * Route names are prefixed with `member1_siam.` so they cannot collide
 * with any other member's routes.
 *
 * Role middleware uses the team's role values: 'donor', 'hospital',
 * 'admin' (see app/Models/User.php constants).
 *
 * Required imports at the top of routes/web.php (add if missing):
 *
 *   use App\Http\Controllers\Member1_Siam\AppointmentController;
 *   use App\Http\Controllers\Member1_Siam\AppointmentSlotController;
 *   use App\Http\Controllers\Member1_Siam\AuditLogController;
 *   use App\Http\Controllers\Member1_Siam\BloodInventoryController;
 *   use App\Http\Controllers\Member1_Siam\BloodUnitController;
 *   use App\Http\Controllers\Member1_Siam\DonorMatchingController;
 *   use App\Http\Controllers\Member1_Siam\DonorProfileController;
 *   use App\Http\Controllers\Member1_Siam\ReminderController;
 *   use App\Http\Middleware\RoleMiddleware;
 *
 * The RoleMiddleware class is shipped in this package at
 *   app/Http/Middleware/RoleMiddleware.php
 * Copy it into the project if it doesn't already exist, and register the
 * alias in bootstrap/app.php:
 *
 *   ->withMiddleware(function (Middleware $middleware) {
 *       $middleware->alias([
 *           'role' => \App\Http\Middleware\RoleMiddleware::class,
 *       ]);
 *   })
 */

// ----- Feature R4: Donor matching ----------------------------------------
// Hospital staff & admins run matching against open requests.
Route::middleware('role:admin,hospital')->group(function () {
    Route::get('member1_siam/donor-matching', [DonorMatchingController::class, 'index'])
         ->name('member1_siam.donor-matching.index');
    Route::get('member1_siam/donor-matching/{bloodRequest}/match', [DonorMatchingController::class, 'match'])
         ->name('member1_siam.donor-matching.match');
    Route::post('member1_siam/donor-matching/{bloodRequest}/notify', [DonorMatchingController::class, 'notify'])
         ->name('member1_siam.donor-matching.notify');
    Route::get('member1_siam/donor-matching/{bloodRequest}/responses', [DonorMatchingController::class, 'responses'])
         ->name('member1_siam.donor-matching.responses');
});

// Donor-side endpoints (accept / decline a response, see own responses)
Route::middleware('role:donor')->group(function () {
    Route::get('member1_siam/my-responses', [DonorMatchingController::class, 'myResponses'])
         ->name('member1_siam.donor-matching.my-responses');
    Route::post('member1_siam/donor-responses/{donorResponse}/respond', [DonorMatchingController::class, 'respond'])
         ->name('member1_siam.donor-matching.respond');

    // Donor profile edit (lat/lng + last donation + availability)
    Route::get('member1_siam/donor-profile/edit', [DonorProfileController::class, 'edit'])
         ->name('member1_siam.donor-profile.edit');
    Route::put('member1_siam/donor-profile', [DonorProfileController::class, 'update'])
         ->name('member1_siam.donor-profile.update');
});

// ----- Feature R7: Blood inventory ---------------------------------------
Route::middleware('role:admin,hospital')->group(function () {
    Route::resource('member1_siam/blood-units', BloodUnitController::class)
         ->names([
             'index'   => 'member1_siam.blood-units.index',
             'create'  => 'member1_siam.blood-units.create',
             'store'   => 'member1_siam.blood-units.store',
             'show'    => 'member1_siam.blood-units.show',
             'edit'    => 'member1_siam.blood-units.edit',
             'update'  => 'member1_siam.blood-units.update',
             'destroy' => 'member1_siam.blood-units.destroy',
         ]);

    Route::get('member1_siam/inventory', [BloodInventoryController::class, 'dashboard'])
         ->name('member1_siam.inventory.dashboard');
    Route::get('member1_siam/inventory/issue/{bloodRequest}', [BloodInventoryController::class, 'issueForm'])
         ->name('member1_siam.inventory.issue-form');
    Route::post('member1_siam/inventory/issue/{bloodRequest}', [BloodInventoryController::class, 'issue'])
         ->name('member1_siam.inventory.issue');
});

// ----- Feature R9: Appointments ------------------------------------------
Route::resource('member1_siam/appointments', AppointmentController::class)
     ->names([
         'index'   => 'member1_siam.appointments.index',
         'create'  => 'member1_siam.appointments.create',
         'store'   => 'member1_siam.appointments.store',
         'show'    => 'member1_siam.appointments.show',
         'edit'    => 'member1_siam.appointments.edit',
         'update'  => 'member1_siam.appointments.update',
         'destroy' => 'member1_siam.appointments.destroy',
     ]);

Route::middleware('role:admin,hospital')->group(function () {
    Route::get('member1_siam/appointment-slots', [AppointmentSlotController::class, 'index'])
         ->name('member1_siam.appointment-slots.index');
    Route::get('member1_siam/appointment-slots/create', [AppointmentSlotController::class, 'create'])
         ->name('member1_siam.appointment-slots.create');
    Route::post('member1_siam/appointment-slots', [AppointmentSlotController::class, 'store'])
         ->name('member1_siam.appointment-slots.store');
    Route::delete('member1_siam/appointment-slots/{slot}', [AppointmentSlotController::class, 'destroy'])
         ->name('member1_siam.appointment-slots.destroy');
});

// ----- Feature R12: Reminders --------------------------------------------
Route::get('member1_siam/reminders', [ReminderController::class, 'index'])
     ->name('member1_siam.reminders.index');
Route::get('member1_siam/reminders/{reminder}', [ReminderController::class, 'show'])
     ->name('member1_siam.reminders.show');
Route::delete('member1_siam/reminders/{reminder}', [ReminderController::class, 'destroy'])
     ->name('member1_siam.reminders.destroy');

Route::middleware('role:admin')->post('member1_siam/reminders/trigger-now', [ReminderController::class, 'triggerNow'])
     ->name('member1_siam.reminders.trigger-now');

// ----- Feature R18: Audit trail & reports --------------------------------
Route::middleware('role:admin')->prefix('member1_siam/audit-logs')->name('member1_siam.audit-logs.')->group(function () {
    Route::get('/',          [AuditLogController::class, 'index'])->name('index');
    Route::get('export/pdf', [AuditLogController::class, 'exportPdf'])->name('export.pdf');
    Route::get('export/csv', [AuditLogController::class, 'exportCsv'])->name('export.csv');
    Route::get('{auditLog}', [AuditLogController::class, 'show'])->name('show');
});
