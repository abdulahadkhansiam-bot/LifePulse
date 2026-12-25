@extends('layouts.app', ['title' => 'Reserve Blood Unit - LifePulse'])

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

    {{-- Header --}}
    <div class="bg-gradient-to-r from-indigo-950/70 via-slate-900 to-slate-900 border border-indigo-800/40 rounded-2xl p-6 shadow-xl">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-white tracking-tight">Reserve Blood Unit</h1>
                <p class="text-sm text-slate-400 mt-1">For request #{{ $bloodRequest->id }} — {{ $bloodRequest->patient_name }} ({{ $bloodRequest->blood_group }})</p>
            </div>
            <a href="{{ route('blood.requests') }}" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold border border-slate-700 transition">
                ← Back to Requests
            </a>
        </div>
    </div>

    {{-- Request Summary Card --}}
    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5 mb-0">
        <div class="flex items-center gap-3 mb-3">
            <span class="text-sm font-semibold text-slate-400 uppercase tracking-wider">Request Summary</span>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm text-slate-400">
            <div>
                <span class="block text-[10px] text-slate-500 uppercase">Patient</span>
                <span class="text-white font-semibold">{{ $bloodRequest->patient_name }}</span>
            </div>
            <div>
                <span class="block text-[10px] text-slate-500 uppercase">Blood Group / Component</span>
                <span class="text-white font-semibold">{{ $bloodRequest->blood_group }} · {{ $bloodRequest->component_type }}</span>
            </div>
            <div>
                <span class="block text-[10px] text-slate-500 uppercase">Units Needed</span>
                <span class="text-white font-semibold">{{ $bloodRequest->units_needed }}</span>
            </div>
            <div>
                <span class="block text-[10px] text-slate-500 uppercase">Already Allocated</span>
                <span class="text-white font-semibold">{{ $alreadyAllocated }}</span>
            </div>
            <div>
                <span class="block text-[10px] text-slate-500 uppercase">Remaining</span>
                <span class="text-white font-semibold">{{ $remainingNeeded }}</span>
            </div>
            <div>
                <span class="block text-[10px] text-slate-500 uppercase">Deadline</span>
                <span class="text-white font-semibold">{{ \Carbon\Carbon::parse($bloodRequest->deadline_at)->format('M d, Y H:i') }}</span>
            </div>
        </div>
    </div>

    {{-- Remaining Needed Warning --}}
    @if ($remainingNeeded <= 0)
    <div class="bg-emerald-950/30 border border-emerald-500/30 rounded-2xl p-4">
        <div class="flex items-center gap-2">
            <span class="text-lg">✅</span>
            <span class="text-emerald-400 text-xs font-semibold">All units for this request have already been allocated.</span>
        </div>
    </div>
    @endif

    {{-- Unit Selection Form --}}
    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-sm">
        <h2 class="text-base font-bold text-white mb-4">Available Units (FEFO — nearest expiry first)</h2>

        @if ($availableUnits->isEmpty())
            <div class="bg-amber-950/20 border border-amber-500/30 rounded-xl p-4">
                <span class="text-amber-400 text-sm font-semibold">No available units match {{ $bloodRequest->blood_group }} / {{ $bloodRequest->component_type }}.</span>
            </div>
        @else
            <form method="POST" action="{{ route('allocation.store', ['requestId' => $bloodRequest->id]) }}" class="space-y-4">
                @csrf

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-slate-800 text-left text-xs text-slate-500 uppercase tracking-wider">
                                <th class="pb-3 pr-4">Select</th>
                                <th class="pb-3 pr-4">Serial Number</th>
                                <th class="pb-3 pr-4">Group</th>
                                <th class="pb-3 pr-4">Component</th>
                                <th class="pb-3 pr-4">Volume</th>
                                <th class="pb-3 pr-4">Expires</th>
                                <th class="pb-3">Location</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800">
                            @foreach ($availableUnits as $unit)
                                <tr class="hover:bg-slate-800/30 transition">
                                    <td class="py-3 pr-4">
                                        <input type="radio" name="bag_serial_number" value="{{ $unit->bag_serial_number }}" required
                                            class="w-4 h-4 rounded bg-slate-950 border border-slate-700 text-indigo-600 focus:ring-indigo-500 focus:ring-offset-slate-900">
                                    </td>
                                    <td class="py-3 pr-4 font-mono font-semibold text-white">{{ $unit->bag_serial_number }}</td>
                                    <td class="py-3 pr-4 text-slate-400">{{ $unit->blood_group }}</td>
                                    <td class="py-3 pr-4 text-slate-400 text-xs">{{ $unit->component_type }}</td>
                                    <td class="py-3 pr-4 text-slate-400">{{ $unit->volume_ml }} ml</td>
                                    <td class="py-3 pr-4 text-slate-400 text-xs">
                                        {{ \Carbon\Carbon::parse($unit->expiry_date)->format('M d, Y') }}
                                    </td>
                                    <td class="py-3 text-slate-400 text-xs">{{ $unit->storage_location }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div>
                    <label for="notes" class="block text-xs font-semibold text-slate-300 mb-1">Notes (optional)</label>
                    <textarea name="notes" id="notes" rows="2" placeholder="Collection instructions..."
                        class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-white focus:border-indigo-500 focus:outline-none transition"></textarea>
                </div>

                <div class="pt-4 flex justify-end gap-3">
                    <a href="{{ route('blood.requests') }}" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold border border-slate-700 transition">
                        Cancel
                    </a>
                    <button type="submit" @disabled($remainingNeeded <= 0)
                        class="px-6 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-bold shadow-md shadow-indigo-600/30 transition">
                        Reserve Selected Unit
                    </button>
                </div>
            </form>
        @endif
    </div>

</div>
@endsection