@extends('layouts.app', ['title' => 'Donor Reliability Score - LifePulse'])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
    <div class="bg-gradient-to-r from-blue-950/70 via-slate-900 to-slate-900 border border-slate-800 rounded-2xl p-6 sm:p-8 flex flex-col md:flex-row md:items-center justify-between gap-6 shadow-xl">
        <div>
            <span class="px-2.5 py-0.5 rounded-full bg-blue-600/20 border border-blue-500/30 text-blue-300 font-bold uppercase text-[10px] tracking-wider">
                Feature R13 &bull; Donor Trust Index
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight mt-2">Donor Reliability Score</h1>
            <p class="text-sm text-slate-400 mt-1">
                Dynamic 0&ndash;100 trust score reflecting completed donations, outreach responsiveness, and appointment attendance.
            </p>
        </div>

        <form method="POST" action="{{ route('reliability.recalculate', $user->id) }}">
            @csrf
            <button type="submit" class="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold shadow-md shadow-blue-600/20 transition">
                Recalculate My Score
            </button>
        </form>
    </div>

    <!-- Personal Score Overview -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5">
            <span class="text-xs text-slate-400 font-medium block">Your Reliability Score</span>
            <div class="mt-2 flex items-end gap-2">
                <span class="text-4xl font-extrabold text-white">{{ $snapshot->score }}</span>
                <span class="text-sm text-slate-500 mb-1">/ 100</span>
            </div>
            <div class="w-full h-2 rounded-full bg-slate-800 mt-3 overflow-hidden">
                <div class="h-full bg-gradient-to-r from-blue-500 to-emerald-400" style="width: {{ $snapshot->score }}%"></div>
            </div>
        </div>

        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5">
            <span class="text-xs text-slate-400 font-medium block">Standing Tier</span>
            <div class="mt-2 text-2xl font-extrabold text-blue-400">{{ $tierInfo['label'] }}</div>
            <span class="text-[11px] text-slate-400 mt-1 block">Match Priority: <strong class="text-white">{{ $tierInfo['multiplier'] }}</strong></span>
        </div>

        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5">
            <span class="text-xs text-slate-400 font-medium block">Completed / Accepted</span>
            <div class="mt-2 text-2xl font-extrabold text-emerald-400">{{ $snapshot->total_completed }} / {{ $snapshot->total_accepted }}</div>
            <span class="text-[11px] text-slate-400 mt-1 block">
                Acceptance Rate: {{ $snapshot->acceptanceRate() !== null ? $snapshot->acceptanceRate() . '%' : 'N/A' }}
            </span>
        </div>

        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5">
            <span class="text-xs text-slate-400 font-medium block">No-Shows / Cancelled</span>
            <div class="mt-2 text-2xl font-extrabold text-amber-400">{{ $snapshot->total_no_show }} / {{ $snapshot->total_cancelled }}</div>
            <span class="text-[11px] text-slate-400 mt-1 block">
                Avg Response: {{ $snapshot->avg_response_minutes !== null ? $snapshot->avg_response_minutes . ' min' : 'N/A' }}
            </span>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Scoring Rules -->
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6">
            <h2 class="text-base font-bold text-white mb-3">Scoring Weights</h2>
            <ul class="space-y-2 text-xs">
                @foreach ($eventWeights as $key => $weight)
                    @continue($key === 'manual_adjustment')
                    <li class="flex items-center justify-between py-1.5 border-b border-slate-800/70">
                        <span class="text-slate-300">{{ $eventLabels[$key] ?? $key }}</span>
                        <span class="font-mono font-bold {{ $weight > 0 ? 'text-emerald-400' : ($weight < 0 ? 'text-red-400' : 'text-slate-400') }}">
                            {{ $weight > 0 ? '+' . $weight : $weight }}
                        </span>
                    </li>
                @endforeach
            </ul>
            <p class="text-[11px] text-slate-500 mt-3">Base score starts at 50 and is always clamped between 0 and 100.</p>
        </div>

        <!-- Personal Event Ledger -->
        <div class="lg:col-span-2 bg-slate-900 border border-slate-800 rounded-2xl p-6">
            <h2 class="text-base font-bold text-white mb-4">Your Reliability Event Ledger</h2>
            @if ($events->isEmpty())
                <div class="p-8 text-center rounded-xl bg-slate-950/60 border border-slate-800 text-xs text-slate-400">
                    No reliability events recorded yet. Complete donations or respond to outreach requests to boost your score.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="text-slate-400 border-b border-slate-800 uppercase text-[10px]">
                            <tr>
                                <th class="py-2 pr-3">Event</th>
                                <th class="py-2 pr-3">Delta</th>
                                <th class="py-2 pr-3">Score</th>
                                <th class="py-2">Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/70">
                            @foreach ($events as $event)
                                <tr>
                                    <td class="py-2.5 pr-3">
                                        <div class="font-semibold text-white">{{ $event->label() }}</div>
                                        @if ($event->reason)
                                            <div class="text-[11px] text-slate-400">{{ $event->reason }}</div>
                                        @endif
                                    </td>
                                    <td class="py-2.5 pr-3 font-mono font-bold {{ $event->score_delta > 0 ? 'text-emerald-400' : ($event->score_delta < 0 ? 'text-red-400' : 'text-slate-400') }}">
                                        {{ $event->score_delta > 0 ? '+' . $event->score_delta : $event->score_delta }}
                                    </td>
                                    <td class="py-2.5 pr-3 text-slate-300">{{ $event->score_before }} &rarr; <strong class="text-white">{{ $event->score_after }}</strong></td>
                                    <td class="py-2.5 text-slate-400 whitespace-nowrap">{{ $event->created_at?->format('d M Y H:i') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <!-- Staff View: Donor Reliability Rankings -->
    @if ($isStaff)
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-white">Donor Reliability Rankings</h2>
                    <p class="text-xs text-slate-400">Hospital &amp; admin view for prioritizing dependable donors during outreach.</p>
                </div>
                <form method="GET" action="{{ route('reliability.index') }}" class="flex items-center gap-2">
                    <select name="blood_group" class="rounded-xl bg-slate-950 border border-slate-700 text-slate-200 text-xs px-3 py-1.5">
                        <option value="">All Blood Groups</option>
                        @foreach ($bloodGroups as $bg)
                            <option value="{{ $bg }}" {{ $selectedGroup === $bg ? 'selected' : '' }}>{{ $bg }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold border border-slate-700 transition">Filter</button>
                </form>
            </div>

            @if ($rankings->isEmpty())
                <div class="p-6 text-center rounded-xl bg-slate-950/60 border border-slate-800 text-xs text-slate-400">
                    No donor reliability snapshots found for the selected filter.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="text-slate-400 border-b border-slate-800 uppercase text-[10px]">
                            <tr>
                                <th class="py-2 pr-3">Rank</th>
                                <th class="py-2 pr-3">Donor</th>
                                <th class="py-2 pr-3">Blood Group</th>
                                <th class="py-2 pr-3">Score</th>
                                <th class="py-2 pr-3">Tier</th>
                                <th class="py-2 pr-3">Completed / No-Shows</th>
                                <th class="py-2 text-right">Details</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/70">
                            @foreach ($rankings as $idx => $row)
                                @continue(! $row->donor)
                                <tr>
                                    <td class="py-2.5 pr-3 font-bold text-slate-400">#{{ $idx + 1 }}</td>
                                    <td class="py-2.5 pr-3 font-semibold text-white">{{ $row->donor->name }}</td>
                                    <td class="py-2.5 pr-3 font-bold text-red-400">{{ $row->donor->blood_group ?? 'N/A' }}</td>
                                    <td class="py-2.5 pr-3 font-extrabold text-white">{{ $row->score }}/100</td>
                                    <td class="py-2.5 pr-3 text-blue-300 font-semibold">{{ $row->tier_info['label'] }}</td>
                                    <td class="py-2.5 pr-3 text-slate-300">{{ $row->total_completed }} / {{ $row->total_no_show }}</td>
                                    <td class="py-2.5 text-right">
                                        <a href="{{ route('reliability.show', $row->donor->id) }}" class="text-xs font-bold text-blue-400 hover:text-blue-300">Manage &rarr;</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif
</div>
@endsection
