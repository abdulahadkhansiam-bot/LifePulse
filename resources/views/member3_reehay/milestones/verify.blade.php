@extends('layouts.app', ['title' => 'Verify Donor Card - LifePulse'])

@section('content')
<div class="max-w-xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    @if ($card && $card->isValid())
        <div class="bg-slate-900 border border-emerald-500/40 rounded-2xl p-6 sm:p-8 text-center space-y-4 shadow-xl">
            <div class="w-14 h-14 mx-auto rounded-full bg-emerald-500/20 border border-emerald-500/40 flex items-center justify-center text-emerald-400 text-2xl font-bold">✓</div>
            <h1 class="text-xl font-extrabold text-white">Verified LifePulse Donor Card</h1>
            <p class="text-xs text-emerald-300">This digital donor card is authentic and currently active.</p>

            <div class="text-left bg-slate-950/80 border border-slate-800 rounded-xl p-4 space-y-2 text-xs">
                <div class="flex justify-between"><span class="text-slate-400">Card Number</span><span class="font-mono font-bold text-white">{{ $card->card_number }}</span></div>
                <div class="flex justify-between"><span class="text-slate-400">Donor Name</span><span class="font-semibold text-white">{{ $card->user?->name ?? 'Voluntary Donor' }}</span></div>
                <div class="flex justify-between"><span class="text-slate-400">Blood Group</span><span class="font-bold text-red-400">{{ $card->blood_group ?: 'N/A' }}</span></div>
                <div class="flex justify-between"><span class="text-slate-400">Milestone Tier</span><span class="font-semibold text-rose-300">{{ $card->current_tier }}</span></div>
                <div class="flex justify-between"><span class="text-slate-400">Verified Donations</span><span class="font-bold text-white">{{ $card->total_donations }}</span></div>
                <div class="flex justify-between"><span class="text-slate-400">Valid Until</span><span class="text-slate-200">{{ $card->expires_at?->format('d M Y') ?? 'No Expiry' }}</span></div>
            </div>
        </div>
    @elseif ($card)
        <div class="bg-slate-900 border border-amber-500/40 rounded-2xl p-6 sm:p-8 text-center space-y-4">
            <div class="w-14 h-14 mx-auto rounded-full bg-amber-500/20 border border-amber-500/40 flex items-center justify-center text-amber-400 text-2xl font-bold">!</div>
            <h1 class="text-xl font-extrabold text-white">Card Inactive or Expired</h1>
            <p class="text-xs text-slate-400">Card <span class="font-mono text-white">{{ $card->card_number }}</span> has been superseded or expired.</p>
        </div>
    @else
        <div class="bg-slate-900 border border-red-500/40 rounded-2xl p-6 sm:p-8 text-center space-y-4">
            <div class="w-14 h-14 mx-auto rounded-full bg-red-500/20 border border-red-500/40 flex items-center justify-center text-red-400 text-2xl font-bold">&times;</div>
            <h1 class="text-xl font-extrabold text-white">Invalid Verification Token</h1>
            <p class="text-xs text-slate-400">No LifePulse digital donor card matched this verification code.</p>
        </div>
    @endif
</div>
@endsection
