<?php

namespace App\Http\Controllers\Member3_Reehay;

use App\Http\Controllers\Controller;
use App\Http\Requests\Member3_Reehay\RecordReliabilityEventRequest;
use App\Models\Member3_Reehay\DonorReliabilityEvent;
use App\Models\Member3_Reehay\DonorReliabilitySnapshot;
use App\Models\User;
use App\Services\Member3_Reehay\ReliabilityScoreService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Feature R13: Donor Reliability Score
 * Member 3 — Reehay Sabah Samama (23201674)
 */
class ReliabilityController extends Controller
{
    public function __construct(protected ReliabilityScoreService $reliabilityService)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $snapshot = $this->reliabilityService->getOrCreateSnapshot($user);
        $events = DonorReliabilityEvent::where('user_id', $user->id)
            ->with('recorder:id,name')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        $isStaff = in_array($user->role, [User::ROLE_HOSPITAL, User::ROLE_ADMIN], true);
        $selectedGroup = $request->query('blood_group');
        if ($selectedGroup && ! in_array($selectedGroup, User::BLOOD_GROUPS, true)) {
            $selectedGroup = null;
        }

        $rankings = $isStaff
            ? $this->reliabilityService->getRankings(30, $selectedGroup)
            : collect();

        $donors = $isStaff
            ? User::where('role', User::ROLE_DONOR)->orderBy('name')->get(['id', 'name', 'blood_group', 'email'])
            : collect();

        return view('member3_reehay.reliability.index', [
            'user' => $user,
            'snapshot' => $snapshot,
            'tierInfo' => DonorReliabilitySnapshot::tierMeta($snapshot->score),
            'events' => $events,
            'eventWeights' => DonorReliabilityEvent::EVENT_WEIGHTS,
            'eventLabels' => DonorReliabilityEvent::EVENT_LABELS,
            'isStaff' => $isStaff,
            'rankings' => $rankings,
            'donors' => $donors,
            'bloodGroups' => User::BLOOD_GROUPS,
            'selectedGroup' => $selectedGroup,
        ]);
    }

    public function show(Request $request, int $donorId): View
    {
        $actor = $request->user();
        $isStaff = in_array($actor->role, [User::ROLE_HOSPITAL, User::ROLE_ADMIN], true);

        if ($actor->id !== $donorId && ! $isStaff) {
            abort(403, 'You are not authorized to view another donor\'s reliability history.');
        }

        $donor = User::findOrFail($donorId);
        $snapshot = $this->reliabilityService->getOrCreateSnapshot($donor);
        $events = DonorReliabilityEvent::where('user_id', $donor->id)
            ->with('recorder:id,name')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return view('member3_reehay.reliability.show', [
            'donor' => $donor,
            'snapshot' => $snapshot,
            'tierInfo' => DonorReliabilitySnapshot::tierMeta($snapshot->score),
            'events' => $events,
            'eventWeights' => DonorReliabilityEvent::EVENT_WEIGHTS,
            'eventLabels' => DonorReliabilityEvent::EVENT_LABELS,
            'isStaff' => $isStaff,
        ]);
    }

    public function recordEvent(RecordReliabilityEventRequest $request, int $donorId): RedirectResponse
    {
        $donor = User::findOrFail($donorId);
        $data = $request->validated();

        $deltaOverride = null;
        if ($data['event_type'] === DonorReliabilityEvent::EVENT_MANUAL_ADJUSTMENT) {
            $deltaOverride = (int) ($data['score_delta'] ?? 0);
        } elseif (isset($data['score_delta']) && $data['score_delta'] !== '') {
            $deltaOverride = (int) $data['score_delta'];
        }

        $event = $this->reliabilityService->recordEvent(
            $donor,
            $data['event_type'],
            $data['reason'] ?? null,
            $deltaOverride,
            'manual',
            null,
            $request->user()->id
        );

        return redirect()
            ->route('reliability.show', $donor->id)
            ->with('success', "Reliability event recorded ({$event->score_delta}). Score updated: {$event->score_before} → {$event->score_after}.");
    }

    public function recalculate(Request $request, int $donorId): RedirectResponse
    {
        $actor = $request->user();
        $isStaff = in_array($actor->role, [User::ROLE_HOSPITAL, User::ROLE_ADMIN], true);

        if ($actor->id !== $donorId && ! $isStaff) {
            abort(403, 'You are not authorized to recalculate this donor\'s reliability score.');
        }

        $donor = User::findOrFail($donorId);
        $snapshot = $this->reliabilityService->recalculateFromHistory($donor);

        $redirectRoute = $actor->id === $donor->id ? 'reliability.index' : 'reliability.show';
        $params = $actor->id === $donor->id ? [] : [$donor->id];

        return redirect()
            ->route($redirectRoute, $params)
            ->with('success', "Reliability score recalculated from history: {$snapshot->score}/100 ({$snapshot->tier_info['label']}).");
    }
}
