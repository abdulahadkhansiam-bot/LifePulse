<?php

namespace App\Http\Controllers\Member4_Reehay;

use App\Http\Controllers\Controller;
use App\Models\Member1_Rifaat\BloodInventory;
use App\Models\Member4_Reehay\BloodRequest as ReehayBloodRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Performance Analytics Controller (Feature R16).
 *
 * Visual metrics on demand vs. supply by blood group, average emergency
 * fulfillment time, and unit wastage percentage. Accessible to system
 * administrators and hospital staff.
 */
class AnalyticsController extends Controller
{
    /**
     * Display the analytics dashboard with operational KPIs and charts.
     */
    public function index(Request $request): View
    {
        $this->authorizeAnalyticsViewer($request->user());

        $periodDays = (int) $request->input('period', 30);
        $startDate = Carbon::now()->subDays($periodDays);

        // Demand vs supply by blood group
        $demandByGroup = $this->demandByBloodGroup($startDate);
        $supplyByGroup = $this->supplyByBloodGroup();

        // Average emergency fulfillment time (hours)
        $avgEmergencyFulfillment = $this->averageEmergencyFulfillmentHours($startDate);

        // Unit wastage percentage
        $wastagePercent = $this->unitWastagePercentage($startDate);

        // Emergency trends over time (last 14 days)
        $emergencyTrend = $this->emergencyTrendDays();

        // Regional demand curve (top cities by request volume)
        $regionalDemand = $this->regionalDemand($startDate);

        $stats = [
            'total_requests' => ReehayBloodRequest::whereDate('created_at', '>=', $startDate)->count(),
            'fulfilled_requests' => ReehayBloodRequest::where('status', ReehayBloodRequest::STATUS_FULFILLED)
                ->whereDate('created_at', '>=', $startDate)
                ->count(),
            'avg_emergency_fulfillment_hours' => round($avgEmergencyFulfillment, 1),
            'unit_wastage_percent' => round($wastagePercent, 1),
            'active_emergencies' => ReehayBloodRequest::emergency()->open()->count(),
        ];

        return view('member4_reehay.analytics.index', [
            'user' => $request->user(),
            'periodDays' => $periodDays,
            'stats' => $stats,
            'demandByGroup' => $demandByGroup,
            'supplyByGroup' => $supplyByGroup,
            'emergencyTrend' => $emergencyTrend,
            'regionalDemand' => $regionalDemand,
        ]);
    }

    /**
     * Count of open/fulfilled requests by blood group within the period.
     */
    private function demandByBloodGroup(Carbon $startDate): array
    {
        $groups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
        $result = [];

        foreach ($groups as $group) {
            $result[$group] = [
                'demand' => ReehayBloodRequest::where('blood_group', $group)
                    ->whereDate('created_at', '>=', $startDate)
                    ->count(),
                'fulfilled' => ReehayBloodRequest::where('blood_group', $group)
                    ->where('status', ReehayBloodRequest::STATUS_FULFILLED)
                    ->whereDate('created_at', '>=', $startDate)
                    ->count(),
            ];
        }

        return $result;
    }

    /**
     * Available inventory units by blood group (current supply).
     */
    private function supplyByBloodGroup(): array
    {
        $groups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
        $result = [];

        foreach ($groups as $group) {
            $result[$group] = BloodInventory::available()
                ->where('blood_group', $group)
                ->sum('volume_ml');
        }

        return $result;
    }

    /**
     * Average hours from request creation to fulfillment for emergency
     * requests within the period.
     */
    private function averageEmergencyFulfillmentHours(Carbon $startDate): float
    {
        $requests = ReehayBloodRequest::emergency()
            ->where('status', ReehayBloodRequest::STATUS_FULFILLED)
            ->whereDate('created_at', '>=', $startDate)
            ->get();

        if ($requests->isEmpty()) {
            return 0.0;
        }

        $totalHours = 0.0;
        $count = 0;

        foreach ($requests as $request) {
            if ($request->created_at && $request->updated_at) {
                $totalHours += $request->created_at->diffInHours($request->updated_at);
                $count++;
            }
        }

        return $count > 0 ? $totalHours / $count : 0.0;
    }

    /**
     * Percentage of inventory units that were discarded/wasted within
     * the period.
     */
    private function unitWastagePercentage(Carbon $startDate): float
    {
        $total = BloodInventory::whereDate('created_at', '>=', $startDate)->count();

        if ($total === 0) {
            return 0.0;
        }

        $wasted = BloodInventory::where(function ($query) {
                $query->where('status', BloodInventory::STATUS_DISCARDED)
                    ->orWhere('status', BloodInventory::STATUS_EXPIRED);
            })
            ->whereDate('created_at', '>=', $startDate)
            ->count();

        return ($wasted / $total) * 100;
    }

    /**
     * Number of emergency requests created per day (last 14 days).
     */
    private function emergencyTrendDays(): array
    {
        $trend = [];

        for ($i = 13; $i >= 0; $i--) {
            $day = Carbon::now()->subDays($i)->startOfDay();
            $label = $day->format('M d');

            $count = ReehayBloodRequest::emergency()
                ->whereDate('created_at', $day->format('Y-m-d'))
                ->count();

            $trend[] = ['label' => $label, 'count' => $count];
        }

        return $trend;
    }

    /**
     * Top cities by request volume within the period (regional demand).
     */
    private function regionalDemand(Carbon $startDate): array
    {
        return ReehayBloodRequest::whereDate('created_at', '>=', $startDate)
            ->whereNotNull('city')
            ->where('city', '!=', '')
            ->selectRaw('city, count(*) as request_count')
            ->groupBy('city')
            ->orderByDesc('request_count')
            ->limit(8)
            ->get()
            ->map(fn ($row) => ['city' => $row->city, 'count' => (int) $row->request_count])
            ->toArray();
    }

    /**
     * Ensure only admins and hospital staff can view analytics.
     */
    private function authorizeAnalyticsViewer(?User $user): void
    {
        if (! $user || ! in_array($user->role, [User::ROLE_ADMIN, User::ROLE_HOSPITAL], true)) {
            abort(403, 'Only administrators and hospital staff can view performance analytics.');
        }
    }
}
