<?php

namespace App\Http\Controllers\Member1_Siam;

use App\Http\Controllers\Controller;

use App\Http\Requests\Member1_Siam\UpdateDonorProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Feature 4 - lets a donor edit their own profile (location, last
 * donation date, availability, weight, address). The profile drives
 * the matching engine via its lat/lng, blood group, availability
 * flag and last_donation_date.
 */
class DonorProfileController extends Controller
{
    /**
     * Show the edit form for the logged-in donor's profile.
     *
     * Returns 404 when the logged-in user is not a donor or doesn't
     * yet have a profile row (the latter shouldn't happen if seeding
     * is wired up, but is guarded defensively).
     */
    public function edit(Request $request): View
    {
        $user = $request->user();

        abort_unless($user->role === AppModelsSER::ROLE_DONOR, 404, 'Only donors may edit a donor profile.');

        $profile = $user->donorProfile ?? abort(404, 'Donor profile not found.');

        return view('member1_siam.donor-matching.profile-edit', [
            'profile' => $profile,
        ]);
    }

    /**
     * Persist the donor's profile edits. After saving, recompute the
     * next_eligible_date from last_donation_date and, if Feature 12
     * (ReminderService) has landed, schedule an "eligible again"
     * reminder.
     */
    public function update(UpdateDonorProfileRequest $request): RedirectResponse
    {
        $user    = $request->user();
        $profile = $user->donorProfile ?? abort(404, 'Donor profile not found.');

        $validated = $request->validated();

        $profile->fill($validated);

        // Ensure availability flag is always present (checkbox semantics).
        $profile->is_available = (bool) ($validated['is_available'] ?? false);

        $profile->save();

        // Refresh the next_eligible_date based on last_donation_date.
        $profile->recomputeNextEligibleDate();

        // Best-effort scheduling of the "eligible again" reminder - only
        // attempt when Feature 12's ReminderService has been loaded.
        // Resolve from the container so it's a normal instance call.
        if (class_exists(\App\Services\Member1_Siam\Member1_Siam\ReminderService::class)
            && method_exists(\App\Services\Member1_Siam\Member1_Siam\ReminderService::class, 'scheduleEligibilityReminder')
        ) {
            app(\App\Services\Member1_Siam\Member1_Siam\ReminderService::class)->scheduleEligibilityReminder($profile);
        }

        return redirect()
            ->route('member1_siam.donor-profile.edit')
            ->with('success', 'Your donor profile has been updated.');
    }
}
