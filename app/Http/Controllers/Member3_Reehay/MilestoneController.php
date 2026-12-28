<?php

namespace App\Http\Controllers\Member3_Reehay;

use App\Http\Controllers\Controller;
use App\Http\Requests\Member3_Reehay\StoreDonationRequest;
use App\Models\Member3_Reehay\DonorCard;
use App\Models\Member3_Reehay\DonorDonation;
use App\Models\Member3_Reehay\DonorMilestone;
use App\Models\User;
use App\Services\Member3_Reehay\MilestoneService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Feature R2: Milestone & Card Generation
 * Member 3 — Reehay Sabah Samama (23201674)
 */
class MilestoneController extends Controller
{
    public function __construct(protected MilestoneService $milestoneService)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $evaluation = $this->milestoneService->evaluateMilestones($user);
        $activeCard = DonorCard::where('user_id', $user->id)
            ->active()
            ->latest('issued_at')
            ->first();

        $donations = DonorDonation::where('user_id', $user->id)
            ->with('verifier:id,name')
            ->orderByDesc('donation_date')
            ->orderByDesc('id')
            ->get();

        $pendingQueue = collect();
        $donors = collect();
        if (in_array($user->role, [User::ROLE_HOSPITAL, User::ROLE_ADMIN], true)) {
            $pendingQueue = DonorDonation::pending()
                ->with('donor:id,name,email,blood_group')
                ->orderBy('created_at')
                ->get();
            $donors = User::where('role', User::ROLE_DONOR)
                ->orderBy('name')
                ->get(['id', 'name', 'blood_group', 'email']);
        }

        $leaderboard = $this->milestoneService->getLeaderboard(10);

        return view('member3_reehay.milestones.index', [
            'user' => $user,
            'evaluation' => $evaluation,
            'activeCard' => $activeCard,
            'donations' => $donations,
            'tiers' => DonorMilestone::TIERS,
            'components' => DonorDonation::COMPONENTS,
            'bloodGroups' => User::BLOOD_GROUPS,
            'pendingQueue' => $pendingQueue,
            'donors' => $donors,
            'leaderboard' => $leaderboard,
        ]);
    }

    public function storeDonation(StoreDonationRequest $request): RedirectResponse
    {
        $actor = $request->user();
        $data = $request->validated();
        $isStaff = in_array($actor->role, [User::ROLE_HOSPITAL, User::ROLE_ADMIN], true);

        if ($isStaff && ! empty($data['donor_id'])) {
            $donor = User::findOrFail((int) $data['donor_id']);
        } else {
            $donor = $actor;
        }

        $donation = $this->milestoneService->recordDonation($donor, $data, $actor);

        $message = $donation->isVerified()
            ? 'Donation recorded and verified. Milestone progress updated!'
            : 'Donation submitted for verification. Once confirmed by a hospital, your milestone progress will update.';

        return redirect()->route('milestones.index')->with('success', $message);
    }

    public function verifyDonation(Request $request, int $id): RedirectResponse
    {
        $actor = $request->user();
        if (! in_array($actor->role, [User::ROLE_HOSPITAL, User::ROLE_ADMIN], true)) {
            abort(403, 'Only hospital staff or administrators can verify donations.');
        }

        $donation = DonorDonation::findOrFail($id);
        $result = $this->milestoneService->verifyDonation($donation, $actor);
        $newCount = count($result['evaluation']['newly_unlocked']);

        $message = $newCount > 0
            ? "Donation verified! {$newCount} new milestone badge(s) unlocked for the donor."
            : 'Donation verified successfully.';

        return redirect()->route('milestones.index')->with('success', $message);
    }

    public function generateCard(Request $request): RedirectResponse
    {
        $card = $this->milestoneService->generateCard($request->user());

        return redirect()
            ->route('milestones.card', $card->id)
            ->with('success', "Digital donor card {$card->card_number} generated successfully.");
    }

    public function showCard(Request $request, int $id): View
    {
        $card = DonorCard::with('user')->findOrFail($id);
        $user = $request->user();

        if ($card->user_id !== $user->id && ! in_array($user->role, [User::ROLE_HOSPITAL, User::ROLE_ADMIN], true)) {
            abort(403, 'You are not authorized to view this donor card.');
        }

        $milestones = DonorMilestone::where('user_id', $card->user_id)
            ->orderBy('donations_required')
            ->get();

        return view('member3_reehay.milestones.card', [
            'card' => $card,
            'milestones' => $milestones,
            'verifyUrl' => route('milestones.verify-card', $card->verification_token),
        ]);
    }

    public function downloadCardSvg(Request $request, int $id): Response
    {
        $card = DonorCard::with('user')->findOrFail($id);
        $user = $request->user();

        if ($card->user_id !== $user->id && ! in_array($user->role, [User::ROLE_HOSPITAL, User::ROLE_ADMIN], true)) {
            abort(403, 'You are not authorized to download this donor card.');
        }

        $svg = $this->milestoneService->renderCardSvg($card);
        $filename = preg_replace('/[^A-Za-z0-9\-_]/', '_', $card->card_number) . '.svg';

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    public function verifyPublicCard(string $token): View
    {
        $card = $this->milestoneService->verifyByToken($token);

        return view('member3_reehay.milestones.verify', [
            'card' => $card,
            'token' => $token,
        ]);
    }
}
