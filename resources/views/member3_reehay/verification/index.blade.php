@extends('layouts.app', ['title' => 'Institutional Verification (KYC) - LifePulse'])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
    <div class="bg-gradient-to-r from-emerald-950/70 via-slate-900 to-slate-900 border border-slate-800 rounded-2xl p-6 sm:p-8 flex flex-col md:flex-row md:items-center justify-between gap-6 shadow-xl">
        <div>
            <span class="px-2.5 py-0.5 rounded-full bg-emerald-600/20 border border-emerald-500/30 text-emerald-300 font-bold uppercase text-[10px] tracking-wider">
                Feature R19 &bull; Institutional KYC
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight mt-2">
                {{ $isAdmin ? 'Hospital & Blood Bank Verification Queue' : 'Institutional Verification' }}
            </h1>
            <p class="text-sm text-slate-400 mt-1">
                Submit health-authority license documents for review and earn a verified LifePulse institutional badge.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('verification.directory') }}" class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold border border-slate-700 transition">
                Public Directory
            </a>
            <a href="{{ route('verification.create') }}" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold shadow-md shadow-emerald-600/20 transition">
                + Submit Application
            </a>
        </div>
    </div>

    <!-- Stats Row -->
    <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4">
            <span class="text-xs text-slate-400 block">Total</span>
            <span class="text-2xl font-extrabold text-white">{{ $stats['total'] }}</span>
        </div>
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4">
            <span class="text-xs text-slate-400 block">Pending</span>
            <span class="text-2xl font-extrabold text-amber-400">{{ $stats['pending'] }}</span>
        </div>
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4">
            <span class="text-xs text-slate-400 block">Under Review</span>
            <span class="text-2xl font-extrabold text-blue-400">{{ $stats['under_review'] }}</span>
        </div>
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4">
            <span class="text-xs text-slate-400 block">Approved</span>
            <span class="text-2xl font-extrabold text-emerald-400">{{ $stats['approved'] }}</span>
        </div>
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4">
            <span class="text-xs text-slate-400 block">Rejected</span>
            <span class="text-2xl font-extrabold text-red-400">{{ $stats['rejected'] }}</span>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('verification.index') }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold border transition {{ ! $statusFilter ? 'bg-emerald-600/20 text-emerald-300 border-emerald-500/40' : 'bg-slate-900 text-slate-400 border-slate-800 hover:text-white' }}">
            All
        </a>
        @foreach ($statusLabels as $key => $label)
            <a href="{{ route('verification.index', ['status' => $key]) }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold border transition {{ $statusFilter === $key ? 'bg-emerald-600/20 text-emerald-300 border-emerald-500/40' : 'bg-slate-900 text-slate-400 border-slate-800 hover:text-white' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <!-- Applications Table -->
    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6">
        @if ($verifications->isEmpty())
            <div class="p-10 text-center rounded-xl bg-slate-950/60 border border-slate-800 space-y-2">
                <p class="text-sm font-semibold text-white">No verification applications found</p>
                <p class="text-xs text-slate-400">Submit your hospital or blood bank license to get verified on LifePulse.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="text-slate-400 border-b border-slate-800 uppercase text-[10px]">
                        <tr>
                            <th class="py-2 pr-3">Institution</th>
                            <th class="py-2 pr-3">Type</th>
                            <th class="py-2 pr-3">License #</th>
                            <th class="py-2 pr-3">City</th>
                            <th class="py-2 pr-3">Status</th>
                            <th class="py-2 pr-3">Badge Code</th>
                            <th class="py-2 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/70">
                        @foreach ($verifications as $item)
                            @php
                                $badgeClass = match ($item->status) {
                                    'approved' => 'bg-emerald-500/20 text-emerald-300',
                                    'under_review' => 'bg-blue-500/20 text-blue-300',
                                    'rejected' => 'bg-red-500/20 text-red-300',
                                    'suspended' => 'bg-rose-500/20 text-rose-300',
                                    default => 'bg-amber-500/20 text-amber-300',
                                };
                            @endphp
                            <tr>
                                <td class="py-3 pr-3">
                                    <div class="font-bold text-white">{{ $item->institution_name }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $item->official_email }}</div>
                                </td>
                                <td class="py-3 pr-3 text-slate-300">{{ $item->typeLabel() }}</td>
                                <td class="py-3 pr-3 font-mono text-slate-200">{{ $item->license_number }}</td>
                                <td class="py-3 pr-3 text-slate-300">{{ $item->city }}</td>
                                <td class="py-3 pr-3">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $badgeClass }}">{{ $item->statusLabel() }}</span>
                                </td>
                                <td class="py-3 pr-3 font-mono text-emerald-300">{{ $item->verified_badge_code ?? '—' }}</td>
                                <td class="py-3 text-right">
                                    <a href="{{ route('verification.show', $item->id) }}" class="text-xs font-bold text-emerald-400 hover:text-emerald-300">
                                        {{ $isAdmin ? 'Review' : 'View' }} &rarr;
                                    </a>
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
