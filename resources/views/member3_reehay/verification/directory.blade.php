@extends('layouts.app', ['title' => 'Verified Institutions Directory - LifePulse'])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
    <div class="bg-gradient-to-r from-emerald-950/70 via-slate-900 to-slate-900 border border-slate-800 rounded-2xl p-6 sm:p-8">
        <span class="px-2.5 py-0.5 rounded-full bg-emerald-600/20 border border-emerald-500/30 text-emerald-300 font-bold uppercase text-[10px] tracking-wider">
            Trusted Network
        </span>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight mt-2">Verified Hospitals &amp; Blood Banks</h1>
        <p class="text-sm text-slate-400 mt-1">
            Official directory of healthcare institutions verified through LifePulse institutional KYC.
        </p>
    </div>

    @if ($institutions->isEmpty())
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-10 text-center text-sm text-slate-400">
            No verified institutions are listed yet.
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($institutions as $inst)
                <div class="bg-slate-900 border border-emerald-500/30 rounded-2xl p-5 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h2 class="text-sm font-bold text-white">{{ $inst->institution_name }}</h2>
                            <p class="text-[11px] text-slate-400">{{ $types[$inst->institution_type] ?? $inst->institution_type }} &bull; {{ $inst->city }}</p>
                        </div>
                        <span class="px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 text-[10px] font-bold uppercase shrink-0">Verified</span>
                    </div>
                    <p class="text-xs text-slate-300">{{ $inst->address }}</p>
                    <div class="border-t border-slate-800 pt-2.5 flex items-center justify-between text-[11px]">
                        <span class="font-mono text-emerald-400 font-bold">{{ $inst->verified_badge_code }}</span>
                        <span class="text-slate-400">{{ $inst->contact_phone }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
