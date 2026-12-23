<?php

namespace App\Http\Controllers\Member1_Siam;

use App\Http\Controllers\Controller;

use App\Http\Requests\Member1_Siam\StoreAppointmentRequest;
use App\Http\Requests\Member1_Siam\UpdateAppointmentRequest;
use App\Models\Member1_Siam\Appointment;
use App\Models\Member1_Siam\AppointmentSlot;
use App\Models\Member1_Siam\BloodCenter;
use App\Models\Member1_Siam\BloodRequest;
use App\Models\User;
use App\Services\Member1_Siam\AppointmentService;
use App\Services\Member1_Siam\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Feature 9 - Appointment resource controller.
 *
 * Handles booking, listing, showing, rescheduling, cancelling, completing
 * and marking no-shows. The actual business rules live in
 * App\Services\AppointmentService; this controller is responsible for HTTP,
 * authorization-by-role, and explicit audit logging of high-level actions.
 */
class AppointmentController extends Controller
{
    public function __construct(
        protected AppointmentService $service,
        protected AuditService $audit,
    ) {}

    /**
     * Role-aware listing with filters (center_id, status, date_from,
     * date_to). Donors see only their own appointments.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $query = Appointment::with(['donor', 'center', 'slot', 'bloodRequest']);

        if ($user->role === AppModelsSER::ROLE_DONOR) {
            $query->where('donor_id', $user->id);
        }

        if ($centerId = $request->input('center_id')) {
            $query->where('center_id', $centerId);
        }
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }
        if ($from = $request->input('date_from')) {
            $query->whereHas('slot', fn ($q) => $q->whereDate('starts_at', '>=', $from));
        }
        if ($to = $request->input('date_to')) {
            $query->whereHas('slot', fn ($q) => $q->whereDate('starts_at', '<=', $to));
        }

        $appointments = $query->latest()->paginate(20)->withQueryString();
        $centers = BloodCenter::orderBy('name')->get();

        return view('member1_siam.appointments.index', [
            'appointments' => $appointments,
            'centers'      => $centers,
            'isStaff'      => $user->role === AppModelsSER::ROLE_ADMIN || $user->role === AppModelsSER::ROLE_HOSPITAL,
        ]);
    }

    /**
     * Booking form. Staff can pick any donor; a donor only sees themselves
     * (rendered as a hidden field). Query params donor_id and slot_id can
     * preselect the form (e.g. coming from a slot list or blood request).
     */
    public function create(Request $request): View
    {
        $user = $request->user();
        $isStaff = $user->role === AppModelsSER::ROLE_ADMIN || $user->role === AppModelsSER::ROLE_HOSPITAL;

        $donors = $isStaff
            ? User::where('role', 'donor')->orderBy('name')->get()
            : collect([$user]);

        $centers = BloodCenter::where('is_active', true)->orderBy('name')->get();

        $slots = AppointmentSlot::with('center')
            ->where('is_open', true)
            ->where('starts_at', '>', now())
            ->orderBy('starts_at')
            ->get();

        $bloodRequests = BloodRequest::whereIn('status', ['open', 'partial'])
            ->latest()
            ->limit(50)
            ->get();

        return view('member1_siam.appointments.create', [
            'donors'            => $donors,
            'centers'           => $centers,
            'slots'             => $slots,
            'bloodRequests'     => $bloodRequests,
            'isStaff'           => $isStaff,
            'preselectedDonorId' => $request->input('donor_id'),
            'preselectedSlotId'  => $request->input('slot_id'),
        ]);
    }

    /**
     * Persist a new booking via AppointmentService::bookSlot().
     */
    public function store(StoreAppointmentRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $donor = User::findOrFail($data['donor_id']);
        $slot  = AppointmentSlot::findOrFail($data['slot_id']);
        $br    = ! empty($data['blood_request_id'])
            ? BloodRequest::find($data['blood_request_id'])
            : null;

        $apt = $this->service->bookSlot($donor, $slot, $br, $data['notes'] ?? null);

        // Appointment::created already logs 'appointment.create' via the
        // Auditable trait; this is the higher-level "book" action.
        $this->audit->log('appointment.book', $apt);

        return redirect()
            ->route('member1_siam.appointments.show', $apt)
            ->with('success', 'Appointment booked successfully.');
    }

    /** Detail page for a single appointment. */
    public function show(Appointment $appointment): View
    {
        $appointment->load([
            'donor.donorProfile',
            'center',
            'slot',
            'bloodRequest',
            'previousSlot',
        ]);

        return view('member1_siam.appointments.show', ['appointment' => $appointment]);
    }

    /**
     * Reschedule form: shows current slot info + a dropdown of open, future
     * slots at the same center, plus a cancel button.
     */
    public function edit(Appointment $appointment): View
    {
        $appointment->load(['slot.center', 'donor']);

        $availableSlots = AppointmentSlot::query()
            ->where('center_id', $appointment->center_id)
            ->where('is_open', true)
            ->where('starts_at', '>', now())
            ->whereKeyNot($appointment->slot_id)
            ->orderBy('starts_at')
            ->get();

        return view('member1_siam.appointments.edit', [
            'appointment'     => $appointment,
            'availableSlots' => $availableSlots,
        ]);
    }

    /**
     * Update dispatches to one of: reschedule / cancel / complete / no_show
     * based on which input was provided. Explicit audit entry per action.
     */
    public function update(UpdateAppointmentRequest $request, Appointment $appointment): RedirectResponse
    {
        $before = $appointment->getOriginal();

        if ($request->filled('new_slot_id')) {
            $newSlot = AppointmentSlot::findOrFail($request->input('new_slot_id'));
            $appointment = $this->service->reschedule($appointment, $newSlot);
            $action = 'reschedule';
        } else {
            $action = $request->input('action');
            $appointment = match ($action) {
                'cancel'   => $this->service->cancel($appointment),
                'complete' => $this->service->markCompleted($appointment),
                'no_show'  => $this->service->markNoShow($appointment),
                default    => $appointment,
            };
        }

        $this->audit->log(
            "appointment.{$action}",
            $appointment,
            before: $before,
            after:  $appointment->getAttributes(),
        );

        return redirect()
            ->route('member1_siam.appointments.show', $appointment)
            ->with('success', "Appointment {$action} recorded.");
    }

    /**
     * DELETE delegates to cancel() when cancelable, else 403.
     */
    public function destroy(Appointment $appointment): RedirectResponse
    {
        if (! $appointment->isCancelable()) {
            abort(403, 'This appointment cannot be cancelled.');
        }

        $before = $appointment->getOriginal();
        $appointment = $this->service->cancel($appointment);
        $this->audit->log(
            'appointment.cancel',
            $appointment,
            before: $before,
            after:  $appointment->getAttributes(),
        );

        return redirect()
            ->route('member1_siam.appointments.index')
            ->with('success', 'Appointment cancelled.');
    }
}
