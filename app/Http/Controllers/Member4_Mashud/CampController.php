<?php

namespace App\Http\Controllers\Member4_Mashud;

use App\Http\Controllers\Controller;
use App\Http\Requests\Member4_Mashud\CommunityEventRequest;
use App\Models\Member1_Rifaat\BloodInventory;
use App\Models\Member4_Mashud\CommunityEvent;
use App\Models\Member4_Mashud\EventVolunteer;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Community Event Sourcing Controller (Feature R20).
 *
 * Creation of public blood-donation camp events, volunteer role
 * registration, and real-time syncing of on-site collected blood units
 * into central inventory.
 */
class CampController extends Controller
{
    /**
     * Display the public camp events listing with volunteer registration.
     */
    public function index(Request $request): View
    {
        $events = CommunityEvent::published()
            ->upcoming()
            ->withCount('volunteers')
            ->orderBy('event_date')
            ->orderBy('start_time')
            ->paginate(12);

        $user = $request->user();
        $volunteeredEventIds = [];

        if ($user) {
            $volunteeredEventIds = EventVolunteer::where('volunteer_id', $user->id)
                ->pluck('community_event_id')
                ->toArray();
        }

        $stats = [
            'active_camps' => CommunityEvent::published()->upcoming()->count(),
            'total_volunteers' => EventVolunteer::count(),
            'units_collected_camps' => CommunityEvent::published()->sum('units_collected'),
        ];

        return view('member4_mashud.camp.index', [
            'user' => $user,
            'events' => $events,
            'volunteeredEventIds' => $volunteeredEventIds,
            'stats' => $stats,
        ]);
    }

    /**
     * Show the form to create a new camp event (hospital staff only).
     */
    public function create(Request $request): View
    {
        $this->authorizeCampCreator($request->user());

        return view('member4_mashud.camp.create', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Create a new public camp event.
     */
    public function store(CommunityEventRequest $request): RedirectResponse
    {
        $this->authorizeCampCreator($request->user());

        $validated = $request->validated();

        CommunityEvent::create(array_merge($validated, [
            'created_by' => $request->user()->id,
            'units_collected' => 0,
            'units_synced_to_inventory' => false,
        ]));

        return redirect()->route('camp.index')
            ->with('success', 'Community blood donation camp created and published.');
    }

    /**
     * Register the authenticated user as a volunteer for a camp event.
     */
    public function volunteer(Request $request, int $eventId): RedirectResponse
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login')->with('error', 'Please sign in to volunteer for a camp.');
        }

        $event = CommunityEvent::published()->upcoming()->findOrFail($eventId);

        if ($event->isFull()) {
            return back()->with('error', "This camp is at full volunteer capacity ({$event->capacity}).");
        }

        $alreadyRegistered = EventVolunteer::where('community_event_id', $eventId)
            ->where('volunteer_id', $user->id)
            ->exists();

        if ($alreadyRegistered) {
            return back()->with('info', 'You are already registered as a volunteer for this camp.');
        }

        EventVolunteer::create([
            'community_event_id' => $eventId,
            'volunteer_id' => $user->id,
            'role' => $request->input('role', EventVolunteer::ROLE_GENERAL),
            'confirmed' => false,
        ]);

        return back()->with('success', "You've volunteered for \"{$event->title}\". The camp coordinator will confirm your role shortly.");
    }

    /**
     * Record on-site collected units for a completed camp and sync them
     * into central inventory (real-time sync).
     */
    public function syncUnits(Request $request, int $eventId): RedirectResponse
    {
        $this->authorizeCampCreator($request->user());

        $validated = $request->validate([
            'units_collected' => 'required|integer|min:0|max:1000',
            'blood_groups' => 'nullable|array',
            'blood_groups.A+' => 'nullable|integer|min:0',
            'blood_groups.A-' => 'nullable|integer|min:0',
            'blood_groups.B+' => 'nullable|integer|min:0',
            'blood_groups.B-' => 'nullable|integer|min:0',
            'blood_groups.AB+' => 'nullable|integer|min:0',
            'blood_groups.AB-' => 'nullable|integer|min:0',
            'blood_groups.O+' => 'nullable|integer|min:0',
            'blood_groups.O-' => 'nullable|integer|min:0',
        ]);

        $groups = array_filter($validated['blood_groups'] ?? [], fn ($v) => (int) $v > 0);

        if (empty($groups)) {
            // No per-group breakdown provided; default all units to O+
            $groups = ['O+' => (int) $validated['units_collected']];
        } elseif (array_sum($groups) !== (int) $validated['units_collected']) {
            return back()->with('error', 'The sum of blood group counts must equal the total units collected.')
                ->withInput();
        }

        $event = CommunityEvent::findOrFail($eventId);

        if ($event->units_synced_to_inventory) {
            return back()->with('info', 'Collected units for this camp have already been synced to inventory.');
        }

        $serialCounter = 1;
        $created = 0;

        foreach ($groups as $bloodGroup => $count) {
            for ($i = 0; $i < $count; $i++) {
                $serial = 'CAMP-' . $event->id . '-' . str_pad($serialCounter, 4, '0', STR_PAD_LEFT);
                $serialCounter++;

                BloodInventory::create([
                    'bag_serial_number' => $serial,
                    'blood_group' => $bloodGroup,
                    'component_type' => BloodInventory::COMPONENT_WHOLE_BLOOD,
                    'volume_ml' => 450,
                    'collection_date' => Carbon::today(),
                    'expiry_date' => Carbon::today()->addDays(35),
                    'storage_location' => 'Camp Collection - ' . $event->location,
                    'status' => BloodInventory::STATUS_AVAILABLE,
                    'hospital_name' => $event->created_by ? $event->creator->name : 'Community Camp',
                ]);
                $created++;
            }
        }

        $event->units_collected = $validated['units_collected'];
        $event->units_synced_to_inventory = true;
        $event->status = CommunityEvent::STATUS_COMPLETED;
        $event->save();

        return redirect()->route('camp.index')
            ->with('success', "Synced {$created} collected unit(s) from \"{$event->title}\" into central inventory.");
    }

    /**
     * Display details of a single camp event with its volunteer roster.
     */
    public function show(Request $request, int $eventId): View
    {
        $event = CommunityEvent::with(['creator', 'volunteers.volunteer'])
            ->findOrFail($eventId);

        $user = $request->user();
        $isVolunteer = $user
            ? EventVolunteer::where('community_event_id', $eventId)
                ->where('volunteer_id', $user->id)
                ->exists()
            : false;

        return view('member4_mashud.camp.show', [
            'user' => $user,
            'event' => $event,
            'isVolunteer' => $isVolunteer,
        ]);
    }

    /**
     * Ensure only hospital staff, donors, or admins can create/list camps.
     */
    private function authorizeCampCreator(?User $user): void
    {
        if (! $user || ! in_array($user->role, [User::ROLE_HOSPITAL, User::ROLE_DONOR, User::ROLE_ADMIN], true)) {
            abort(403, 'Only hospital staff, donors, and administrators can manage camp events.');
        }
    }
}
