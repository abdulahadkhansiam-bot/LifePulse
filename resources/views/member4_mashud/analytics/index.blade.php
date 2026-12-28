@extends('layouts.app', ['title' => 'Performance Analytics - LifePulse'])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

    {{-- Header --}}
    <div class="bg-gradient-to-r from-slate-950/70 via-slate-900 to-slate-900 border border-slate-800/40 rounded-2xl p-6 sm:p-8 shadow-xl">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-white tracking-tight">Performance Analytics</h1>
                <p class="text-sm text-slate-400 mt-1">Demand vs. supply by blood group, average emergency fulfillment time, and unit wastage percentage.</p>
            </div>
            <form method="GET" action="{{ route('analytics.index') }}" class="flex items-center gap-2">
                <label class="text-xs text-slate-400 mr-2">Period:</label>
                <select name="period" id="period" onchange="this.form.submit()"
                    class="bg-slate-950 border border-slate-700 rounded-xl px-2 py-1.5 text-xs text-white focus:border-slate-500 focus:outline-none transition">
                    <option value="7" {{ $periodDays === 7 ? 'selected' : '' }}>7 Days</option>
                    <option value="30" {{ $periodDays === 30 ? 'selected' : '' }}>30 Days</option>
                    <option value="90" {{ $periodDays === 90 ? 'selected' : '' }}>90 Days</option>
                </select>
            </form>
        </div>
    </div>

    {{-- KPI Stats --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-slate-900/80 border border-slate-700 rounded-2xl p-5">
            <span class="text-xs text-slate-400 font-medium block">Total Requests</span>
            <div class="mt-1 flex items-center gap-2">
                <span class="text-xl font-extrabold text-white">{{ $stats['total_requests'] }}</span>
            </div>
        </div>
        <div class="bg-slate-900/80 border border-slate-700 rounded-2xl p-5">
            <span class="text-xs text-slate-400 font-medium block">Fulfilled Requests</span>
            <div class="mt-1 flex items-center gap-2">
                <span class="text-xl font-extrabold text-emerald-400">{{ $stats['fulfilled_requests'] }}</span>
            </div>
        </div>
        <div class="bg-slate-900/80 border border-slate-700 rounded-2xl p-5">
            <span class="text-xs text-slate-400 font-medium block">Avg Emergency Fulfillment</span>
            <div class="mt-1 flex items-center gap-2">
                <span class="text-xl font-extrabold text-indigo-400">{{ $stats['avg_emergency_fulfillment_hours'] }} hrs</span>
            </div>
        </div>
        <div class="bg-slate-900/80 border border-slate-700 rounded-2xl p-5">
            <span class="text-xs text-slate-400 font-medium block">Unit Wastage %</span>
            <div class="mt-1 flex items-center gap-2">
                <span class="text-xl font-extrabold text-red-400">{{ $stats['unit_wastage_percent'] }}%</span>
            </div>
        </div>
    </div>

    {{-- Demand vs Supply by Blood Group --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-sm">
            <h2 class="text-base font-bold text-white mb-4">Demand vs. Supply by Blood Group</h2>
            <div class="space-y-4">
                @php
                    $bloodGroups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
                @endphp
                @foreach ($bloodGroups as $bg)
                    @php
                        $demand = $demandByGroup[$bg]['demand'] ?? 0;
                        $fulfilled = $demandByGroup[$bg]['fulfilled'] ?? 0;
                        $supplyMl = $supplyByGroup[$bg] ?? 0;
                    @endphp
                    <div>
                        <div class="flex items-center justify-between mb-1 text-xs">
                            <span class="font-semibold text-white uppercase">{{ $bg }}</span>
                            <span class="text-slate-400">{{ $demand }} demanded · {{ $fulfilled }} fulfilled</span>
                        </div>
                        <div class="w-full bg-slate-800 rounded-full h-3 overflow-hidden">
                            @php $pct = $demand > 0 ? min(100, round(($fulfilled / $demand) * 100)) : 100; @endphp
                            <div class="bg-emerald-500 h-3 rounded-full" style="width: {{ $pct }}%"></div>
                        </div>
                        <div class="flex justify-between mt-1 text-[10px] text-slate-500">
                            <span>Supply: {{ $supplyMl }} ml available</span>
                            <span>Fulfillment: {{ $pct }}%</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Emergency Trend Chart (simple bar) --}}
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-sm">
            <h2 class="text-base font-bold text-white mb-4">Emergency Requests (Last 14 Days)</h2>
            <div class="flex items-end gap-2 h-48">
                @php $maxCount = max(1, ...array_column($emergencyTrend, 'count')); @endphp
                @foreach ($emergencyTrend as $day)
                    @php $height = $maxCount > 0 ? round(($day['count'] / $maxCount) * 100) : 0; @endphp
                    <div class="flex-1 flex flex-col items-center justify-end gap-1 text-[10px]">
                        <div class="w-full bg-indigo-500/20 rounded-t-xl" style="height: {{ $height }}%"></div>
                        <div class="w-full bg-indigo-500 rounded-t-xl" style="height: {{ $height }}%"></div>
                        <span class="text-slate-500">{{ $day['label'] }}</span>
                        <span class="text-xs font-semibold text-indigo-400">{{ $day['count'] }}</span>
                    </div>
                @endforeach
            </div>
            <p class="text-xs text-slate-500 mt-3 text-center">Emergency requests created per day.</p>
        </div>
    </div>

    {{-- Regional Demand --}}
    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-sm">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-bold text-white">Regional Demand (Top Cities)</h2>
            <span class="text-xs text-slate-500">By request volume, last {{ $periodDays }} days</span>
        </div>

        @if (empty($regionalDemand))
            <div class="text-center py-8 text-slate-500">No regional demand data available.</div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-800 text-left text-xs text-slate-500 uppercase tracking-wider">
                            <th class="pb-3 pr-4">Rank</th>
                            <th class="pb-3 pr-4">City</th>
                            <th class="pb-3 pr-4">Requests</th>
                            <th class="pb-3">Demand Level</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        @php $rank = 1; @endphp
                        @foreach ($regionalDemand as $city)
                            <tr class="hover:bg-slate-800/30 transition">
                                <td class="py-3 pr-4 text-slate-400 text-xs">{{ $rank++ }}</td>
                                <td class="py-3 pr-4 text-slate-400 text-xs font-medium">{{ $city['city'] }}</td>
                                <td class="py-3 pr-4 text-slate-400 text-xs">{{ $city['count'] }}</td>
                                <td class="py-3">
                                    <div class="w-full bg-slate-800 rounded-full h-2">
                                        @php $width = min(100, $city['count'] * 10); @endphp
                                        <div class="bg-red-500 h-2 rounded-full" style="width: {{ $width }}%"></div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

</div>
@endsection