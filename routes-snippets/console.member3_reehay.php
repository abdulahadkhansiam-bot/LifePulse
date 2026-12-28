<?php

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Member 3 (Reehay Sabah Samama — 23201674) Scheduled Console Tasks
|--------------------------------------------------------------------------
| Paste into routes/console.php to schedule daily donor reliability
| score snapshot recalculations (Feature R13).
*/
Schedule::command('reliability:recalculate')
    ->dailyAt('02:00')
    ->withoutOverlapping()
    ->runInBackground();
