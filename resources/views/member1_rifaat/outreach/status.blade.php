@extends('layouts.app', ['title' => 'Batch Outreach Management - LifePulse'])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white tracking-tight">Batch Outreach Management</h1>
            <p class="text-xs text-slate-400 mt-1">Dispatch donor notifications in prioritized batches with one-click Accept/Decline action tokens and automatic timeout escalation</p>
        </div>

        <div class="flex items-center gap-2">
            <form method="POST" action="{{ route('outreach.process-timeouts') }}">
                @csrf
                <button type="submit" class="px-4 py-2 bg-amber-600 hover:bg-amber-500 text-white font-bold text-xs rounded-xl shadow-md shadow-amber-600/20 transition">
                    Sweep &amp; Auto-Escalate Timeouts
                </button>
            </form>
            <a href="{{ route('dashboard') }}" class="px-3.5 py-2 bg-slate-900 border border-slate-800 text-slate-400 hover:text-white font-semibold text-xs rounded-xl transition">
                &larr; Dashboard
            </a>
        </div>
    </div>

    <!-- Summary Metrics -->
    <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4">
            <span class="text-[11px] text-slate-400 block">Active Batches</span>
            <span class="text-2xl font-extrabold font-mono text-amber-400 mt-1 block">{{ $stats['dispatched_batches'] }}</span>
        </div>
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4">
            <span class="text-[11px] text-slate-400 block">Completed Batches</span>
            <span class="text-2xl font-extrabold font-mono text-emerald-400 mt-1 block">{{ $stats['completed_batches'] }}</span>
        </div>
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4">
            <span class="text-[11px] text-slate-400 block">Timed Out / Escalated</span>
            <span class="text-2xl font-extrabold font-mono text-red-400 mt-1 block">{{ $stats['timed_out_batches'] }}</span>
        </div>
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4">
            <span class="text-[11px] text-slate-400 block">Accepted Tokens</span>
            <span class="text-2xl font-extrabold font-mono text-emerald-400 mt-1 block">{{ $stats['accepted_responses'] }}</span>
        </div>
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4">
            <span class="text-[11px] text-slate-400 block">Pending Tokens</span>
            <span class="text-2xl font-extrabold font-mono text-blue-400 mt-1 block">{{ $stats['pending_responses'] }}</span>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Dispatch Batch Form -->
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-sm space-y-4 h-fit">
            <div class="pb-3 border-b border-slate-800">
                <h2 class="text-sm font-bold text-white">Dispatch Prioritized Batch</h2>
                <p class="text-[11px] text-slate-400">Ranks eligible, exact/compatible, and nearby uncontacted donors</p>
            </div>

            <form method="POST" action="{{ route('outreach.dispatch') }}" class="space-y-4 text-xs">
                @csrf

                <div>
                    <label class="text-[11px] text-slate-400 block mb-1">Open Blood Request</label>
                    <select name="blood_request_id" required class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white">
                        @forelse ($activeRequests as $req)
                            <option value="{{ $req->id }}">
                                #{{ $req->id }} &bull; {{ $req->blood_group }} &bull; {{ $req->patient_name }} ({{ $req->units_fulfilled }}/{{ $req->units_needed }} units)
                            </option>
                        @empty
                            <option value="" disabled selected>No open blood requests available</option>
                        @endforelse
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-[11px] text-slate-400 block mb-1">Donors Per Batch</label>
                        <input type="number" name="batch_size" min="1" max="50" value="5" required class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white font-mono">
                    </div>
                    <div>
                        <label class="text-[11px] text-slate-400 block mb-1">Timeout (Minutes)</label>
                        <input type="number" name="timeout_minutes" min="1" max="240" value="15" required class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white font-mono">
                    </div>
                </div>

                <div>
                    <label class="text-[11px] text-slate-400 block mb-1">Dispatch Notes (Optional)</label>
                    <input type="text" name="notes" placeholder="e.g. Priority surgical theatre allocation" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white">
                </div>

                <button type="submit" {{ $activeRequests->isEmpty() ? 'disabled' : '' }} class="w-full py-2.5 bg-red-600 hover:bg-red-500 disabled:opacity-40 text-white font-bold text-xs rounded-xl shadow-md shadow-red-600/20 transition">
                    Dispatch Donor Batch
                </button>
            </form>
        </div>

        <!-- Batch History & Token Tracker -->
        <div class="lg:col-span-2 space-y-4">
            @forelse ($batches as $batch)
                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-sm space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-800">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-sm font-bold text-white">Batch #{{ $batch->batch_number }}</span>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase
                                    @if ($batch->status === 'completed') bg-emerald-500/15 text-emerald-400
                                    @elseif ($batch->status === 'dispatched') bg-amber-500/15 text-amber-300
                                    @elseif ($batch->status === 'timed_out') bg-red-500/15 text-red-400
                                    @else bg-slate-800 text-slate-300 @endif">
                                    {{ str_replace('_', ' ', $batch->status) }}
                                </span>
                                @if ($batch->bloodRequest)
                                    <span class="px-2 py-0.5 rounded bg-red-600/20 text-red-400 text-[10px] font-bold">
                                        {{ $batch->bloodRequest->blood_group }} &bull; {{ $batch->bloodRequest->patient_name }}
                                    </span>
                                @endif
                            </div>
                            <p class="text-[11px] text-slate-400 mt-1">
                                Dispatched {{ $batch->dispatched_at?->diffForHumans() }} &bull;
                                Expires: <span class="font-mono text-slate-300">{{ $batch->expires_at?->format('M d, H:i') }}</span>
                                @if ($batch->notes)
                                    &bull; {{ $batch->notes }}
                                @endif
                            </p>
                        </div>

                        @if ($batch->status === 'dispatched')
                            <form method="POST" action="{{ route('outreach.escalate', $batch->id) }}">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 bg-amber-600/20 hover:bg-amber-600/30 text-amber-300 border border-amber-500/30 rounded-xl text-[11px] font-bold transition">
                                    Escalate to Next Batch
                                </button>
                            </form>
                        @endif
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-slate-800 text-slate-400 text-[11px] uppercase">
                                    <th class="py-2 px-2">Rank</th>
                                    <th class="py-2 px-2">Donor</th>
                                    <th class="py-2 px-2">Match</th>
                                    <th class="py-2 px-2">Status</th>
                                    <th class="py-2 px-2 text-right">One-Click Action Token</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800/60">
                                @foreach ($batch->responses as $resp)
                                    <tr>
                                        <td class="py-2 px-2 font-mono text-slate-400">#{{ $resp->priority_rank }}</td>
                                        <td class="py-2 px-2 font-semibold text-white">
                                            {{ $resp->donor?->name ?? 'Donor' }}
                                            <span class="text-[10px] text-red-400 font-bold ml-1">{{ $resp->donor?->blood_group }}</span>
                                        </td>
                                        <td class="py-2 px-2">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $resp->match_type === 'exact' ? 'bg-emerald-500/15 text-emerald-400' : 'bg-blue-500/15 text-blue-300' }}">
                                                {{ $resp->match_type }}
                                            </span>
                                        </td>
                                        <td class="py-2 px-2">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase
                                                @if ($resp->status === 'accepted') bg-emerald-500/15 text-emerald-400
                                                @elseif ($resp->status === 'declined') bg-amber-500/15 text-amber-300
                                                @elseif ($resp->status === 'expired') bg-slate-800 text-slate-500
                                                @else bg-blue-500/15 text-blue-300 @endif">
                                                {{ $resp->status }}
                                            </span>
                                        </td>
                                        <td class="py-2 px-2 text-right">
                                            @if ($resp->status === 'pending' && ! $resp->isTokenExpired())
                                                <div class="inline-flex items-center gap-1.5">
                                                    <a href="{{ route('outreach.respond', ['token' => $resp->action_token, 'decision' => 'accept']) }}" class="px-2.5 py-1 rounded bg-emerald-600 hover:bg-emerald-500 text-white text-[10px] font-bold transition">
                                                        Accept
                                                    </a>
                                                    <a href="{{ route('outreach.respond', ['token' => $resp->action_token, 'decision' => 'decline']) }}" class="px-2.5 py-1 rounded bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700 text-[10px] font-bold transition">
                                                        Decline
                                                    </a>
                                                </div>
                                            @else
                                                <span class="font-mono text-[10px] text-slate-500">
                                                    {{ $resp->responded_at ? $resp->responded_at->diffForHumans() : 'Token closed' }}
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @empty
                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-10 text-center text-slate-500 text-xs">
                    No outreach batches dispatched yet. Select an open blood request on the left to dispatch Batch #1.
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
