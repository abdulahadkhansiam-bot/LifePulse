@extends('layouts.app', ['title' => 'Clinical Donor Screening - LifePulse'])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

    {{-- Header --}}
    <div class="bg-gradient-to-r from-emerald-950/70 via-slate-900 to-slate-900 border border-emerald-800/40 rounded-2xl p-6 sm:p-8 shadow-xl">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-white tracking-tight">Clinical Donor Screening</h1>
                <p class="text-sm text-slate-400 mt-1">Record donor vitals and enforce temporary or permanent deferral dates with automated eligibility resets.</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('screening.resets') }}" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-500 text-white text-xs font-bold shadow-md transition text-center">
                    ⏰ Pending Resets ({{ $stats['pending_resets'] }})
                </a>
                <a href="{{ route('dashboard') }}" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold border border-slate-700 transition text-center">
                    ← Dashboard
                </a>
            </div>
        </div>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-slate-900/80 border border-emerald-500/30 rounded-2xl p-5">
            <span class="text-xs text-slate-400 font-medium block">Total Screenings</span>
            <div class="mt-1 flex items-center gap-2">
                <span class="text-xl font-extrabold text-white">{{ $stats['total_screenings'] }}</span>
            </div>
        </div>
        <div class="bg-slate-900/80 border border-amber-500/30 rounded-2xl p-5">
            <span class="text-xs text-slate-400 font-medium block">Temporary Deferrals</span>
            <div class="mt-1 flex items-center gap-2">
                <span class="text-xl font-extrabold text-amber-400">{{ $stats['temporary_deferred'] }}</span>
            </div>
        </div>
        <div class="bg-slate-900/80 border border-red-500/30 rounded-2xl p-5">
            <span class="text-xs text-slate-400 font-medium block">Permanent Deferrals</span>
            <div class="mt-1 flex items-center gap-2">
                <span class="text-xl font-extrabold text-red-400">{{ $stats['permanent_deferred'] }}</span>
            </div>
        </div>
        <div class="bg-slate-900/80 border border-slate-700 rounded-2xl p-5">
            <span class="text-xs text-slate-400 font-medium block">Pending Resets</span>
            <div class="mt-1 flex items-center gap-2">
                <span class="text-xl font-extrabold text-amber-300">{{ $stats['pending_resets'] }}</span>
            </div>
        </div>
    </div>

    {{-- Recent Screenings Table --}}
    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-sm">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-bold text-white">Recent Clinical Screenings</h2>
            <span class="text-xs text-slate-500">Page {{ $screenings->currentPage() }} of {{ $screenings->lastPage() }}</span>
        </div>

        @if ($screenings->isEmpty())
            <div class="text-center py-12 text-slate-500">
                <span class="text-3xl block mb-2">🩺</span>
                <p class="text-sm">No clinical screenings recorded yet.</p>
                <p class="text-xs mt-1">Navigate to a donor's profile to record their first screening.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-800 text-left text-xs text-slate-500 uppercase tracking-wider">
                            <th class="pb-3 pr-4">Donor</th>
                            <th class="pb-3 pr-4">Date</th>
                            <th class="pb-3 pr-4">Vitals</th>
                            <th class="pb-3 pr-4">Deferral</th>
                            <th class="pb-3 pr-4">Reset Date</th>
                            <th class="pb-3">Screened By</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        @foreach ($screenings as $screening)
                            <tr class="hover:bg-slate-800/30 transition">
                                <td class="py-3 pr-4">
                                    <span class="font-semibold text-white">{{ $screening->donor->name ?? 'Unknown' }}</span>
                                </td>
                                <td class="py-3 pr-4 text-slate-400">
                                    {{ $screening->screening_date->format('M d, Y H:i') }}
                                </td>
                                <td class="py-3 pr-4 text-slate-400 text-xs">
                                    @if ($screening->heart_rate)
                                        <span class="block">HR: {{ $screening->heart_rate }} bpm</span>
                                    @endif
                                    @if ($screening->blood_pressure_systolic)
                                        <span class="block">BP: {{ $screening->blood_pressure_systolic }}/{{ $screening->blood_pressure_diastolic }}</span>
                                    @endif
                                    @if ($screening->temperature_c)
                                        <span class="block">Temp: {{ $screening->temperature_c }}°C</span>
                                    @endif
                                    @if ($screening->hemoglobin_g_dl)
                                        <span class="block">Hb: {{ $screening->hemoglobin_g_dl }} g/dL</span>
                                    @endif
                                </td>
                                <td class="py-3 pr-4">
                                    @if ($screening->deferral_type === \App\Models\Member4_Mashud\ClinicalScreeningRecord::DEFERRAL_NONE)
                                        <span class="px-2 py-1 rounded-lg bg-emerald-500/10 text-emerald-400 text-xs font-bold">Cleared</span>
                                    @elseif ($screening->deferral_type === \App\Models\Member4_Mashud\ClinicalScreeningRecord::DEFERRAL_TEMPORARY)
                                        <span class="px-2 py-1 rounded-lg bg-amber-500/10 text-amber-400 text-xs font-bold">Temporary</span>
                                    @else
                                        <span class="px-2 py-1 rounded-lg bg-red-500/10 text-red-400 text-xs font-bold">Permanent</span>
                                    @endif
                                </td>
                                <td class="py-3 pr-4 text-slate-400 text-xs">
                                    {{ $screening->eligibility_reset_date?->format('M d, Y') ?? '—' }}
                                </td>
                                <td class="py-3 text-slate-400 text-xs">
                                    {{ $screening->screener->name ?? '—' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4 flex justify-center">
                {{ $screenings->links() }}
            </div>
        @endif
    </div>

</div>
@endsection