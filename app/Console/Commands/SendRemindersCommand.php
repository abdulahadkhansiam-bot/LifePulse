<?php

namespace App\Console\Commands;

use App\Models\Member1_Siam\Appointment;
use App\Models\Member1_Siam\DonorProfile;
use App\Services\Member1_Siam\ReminderService;
use Illuminate\Console\Command;

/**
 * Feature 12 - Reminder schedule.
 *
 * Artisan entry point run by Laravel's scheduler (e.g. every minute or every
 * 5 minutes). It is self-healing:
 *   1. Scans appointments whose slot starts within the next 24h and have no
 *      appointment reminder yet, and schedules them.
 *   2. Scans donor profiles whose next_eligible_date is set and have no
 *      pending eligible_again reminder, and schedules them.
 *   3. Sends every reminder that is now due (scheduled_at <= now()).
 *
 * Usage:   php artisan reminders:send
 */
class SendRemindersCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'reminders:send';

    /**
     * @var string
     */
    protected $description = 'Send all due reminders (eligible again + upcoming appointments).';

    /**
     * Execute the console command.
     */
    public function handle(ReminderService $service): int
    {
        $scheduledNew = 0;

        // -- 1. Self-healing: appointments starting within the next 24h.
        $windowEnd = now()->copy()->addDay();
        $appointments = Appointment::with(['slot', 'donor', 'center'])
            ->whereHas('slot', function ($q) use ($windowEnd) {
                $q->where('starts_at', '>', now())
                  ->where('starts_at', '<=', $windowEnd);
            })
            ->get();

        foreach ($appointments as $apt) {
            if ($service->scheduleAppointmentReminder($apt)) {
                $scheduledNew++;
            }
        }

        // -- 2. Self-healing: donor profiles whose next_eligible_date is set.
        //          The service itself skips profiles that already have a
        //          pending eligible_again reminder, so this is idempotent.
        $profiles = DonorProfile::with('user')
            ->whereNotNull('next_eligible_date')
            ->get();

        foreach ($profiles as $profile) {
            if ($service->scheduleEligibilityReminder($profile)) {
                $scheduledNew++;
            }
        }

        // -- 3. Send everything that is due.
        $sentDue = $service->sendDueReminders();

        $this->info("Sent {$sentDue} reminders.");
        $this->info("Summary: scheduled {$scheduledNew} new, sent {$sentDue} due.");

        return self::SUCCESS;
    }
}
