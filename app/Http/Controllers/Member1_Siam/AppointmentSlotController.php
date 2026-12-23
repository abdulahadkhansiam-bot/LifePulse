<?php

namespace App\Http\Controllers\Member1_Siam;

use App\Http\Controllers\Controller;

use App\Http\Requests\Member1_Siam\StoreAppointmentSlotRequest;
use App\Models\Member1_Siam\AppointmentSlot;
use App\Models\Member1_Siam\BloodCenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Feature 9 - Appointment slot management (admin / hospital_staff).
 *
 * Slots are created and deleted here. The Auditable trait on AppointmentSlot
 * auto-logs create / delete, so no explicit AuditService call is needed.
 */
class AppointmentSlotController extends Controller
{
    /**
     * List slots, filterable by center_id and date_from.
     */
    public function index(Request $request): View
    {
        $query = AppointmentSlot::with(['center', 'appointments']);

        if ($centerId = $request->input('center_id')) {
            $query->where('center_id', $centerId);
        }
        if ($from = $request->input('date_from')) {
            $query->whereDate('starts_at', '>=', $from);
        }

        $slots = $query->orderBy('starts_at')->paginate(25)->withQueryString();
        $centers = BloodCenter::orderBy('name')->get();

        return view('member1_siam.appointment-slots.index', [
            'slots'   => $slots,
            'centers' => $centers,
        ]);
    }

    /** Slot creation form. */
    public function create(): View
    {
        $centers = BloodCenter::where('is_active', true)->orderBy('name')->get();

        return view('member1_siam.appointment-slots.create', ['centers' => $centers]);
    }

    /**
     * Persist a new slot. Auditable trait logs 'appointment_slot.create'.
     */
    public function store(StoreAppointmentSlotRequest $request): RedirectResponse
    {
        $slot = AppointmentSlot::create($request->validated());

        return redirect()
            ->route('member1_siam.appointment-slots.index')
            ->with('success', "Slot created for {$slot->starts_at->format('Y-m-d H:i')}.");
    }

    /**
     * Delete a slot only if it has no scheduled appointments referencing it;
     * otherwise 403. Auditable trait logs 'appointment_slot.delete'.
     */
    public function destroy(AppointmentSlot $slot): RedirectResponse
    {
        $hasScheduled = $slot->appointments()
            ->where('status', 'scheduled')
            ->exists();

        if ($hasScheduled) {
            abort(403, 'Cannot delete a slot that still has scheduled appointments.');
        }

        $slot->delete();

        return redirect()
            ->route('member1_siam.appointment-slots.index')
            ->with('success', 'Slot deleted.');
    }
}
