@extends('layouts.app', ['title' => 'Proximity Search - LifePulse'])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white tracking-tight">Coordinate Proximity Search</h1>
            <p class="text-xs text-slate-400 mt-1">Find nearby voluntary blood donors and verified hospital blood banks within your selected radius</p>
        </div>

        <div class="flex items-center gap-2">
            <form method="POST" action="{{ route('search.nearby.seed') }}">
                @csrf
                <button type="submit" class="px-3.5 py-2 bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 font-semibold text-xs rounded-xl transition">
                    + Load Sample Locations
                </button>
            </form>
            <a href="{{ route('dashboard') }}" class="px-3.5 py-2 bg-slate-900 border border-slate-800 text-slate-400 hover:text-white font-semibold text-xs rounded-xl transition">
                &larr; Dashboard
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Search Filters + Save My Location -->
        <div class="space-y-6">
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-sm space-y-4">
                <div class="pb-3 border-b border-slate-800">
                    <h2 class="text-sm font-bold text-white">Search by Location &amp; Radius</h2>
                    <p class="text-[11px] text-slate-400">Pick a Dhaka preset or enter coordinates to find nearby matches</p>
                </div>

                <!-- Quick Location Presets -->
                <div>
                    <span class="text-[11px] text-slate-400 block mb-1.5">Quick Center Presets:</span>
                    <div class="flex flex-wrap gap-1.5">
                        <button type="button" onclick="setSearchCoords(23.7258, 90.3976)" class="px-2 py-1 rounded bg-slate-800 hover:bg-slate-700 text-[10px] text-slate-200 font-semibold">Dhaka Medical</button>
                        <button type="button" onclick="setSearchCoords(23.7461, 90.3742)" class="px-2 py-1 rounded bg-slate-800 hover:bg-slate-700 text-[10px] text-slate-200 font-semibold">Dhanmondi</button>
                        <button type="button" onclick="setSearchCoords(23.7662, 90.3587)" class="px-2 py-1 rounded bg-slate-800 hover:bg-slate-700 text-[10px] text-slate-200 font-semibold">Mohammadpur</button>
                        <button type="button" onclick="setSearchCoords(23.7516, 90.4256)" class="px-2 py-1 rounded bg-slate-800 hover:bg-slate-700 text-[10px] text-slate-200 font-semibold">Khilgaon</button>
                        <button type="button" onclick="setSearchCoords(23.7806, 90.4266)" class="px-2 py-1 rounded bg-slate-800 hover:bg-slate-700 text-[10px] text-slate-200 font-semibold">Badda</button>
                        <button type="button" onclick="setSearchCoords(23.7925, 90.4078)" class="px-2 py-1 rounded bg-slate-800 hover:bg-slate-700 text-[10px] text-slate-200 font-semibold">Gulshan</button>
                        <button type="button" onclick="setSearchCoords(23.7937, 90.4066)" class="px-2 py-1 rounded bg-slate-800 hover:bg-slate-700 text-[10px] text-slate-200 font-semibold">Banani</button>
                        <button type="button" onclick="setSearchCoords(23.8223, 90.3654)" class="px-2 py-1 rounded bg-slate-800 hover:bg-slate-700 text-[10px] text-slate-200 font-semibold">Mirpur</button>
                        <button type="button" onclick="setSearchCoords(23.7330, 90.4172)" class="px-2 py-1 rounded bg-slate-800 hover:bg-slate-700 text-[10px] text-slate-200 font-semibold">Motijheel</button>
                        <button type="button" onclick="setSearchCoords(23.8151, 90.4255)" class="px-2 py-1 rounded bg-slate-800 hover:bg-slate-700 text-[10px] text-slate-200 font-semibold">Bashundhara</button>
                        <button type="button" onclick="setSearchCoords(23.8759, 90.3795)" class="px-2 py-1 rounded bg-slate-800 hover:bg-slate-700 text-[10px] text-slate-200 font-semibold">Uttara</button>
                    </div>
                </div>

                <form method="GET" action="{{ route('search.nearby') }}" class="space-y-3 text-xs">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="text-[11px] text-slate-400 block mb-1">Latitude</label>
                            <input id="search_lat" type="number" step="0.0000001" name="latitude" value="{{ old('latitude', $latitude) }}" required class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white font-mono">
                        </div>
                        <div>
                            <label class="text-[11px] text-slate-400 block mb-1">Longitude</label>
                            <input id="search_lng" type="number" step="0.0000001" name="longitude" value="{{ old('longitude', $longitude) }}" required class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white font-mono">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="text-[11px] text-slate-400 block mb-1">Radius (km)</label>
                            <select name="radius_km" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white">
                                @foreach ([5, 10, 15, 25, 50, 100] as $r)
                                    <option value="{{ $r }}" {{ (float)$radiusKm === (float)$r ? 'selected' : '' }}>Within {{ $r }} km</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="text-[11px] text-slate-400 block mb-1">Target</label>
                            <select name="target" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white">
                                <option value="both" {{ $target === 'both' ? 'selected' : '' }}>Donors &amp; Hospitals</option>
                                <option value="donors" {{ $target === 'donors' ? 'selected' : '' }}>Donors Only</option>
                                <option value="hospitals" {{ $target === 'hospitals' ? 'selected' : '' }}>Hospitals Only</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="text-[11px] text-slate-400 block mb-1">Blood Group Filter</label>
                        <select name="blood_group" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white">
                            <option value="all" {{ $bloodGroup === 'all' ? 'selected' : '' }}>All Blood Groups</option>
                            @foreach ($bloodGroups as $bg)
                                <option value="{{ $bg }}" {{ $bloodGroup === $bg ? 'selected' : '' }}>{{ $bg }}</option>
                            @endforeach
                        </select>
                    </div>

                    <label class="flex items-center gap-2 p-2.5 rounded-xl bg-slate-950 border border-slate-800 cursor-pointer">
                        <input type="checkbox" name="eligible_only" value="1" {{ $eligibleOnly ? 'checked' : '' }} class="w-4 h-4 accent-red-600 rounded">
                        <span class="text-slate-300">Show medically eligible donors only</span>
                    </label>

                    <button type="submit" class="w-full py-2.5 bg-red-600 hover:bg-red-500 text-white font-bold text-xs rounded-xl shadow-md shadow-red-600/20 transition">
                        Search Nearby Matches
                    </button>
                </form>
            </div>

            <!-- Update Own Coordinates -->
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-sm space-y-4">
                <div class="pb-3 border-b border-slate-800">
                    <h2 class="text-sm font-bold text-white">Save My Location Coordinates</h2>
                    <p class="text-[11px] text-slate-400">Register your coordinates so hospitals or patients can find you</p>
                </div>

                <form method="POST" action="{{ route('search.nearby.location') }}" class="space-y-3 text-xs">
                    @csrf
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="text-[11px] text-slate-400 block mb-1">My Latitude</label>
                            <input type="number" step="0.0000001" name="latitude" value="{{ $user->donorProfile?->latitude ?? $user->hospitalProfile?->latitude ?? 23.7389 }}" required class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white font-mono">
                        </div>
                        <div>
                            <label class="text-[11px] text-slate-400 block mb-1">My Longitude</label>
                            <input type="number" step="0.0000001" name="longitude" value="{{ $user->donorProfile?->longitude ?? $user->hospitalProfile?->longitude ?? 90.3958 }}" required class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white font-mono">
                        </div>
                    </div>
                    <div>
                        <label class="text-[11px] text-slate-400 block mb-1">City / Area</label>
                        <input type="text" name="city" value="{{ $user->city ?? 'Dhaka' }}" placeholder="e.g. Dhaka (Shahbagh)" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white">
                    </div>
                    @if ($user->isHospital())
                        <div>
                            <label class="text-[11px] text-slate-400 block mb-1">Hospital Name</label>
                            <input type="text" name="hospital_name" value="{{ $user->hospitalProfile?->hospital_name ?? $user->name }}" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white">
                        </div>
                    @endif
                    <button type="submit" class="w-full py-2.5 bg-slate-800 hover:bg-slate-700 text-white font-bold text-xs rounded-xl border border-slate-700 transition">
                        Update My Coordinates
                    </button>
                </form>
            </div>
        </div>

        <!-- Results Panels -->
        <div class="lg:col-span-2 space-y-6">
            @if (in_array($target, ['both', 'donors']))
                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-sm space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                        <div>
                            <h2 class="text-sm font-bold text-white">Nearby Voluntary Donors</h2>
                            <p class="text-[11px] text-slate-400">Sorted by closest distance from ({{ number_format($latitude, 4) }}, {{ number_format($longitude, 4) }})</p>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-mono font-bold bg-red-500/10 text-red-400">
                            {{ $nearbyDonors->count() }} Match(es)
                        </span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-slate-800 text-slate-400 text-[11px] uppercase tracking-wider">
                                    <th class="py-2.5 px-3">Donor</th>
                                    <th class="py-2.5 px-3">Blood Group</th>
                                    <th class="py-2.5 px-3">Area / City</th>
                                    <th class="py-2.5 px-3">Eligibility</th>
                                    <th class="py-2.5 px-3 text-right">Distance</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800/60">
                                @forelse ($nearbyDonors as $donor)
                                    <tr class="hover:bg-slate-800/30">
                                        <td class="py-3 px-3 font-semibold text-white">{{ $donor->donor_name }}</td>
                                        <td class="py-3 px-3">
                                            <span class="px-2 py-0.5 rounded bg-red-500/15 text-red-400 font-bold">{{ $donor->blood_group ?? 'N/A' }}</span>
                                        </td>
                                        <td class="py-3 px-3 text-slate-300">{{ $donor->city ?? 'Coordinates Set' }}</td>
                                        <td class="py-3 px-3">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $donor->is_eligible ? 'bg-emerald-500/15 text-emerald-400' : 'bg-amber-500/15 text-amber-300' }}">
                                                {{ $donor->is_eligible ? 'Eligible' : str_replace('_', ' ', $donor->eligibility_status) }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-3 text-right font-mono font-bold text-emerald-400">
                                            {{ number_format((float) $donor->distance_km, 2) }} km
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-8 text-slate-500">
                                            No donors found within {{ $radiusKm }} km. Click "+ Load Sample Locations" to test with Dhaka donor coordinates.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            @if (in_array($target, ['both', 'hospitals']))
                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-sm space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                        <div>
                            <h2 class="text-sm font-bold text-white">Nearby Hospital Blood Banks</h2>
                            <p class="text-[11px] text-slate-400">Verified clinical blood banks within {{ $radiusKm }} km</p>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-mono font-bold bg-blue-500/10 text-blue-400">
                            {{ $nearbyHospitals->count() }} Facility(s)
                        </span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-slate-800 text-slate-400 text-[11px] uppercase tracking-wider">
                                    <th class="py-2.5 px-3">Hospital / Center</th>
                                    <th class="py-2.5 px-3">City / Address</th>
                                    <th class="py-2.5 px-3">Contact</th>
                                    <th class="py-2.5 px-3">Stock Groups</th>
                                    <th class="py-2.5 px-3 text-right">Distance</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800/60">
                                @forelse ($nearbyHospitals as $hospital)
                                    <tr class="hover:bg-slate-800/30">
                                        <td class="py-3 px-3">
                                            <span class="font-semibold text-white block">{{ $hospital->hospital_name }}</span>
                                            <span class="text-[10px] text-emerald-400 font-semibold">{{ $hospital->is_24_7 ? '24/7 Emergency Bank' : 'Standard Hours' }}</span>
                                        </td>
                                        <td class="py-3 px-3 text-slate-300">{{ $hospital->city ?? $hospital->address }}</td>
                                        <td class="py-3 px-3 font-mono text-slate-400">{{ $hospital->phone ?? 'N/A' }}</td>
                                        <td class="py-3 px-3">
                                            <div class="flex flex-wrap gap-1">
                                                @foreach (($hospital->available_blood_groups ?? []) as $bg)
                                                    <span class="px-1.5 py-0.5 rounded bg-slate-800 text-[10px] font-bold text-slate-200">{{ $bg }}</span>
                                                @endforeach
                                            </div>
                                        </td>
                                        <td class="py-3 px-3 text-right font-mono font-bold text-blue-400">
                                            {{ number_format((float) $hospital->distance_km, 2) }} km
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-8 text-slate-500">
                                            No hospitals found within {{ $radiusKm }} km. Click "+ Load Sample Locations" to seed hospital coordinates.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

<script>
function setSearchCoords(lat, lng) {
    document.getElementById('search_lat').value = lat;
    document.getElementById('search_lng').value = lng;
}
</script>
@endsection
