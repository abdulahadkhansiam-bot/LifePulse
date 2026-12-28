@extends('layouts.app', ['title' => 'Donor Reliability Detail - LifePulse'])

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <a href="{{ route('reliability.index') }}" class="text-xs font-semibold text-slate-400 hover:text-white">&larr; Back to Reliability Index</a>
            <h1 class="text-2xl font-extrabold text-white mt-1">{{ $donor->name }} &mdash; Reliability Profile</h1>
            <p class="text-xs text-slate-400">Blood Group: <span class="text-red-400 font-bold">{{ $donor->blood_group ?? 'N/A' }}</span> &bull; Tier: <span class="text-blue-300 font-bold">{{ $tierInfo['label'] }}</span> ({{ $tierInfo['multiplier'] }} priority)</p>
        </div>
        <form method="POST" action="{{ route('reliability.recalculate', $donor->id) }}">
            @csrf
            <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold transition">
                Recalculate from History
            </button>
        </form>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4 col-span-2 md:col-span-1">
            <span class="text-[11px] text-slate-400 block">Score</span>
            <span class="text-3xl font-extrabold text-white">{{ $snapshot->score }}</span>
            <span class="text-xs text-slate-500">/100</span>
        </div>
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4">
            <span class="text-[11px] text-slate-400 block">Completed</span>
            <span class="text-2xl font-bold text-emerald-400">{{ $snapshot->total_completed }}</span>
        </div>
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4">
            <span class="text-[11px] text-slate-400 block">Accepted</span>
            <span class="text-2xl font-bold text-blue-400">{{ $snapshot->total_accepted }}</span>
        </div>
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4">
            <span class="text-[11px] text-slate-400 block">Cancelled</span>
            <span class="text-2xl font-bold text-amber-400">{{ $snapshot->total_cancelled }}</span>
        </div>
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4">
            <span class="text-[11px] text-slate-400 block">No-Shows</span>
            <span class="text-2xl font-bold text-red-400">{{ $snapshot->total_no_show }}</span>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        @if ($isStaff)
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6">
                <h2 class="text-base font-bold text-white mb-3">Record Reliability Event</h2>
                <form method="POST" action="{{ route('reliability.events.store', $donor->id) }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Event Type</label>
                        <select name="event_type" required class="w-full rounded-xl bg-slate-950 border border-slate-700 text-slate-200 text-xs px-3 py-2">
                            @foreach ($eventLabels as $key => $label)
                                <option value="{{ $key }}">{{ $label }} ({{ $eventWeights[$key] > 0 ? '+' . $eventWeights[$key] : $eventWeights[$key] }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Custom Delta (optional; required for manual)</label>
                        <input type="number" name="score_delta" min="-50" max="50" placeholder="e.g. -5 or 10" class="w-full rounded-xl bg-slate-950 border border-slate-700 text-slate-200 text-xs px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Reason / Notes</label>
                        <textarea name="reason" rows="2" placeholder="Explain event context..." class="w-full rounded-xl bg-slate-950 border border-slate-700 text-slate-200 text-xs px-3 py-2"></textarea>
                    </div>
                    <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold transition">
                        Record Event
                    </button>
                </form>
            </div>
        @endif

        <div class="{{ $isStaff ? 'lg:col-span-2' : 'lg:col-span-3' }} bg-slate-900 border border-slate-800 rounded-2xl p-6">
            <h2 class="text-base font-bold text-white mb-4">Audit Event History</h2>
            @if ($events->isEmpty())
                <div class="p-6 text-center rounded-xl bg-slate-950/60 border border-slate-800 text-xs text-slate-400">
                    No events recorded for this donor yet.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="text-slate-400 border-b border-slate-800 uppercase text-[10px]">
                            <tr>
                                <th class="py-2 pr-3">Event</th>
                                <th class="py-2 pr-3">Delta</th>
                                <th class="py-2 pr-3">Change</th>
                                <th class="py-2 pr-3">Recorded By</th>
                                <th class="py-2">Time</th>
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
                                    <td class="py-2.5 pr-3 text-slate-400">{{ $event->recorder?->name ?? 'System' }}</td>
                                    <td class="py-2.5 text-slate-400 whitespace-nowrap">{{ $event->created_at?->format('d M Y H:i') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
