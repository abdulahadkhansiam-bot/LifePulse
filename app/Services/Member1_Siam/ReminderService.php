<?php

namespace App\Services\Member1_Siam;

use App\Models\Member1_Siam\Appointment;
use App\Models\Member1_Siam\DonorProfile;
use App\Models\Member1_Siam\Reminder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Scheduling engine for the two reminder types defined by Feature 12:
 *   - eligible_again : fired when a donor's next_eligible_date arrives
 *   - appointment    : fired 24h before an appointment slot starts
 *
 * Reminders are written to the `reminders` table. With MAIL_MAILER=log the
 * row itself IS the notification; sendDueReminders() just flips pending rows
 * to 'sent'.
 *
 * Feature 12 - Reminder schedule.
 */
class ReminderService
{
    /**
     * Schedule an "eligible again" reminder for a donor profile.
     *
     * Conditions:
     *  - profile->next_eligible_date is set AND in the future
     *  - no pending reminder with same user_id + type + scheduled_at already exists
     *
     * @return Reminder|null  The created reminder, or null if skipped.
     */
    public function scheduleEligibilityReminder(DonorProfile $profile): ?Reminder
    {
        if (!$profile->next_eligible_date || !$profile->next_eligible_date->isFuture()) {
            return null;
        }

        if (!$profile->user) {
            return null;
        }

        // 09:00 on the eligibility date.
        $scheduledAt = $profile->next_eligible_date->copy()->setTime(9, 0, 0);

        $duplicate = Reminder::where('user_id', $profile->user_id)
            ->where('type', 'eligible_again')
            ->where('status', 'pending')
            ->where('scheduled_at', $scheduledAt)
            ->exists();

        if ($duplicate) {
            return null;
        }

        return DB::transaction(function () use ($profile, $scheduledAt) {
            return Reminder::create([
                'user_id'      => $profile->user_id,
                'type'         => 'eligible_again',
                'title'        => "You're eligible to donate again!",
                'body'         => sprintf(
                    'Hi %s, you are now eligible to donate blood again. Book an appointment at your nearest center.',
                    $profile->user->name,
                ),
                'scheduled_at' => $scheduledAt,
                'status'       => 'pending',
                'payload'      => ['donor_profile_id' => $profile->id],
            ]);
        });
    }

    /**
     * Schedule an appointment reminder 24h before the slot's starts_at.
     *
     * Conditions:
     *  - appointment->slot->starts_at is in the future
     *  - no pending reminder for this user with type='appointment' and
     *    matching appointment_id in payload already exists
     *
     * @return Reminder|null
     */
    public function scheduleAppointmentReminder(Appointment $apt): ?Reminder
    {
        if (!$apt->slot || !$apt->slot->starts_at || !$apt->slot->starts_at->isFuture()) {
            return null;
        }

        if (!$apt->donor) {
            return null;
        }

        $slotStart  = $apt->slot->starts_at;
        $scheduledAt = $slotStart->copy()->subDay();

        $duplicate = Reminder::where('user_id', $apt->donor_id)
            ->where('type', 'appointment')
            ->where('status', 'pending')
            ->where('payload->appointment_id', $apt->id)
            ->exists();

        if ($duplicate) {
            return null;
        }

        $centerName = $apt->center?->name ?? 'your donation center';
        $datetime   = $slotStart->format('Y-m-d H:i');

        return DB::transaction(function () use ($apt, $scheduledAt, $centerName, $datetime, $slotStart) {
            return Reminder::create([
                'user_id'      => $apt->donor_id,
                'type'         => 'appointment',
                'title'        => 'Appointment reminder',
                'body'         => sprintf(
                    'Hi %s, you have an appointment at %s on %s.',
                    $apt->donor->name,
                    $centerName,
                    $datetime,
                ),
                'scheduled_at' => $scheduledAt,
                'status'       => 'pending',
                'payload'      => [
                    'appointment_id' => $apt->id,
                    'center_id'      => $apt->center_id,
                    'starts_at'      => $slotStart->toIso8601String(),
                ],
            ]);
        });
    }

    /**
     * Send every due reminder: those whose scheduled_at <= now() and that are
     * still 'pending'. Each row is flipped to 'sent' with sent_at = now().
     * On any exception the row is marked 'failed' instead.
     *
     * @return int  Count of reminders successfully sent.
     */
    public function sendDueReminders(): int
    {
        $reminders = Reminder::where('status', 'pending')
            ->where('scheduled_at', '<=', now())
            ->get();

        $sent = 0;

        foreach ($reminders as $reminder) {
            try {
                DB::transaction(function () use ($reminder) {
                    $reminder->status  = 'sent';
                    $reminder->sent_at = now();
                    $reminder->save();
                });
                $sent++;
            } catch (\Throwable $e) {
                try {
                    DB::transaction(function () use ($reminder) {
                        $reminder->status = 'failed';
                        $reminder->save();
                    });
                } catch (\Throwable $ignore) {
                    // Swallow - already failed; nothing more we can do.
                }

                Log::error('Reminder delivery failed', [
                    'reminder_id' => $reminder->id,
                    'error'       => $e->getMessage(),
                ]);
            }
        }

        return $sent;
    }

    /**
     * Cancel every pending reminder tied to a given appointment - e.g. when
     * the appointment itself is cancelled by the donor.
     *
     * @return int  Count of reminders cancelled.
     */
    public function cancelForAppointment(Appointment $apt): int
    {
        return DB::transaction(function () use ($apt) {
            return Reminder::where('status', 'pending')
                ->where('type', 'appointment')
                ->where('payload->appointment_id', $apt->id)
                ->update([
                    'status' => 'cancelled',
                ]);
        });
    }
}
