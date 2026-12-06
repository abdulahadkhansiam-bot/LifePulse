@extends('layouts.app', ['title' => 'Camp Details - LifePulse'])

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

    {{-- Header --}}
    <div class="bg-gradient-to-r from-purple-950/70 via-slate-900 to-slate-900 border border-purple-800/40 rounded-2xl p-6 shadow-xl">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <a href="{{ route('camp.index') }}" class="text-xs text-slate-400 hover:text-white mb-2 inline-block">← Back to Camps</a>
                <h1 class="text-2xl font-bold text-white tracking-tight">{{ $event->title }}</h1>
                <p class="text-sm text-slate-400 mt-1">{{ $event->location }}, {{ $event->city }}</p>
            </div>
        </div>
    </div>

    {{-- Event Info --}}
    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-sm">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <h3 class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-3">Event Details</h3>
                <div class="space-y-3 text-sm text-slate-400">
                    <div class="flex items-start gap-3">
                        <span class="text-slate-600 mt-0.5">📅</span>
                        <div>
                            <span class="text-white font-semibold block">{{ \Carbon\Carbon::parse($event->event_date)->format('l, F d, Y') }}</span>
                            <span class="text-slate-500 text-xs">{{ \Carbon\Carbon::parse($event->start_time)->format('g:i A') }} – {{ \Carbon\Carbon::parse($event->end_time)->format('g:i A') }}</span>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <span class="text-slate-600 mt-0.5">📍</span>
                        <span class="text-white">{{ $event->location }}, {{ $event->city }}</span>
                    </div>
                    <div class="flex items-start gap-3">
                        <span class="text-slate-600 mt-0.5">👥</span>
                        <div>
                            <span class="text-white font-semibold block">{{ $event->volunteers->count() }} / {{ $event->capacity }} volunteers</span>
                            @if ($event->isFull())
                                <span class="text-red-400 text-xs mt-1 block">At full capacity</span>
                            @else
                                <span class="text-emerald-400 text-xs mt-1 block">{{ $event->availableSlots() }} slot(s) available</span>
                            @endif
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <span class="text-slate-600 mt-0.5">🛂</span>
                        <span class="text-white">Hosted by {{ $event->creator->name }}</span>
                    </div>
                    <div class="flex items-start gap-3">
                        <span class="text-slate-600 mt-0.5">📋</span>
                        <span class="text-white">Status: <span class="text-purple-400 font-semibold capitalize">{{ $event->status }}</span></span>
                    </div>
                    @if ($event->units_collected > 0)
                        <div class="flex items-start gap-3">
                            <span class="text-slate-600 mt-0.5">🩸</span>
                            <div>
                                <span class="text-white font-semibold block">{{ $event->units_collected }} unit(s) collected</span>
                                <span class="text-{{ $event->units_synced_to_inventory ? 'emerald' : 'amber' }}-400 text-xs mt-1 block">
                                    {{ $event->units_synced_to_inventory ? 'Synced to inventory' : 'Pending inventory sync' }}
                                </span>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <div>
                <h3 class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-3">Description</h3>
                <div class="text-sm text-slate-400 whitespace-pre-line mb-4">{{ $event->description ?? 'No description provided.' }}</div>

                {{-- Volunteer Registration (if logged in and not full) --}}
                @if (auth()->user())
                    @php
                        $myRegistration = $event->volunteers->first(fn ($v) => $v->volunteer_id === auth()->id());
                        $isVolunteer = (bool) $myRegistration;
                    @endphp
                    @if ($isVolunteer)
                        <div class="bg-slate-800/50 border border-slate-700 rounded-xl p-4">
                            <span class="text-xs text-emerald-400 font-semibold flex items-center gap-2">
                                ✅ You are registered as a volunteer for this camp.
                            </span>
                            <p class="text-sm text-slate-400 mt-2">Role: <span class="text-white capitalize">{{ $myRegistration->role }}</span></p>
                            <p class="text-xs text-slate-500 mt-1">Status: {{ $myRegistration->confirmed ? 'Confirmed' : 'Pending confirmation' }}</p>
                        </div>
                    @elseif ($event->isFull())
                        <div class="bg-red-900/20 border border-red-500/30 rounded-xl p-4">
                            <span class="text-red-400 text-xs font-semibold">This camp is at full volunteer capacity.</span>
                        </div>
                    @else
                        <form method="POST" action="{{ route('camp.volunteer', ['eventId' => $event->id]) }}">
                            @csrf
                            <label class="block text-xs font-semibold text-slate-300 mb-2">Select Volunteer Role</label>
                            <select name="role" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-white focus:border-purple-500 focus:outline-none transition mb-3">
                                <option value="general">General Volunteer</option>
                                <option value="intake">Intake Desk</option>
                                <option value="screening">Screening</option>
                                <option value="refreshment">Refreshment</option>
                            </select>
                            <button type="submit" class="w-full py-2 rounded-xl bg-purple-600 hover:bg-purple-500 text-white text-xs font-bold shadow-md shadow-purple-600/30 transition">
                                Register as Volunteer
                            </button>
                        </form>
                    @endif
                @else
                    <a href="{{ route('login') }}" class="w-full py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold border border-slate-700 transition text-center block">
                        Sign in to volunteer
                    </a>
                @endif
            </div>
        </div>
    </div>

    {{-- Volunteer Roster --}}
    @if ($event->volunteers->isNotEmpty())
    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-sm">
        <h2 class="text-base font-bold text-white mb-4">Volunteer Roster ({{ $event->volunteers->count() }})</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-800 text-left text-xs text-slate-500 uppercase tracking-wider">
                        <th class="pb-3 pr-4">Volunteer</th>
                        <th class="pb-3 pr-4">Role</th>
                        <th class="pb-3 pr-4">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                    @foreach ($event->volunteers as $volunteer)
                        <tr class="hover:bg-slate-800/30 transition">
                            <td class="py-3 pr-4 text-slate-400 text-xs">{{ $volunteer->volunteer->name ?? 'Unknown' }}</td>
                            <td class="py-3 pr-4 text-slate-400 text-xs capitalize">{{ $volunteer->role }}</td>
                            <td class="py-3 pr-4">
                                <span class="px-2 py-1 rounded-lg
                                    @if ($volunteer->confirmed) bg-emerald-500/10 text-emerald-400
                                    @else bg-slate-500/10 text-slate-400
                                    @endif
                                text-xs font-bold uppercase">
                                    {{ $volunteer->confirmed ? 'Confirmed' : 'Pending' }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    {{-- Sync Units (for completed camps, hospital staff) --}}
    @if (auth()->user() && in_array(auth()->user()->role, ['hospital', 'admin'], true) && ! $event->units_synced_to_inventory)
    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-sm">
        <h2 class="text-base font-bold text-white mb-4">Sync Collected Units to Inventory</h2>
        <p class="text-sm text-slate-400 mb-4">Record total units collected and distribute them by blood group.</p>
        <form method="POST" action="{{ route('camp.sync-units', ['eventId' => $event->id]) }}" class="space-y-4">
            @csrf
            <div>
                <label for="units_collected" class="block text-xs font-semibold text-slate-300 mb-1">Total Units Collected *</label>
                <input type="number" name="units_collected" id="units_collected" value="{{ old('units_collected', $event->units_collected) }}" min="0" max="1000" required
                    class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-white focus:border-purple-500 focus:outline-none transition">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-2">Blood Group Distribution *</label>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    @foreach (['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $group)
                        <div class="bg-slate-950 border border-slate-800 rounded-xl p-3">
                            <label for="bg_{{ str_replace(['+', '-'], ['pos', 'neg'], $group) }}" class="block text-xs font-bold text-white mb-1">{{ $group }}</label>
                            <input type="number" name="blood_groups[{{ $group }}]" id="bg_{{ str_replace(['+', '-'], ['pos', 'neg'], $group) }}" value="{{ old('blood_groups.' . $group, 0) }}" min="0" max="1000"
                                class="w-full bg-slate-900 border border-slate-700 rounded-lg px-2 py-1 text-sm text-white focus:border-purple-500 focus:outline-none transition">
                        </div>
                    @endforeach
                </div>
                <p class="text-xs text-slate-500 mt-2">The sum of counts across all blood groups must match Total Units Collected.</p>
            </div>

            @if ($errors->any())
                <div class="bg-red-900/20 border border-red-500/30 rounded-xl p-3 text-red-400 text-xs">
                    <ul class="list-disc list-inside">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <button type="submit" class="px-6 py-2 rounded-xl bg-purple-600 hover:bg-purple-500 text-white text-xs font-bold shadow-md shadow-purple-600/30 transition">
                Sync to Inventory
            </button>
        </form>
    </div>
    @endif

</div>
@endsection