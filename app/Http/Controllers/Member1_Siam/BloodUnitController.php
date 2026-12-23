<?php

namespace App\Http\Controllers\Member1_Siam;

use App\Http\Controllers\Controller;

use App\Models\Member1_Siam\BloodCenter;
use App\Models\Member1_Siam\BloodUnit;
use App\Http\Requests\Member1_Siam\StoreBloodUnitRequest;
use App\Http\Requests\Member1_Siam\UpdateBloodUnitRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Member 1 (Siam) — Feature R7: CRUD surface for individual BloodUnit records.
 *
 * Adapted to the team's shared `blood_inventory` table:
 *   - Filters by `hospital_name` (string) instead of `center_id` (FK).
 *   - Uses `component_type` column with team's enum values
 *     ('whole_blood', 'red_cells', 'plasma', 'platelets').
 *   - Uses `bag_serial_number` as the unique identifier (not `unit_code`).
 *   - Status enum uses 'transfused' for issued units.
 *
 * The actual FEFO issuing workflow lives in BloodInventoryController +
 * InventoryService - this controller is just the CRUD surface.
 */
class BloodUnitController extends Controller
{
    /**
     * Paginated list of units with filters:
     * hospital_name, blood_group, component_type, status, expiry_before.
     */
    public function index(Request $request): View
    {
        $query = BloodUnit::query()->with(['donor']);

        if ($hospitalName = $request->input('hospital_name')) {
            $query->where('hospital_name', $hospitalName);
        }
        if ($bloodGroup = $request->input('blood_group')) {
            $query->where('blood_group', $bloodGroup);
        }
        if ($component = $request->input('component_type')) {
            $query->where('component_type', $component);
        }
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }
        if ($expiryBefore = $request->input('expiry_before')) {
            $query->whereDate('expiry_date', '<=', $expiryBefore);
        }

        $units = $query->orderBy('expiry_date', 'asc')
            ->orderBy('id', 'desc')
            ->paginate(25)
            ->withQueryString();

        // Hospital dropdown: distinct hospital_name values from the table itself,
        // plus any BloodCenter rows Member 1 may have seeded.
        $hospitals = BloodUnit::query()
            ->select('hospital_name')
            ->distinct()
            ->orderBy('hospital_name')
            ->pluck('hospital_name', 'hospital_name')
            ->filter()
            ->toArray();
        foreach (BloodCenter::orderBy('name')->pluck('name') as $name) {
            $hospitals[$name] = $name;
        }

        $groups     = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
        $components = [
            BloodUnit::COMPONENT_WHOLE     => 'Whole Blood',
            BloodUnit::COMPONENT_PLASMA    => 'Plasma',
            BloodUnit::COMPONENT_PLATELETS => 'Platelets',
            BloodUnit::COMPONENT_RBC       => 'Red Cells',
        ];
        $statuses   = [
            BloodUnit::STATUS_AVAILABLE => 'Available',
            BloodUnit::STATUS_RESERVED  => 'Reserved',
            BloodUnit::STATUS_ISSUED    => 'Transfused',
            BloodUnit::STATUS_EXPIRED   => 'Expired',
            BloodUnit::STATUS_DISCARDED => 'Discarded',
        ];

        return view('member1_siam.blood-units.index', compact(
            'units', 'hospitals', 'groups', 'components', 'statuses'
        ));
    }

    /** Form to add a new unit. */
    public function create(): View
    {
        $hospitals = BloodUnit::query()
            ->select('hospital_name')
            ->distinct()
            ->orderBy('hospital_name')
            ->pluck('hospital_name', 'hospital_name')
            ->filter()
            ->toArray();
        foreach (BloodCenter::where('is_active', true)->orderBy('name')->pluck('name') as $name) {
            $hospitals[$name] = $name;
        }
        // Make sure there is at least one option even on a fresh install.
        if (empty($hospitals)) {
            $hospitals = ['Central Blood Bank' => 'Central Blood Bank'];
        }

        $groups     = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
        $components = [
            BloodUnit::COMPONENT_WHOLE     => 'Whole Blood',
            BloodUnit::COMPONENT_PLASMA    => 'Plasma',
            BloodUnit::COMPONENT_PLATELETS => 'Platelets',
            BloodUnit::COMPONENT_RBC       => 'Red Cells',
        ];

        // Defaults: collection today, expiry in 35 days (whole-blood shelf life).
        $collectionDate = now()->format('Y-m-d');
        $expiryDate     = now()->addDays(35)->format('Y-m-d');

        return view('member1_siam.blood-units.create', compact(
            'hospitals', 'groups', 'components', 'collectionDate', 'expiryDate'
        ));
    }

    /** Validate + persist a new unit. Auto-generates bag_serial_number if missing. */
    public function store(StoreBloodUnitRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if (empty($data['bag_serial_number'])) {
            $data['bag_serial_number'] = $this->generateBagSerial();
        }

        BloodUnit::create($data);

        return redirect()
            ->route('member1_siam.blood-units.index')
            ->with('success', 'Blood unit added to inventory.');
    }

    /** Detail page for one unit. */
    public function show(BloodUnit $bloodUnit): View
    {
        $bloodUnit->load(['donor', 'reservedForRequest', 'issuedToRequest']);

        return view('member1_siam.blood-units.show', ['unit' => $bloodUnit]);
    }

    /** Edit form for one unit. */
    public function edit(BloodUnit $bloodUnit): View
    {
        $hospitals = BloodUnit::query()
            ->select('hospital_name')
            ->distinct()
            ->orderBy('hospital_name')
            ->pluck('hospital_name', 'hospital_name')
            ->filter()
            ->toArray();
        foreach (BloodCenter::orderBy('name')->pluck('name') as $name) {
            $hospitals[$name] = $name;
        }
        if (empty($hospitals)) {
            $hospitals = ['Central Blood Bank' => 'Central Blood Bank'];
        }

        $groups     = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
        $components = [
            BloodUnit::COMPONENT_WHOLE     => 'Whole Blood',
            BloodUnit::COMPONENT_PLASMA    => 'Plasma',
            BloodUnit::COMPONENT_PLATELETS => 'Platelets',
            BloodUnit::COMPONENT_RBC       => 'Red Cells',
        ];
        $statuses   = [
            BloodUnit::STATUS_AVAILABLE => 'Available',
            BloodUnit::STATUS_RESERVED  => 'Reserved',
            BloodUnit::STATUS_ISSUED    => 'Transfused',
            BloodUnit::STATUS_EXPIRED   => 'Expired',
            BloodUnit::STATUS_DISCARDED => 'Discarded',
        ];

        return view('member1_siam.blood-units.edit', compact(
            'bloodUnit', 'hospitals', 'groups', 'components', 'statuses'
        ));
    }

    /** Validate + update one unit. */
    public function update(UpdateBloodUnitRequest $request, BloodUnit $bloodUnit): RedirectResponse
    {
        $bloodUnit->update($request->validated());

        return redirect()
            ->route('member1_siam.blood-units.show', $bloodUnit)
            ->with('success', 'Blood unit updated.');
    }

    /**
     * Delete one unit. Refused if the unit has already been transfused -
     * a transfused unit is part of an audit trail and must not be removed.
     */
    public function destroy(BloodUnit $bloodUnit): RedirectResponse
    {
        if ($bloodUnit->status === BloodUnit::STATUS_ISSUED) {
            return redirect()
                ->route('member1_siam.blood-units.show', $bloodUnit)
                ->with('error', 'Cannot delete a transfused blood unit. Discard it instead.');
        }

        $bloodUnit->delete();

        return redirect()
            ->route('member1_siam.blood-units.index')
            ->with('success', 'Blood unit removed.');
    }

    /**
     * Generate a unique bag serial number.
     * Format: BAG-{YYYYMMDDHH}-{random6}
     */
    private function generateBagSerial(): string
    {
        $prefix = 'BAG-' . now()->format('YmdHi') . '-';

        do {
            $code = $prefix . strtoupper(Str::random(6));
        } while (BloodUnit::where('bag_serial_number', $code)->exists());

        // Truncate to the column length (50) just in case.
        return substr($code, 0, 50);
    }
}
