<?php

namespace App\Http\Controllers\Member4_Reehay;

use App\Http\Controllers\Controller;
use App\Http\Requests\Member4_Reehay\AllocateUnitRequest;
use App\Http\Requests\Member4_Reehay\VerifyOtpRequest;
use App\Models\Member1_Rifaat\BloodInventory;
use App\Models\Member4_Reehay\BloodRequest as ReehayBloodRequest;
use App\Models\Member4_Reehay\BloodUnitAllocation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Blood Unit Allocation Controller (Feature R11).
 *
 * Hospital staff reserve blood units against requests, verify
 * collection via a secure 6-digit OTP, and auto-release uncollected
 * units after 4 hours.
 */
class AllocationController extends Controller
{
    /**
     * Display the allocation dashboard for hospital staff.
     * Shows active reservations and units due for auto-release.
     */
    public function index(Request $request): View
    {
        $this->authorizeHospitalStaff($request->user());

        $allocations = BloodUnitAllocation::with(['bloodRequest', 'inventory', 'allocator'])
            ->latest()
            ->paginate(15);

        $dueForRelease = BloodUnitAllocation::dueForRelease()
            ->with(['bloodRequest', 'inventory'])
            ->get();

        $stats = [
            'active_reservations' => BloodUnitAllocation::reserved()->count(),
            'collected_today' => BloodUnitAllocation::where('status', BloodUnitAllocation::STATUS_COLLECTED)
                ->whereDate('collected_at', Carbon::today())
                ->count(),
            'due_for_release' => $dueForRelease->count(),
            'released_total' => BloodUnitAllocation::where('status', BloodUnitAllocation::STATUS_RELEASED)->count(),
        ];

        return view('member4_reehay.allocation.index', [
            'user' => $request->user(),
            'allocations' => $allocations,
            'dueForRelease' => $dueForRelease,
            'stats' => $stats,
        ]);
    }

    /**
     * Show the form to reserve a unit against a specific blood request.
     */
    public function create(Request $request, int $requestId): View
    {
        $this->authorizeHospitalStaff($request->user());

        $bloodRequest = ReehayBloodRequest::findOrFail($requestId);

        // Available units matching the request's blood group and component
        $availableUnits = BloodInventory::available()
            ->where('blood_group', $bloodRequest->blood_group)
            ->where('component_type', $bloodRequest->component_type)
            ->orderBy('expiry_date', 'asc') // FEFO: nearest expiry first
            ->get();

        $alreadyAllocated = BloodUnitAllocation::forRequest($requestId)
            ->where('status', BloodUnitAllocation::STATUS_RESERVED)
            ->count();

        return view('member4_reehay.allocation.create', [
            'user' => $request->user(),
            'bloodRequest' => $bloodRequest,
            'availableUnits' => $availableUnits,
            'alreadyAllocated' => $alreadyAllocated,
            'remainingNeeded' => max(0, $bloodRequest->units_needed - $bloodRequest->units_fulfilled - $alreadyAllocated),
        ]);
    }

    /**
     * Reserve a blood unit against a request.
     */
    public function store(AllocateUnitRequest $request, int $requestId): RedirectResponse
    {
        $this->authorizeHospitalStaff($request->user());

        $bloodRequest = ReehayBloodRequest::findOrFail($requestId);

        $validated = $request->validated();

        $inventory = BloodInventory::where('bag_serial_number', $validated['bag_serial_number'])
            ->where('status', BloodInventory::STATUS_AVAILABLE)
            ->firstOrFail();

        // Prevent double-allocation of the same unit while reserved
        $existing = BloodUnitAllocation::where('blood_inventory_id', $inventory->id)
            ->where('status', BloodUnitAllocation::STATUS_RESERVED)
            ->first();

        if ($existing) {
            return back()->with('error', "Unit {$inventory->bag_serial_number} is already reserved.");
        }

        // Mark inventory as reserved
        $inventory->status = BloodInventory::STATUS_RESERVED;
        $inventory->save();

        // Create the allocation with OTP and 4-hour auto-release window
        BloodUnitAllocation::create([
            'blood_request_id' => $requestId,
            'blood_inventory_id' => $inventory->id,
            'allocated_by' => $request->user()->id,
            'bag_serial_number' => $inventory->bag_serial_number,
            'blood_group' => $inventory->blood_group,
            'component_type' => $inventory->component_type,
            'volume_ml' => $inventory->volume_ml,
            'status' => BloodUnitAllocation::STATUS_RESERVED,
            'auto_release_at' => Carbon::now()->addHours(BloodUnitAllocation::AUTO_RELEASE_HOURS),
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()->route('allocation.index')
            ->with('success', "Unit {$inventory->bag_serial_number} reserved for request #{$requestId}. A 6-digit OTP has been generated for collection.");
    }

    /**
     * Generate and display the 6-digit OTP for a reserved unit.
     */
    public function otp(Request $request, int $allocationId): RedirectResponse
    {
        $this->authorizeHospitalStaff($request->user());

        $allocation = BloodUnitAllocation::where('id', $allocationId)
            ->where('status', BloodUnitAllocation::STATUS_RESERVED)
            ->firstOrFail();

        $otp = $allocation->generateOtp();

        return redirect()->route('allocation.index')
            ->with('success', "OTP for unit {$allocation->bag_serial_number}: <strong>{$otp}</strong>. Share this with the collector. Expires in 30 minutes.");
    }

    /**
     * Verify the collection OTP and mark the unit as collected.
     */
    public function collect(VerifyOtpRequest $request, int $allocationId): RedirectResponse
    {
        $this->authorizeHospitalStaff($request->user());

        $allocation = BloodUnitAllocation::findOrFail($allocationId);

        if (! $allocation->verifyOtp($request->validated('otp_code'))) {
            return back()->with('error', 'Invalid or expired OTP. Please request a new OTP.');
        }

        $allocation->markCollected();

        // Fulfill units on the blood request
        $allocation->bloodRequest->fulfill($allocation->volume_ml / 450 >= 1 ? 1 : 1);

        return redirect()->route('allocation.index')
            ->with('success', "Unit {$allocation->bag_serial_number} collected against request #{$allocation->blood_request_id}.");
    }

    /**
     * Manually release a reserved unit back to inventory.
     */
    public function release(Request $request, int $allocationId): RedirectResponse
    {
        $this->authorizeHospitalStaff($request->user());

        $allocation = BloodUnitAllocation::where('id', $allocationId)
            ->where('status', BloodUnitAllocation::STATUS_RESERVED)
            ->firstOrFail();

        $inventory = $allocation->inventory;
        $inventory->status = BloodInventory::STATUS_AVAILABLE;
        $inventory->save();

        $allocation->release('Manual release by ' . $request->user()->name);

        return redirect()->route('allocation.index')
            ->with('info', "Unit {$allocation->bag_serial_number} released back to available inventory.");
    }

    /**
     * Run the auto-release job: uncollected units past the 4-hour
     * window return to available inventory.
     */
    public function autoRelease(Request $request): RedirectResponse
    {
        $this->authorizeHospitalStaff($request->user());

        $due = BloodUnitAllocation::dueForRelease()->get();
        $released = 0;

        foreach ($due as $allocation) {
            $inventory = $allocation->inventory;
            $inventory->status = BloodInventory::STATUS_AVAILABLE;
            $inventory->save();

            $allocation->release('Auto-release: 4-hour collection window elapsed without OTP verification.');
            $released++;
        }

        return redirect()->route('allocation.index')
            ->with('success', "Auto-released {$released} uncollected unit(s) back to inventory.");
    }

    /**
     * Ensure only hospital staff or admins can manage allocations.
     */
    private function authorizeHospitalStaff(?User $user): void
    {
        if (! $user || ! in_array($user->role, [User::ROLE_HOSPITAL, User::ROLE_ADMIN], true)) {
            abort(403, 'Only hospital staff and administrators can manage blood unit allocations.');
        }
    }
}
