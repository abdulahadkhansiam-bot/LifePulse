<?php

namespace App\Services\Member1_Siam;

use App\Models\Member1_Siam\Appointment;
use App\Models\Member1_Siam\AppointmentSlot;
use App\Models\Member1_Siam\BloodRequest;
use App\Models\Member1_Siam\DonorProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Feature 9 - Appointment scheduling: business rules.
 *
 * All mutating operations run inside DB::transaction and use lockForUpdate()
 * on the affected AppointmentSlot rows to guarantee:
 *  - capacity is never exceeded,
 *  - a donor cannot be double-booked into the same slot,
 *  - past slots cannot be booked/rescheduled,
 *  - cancel/reschedule only happen when the rules allow it.
 *
 * The Auditable trait on Appointment + AppointmentSlot already logs create /
 * update / delete. Controllers add explicit `appointment.{action}` audit
 * entries for the higher-level operations (book, reschedule, cancel, ...).
 */
class AppointmentService
{
    /**
     * Book a donor into a slot.
     *
     * @param  User              $donor
     * @param  AppointmentSlot   $slot
     * @param  BloodRequest|null $br    Optional associated blood request.
     * @param  string|null       $notes
     * @return Appointment            The freshly created scheduled appointment.
     *
     * @throws ValidationException  When the slot is full, in the past, or the
     *                              donor already has a scheduled appointment
     *                              in this slot.
     */
    public function bookSlot(User $donor, AppointmentSlot $slot, ?BloodRequest $br = null, ?string $notes = null): Appointment
    {
        return DB::transaction(function () use ($donor, $slot, $br, $notes) {
            // Re-fetch inside the transaction with a row lock so concurrent
            // bookings serialize on the same row.
            $lockedSlot = AppointmentSlot::where('id', $slot->id)->lockForUpdate()->first();

            if ($lockedSlot->starts_at->isPast()) {
                throw ValidationException::withMessages([
                    'slot' => 'Cannot book a past slot.',
                ]);
            }

            if ($lockedSlot->remainingCapacity() <= 0) {
                throw ValidationException::withMessages([
                    'slot' => 'This slot is full.',
                ]);
            }

            $doubleBooked = $donor->appointments()
                ->where('slot_id', $lockedSlot->id)
                ->where('status', 'scheduled')
                ->exists();

            if ($doubleBooked) {
                throw ValidationException::withMessages([
                    'slot' => 'You already have an appointment in this slot.',
                ]);
            }

            /** @var Appointment $apt */
            $apt = Appointment::create([
                'donor_id'         => $donor->id,
                'center_id'        => $lockedSlot->center_id,
                'slot_id'          => $lockedSlot->id,
                'blood_request_id' => $br?->id,
                'notes'            => $notes,
                'status'           => 'scheduled',
            ]);

            // Increment slot's current_bookings; close the slot when full.
            $lockedSlot->current_bookings += 1;
            if ($lockedSlot->isFull()) {
                $lockedSlot->is_open = false;
            }
            $lockedSlot->save();

            return $apt;
        });
    }

    /**
     * Move an appointment to a different (future, open) slot at any center.
     *
     * The same Appointment row is updated - previous_slot_id and
     * rescheduled_at are recorded so the history is preserved. Status stays
     * 'scheduled' (the appointment is still active, just for a new slot).
     *
     * @throws ValidationException  If not scheduled, the original slot is in
     *                              the past, or the target slot is full / in
     *                              the past / already booked by the donor.
     */
    public function reschedule(Appointment $apt, AppointmentSlot $newSlot): Appointment
    {
        if ($apt->status !== 'scheduled') {
            throw ValidationException::withMessages([
                'appointment' => 'Only scheduled appointments can be rescheduled.',
            ]);
        }

        if ($apt->slot->starts_at->isPast()) {
            throw ValidationException::withMessages([
                'appointment' => 'Cannot reschedule a past appointment.',
            ]);
        }

        return DB::transaction(function () use ($apt, $newSlot) {
            $oldSlot       = AppointmentSlot::where('id', $apt->slot_id)->lockForUpdate()->first();
            $lockedNewSlot = AppointmentSlot::where('id', $newSlot->id)->lockForUpdate()->first();

            if ($lockedNewSlot->starts_at->isPast()) {
                throw ValidationException::withMessages([
                    'new_slot' => 'Cannot reschedule to a past slot.',
                ]);
            }

            if ($lockedNewSlot->remainingCapacity() <= 0) {
                throw ValidationException::withMessages([
                    'new_slot' => 'The selected slot is full.',
                ]);
            }

            // No double booking through reschedule - the donor must not have
            // another scheduled appointment in the target slot.
            $conflict = $apt->donor->appointments()
                ->where('slot_id', $lockedNewSlot->id)
                ->where('status', 'scheduled')
                ->whereKeyNot($apt->id)
                ->exists();

            if ($conflict) {
                throw ValidationException::withMessages([
                    'new_slot' => 'You already have an appointment in this slot.',
                ]);
            }

            $apt->previous_slot_id = $oldSlot->id;
            $apt->slot_id          = $lockedNewSlot->id;
            $apt->center_id        = $lockedNewSlot->center_id;
            $apt->status           = 'scheduled';
            $apt->rescheduled_at   = now();
            $apt->save();

            // Free up the old slot.
            $oldSlot->current_bookings = max(0, $oldSlot->current_bookings - 1);
            $oldSlot->is_open = true;
            $oldSlot->save();

            // Take up a seat in the new slot; close it if now full.
            $lockedNewSlot->current_bookings += 1;
            if ($lockedNewSlot->isFull()) {
                $lockedNewSlot->is_open = false;
            }
            $lockedNewSlot->save();

            return $apt;
        });
    }

    /**
     * Cancel a scheduled, future appointment.
     *
     * Reliability score drops by 5 (min 0) if the cancellation happens within
     * 24h of the slot start.
     */
    public function cancel(Appointment $apt): Appointment
    {
        if (! $apt->isCancelable()) {
            throw ValidationException::withMessages([
                'appointment' => 'This appointment cannot be cancelled.',
            ]);
        }

        return DB::transaction(function () use ($apt) {
            $slot = AppointmentSlot::where('id', $apt->slot_id)->lockForUpdate()->first();

            $apt->status = 'cancelled';
            $apt->save();

            $slot->current_bookings = max(0, $slot->current_bookings - 1);
            $slot->is_open = true;
            $slot->save();

            // Reliability penalty for late cancellations.
            if ($slot->starts_at <= now()->addDay()) {
                $this->adjustReliability($apt->donor_id, -5);
            }

            return $apt;
        });
    }

    /**
     * Staff marks the appointment as completed once the donor showed up and
     * donated. Boosts the donor's reliability (+2, capped at 100), records
     * the donation date, and recomputes the next-eligible date (Feature 1).
     */
    public function markCompleted(Appointment $apt): Appointment
    {
        if ($apt->status !== 'scheduled') {
            throw ValidationException::withMessages([
                'appointment' => 'Only scheduled appointments can be marked as completed.',
            ]);
        }

        return DB::transaction(function () use ($apt) {
            $apt->status = 'completed';
            $apt->save();

            $this->adjustReliability($apt->donor_id, +2, max: 100);

            $profile = DonorProfile::where('user_id', $apt->donor_id)->lockForUpdate()->first();
            if ($profile) {
                $profile->last_donation_date = today();
                $profile->save();
                $profile->recomputeNextEligibleDate();
            }

            return $apt;
        });
    }

    /**
     * Staff marks the donor as a no-show. Reliability drops by 10 (min 0).
     */
    public function markNoShow(Appointment $apt): Appointment
    {
        if ($apt->status !== 'scheduled') {
            throw ValidationException::withMessages([
                'appointment' => 'Only scheduled appointments can be marked as no-show.',
            ]);
        }

        return DB::transaction(function () use ($apt) {
            $apt->status = 'no_show';
            $apt->save();

            $this->adjustReliability($apt->donor_id, -10);

            return $apt;
        });
    }

    /**
     * Apply a signed delta to the donor's reliability_score, clamped between
     * 0 and $max. Runs inside the caller's transaction.
     */
    protected function adjustReliability(int $donorId, int $delta, int $max = 100): void
    {
        if ($delta === 0) {
            return;
        }

        $profile = DonorProfile::where('user_id', $donorId)->lockForUpdate()->first();
        if (! $profile) {
            return;
        }

        $current = (int) ($profile->reliability_score ?? 0);
        $next = $delta > 0 ? min($max, $current + $delta) : max(0, $current + $delta);

        if ($next !== $current) {
            $profile->reliability_score = $next;
            $profile->save();
        }
    }
}
