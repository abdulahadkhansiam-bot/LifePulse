<?php

namespace App\Http\Controllers\Member1_Rifaat;

use App\Http\Controllers\Controller;
use App\Models\Member1_Rifaat\DonorProfile;
use App\Models\Member1_Rifaat\OutreachBatch;
use App\Models\Member1_Rifaat\OutreachResponse;
use App\Models\Member1_Rifaat\UserNotification;
use App\Models\Member4_Mashud\BloodRequest;
use App\Models\User;
use App\Services\Member1_Rifaat\NotificationDispatcher;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OutreachController extends Controller
{
    public function __construct(
        protected NotificationDispatcher $dispatcher
    ) {}

    /**
     * Display the Batch Outreach Management dashboard (Feature R5).
     */
    public function index(Request $request): View
    {
        $this->authorizeStaff($request->user());

        // Automatically escalate timed-out batches before rendering
        $this->escalateTimedOutBatches();

        $activeRequests = BloodRequest::whereIn('status', [
            BloodRequest::STATUS_OPEN,
            BloodRequest::STATUS_PARTIAL,
        ])
            ->where('deadline_at', '>', Carbon::now())
            ->latest()
            ->get();

        $batches = OutreachBatch::with(['bloodRequest', 'initiator', 'responses.donor'])
            ->latest()
            ->limit(25)
            ->get();

        $stats = [
            'dispatched_batches' => OutreachBatch::where('status', OutreachBatch::STATUS_DISPATCHED)->count(),
            'timed_out_batches' => OutreachBatch::where('status', OutreachBatch::STATUS_TIMED_OUT)->count(),
            'completed_batches' => OutreachBatch::where('status', OutreachBatch::STATUS_COMPLETED)->count(),
            'accepted_responses' => OutreachResponse::where('status', OutreachResponse::STATUS_ACCEPTED)->count(),
            'pending_responses' => OutreachResponse::where('status', OutreachResponse::STATUS_PENDING)->count(),
        ];

        $view = view()->exists('outreach.status')
            ? 'outreach.status'
            : 'member1_rifaat.outreach.status';

        return view($view, [
            'user' => $request->user(),
            'activeRequests' => $activeRequests,
            'batches' => $batches,
            'stats' => $stats,
        ]);
    }

    /**
     * Dispatch a prioritized outreach batch for a given blood request.
     */
    public function dispatchBatch(Request $request): RedirectResponse
    {
        $this->authorizeStaff($request->user());

        $validated = $request->validate([
            'blood_request_id' => 'required|integer|exists:blood_requests,id',
            'batch_size' => 'required|integer|min:1|max:50',
            'timeout_minutes' => 'required|integer|min:1|max:240',
            'notes' => 'nullable|string|max:500',
        ]);

        $bloodRequest = BloodRequest::findOrFail($validated['blood_request_id']);

        if (in_array($bloodRequest->status, [BloodRequest::STATUS_FULFILLED, BloodRequest::STATUS_EXPIRED], true) || $bloodRequest->isExpired()) {
            return redirect()->route('outreach.status')
                ->with('error', 'Cannot start batch outreach for a fulfilled or expired blood request.');
        }

        $batch = $this->createNextBatchForRequest(
            bloodRequest: $bloodRequest,
            initiatorId: $request->user()->id,
            batchSize: (int) $validated['batch_size'],
            timeoutMinutes: (int) $validated['timeout_minutes'],
            notes: $validated['notes'] ?? null,
        );

        if (! $batch) {
            return redirect()->route('outreach.status')
                ->with('info', 'No uncontacted eligible or compatible donors remain for this blood request.');
        }

        return redirect()->route('outreach.status')
            ->with('success', "Outreach Batch #{$batch->batch_number} dispatched to {$batch->responses->count()} prioritized donor(s) with {$batch->timeout_minutes}-minute response timeout.");
    }

    /**
     * Manually force timeout escalation on a dispatched batch or sweep all overdue batches.
     */
    public function escalateBatch(Request $request, int $batchId): RedirectResponse
    {
        $this->authorizeStaff($request->user());

        $batch = OutreachBatch::with(['bloodRequest', 'responses'])->findOrFail($batchId);

        if ($batch->status !== OutreachBatch::STATUS_DISPATCHED) {
            return redirect()->route('outreach.status')
                ->with('info', "Batch #{$batch->batch_number} is already {$batch->status}.");
        }

        $nextBatch = $this->performBatchEscalation($batch, true);

        if ($nextBatch) {
            return redirect()->route('outreach.status')
                ->with('success', "Batch #{$batch->batch_number} escalated! Batch #{$nextBatch->batch_number} dispatched to {$nextBatch->responses->count()} next-priority donor(s).");
        }

        return redirect()->route('outreach.status')
            ->with('info', "Batch #{$batch->batch_number} marked timed out. No additional uncontacted compatible donors are available.");
    }

    /**
     * Trigger system-wide timeout sweep for all overdue outreach batches.
     */
    public function processTimeouts(Request $request): RedirectResponse
    {
        $this->authorizeStaff($request->user());

        $escalatedCount = $this->escalateTimedOutBatches();

        return redirect()->route('outreach.status')
            ->with('success', "Timeout escalation sweep complete. {$escalatedCount} batch(es) escalated.");
    }

    /**
     * Handle one-click Accept or Decline action token (accessible via email link or UI).
     */
    public function respondViaToken(Request $request, string $token, string $decision): RedirectResponse|View
    {
        $decision = strtolower($decision);
        if (! in_array($decision, ['accept', 'decline'], true)) {
            abort(404);
        }

        $outreachResponse = OutreachResponse::with(['batch', 'bloodRequest', 'donor'])
            ->where('action_token', $token)
            ->firstOrFail();

        $batch = $outreachResponse->batch;
        $bloodRequest = $outreachResponse->bloodRequest;

        // Guard against already processed (accepted/declined) response
        if (in_array($outreachResponse->status, [OutreachResponse::STATUS_ACCEPTED, OutreachResponse::STATUS_DECLINED], true)) {
            return $this->responseFeedback(
                $request,
                'info',
                "You have already responded to this outreach request ({$outreachResponse->status})."
            );
        }

        // Guard against expired/closed batch or expired blood request
        if ($outreachResponse->status === OutreachResponse::STATUS_EXPIRED || $outreachResponse->isTokenExpired() || ! $bloodRequest || $bloodRequest->status === BloodRequest::STATUS_FULFILLED || $bloodRequest->isExpired()) {
            $outreachResponse->update(['status' => OutreachResponse::STATUS_EXPIRED]);

            return $this->responseFeedback(
                $request,
                'error',
                'This outreach action token has expired because the batch timed out or the blood request is closed.'
            );
        }

        DB::transaction(function () use ($outreachResponse, $batch, $bloodRequest, $decision, $request) {
            $now = Carbon::now();

            if ($decision === 'accept') {
                $outreachResponse->update([
                    'status' => OutreachResponse::STATUS_ACCEPTED,
                    'responded_at' => $now,
                ]);

                $bloodRequest->fulfill(1);
                $bloodRequest->refresh();

                // Complete the batch if request is now fulfilled or accepted responses satisfy remaining units
                if ($bloodRequest->status === BloodRequest::STATUS_FULFILLED) {
                    $batch->update([
                        'status' => OutreachBatch::STATUS_COMPLETED,
                        'completed_at' => $now,
                    ]);

                    // Expire other pending invitations in this completed batch
                    OutreachResponse::where('outreach_batch_id', $batch->id)
                        ->where('id', '!=', $outreachResponse->id)
                        ->where('status', OutreachResponse::STATUS_PENDING)
                        ->update(['status' => OutreachResponse::STATUS_EXPIRED]);
                }

                // Notify hospital staff who initiated the batch
                if ($batch->initiator) {
                    $this->dispatcher->dispatch(
                        recipient: $batch->initiator,
                        title: "Donor Accepted Outreach Batch #{$batch->batch_number}",
                        message: "{$outreachResponse->donor->name} ({$outreachResponse->donor->blood_group}) accepted blood request for {$bloodRequest->patient_name} at {$bloodRequest->hospital_name}.",
                        category: UserNotification::CATEGORY_OUTREACH,
                        severity: UserNotification::SEVERITY_INFO,
                        actionUrl: route('outreach.status'),
                        actionLabel: 'View Outreach Status',
                    );
                }
            } else {
                $outreachResponse->update([
                    'status' => OutreachResponse::STATUS_DECLINED,
                    'responded_at' => $now,
                    'decline_reason' => $request->input('reason', 'Declined via one-click action token'),
                ]);

                // If every donor in the batch has explicitly declined and no accepts remain, auto-escalate immediately
                $batch->refresh();
                $stillPending = $batch->responses()->where('status', OutreachResponse::STATUS_PENDING)->count();
                $acceptedCount = $batch->responses()->where('status', OutreachResponse::STATUS_ACCEPTED)->count();

                if ($stillPending === 0 && $acceptedCount === 0) {
                    $this->performBatchEscalation($batch, true);
                }
            }
        });

        $message = $decision === 'accept'
            ? "Thank you! Your pledge for {$bloodRequest->patient_name} ({$bloodRequest->blood_group}) at {$bloodRequest->hospital_name} has been confirmed."
            : 'Thank you for letting us know. Your decline response was recorded and the next donor batch can proceed.';

        return $this->responseFeedback($request, 'success', $message);
    }

    /**
     * Sweep all timed-out batches and escalate to next batch.
     */
    public function escalateTimedOutBatches(): int
    {
        $overdueBatches = OutreachBatch::with(['bloodRequest', 'responses'])
            ->where('status', OutreachBatch::STATUS_DISPATCHED)
            ->where('expires_at', '<=', Carbon::now())
            ->get();

        $escalated = 0;

        foreach ($overdueBatches as $batch) {
            if ($this->performBatchEscalation($batch, false) !== null || $batch->fresh()->status === OutreachBatch::STATUS_EXHAUSTED) {
                $escalated++;
            }
        }

        return $escalated;
    }

    /**
     * Core batch escalation routine.
     */
    public function performBatchEscalation(OutreachBatch $batch, bool $force = false): ?OutreachBatch
    {
        if ($batch->status !== OutreachBatch::STATUS_DISPATCHED) {
            return null;
        }

        if (! $force && $batch->expires_at && Carbon::now()->lt($batch->expires_at)) {
            return null;
        }

        $bloodRequest = $batch->bloodRequest;
        if (! $bloodRequest || $bloodRequest->status === BloodRequest::STATUS_FULFILLED || $bloodRequest->isExpired()) {
            $batch->update([
                'status' => OutreachBatch::STATUS_COMPLETED,
                'completed_at' => Carbon::now(),
            ]);

            return null;
        }

        return DB::transaction(function () use ($batch, $bloodRequest) {
            $now = Carbon::now();

            OutreachResponse::where('outreach_batch_id', $batch->id)
                ->where('status', OutreachResponse::STATUS_PENDING)
                ->update(['status' => OutreachResponse::STATUS_EXPIRED]);

            $nextBatch = $this->createNextBatchForRequest(
                bloodRequest: $bloodRequest,
                initiatorId: $batch->initiated_by,
                batchSize: $batch->batch_size,
                timeoutMinutes: $batch->timeout_minutes,
                notes: "Auto-escalated from Batch #{$batch->batch_number}"
            );

            $batch->update([
                'status' => $nextBatch ? OutreachBatch::STATUS_TIMED_OUT : OutreachBatch::STATUS_EXHAUSTED,
                'escalated_at' => $now,
            ]);

            return $nextBatch;
        });
    }

    /**
     * Rank uncontacted compatible donors and dispatch the next OutreachBatch.
     */
    public function createNextBatchForRequest(
        BloodRequest $bloodRequest,
        int $initiatorId,
        int $batchSize = 5,
        int $timeoutMinutes = 15,
        ?string $notes = null,
    ): ?OutreachBatch {
        $alreadyContactedDonorIds = OutreachResponse::where('blood_request_id', $bloodRequest->id)
            ->pluck('donor_id')
            ->all();

        $compatibleGroups = $this->compatibleDonorGroupsFor($bloodRequest->blood_group);

        $candidates = User::with('donorProfile')
            ->where('role', User::ROLE_DONOR)
            ->where('status', 'active')
            ->whereIn('blood_group', $compatibleGroups)
            ->whereNotIn('id', $alreadyContactedDonorIds)
            ->get()
            ->filter(function (User $donor) {
                $profile = $donor->donorProfile;
                if (! $profile) {
                    return true;
                }

                // Never contact permanently or temporarily deferred donors
                return $profile->eligibility_status !== DonorProfile::STATUS_PERMANENTLY_DEFERRED
                    && $profile->eligibility_status !== DonorProfile::STATUS_TEMPORARILY_DEFERRED;
            })
            ->sortBy(function (User $donor) use ($bloodRequest) {
                $isExact = $donor->blood_group === $bloodRequest->blood_group ? 0 : 1;
                $isVerifiedEligible = ($donor->donorProfile?->is_eligible) ? 0 : 1;

                // Secondary rank by Haversine distance if both have coordinates
                $distanceRank = 999999;
                if (
                    $bloodRequest->latitude !== null
                    && $bloodRequest->longitude !== null
                    && $donor->donorProfile?->latitude !== null
                    && $donor->donorProfile?->longitude !== null
                ) {
                    $distanceRank = (int) round($this->haversineDistanceKm(
                        (float) $bloodRequest->latitude,
                        (float) $bloodRequest->longitude,
                        (float) $donor->donorProfile->latitude,
                        (float) $donor->donorProfile->longitude,
                    ) * 100);
                }

                return sprintf('%d-%d-%07d-%06d', $isVerifiedEligible, $isExact, $distanceRank, $donor->id);
            })
            ->take($batchSize)
            ->values();

        if ($candidates->isEmpty()) {
            return null;
        }

        $nextBatchNumber = ((int) OutreachBatch::where('blood_request_id', $bloodRequest->id)->max('batch_number')) + 1;
        $now = Carbon::now();

        $batch = OutreachBatch::create([
            'blood_request_id' => $bloodRequest->id,
            'initiated_by' => $initiatorId,
            'batch_number' => $nextBatchNumber,
            'batch_size' => $batchSize,
            'timeout_minutes' => $timeoutMinutes,
            'status' => OutreachBatch::STATUS_DISPATCHED,
            'priority_strategy' => 'eligible_exact_compatible_proximity',
            'dispatched_at' => $now,
            'expires_at' => $now->copy()->addMinutes($timeoutMinutes),
            'notes' => $notes,
        ]);

        foreach ($candidates as $index => $donor) {
            $token = Str::random(48);
            $matchType = $donor->blood_group === $bloodRequest->blood_group
                ? OutreachResponse::MATCH_EXACT
                : OutreachResponse::MATCH_COMPATIBLE;

            OutreachResponse::create([
                'outreach_batch_id' => $batch->id,
                'blood_request_id' => $bloodRequest->id,
                'donor_id' => $donor->id,
                'action_token' => $token,
                'priority_rank' => $index + 1,
                'match_type' => $matchType,
                'status' => OutreachResponse::STATUS_PENDING,
                'sent_at' => $now,
            ]);

            $acceptUrl = route('outreach.respond', ['token' => $token, 'decision' => 'accept']);
            $declineUrl = route('outreach.respond', ['token' => $token, 'decision' => 'decline']);

            $severity = $bloodRequest->is_emergency || $bloodRequest->urgency === 'critical'
                ? UserNotification::SEVERITY_CRITICAL
                : UserNotification::SEVERITY_WARNING;

            $this->dispatcher->dispatch(
                recipient: $donor,
                title: "Urgent {$bloodRequest->blood_group} Donation Outreach (Batch #{$nextBatchNumber})",
                message: "{$bloodRequest->hospital_name} needs {$bloodRequest->blood_group} ({$bloodRequest->component_type}) for {$bloodRequest->patient_name}. Respond within {$timeoutMinutes} minutes before escalation.",
                category: UserNotification::CATEGORY_OUTREACH,
                severity: $severity,
                actionUrl: $acceptUrl,
                actionLabel: 'Accept & Pledge Now',
                metadata: [
                    'batch_id' => $batch->id,
                    'blood_request_id' => $bloodRequest->id,
                    'accept_url' => $acceptUrl,
                    'decline_url' => $declineUrl,
                ],
                declineUrl: $declineUrl,
            );
        }

        return $batch->load('responses.donor');
    }

    /**
     * Compatible donor blood groups that can safely donate RBC/Whole Blood to recipient group.
     *
     * @return list<string>
     */
    private function compatibleDonorGroupsFor(string $recipientGroup): array
    {
        return match ($recipientGroup) {
            'O-' => ['O-'],
            'O+' => ['O+', 'O-'],
            'A-' => ['A-', 'O-'],
            'A+' => ['A+', 'A-', 'O+', 'O-'],
            'B-' => ['B-', 'O-'],
            'B+' => ['B+', 'B-', 'O+', 'O-'],
            'AB-' => ['AB-', 'A-', 'B-', 'O-'],
            'AB+' => ['AB+', 'AB-', 'A+', 'A-', 'B+', 'B-', 'O+', 'O-'],
            default => [$recipientGroup],
        };
    }

    private function haversineDistanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return $earthRadius * 2 * asin(min(1.0, sqrt($a)));
    }

    private function authorizeStaff(?User $user): void
    {
        if (! $user || ! in_array($user->role, [User::ROLE_HOSPITAL, User::ROLE_ADMIN], true)) {
            abort(403, 'Access denied. Only Hospital Staff and Administrators can manage batch outreach.');
        }
    }

    private function responseFeedback(Request $request, string $flashType, string $message): RedirectResponse
    {
        if ($request->user()) {
            $route = in_array($request->user()->role, [User::ROLE_HOSPITAL, User::ROLE_ADMIN], true)
                ? 'outreach.status'
                : 'notifications.index';

            return redirect()->route($route)->with($flashType, $message);
        }

        return redirect()->route('login')->with($flashType, $message);
    }
}
