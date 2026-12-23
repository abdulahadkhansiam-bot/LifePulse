<?php

/**
 * ===========================================================================
 * Member 1 (Siam) - Scheduled console tasks (paste into routes/console.php)
 * ===========================================================================
 *
 * Paste these two Schedule::command(...) lines at the bottom of the
 * existing routes/console.php. They add Member 1's scheduled jobs without
 * disturbing Member 1's existing `blood:check-alerts` schedule or
 * Member 3's `blood:process-requests` schedule.
 *
 * Required import at the top of routes/console.php (already present in the
 * team's file):
 *
 *   use Illuminate\Support\Facades\Schedule;
 */

// Feature R12 - Reminder schedule.
// reminders:send is self-healing: it scans for missing reminders before
// sending due ones. Runs every minute so donors get appointment reminders
// promptly. ->withoutOverlapping() prevents parallel runs from double-sending.
Schedule::command('reminders:send')
    ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground();

// Feature R7 - Expiry flagging.
// Marks blood_inventory units past their expiry_date as 'expired'. Runs
// daily shortly after midnight. Complements (does not duplicate) Member 1's
// blood:check-alerts command, which writes low-stock alerts but does not
// change the status column.
Schedule::command('inventory:flag-expired')
    ->dailyAt('00:05')
    ->withoutOverlapping()
    ->runInBackground();
