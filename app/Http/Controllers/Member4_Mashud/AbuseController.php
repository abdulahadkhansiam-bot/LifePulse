<?php

namespace App\Http\Controllers\Member4_Mashud;

use App\Http\Controllers\Controller;
use App\Models\Member4_Mashud\AbuseFlag;
use App\Models\Member4_Mashud\BloodRequest as MashudBloodRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Spam and Fraud Prevention Controller (Feature R14).
 *
 * Heuristic rules engine flags suspicious duplicate patient requests
 * within 7 days and suspicious posting frequencies for administrator
 * moderation.
 */
class AbuseController extends Controller
{
    /**
     * Display the abuse/moderation dashboard for administrators.
     * Shows open flags sorted by severity.
     */
    public function index(Request $request): View
    {
        $this->authorizeAdmin($request->user());

        $flags = AbuseFlag::with(['user', 'bloodRequest', 'reviewer'])
            ->orderByRaw("CASE severity
                WHEN 'critical' THEN 1
                WHEN 'warning' THEN 2
                WHEN 'low' THEN 3
                ELSE 4 END")
            ->latest()
            ->paginate(20);

        $stats = [
            'open_flags' => AbuseFlag::open()->count(),
            'critical_open' => AbuseFlag::open()->critical()->count(),
            'dismissed' => AbuseFlag::where('status', AbuseFlag::STATUS_DISMISSED)->count(),
            'actioned' => AbuseFlag::where('status', AbuseFlag::STATUS_ACTIONED)->count(),
        ];

        return view('member4_mashud.abuse.index', [
            'user' => $request->user(),
            'flags' => $flags,
            'stats' => $stats,
        ]);
    }

    /**
     * Run the heuristic rules engine across all users to detect
     * suspicious duplicate requests and high posting frequencies.
     * Creates new AbuseFlag records for any violations found.
     */
    public function scan(Request $request): RedirectResponse
    {
        $this->authorizeAdmin($request->user());

        $created = 0;
        $users = User::where('role', User::ROLE_REQUESTER)->get();

        foreach ($users as $user) {
            $created += $this->detectDuplicateRequests($user);
            $created += $this->detectHighPostingFrequency($user);
        }

        return redirect()->route('abuse.index')
            ->with('success', "Heuristic scan complete. {$created} new abuse flag(s) raised.");
    }

    /**
     * Review (dismiss or action) a specific abuse flag.
     */
    public function review(Request $request, int $flagId): RedirectResponse
    {
        $this->authorizeAdmin($request->user());

        $validated = $request->validate([
            'status' => 'required|string|in:dismissed,actioned',
            'admin_notes' => 'nullable|string|max:1000',
        ]);

        $flag = AbuseFlag::findOrFail($flagId);

        if ($flag->status !== AbuseFlag::STATUS_OPEN) {
            return redirect('/abuse')->with('info', 'This flag has already been reviewed.');
        }

        $flag->review($request->user(), $validated['status'], $validated['admin_notes']);

        return redirect('/abuse')->with('success', "Flag #{$flag->id} marked as {$validated['status']}.");
    }

    /**
     * Detect duplicate patient requests within 7 days (heuristic rule).
     */
    private function detectDuplicateRequests(User $user): int
    {
        $windowStart = Carbon::now()->subDays(AbuseFlag::DUPLICATE_WINDOW_DAYS);

        $requests = MashudBloodRequest::where('user_id', $user->id)
            ->where('created_at', '>=', $windowStart)
            ->orderBy('created_at')
            ->get();

        // Group by blood group + component + hospital to find near-duplicates
        $groups = $requests->groupBy(fn ($r) => $r->blood_group . '|' . $r->component_type . '|' . $r->hospital_name);

        $created = 0;
        foreach ($groups as $key => $group) {
            if ($group->count() < 2) {
                continue;
            }

            // Only flag if an open flag doesn't already exist for this user+type
            $existing = AbuseFlag::forUser($user->id)
                ->where('flag_type', AbuseFlag::TYPE_DUPLICATE_REQUEST)
                ->where('status', AbuseFlag::STATUS_OPEN)
                ->first();

            if ($existing) {
                continue;
            }

            AbuseFlag::create([
                'user_id' => $user->id,
                'flag_type' => AbuseFlag::TYPE_DUPLICATE_REQUEST,
                'severity' => AbuseFlag::SEVERITY_WARNING,
                'reason' => "{$group->count()} similar patient requests (blood group, component, hospital) posted within " . AbuseFlag::DUPLICATE_WINDOW_DAYS . " days.",
                'evidence' => [
                    'window_days' => AbuseFlag::DUPLICATE_WINDOW_DAYS,
                    'request_ids' => $group->pluck('id')->all(),
                    'blood_group' => $group->first()->blood_group,
                    'component_type' => $group->first()->component_type,
                    'hospital_name' => $group->first()->hospital_name,
                    'count' => $group->count(),
                ],
                'status' => AbuseFlag::STATUS_OPEN,
            ]);

            $created++;
        }

        return $created;
    }

    /**
     * Detect suspicious posting frequency (more than N requests per day).
     */
    private function detectHighPostingFrequency(User $user): int
    {
        $today = Carbon::today();

        $todayCount = MashudBloodRequest::where('user_id', $user->id)
            ->whereDate('created_at', $today)
            ->count();

        if ($todayCount <= AbuseFlag::HIGH_FREQUENCY_MAX_PER_DAY) {
            return 0;
        }

        $existing = AbuseFlag::forUser($user->id)
            ->where('flag_type', AbuseFlag::TYPE_HIGH_POSTING_FREQUENCY)
            ->where('status', AbuseFlag::STATUS_OPEN)
            ->whereDate('created_at', $today)
            ->first();

        if ($existing) {
            return 0;
        }

        AbuseFlag::create([
            'user_id' => $user->id,
            'flag_type' => AbuseFlag::TYPE_HIGH_POSTING_FREQUENCY,
            'severity' => $todayCount >= 10 ? AbuseFlag::SEVERITY_CRITICAL : AbuseFlag::SEVERITY_WARNING,
            'reason' => "{$todayCount} patient requests posted today, exceeding the normal threshold of " . AbuseFlag::HIGH_FREQUENCY_MAX_PER_DAY . " per day.",
            'evidence' => [
                'date' => $today->toDateString(),
                'count' => $todayCount,
                'threshold' => AbuseFlag::HIGH_FREQUENCY_MAX_PER_DAY,
            ],
            'status' => AbuseFlag::STATUS_OPEN,
        ]);

        return 1;
    }

    /**
     * Ensure only administrators can moderate abuse flags.
     */
    private function authorizeAdmin(?User $user): void
    {
        if (! $user || $user->role !== User::ROLE_ADMIN) {
            abort(403, 'Only system administrators can access fraud moderation.');
        }
    }
}
