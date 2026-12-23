<?php

namespace App\Http\Controllers\Member1_Siam;

use App\Http\Controllers\Controller;

use App\Models\Member1_Siam\BloodRequest;
use App\Models\Member1_Siam\DonorResponse;
use App\Services\Member1_Siam\AuditService;
use App\Services\Member1_Siam\BloodCompatibilityService;
use App\Services\Member1_Siam\DonorMatchingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Feature 4 - Compatibility-based donor matching UI.
 *
 * Middleware (auth, role-based access) is attached in routes/web.php
 * rather than inside this controller.
 */
class DonorMatchingController extends Controller
{
    public function __construct(
        protected DonorMatchingService $matching,
        protected BloodCompatibilityService $compatibility,
    ) {}

    /**
     * List the open / partial blood requests that the current user
     * may run matching for. Hospital staff see only their own;
     * admins see everything.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $query = BloodRequest::with(['requester', 'center'])
            ->whereIn('status', ['open', 'partial'])
            ->latest();

        if ($user->role === AppModelsSER::ROLE_HOSPITAL) {
            $query->where('requester_id', $user->getKey());
        }

        $bloodRequests = $query->paginate(15)->withQueryString();

        return view('member1_siam.donor-matching.index', [
            'bloodRequests' => $bloodRequests,
        ]);
    }

    /**
     * Run the matching engine for a single blood request and display
     * the ranked donor list.
     */
    public function match(Request $request, BloodRequest $bloodRequest): View
    {
        $radiusKm = (float) $request->query('radius', 50);
        $radiusKm = max(1.0, min(500.0, $radiusKm));

        $ranked = $this->matching->rankEligibleDonors($bloodRequest, $radiusKm);

        $compatibleGroups = $this->compatibility
            ->compatibleDonorGroups((string) $bloodRequest->blood_group);

        return view('member1_siam.donor-matching.match-results', [
            'bloodRequest'      => $bloodRequest,
            'ranked'            => $ranked,
            'radius'            => $radiusKm,
            'compatibleGroups'  => $compatibleGroups,
        ]);
    }

    /**
     * POST - create pending DonorResponse rows for the selected donors.
     */
    public function notify(Request $request, BloodRequest $bloodRequest): RedirectResponse
    {
        $validated = $request->validate([
            'donor_ids'  => ['required', 'array', 'min:1'],
            'donor_ids.*' => ['integer'],
            'batch_size' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $batchSize = (int) ($validated['batch_size'] ?? 10);

        // Build the ranked list again so donor_ids are validated against
        // the current ranking (and to capture rank / distance_km).
        $ranked = $this->matching->rankEligibleDonors($bloodRequest, 500);

        $selected = array_map('intval', $validated['donor_ids']);
        $filtered = $ranked->filter(
            fn (\stdClass $entry) => in_array(
                $entry->donor_profile->user_id,
                $selected,
                true,
            )
        )->values();

        $count = $this->matching->notifyMatchedDonors(
            $bloodRequest,
            $filtered,
            $batchSize,
        );

        app(AuditService::class)->log(
            action: 'donor_response.notify',
            model: $bloodRequest,
            before: null,
            after: ['notified' => $count, 'donor_ids' => $selected],
        );

        if ($count === 0) {
            return redirect()
                ->route('member1_siam.donor-matching.match', $bloodRequest)
                ->with('error', 'No new donors were notified - they may have been contacted already.');
        }

        return redirect()
            ->route('member1_siam.donor-matching.responses', $bloodRequest)
            ->with('success', sprintf('%d donor(s) notified.', $count));
    }

    /**
     * List the donor responses attached to a blood request.
     */
    public function responses(Request $request, BloodRequest $bloodRequest): View
    {
        $responses = $bloodRequest->donorResponses()
            ->with(['donor', 'donor.donorProfile'])
            ->oldest('rank')
            ->paginate(25);

        return view('member1_siam.donor-matching.responses', [
            'bloodRequest' => $bloodRequest,
            'responses'    => $responses,
        ]);
    }

    /**
     * POST - a donor accepts or declines a pending response.
     */
    public function respond(Request $request, DonorResponse $donorResponse): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:accepted,declined'],
        ]);

        $status = $validated['status'];
        $before = $donorResponse->only(['status', 'responded_at']);

        $donorResponse->status       = $status;
        $donorResponse->responded_at = now();
        $donorResponse->save();

        $after = $donorResponse->only(['status', 'responded_at']);

        app(AuditService::class)->log(
            action: 'donor_response.' . $status,
            model: $donorResponse,
            before: $before,
            after: $after,
        );

        $bloodRequest = $donorResponse->bloodRequest;

        $redirect = redirect()
            ->route('member1_siam.donor-matching.my-responses')
            ->with('success', 'Your response has been recorded.');

        if ($status === 'declined'
            && $bloodRequest
            && $bloodRequest->units_fulfilled < $bloodRequest->units_required) {
            $redirect->with(
                'error',
                'This request still needs units - consider escalating to the wider donor pool.',
            );
        }

        return $redirect;
    }

    /**
     * The logged-in donor's own pending responses.
     */
    public function myResponses(Request $request): View
    {
        $user = $request->user();

        $responses = DonorResponse::with(['bloodRequest', 'bloodRequest.requester'])
            ->where('donor_id', $user->getKey())
            ->where('status', 'pending')
            ->latest()
            ->paginate(15);

        return view('member1_siam.donor-matching.my-responses', [
            'responses' => $responses,
        ]);
    }
}
