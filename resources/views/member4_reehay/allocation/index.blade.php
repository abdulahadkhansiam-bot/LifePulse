@extends('layouts.app', ['title' => 'Blood Unit Allocation - LifePulse'])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

    {{-- Header --}}
    <div class="bg-gradient-to-r from-indigo-950/70 via-slate-900 to-slate-900 border border-indigo-800/40 rounded-2xl p-6 sm:p-8 shadow-xl">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-white tracking-tight">Blood Unit Allocation</h1>
                <p class="text-sm text-slate-400 mt-1">Reserve units against requests, verify collection via 6-digit OTP, and auto-release uncollected units after 4 hours.</p>
            </div>
            <a href="{{ route('dashboard') }}" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold border border-slate-700 transition text-center">
                ← Dashboard
            </a>
        </div>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-slate-900/80 border border-indigo-500/30 rounded-2xl p-5">
            <span class="text-xs text-slate-400 font-medium block">Active Reservations</span>
            <div class="mt-1 flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-indigo-400"></span>
                <span class="text-xl font-extrabold text-indigo-400">{{ $stats['active_reservations'] }}</span>
            </div>
        </div>
        <div class="bg-slate-900/80 border border-emerald-500/30 rounded-2xl p-5">
            <span class="text-xs text-slate-400 font-medium block">Collected Today</span>
            <div class="mt-1 flex items-center gap-2">
                <span class="text-xl font-extrabold text-emerald-400">{{ $stats['collected_today'] }}</span>
            </div>
        </div>
        <div class="bg-slate-900/80 border border-amber-500/30 rounded-2xl p-5">
            <span class="text-xs text-slate-400 font-medium block">Due for Release</span>
            <div class="mt-1 flex items-center gap-2">
                <span class="text-xl font-extrabold text-amber-400">{{ $stats['due_for_release'] }}</span>
            </div>
        </div>
        <div class="bg-slate-900/80 border border-slate-700 rounded-2xl p-5">
            <span class="text-xs text-slate-400 font-medium block">Released Total</span>
            <div class="mt-1 flex items-center gap-2">
                <span class="text-xl font-extrabold text-slate-400">{{ $stats['released_total'] }}</span>
            </div>
        </div>
    </div>

    {{-- Units Due for Auto-Release Banner --}}
    @if ($dueForRelease->isNotEmpty())
    <div class="bg-amber-950/40 border border-amber-500/40 rounded-2xl p-5 mb-0">
        <div class="flex items-center gap-3 mb-3">
            <span class="text-lg">⏰</span>
            <h2 class="text-base font-bold text-amber-300">Units Due for Auto-Release (4-hour window elapsed)</h2>
        </div>
        <form method="POST" action="{{ route('allocation.auto-release') }}" class="inline">
            @csrf
            <button type="submit" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-500 text-white text-xs font-bold shadow-sm transition">
                Release All Due Units
            </button>
        </form>
        <div class="mt-3 text-xs text-amber-200/70">
            {{ $dueForRelease->count() }} uncollected unit(s) are past their 4-hour collection window and will return to available inventory.
        </div>
    </div>
    @endif

    {{-- Allocations Table --}}
    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-sm">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-bold text-white">Active Reservations</h2>
            <span class="text-xs text-slate-500">Page {{ $allocations->currentPage() }} of {{ $allocations->lastPage() }}</span>
        </div>

        @if ($allocations->isEmpty())
            <div class="text-center py-12 text-slate-500">
                <span class="text-3xl block mb-2">🩸</span>
                <p class="text-sm">No active unit reservations.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-800 text-left text-xs text-slate-500 uppercase tracking-wider">
                            <th class="pb-3 pr-4">Unit / Serial</th>
                            <th class="pb-3 pr-4">Group / Component</th>
                            <th class="pb-3 pr-4">Request</th>
                            <th class="pb-3 pr-4">Status</th>
                            <th class="pb-3 pr-4">Reserved At</th>
                            <th class="pb-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        @foreach ($allocations as $alloc)
                            <tr class="hover:bg-slate-800/30 transition">
                                <td class="py-3 pr-4">
                                    <span class="font-semibold text-white">{{ $alloc->bag_serial_number }}</span>
                                </td>
                                <td class="py-3 pr-4 text-slate-400 text-xs">
                                    {{ $alloc->blood_group }} · {{ $alloc->component_type }}
                                </td>
                                <td class="py-3 pr-4 text-slate-400 text-xs">
                                    Request #{{ $alloc->blood_request_id }}
                                </td>
                                <td class="py-3 pr-4">
                                    <span class="px-2 py-1 rounded-lg
                                        @if ($alloc->status === \App\Models\Member4_Reehay\BloodUnitAllocation::STATUS_RESERVED) bg-indigo-500/10 text-indigo-400
                                        @elseif ($alloc->status === \App\Models\Member4_Reehay\BloodUnitAllocation::STATUS_COLLECTED) bg-emerald-500/10 text-emerald-400
                                        @elseif ($alloc->status === \App\Models\Member4_Reehay\BloodUnitAllocation::STATUS_RELEASED) bg-slate-500/10 text-slate-400
                                        @else bg-red-500/10 text-red-400
                                        @endif
                                    text-xs font-bold uppercase">
                                        {{ $alloc->status }}
                                    </span>
                                </td>
                                <td class="py-3 pr-4 text-slate-400 text-xs">
                                    {{ $alloc->created_at->format('M d, H:i') }}
                                </td>
                                <td class="py-3">
                                    @if ($alloc->status === \App\Models\Member4_Reehay\BloodUnitAllocation::STATUS_RESERVED)
                                        <form method="POST" action="{{ route('allocation.otp', ['allocationId' => $alloc->id]) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-[10px] font-bold transition mr-1">
                                                Generate OTP
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4 flex justify-center">
                {{ $allocations->links() }}
            </div>
        @endif
    </div>

</div>
@endsection