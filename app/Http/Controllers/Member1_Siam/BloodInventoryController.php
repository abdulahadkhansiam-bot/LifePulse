<?php

namespace App\Http\Controllers\Member1_Siam;

use App\Http\Controllers\Controller;

use App\Http\Requests\Member1_Siam\IssueBloodUnitRequest;
use App\Models\Member1_Siam\BloodCenter;
use App\Models\Member1_Siam\BloodRequest;
use App\Models\Member1_Siam\BloodUnit;
use App\Services\Member1_Siam\AuditService;
use App\Services\Member1_Siam\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Member 1 (Siam) — Feature R7: Inventory dashboard + FEFO issuing workflow.
 *
 * Adapted to the team's shared schema:
 *   - blood_inventory has no center_id; it stores `hospital_name`.
 *   - component_type column (not `component`); enum values are 'whole_blood',
 *     'red_cells', 'plasma', 'platelets'.
 *   - Status enum uses 'transfused' for issued units.
 *
 * The dashboard groups by `hospital_name` instead of by center_id. If a
 * BloodCenter row exists with the matching name, we show its name in the
 * dropdown; otherwise the hospital_name string is shown directly.
 */
class BloodInventoryController extends Controller
{
    public function __construct(
        protected InventoryService $inventory,
    ) {}

    public function dashboard(Request $request): View
    {
        // Build the list of "centers" to filter by: every distinct
        // hospital_name present in blood_inventory, plus any rows from
        // the (optional) blood_centers table Member 1 may have seeded.
        $hospitalsFromInventory = BloodUnit::query()
            ->select('hospital_name')
            ->distinct()
            ->orderBy('hospital_name')
            ->pluck('hospital_name')
            ->filter()
            ->values();

        $centers = BloodCenter::where('is_active', true)->orderBy('name')->get();

        $selectedHospital = $request->input('hospital_name', $hospitalsFromInventory->first());

        $statusCounts = BloodUnit::query()
            ->where('hospital_name', $selectedHospital)
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');

        $stockRows = BloodUnit::query()
            ->where('hospital_name', $selectedHospital)
            ->where('status', BloodUnit::STATUS_AVAILABLE)
            ->selectRaw('blood_group, component_type, COUNT(*) as count')
            ->groupBy('blood_group', 'component_type')
            ->get()
            ->keyBy(fn ($r) => $r->blood_group . '|' . $r->component_type);

        $groups     = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
        $components = [
            BloodUnit::COMPONENT_WHOLE     => 'Whole Blood',
            BloodUnit::COMPONENT_PLASMA    => 'Plasma',
            BloodUnit::COMPONENT_PLATELETS => 'Platelets',
            BloodUnit::COMPONENT_RBC       => 'Red Cells',
        ];

        $expiringSoon = BloodUnit::query()
            ->where('hospital_name', $selectedHospital)
            ->whereIn('status', [BloodUnit::STATUS_AVAILABLE, BloodUnit::STATUS_RESERVED])
            ->where('expiry_date', '<=', now()->addDays(7))
            ->orderBy('expiry_date', 'asc')
            ->limit(25)
            ->get();

        // Low-stock alerts, filtered to the selected hospital.
        $lowStock = array_values(array_filter(
            $this->inventory->lowStockEntries(),
            fn ($e) => $e['hospital_name'] === $selectedHospital
        ));

        return view('member1_siam.inventory.dashboard', compact(
            'hospitalsFromInventory', 'centers', 'selectedHospital',
            'statusCounts', 'stockRows', 'groups', 'components',
            'expiringSoon', 'lowStock'
        ));
    }

    /**
     * FEFO-sorted pick-list of matching available units for one request.
     * The first N units (where N = remaining units) are pre-checked.
     */
    public function issueForm(BloodRequest $bloodRequest): View
    {
        $bloodRequest->load(['requester']);

        $remaining = max(0, $bloodRequest->units_needed - $bloodRequest->units_fulfilled);

        $component = BloodUnit::normalizeComponent($bloodRequest->component_type);

        $units = BloodUnit::query()
            ->where('hospital_name', $bloodRequest->hospital_name)
            ->where('blood_group', $bloodRequest->blood_group)
            ->where('component_type', $component)
            ->where('status', BloodUnit::STATUS_AVAILABLE)
            ->orderBy('expiry_date', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $preselectedIds = $units->take($remaining)->pluck('id')->all();

        return view('member1_siam.inventory.issue-form', compact(
            'bloodRequest', 'units', 'remaining', 'preselectedIds'
        ));
    }

    /**
     * POST: issue N units against a blood request using FEFO via the
     * InventoryService. Caps the requested count at the remaining need.
     */
    public function issue(IssueBloodUnitRequest $request, BloodRequest $bloodRequest): RedirectResponse
    {
        $remaining = max(0, $bloodRequest->units_needed - $bloodRequest->units_fulfilled);

        if ($remaining < 1) {
            return redirect()
                ->route('member1_siam.inventory.issue-form', $bloodRequest)
                ->with('error', 'This request is already fully fulfilled.');
        }

        $units = min((int) $request->input('units'), $remaining);

        $before = ['units_fulfilled' => $bloodRequest->units_fulfilled];

        $count = $this->inventory->issueDirect($bloodRequest, $units);

        $bloodRequest->refresh();
        $after = [
            'units_fulfilled' => $bloodRequest->units_fulfilled,
            'issued_count'    => $count,
        ];

        app(AuditService::class)->log(
            action: 'blood_unit.issue',
            model:  $bloodRequest,
            before: $before,
            after:  $after,
        );

        if ($count < 1) {
            return redirect()
                ->route('member1_siam.inventory.issue-form', $bloodRequest)
                ->with('error', 'No matching units were available to issue.');
        }

        return redirect()
            ->route('member1_siam.blood-units.index')
            ->with('success', "Issued {$count} unit(s) to this request.");
    }
}
