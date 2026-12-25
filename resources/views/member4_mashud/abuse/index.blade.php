@extends('layouts.app', ['title' => 'Fraud Moderation - LifePulse'])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

    {{-- Header --}}
    <div class="bg-gradient-to-r from-red-950/70 via-slate-900 to-slate-900 border border-red-800/40 rounded-2xl p-6 sm:p-8 shadow-xl">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-white tracking-tight">Spam &amp; Fraud Moderation</h1>
                <p class="text-sm text-slate-400 mt-1">Heuristic rules engine flags duplicate patient requests and suspicious posting frequencies for admin review.</p>
            </div>
            <form method="POST" action="{{ route('abuse.scan') }}" class="inline">
                @csrf
                <button type="submit" class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-500 text-white text-xs font-bold shadow-md shadow-red-600/30 transition flex items-center gap-1.5">
                    <span>🔍</span> <span>Run Heuristic Scan</span>
                </button>
            </form>
        </div>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-slate-900/80 border border-red-500/30 rounded-2xl p-5">
            <span class="text-xs text-slate-400 font-medium block">Open Flags</span>
            <div class="mt-1 flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-red-400 animate-pulse"></span>
                <span class="text-xl font-extrabold text-red-400">{{ $stats['open_flags'] }}</span>
            </div>
        </div>
        <div class="bg-slate-900/80 border border-orange-500/30 rounded-2xl p-5">
            <span class="text-xs text-slate-400 font-medium block">Critical Open</span>
            <div class="mt-1 flex items-center gap-2">
                <span class="text-xl font-extrabold text-orange-400">{{ $stats['critical_open'] }}</span>
            </div>
        </div>
        <div class="bg-slate-900/80 border border-slate-700 rounded-2xl p-5">
            <span class="text-xs text-slate-400 font-medium block">Dismissed</span>
            <div class="mt-1 flex items-center gap-2">
                <span class="text-xl font-extrabold text-slate-400">{{ $stats['dismissed'] }}</span>
            </div>
        </div>
        <div class="bg-slate-900/80 border border-emerald-500/30 rounded-2xl p-5">
            <span class="text-xs text-slate-400 font-medium block">Actioned</span>
            <div class="mt-1 flex items-center gap-2">
                <span class="text-xl font-extrabold text-emerald-400">{{ $stats['actioned'] }}</span>
            </div>
        </div>
    </div>

    {{-- Flags Table --}}
    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-sm">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-bold text-white">Open Abuse Flags</h2>
            <span class="text-xs text-slate-500">Sorted by severity (critical first)</span>
        </div>

        @if ($flags->isEmpty())
            <div class="text-center py-12 text-slate-500">
                <span class="text-3xl block mb-2">🛡️</span>
                <p class="text-sm">No abuse flags to moderate.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-800 text-left text-xs text-slate-500 uppercase tracking-wider">
                            <th class="pb-3 pr-4">Severity</th>
                            <th class="pb-3 pr-4">Type</th>
                            <th class="pb-3 pr-4">User</th>
                            <th class="pb-3 pr-4">Reason</th>
                            <th class="pb-3 pr-4">Created</th>
                            <th class="pb-3">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        @foreach ($flags as $flag)
                            <tr class="hover:bg-slate-800/30 transition {{ $flag->isCritical() ? 'bg-red-950/10' : '' }}">
                                <td class="py-3 pr-4">
                                    <span class="px-2 py-1 rounded-lg
                                        @if ($flag->severity === \App\Models\Member4_Mashud\AbuseFlag::SEVERITY_CRITICAL) bg-red-500/10 text-red-400
                                        @elseif ($flag->severity === \App\Models\Member4_Mashud\AbuseFlag::SEVERITY_WARNING) bg-amber-500/10 text-amber-400
                                        @else bg-slate-500/10 text-slate-400
                                        @endif
                                    text-xs font-bold uppercase">
                                        {{ $flag->severityLabel() }}
                                    </span>
                                </td>
                                <td class="py-3 pr-4 text-slate-400 text-xs capitalize">
                                    {{ str_replace('_', ' ', $flag->flag_type) }}
                                </td>
                                <td class="py-3 pr-4 text-slate-400 text-xs">
                                    {{ $flag->user->name ?? 'Unknown' }}
                                    <br>
                                    <span class="text-[10px] text-slate-500">{{ $flag->user->email }}</span>
                                </td>
                                <td class="py-3 pr-4 text-slate-300 text-xs max-w-xs truncate">
                                    {{ $flag->reason }}
                                </td>
                                <td class="py-3 pr-4 text-slate-400 text-xs">
                                    {{ $flag->created_at->format('M d, H:i') }}
                                </td>
                                <td class="py-3">
                                    @if ($flag->isOpen())
                                        <form method="POST" action="{{ route('abuse.review', ['flagId' => $flag->id]) }}" class="inline mr-1">
                                            @csrf
                                            <input type="hidden" name="status" value="dismissed">
                                            <input type="hidden" name="admin_notes" value="Reviewed and dismissed.">
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 text-[10px] font-bold border border-slate-700 transition">
                                                Dismiss
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('abuse.review', ['flagId' => $flag->id]) }}" class="inline">
                                            @csrf
                                            <input type="hidden" name="status" value="actioned">
                                            <input type="hidden" name="admin_notes" value="Reviewed and actioned.">
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-[10px] font-bold transition">
                                                Actioned
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-xs text-slate-500 capitalize">{{ $flag->status }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4 flex justify-center">
                {{ $flags->links() }}
            </div>
        @endif
    </div>

    {{-- Heuristic Info --}}
    <div class="bg-slate-950/50 border border-slate-800 rounded-xl p-4">
        <h3 class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Detection Rules</h3>
        <ul class="text-sm text-slate-400 space-y-1 list-disc list-inside">
            <li><strong>Duplicate requests:</strong> {{ \App\Models\Member4_Mashud\AbuseFlag::DUPLICATE_WINDOW_DAYS }} days — two or more similar patient requests (same blood group, component, hospital) within the window are flagged.</li>
            <li><strong>High posting frequency:</strong> More than {{ \App\Models\Member4_Mashud\AbuseFlag::HIGH_FREQUENCY_MAX_PER_DAY }} patient requests in a single day triggers a warning (10+ is critical).</li>
        </ul>
    </div>

</div>
@endsection