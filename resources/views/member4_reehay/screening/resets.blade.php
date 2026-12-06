@extends('layouts.app', ['title' => 'Eligibility Resets - LifePulse'])

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

    {{-- Header --}}
    <div class="bg-gradient-to-r from-amber-950/70 via-slate-900 to-slate-900 border border-amber-800/40 rounded-2xl p-6 sm:p-8 shadow-xl">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-white tracking-tight">Eligibility Resets</h1>
                <p class="text-sm text-slate-400 mt-1">Donors whose temporary deferral window has elapsed are eligible for automated eligibility reset.</p>
            </div>
            <a href="{{ route('screening.index') }}" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold border border-slate-700 transition">
                ← Back to Screenings
            </a>
        </div>
    </div>

    {{-- Pending Resets --}}
    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-sm">
        <h2 class="text-base font-bold text-white mb-4">Due for Eligibility Reset</h2>

        @if ($dueResets->isEmpty())
            <div class="text-center py-12 text-slate-500">
                <span class="text-3xl block mb-2">✅</span>
                <p class="text-sm">No donors are due for an eligibility reset at this time.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-800 text-left text-xs text-slate-500 uppercase tracking-wider">
                            <th class="pb-3 pr-4">Donor</th>
                            <th class="pb-3 pr-4">Blood Group</th>
                            <th class="pb-3 pr-4">Deferral Until</th>
                            <th class="pb-3 pr-4">Screened On</th>
                            <th class="pb-3">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        @foreach ($dueResets as $reset)
                            <tr class="hover:bg-slate-800/30 transition">
                                <td class="py-3 pr-4">
                                    <span class="font-semibold text-white">{{ $reset->donor->name ?? 'Unknown' }}</span>
                                </td>
                                <td class="py-3 pr-4 text-slate-400">{{ $reset->donor->blood_group ?? '—' }}</td>
                                <td class="py-3 pr-4 text-slate-400 text-xs">
                                    {{ $reset->deferral_until?->format('M d, Y') ?? '—' }}
                                </td>
                                <td class="py-3 pr-4 text-slate-400 text-xs">
                                    {{ $reset->screening_date->format('M d, Y H:i') }}
                                </td>
                                <td class="py-3">
                                    <form method="POST" action="{{ route('screening.reset', ['screeningId' => $reset->id]) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-[10px] font-bold transition">
                                            Reset Eligibility
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Info --}}
    <div class="bg-slate-950/50 border border-slate-800 rounded-xl p-4">
        <h3 class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">How automated resets work</h3>
        <ul class="text-sm text-slate-400 space-y-1 list-disc list-inside">
            <li>Temporary deferrals expire after their <code class="text-emerald-400">deferral_until</code> date passes.</li>
            <li>Once expired, an administrator can run an <strong>eligibility reset</strong> to clear the deferral.</li>
            <li>After reset, the donor is marked eligible to donate again and their <code class="text-emerald-400">eligibility_reset_date</code> is recorded.</li>
            <li>Permanent deferrals cannot be reset.</li>
        </ul>
    </div>

</div>
@endsection