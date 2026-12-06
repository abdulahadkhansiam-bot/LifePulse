<?php

namespace App\Http\Controllers\Member4_Reehay;

use App\Http\Controllers\Controller;
use App\Http\Requests\Member4_Reehay\ClinicalScreeningRequest;
use App\Models\Member4_Reehay\ClinicalScreeningRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Clinical Donor Screening Controller (Feature R10).
 *
 * Hospital staff record donor vitals (HR, BP, temp, hemoglobin) and
 * enforce temporary or permanent deferral dates with automated
 * eligibility resets.
 */
class ScreeningController extends Controller
{
    /**
     * Display the clinical screening dashboard for hospital staff.
     * Shows recent screenings and donors due for eligibility reset.
     */
    public function index(Request $request): View
    {
        $this->authorizeScreeningStaff($request->user());

        $screenings = ClinicalScreeningRecord::with(['donor', 'screener'])
            ->latest()
            ->paginate(15);

        $pendingResets = ClinicalScreeningRecord::pendingReset()
            ->with('donor')
            ->latest()
            ->limit(10)
            ->get();

        $stats = [
            'total_screenings' => ClinicalScreeningRecord::count(),
            'temporary_deferred' => ClinicalScreeningRecord::where('deferral_type', ClinicalScreeningRecord::DEFERRAL_TEMPORARY)->count(),
            'permanent_deferred' => ClinicalScreeningRecord::where('deferral_type', ClinicalScreeningRecord::DEFERRAL_PERMANENT)->count(),
            'pending_resets' => $pendingResets->count(),
        ];

        return view('member4_reehay.screening.index', [
            'user' => $request->user(),
            'screenings' => $screenings,
            'pendingResets' => $pendingResets,
            'stats' => $stats,
        ]);
    }

    /**
     * Show the screening form for a specific donor.
     */
    public function create(Request $request, int $donorId): View
    {
        $this->authorizeScreeningStaff($request->user());

        $donor = User::where('id', $donorId)
            ->where('role', User::ROLE_DONOR)
            ->firstOrFail();

        $previous = ClinicalScreeningRecord::forDonor($donorId)
            ->latest()
            ->first();

        return view('member4_reehay.screening.create', [
            'user' => $request->user(),
            'donor' => $donor,
            'previous' => $previous,
        ]);
    }

    /**
     * Record a new clinical screening for a donor.
     */
    public function store(ClinicalScreeningRequest $request, int $donorId): RedirectResponse
    {
        $this->authorizeScreeningStaff($request->user());

        $donor = User::where('id', $donorId)
            ->where('role', User::ROLE_DONOR)
            ->firstOrFail();

        $validated = $request->validated();

        // Determine deferral outcome based on vitals and declarations
        $deferral = $this->evaluateDeferral($validated, $donor);

        ClinicalScreeningRecord::create(array_merge($validated, [
            'user_id' => $donorId,
            'screened_by' => $request->user()->id,
            'screening_date' => Carbon::now(),
            'deferral_type' => $deferral['type'],
            'deferral_reason' => $deferral['reason'],
            'deferral_until' => $deferral['until'] ?? null,
            'eligibility_reset_date' => $deferral['reset_date'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]));

        return redirect()->route('screening.index')
            ->with('success', "Clinical screening recorded for {$donor->name}. Deferral: {$deferral['label']}.");
    }

    /**
     * List donors whose temporary deferral has expired and are due for
     * automated eligibility reset.
     */
    public function resets(Request $request): View
    {
        $this->authorizeScreeningStaff($request->user());

        $dueResets = ClinicalScreeningRecord::pendingReset()
            ->where('deferral_type', ClinicalScreeningRecord::DEFERRAL_TEMPORARY)
            ->with('donor')
            ->latest()
            ->get();

        return view('member4_reehay.screening.resets', [
            'user' => $request->user(),
            'dueResets' => $dueResets,
        ]);
    }

    /**
     * Perform the automated eligibility reset for a donor whose
     * temporary deferral window has elapsed.
     */
    public function reset(Request $request, int $screeningId): RedirectResponse
    {
        $this->authorizeScreeningStaff($request->user());

        $screening = ClinicalScreeningRecord::findOrFail($screeningId);

        if ($screening->deferral_type !== ClinicalScreeningRecord::DEFERRAL_TEMPORARY) {
            return redirect()->route('screening.resets')
                ->with('error', 'Only temporary deferrals can be reset.');
        }

        if (! $screening->isResetDue()) {
            return redirect()->route('screening.resets')
                ->with('info', 'This deferral has not yet reached its reset date.');
        }

        // Automated eligibility reset: clear the deferral
        $screening->deferral_type = ClinicalScreeningRecord::DEFERRAL_NONE;
        $screening->deferral_reason = 'Eligibility automatically reset after deferral window elapsed.';
        $screening->deferral_until = null;
        $screening->eligibility_reset_date = Carbon::now();
        $screening->save();

        return redirect()->route('screening.resets')
            ->with('success', "Eligibility reset for {$screening->donor->name}. Donor is eligible to donate again.");
    }

    /**
     * Evaluate vitals and declarations to determine deferral outcome.
     */
    private function evaluateDeferral(array $data, User $donor): array
    {
        $reasons = [];
        $type = ClinicalScreeningRecord::DEFERRAL_NONE;
        $until = null;
        $resetDate = null;

        // Permanent deferral conditions
        if (! empty($data['has_chronic_illness']) && $data['has_chronic_illness']) {
            $reasons[] = 'Chronic illness reported — permanent deferral.';
            $type = ClinicalScreeningRecord::DEFERRAL_PERMANENT;
        }

        // Temporary deferral conditions
        if ($type === ClinicalScreeningRecord::DEFERRAL_NONE) {
            // Underage (<18)
            if ($data['date_of_birth'] && Carbon::parse($data['date_of_birth'])->age < 18) {
                $reasons[] = 'Underage donor — temporarily deferred until 18th birthday.';
                $type = ClinicalScreeningRecord::DEFERRAL_TEMPORARY;
                $until = Carbon::parse($data['date_of_birth'])->addYears(18)->startOfDay();
                $resetDate = $until;
            }

            // Underweight (<50kg)
            if ($data['weight_kg'] < 50) {
                $reasons[] = 'Body weight below 50kg requirement — temporarily deferred.';
                $type = ClinicalScreeningRecord::DEFERRAL_TEMPORARY;
                $until = Carbon::now()->addDays(30);
                $resetDate = $until;
            }

            // Vitals out of safe range
            if (isset($data['heart_rate']) && ($data['heart_rate'] < 50 || $data['heart_rate'] > 100)) {
                $reasons[] = 'Heart rate outside safe range (50-100 bpm) — temporarily deferred.';
                $type = ClinicalScreeningRecord::DEFERRAL_TEMPORARY;
                $until = Carbon::now()->addDays(14);
                $resetDate = $until;
            }

            if (isset($data['blood_pressure_systolic']) && ($data['blood_pressure_systolic'] < 90 || $data['blood_pressure_systolic'] > 180)) {
                $reasons[] = 'Blood pressure outside safe range — temporarily deferred.';
                $type = ClinicalScreeningRecord::DEFERRAL_TEMPORARY;
                $until = Carbon::now()->addDays(14);
                $resetDate = $until;
            }

            if (isset($data['temperature_c']) && $data['temperature_c'] > 37.5) {
                $reasons[] = 'Elevated temperature (fever/infection) — temporarily deferred.';
                $type = ClinicalScreeningRecord::DEFERRAL_TEMPORARY;
                $until = Carbon::now()->addDays(7);
                $resetDate = $until;
            }

            if (isset($data['hemoglobin_g_dl']) && $data['hemoglobin_g_dl'] < 12.5) {
                $reasons[] = 'Low hemoglobin (<12.5 g/dL) — temporarily deferred.';
                $type = ClinicalScreeningRecord::DEFERRAL_TEMPORARY;
                $until = Carbon::now()->addDays(14);
                $resetDate = $until;
            }

            // Recent illness / infection / pregnancy
            if (! empty($data['has_fever_infection']) && $data['has_fever_infection']) {
                $reasons[] = 'Active fever/infection — temporarily deferred.';
                $type = ClinicalScreeningRecord::DEFERRAL_TEMPORARY;
                $until = Carbon::now()->addDays(14);
                $resetDate = $until;
            }

            if (! empty($data['is_pregnant_or_breastfeeding']) && $data['is_pregnant_or_breastfeeding']) {
                $reasons[] = 'Pregnant or breastfeeding — temporarily deferred.';
                $type = ClinicalScreeningRecord::DEFERRAL_TEMPORARY;
                $until = Carbon::now()->addDays(90);
                $resetDate = $until;
            }
        }

        return [
            'type' => $type,
            'reason' => empty($reasons) ? 'No deferral — donor cleared for donation.' : implode(' ', $reasons),
            'until' => $until,
            'reset_date' => $resetDate,
            'label' => $type === ClinicalScreeningRecord::DEFERRAL_NONE ? 'None (Cleared)' : ucfirst($type),
        ];
    }

    /**
     * Ensure only hospital staff or admins can access screening features.
     */
    private function authorizeScreeningStaff(?User $user): void
    {
        if (! $user || ! in_array($user->role, [User::ROLE_HOSPITAL, User::ROLE_ADMIN], true)) {
            abort(403, 'Only hospital staff and administrators can access clinical screening.');
        }
    }
}
