@extends('layouts.app', ['title' => 'Digital Donor Card - LifePulse'])

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
    <div class="flex items-center justify-between gap-3 print:hidden">
        <a href="{{ route('milestones.index') }}" class="text-xs font-semibold text-slate-400 hover:text-white transition">&larr; Back to Milestones</a>
        <div class="flex items-center gap-2">
            <a href="{{ route('milestones.card.download', $card->id) }}" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold transition">
                Download SVG Card
            </a>
            <button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold border border-slate-700 transition">
                Print Card
            </button>
        </div>
    </div>

    <!-- Digital Donor Card Preview -->
    <div class="rounded-3xl bg-gradient-to-br from-slate-900 via-slate-800 to-red-950 border border-slate-700 p-6 sm:p-8 shadow-2xl space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-2xl bg-red-600 flex items-center justify-center text-white shadow-lg shadow-red-600/30">
                    <svg class="w-6 h-6 fill-current" viewBox="0 0 24 24"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>
                </div>
                <div>
                    <div class="text-xl font-extrabold text-white tracking-tight">Life<span class="text-red-500">Pulse</span></div>
                    <div class="text-[10px] uppercase tracking-widest text-slate-400 font-semibold">Official Digital Donor Card</div>
                </div>
            </div>

            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold {{ $card->isValid() ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' : 'bg-red-500/20 text-red-300 border border-red-500/30' }}">
                <span class="w-2 h-2 rounded-full {{ $card->isValid() ? 'bg-emerald-400' : 'bg-red-400' }}"></span>
                {{ $card->isValid() ? 'Verified Active' : 'Inactive / Expired' }}
            </span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-4 gap-6 items-center">
            <div class="rounded-2xl bg-red-900/30 border-2 border-red-500/60 p-5 text-center">
                <div class="text-[10px] uppercase tracking-widest text-rose-300 font-bold">Blood Group</div>
                <div class="text-4xl font-extrabold text-white mt-1">{{ $card->blood_group ?: 'N/A' }}</div>
            </div>

            <div class="sm:col-span-3 space-y-2">
                <div class="text-[10px] uppercase tracking-widest text-slate-400 font-semibold">Donor Name</div>
                <div class="text-2xl sm:text-3xl font-extrabold text-white">{{ $card->user?->name ?? 'Voluntary Donor' }}</div>
                <div class="flex flex-wrap items-center gap-2 pt-1">
                    <span class="px-2.5 py-0.5 rounded-full bg-rose-500/20 border border-rose-500/30 text-rose-300 text-xs font-bold">
                        {{ $card->current_tier }}
                    </span>
                    <span class="text-xs text-slate-400">
                        {{ $card->total_donations }} verified donation(s) &bull; Up to <strong class="text-emerald-400">{{ $card->livesImpacted() }}</strong> lives impacted
                    </span>
                </div>
            </div>
        </div>

        <div class="border-t border-slate-700/80 pt-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
            <div>
                <span class="text-slate-400 uppercase text-[10px] block">Card Number</span>
                <span class="font-mono font-bold text-white">{{ $card->card_number }}</span>
            </div>
            <div>
                <span class="text-slate-400 uppercase text-[10px] block">Issued / Valid Until</span>
                <span class="font-semibold text-slate-200">{{ $card->issued_at?->format('d M Y') }} &mdash; {{ $card->expires_at?->format('d M Y') ?? 'No Expiry' }}</span>
            </div>
            <div class="sm:text-right">
                <span class="text-slate-400 uppercase text-[10px] block">Public Verification Link</span>
                <a href="{{ $verifyUrl }}" class="font-mono text-[11px] text-rose-300 hover:text-rose-200 underline break-all">
                    {{ strtoupper(substr($card->verification_token, 0, 16)) }}&hellip;
                </a>
            </div>
        </div>
    </div>

    <!-- Earned Milestones -->
    @if ($milestones->isNotEmpty())
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6">
            <h2 class="text-sm font-bold text-white mb-3">Earned Milestone Badges</h2>
            <div class="flex flex-wrap gap-2">
                @foreach ($milestones as $milestone)
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-950 border border-rose-500/30 text-xs font-semibold text-white">
                        <span>{{ $milestone->badge_icon }}</span>
                        <span>{{ $milestone->tier_name }}</span>
                    </span>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
