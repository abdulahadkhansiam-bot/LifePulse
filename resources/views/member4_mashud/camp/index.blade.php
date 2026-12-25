@extends('layouts.app', ['title' => 'Community Blood Camps - LifePulse'])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

    {{-- Header --}}
    <div class="bg-gradient-to-r from-purple-950/70 via-slate-900 to-slate-900 border border-purple-800/40 rounded-2xl p-6 sm:p-8 shadow-xl">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-white tracking-tight">Community Blood Camps</h1>
                <p class="text-sm text-slate-400 mt-1">Public blood-donation camp events, volunteer registration, and real-time syncing of collected units into central inventory.</p>
            </div>
            <a href="{{ route('camp.create') }}" class="px-4 py-2 rounded-xl bg-purple-600 hover:bg-purple-500 text-white text-xs font-bold shadow-md shadow-purple-600/30 transition">
                + Create Camp
            </a>
        </div>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-slate-900/80 border border-purple-500/30 rounded-2xl p-5">
            <span class="text-xs text-slate-400 font-medium block">Active Camps</span>
            <div class="mt-1 flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-purple-400 animate-pulse"></span>
                <span class="text-xl font-extrabold text-purple-400">{{ $stats['active_camps'] }}</span>
            </div>
        </div>
        <div class="bg-slate-900/80 border border-slate-700 rounded-2xl p-5">
            <span class="text-xs text-slate-400 font-medium block">Total Volunteers</span>
            <div class="mt-1 flex items-center gap-2">
                <span class="text-xl font-extrabold text-white">{{ $stats['total_volunteers'] }}</span>
            </div>
        </div>
        <div class="bg-slate-900/80 border border-slate-700 rounded-2xl p-5">
            <span class="text-xs text-slate-400 font-medium block">Units Collected</span>
            <div class="mt-1 flex items-center gap-2">
                <span class="text-xl font-extrabold text-white">{{ $stats['units_collected_camps'] }}</span>
            </div>
        </div>
        <div class="bg-slate-900/80 border border-slate-700 rounded-2xl p-5">
            <span class="text-xs text-slate-400 font-medium block">Your Registrations</span>
            <div class="mt-1 flex items-center gap-2">
                <span class="text-xl font-extrabold text-white">{{ count($volunteeredEventIds) }}</span>
            </div>
        </div>
    </div>

    {{-- Camp Events Grid --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        @if ($events->isEmpty())
            <div class="lg:col-span-3 text-center py-12 text-slate-500">
                <span class="text-3xl block mb-2">🏕️</span>
                <p class="text-sm">No upcoming community blood camps.</p>
            </div>
        @else
            @foreach ($events as $event)
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5 shadow-sm hover:border-slate-600 transition">
                <div class="flex items-center justify-between mb-3">
                    <div>
                        <span class="text-[10px] uppercase font-bold tracking-wider text-purple-400 mb-1 block">
                            {{ $event->status }}
                        </span>
                        <h3 class="text-base font-bold text-white">{{ $event->title }}</h3>
                    </div>
                    <a href="{{ route('camp.show', ['eventId' => $event->id]) }}" class="text-slate-400 hover:text-white text-sm">
                        Details →
                    </a>
                </div>

                <p class="text-sm text-slate-400 mb-3">{{ $event->description ?? 'No description provided.' }}</p>

                <div class="space-y-2 text-sm text-slate-400 mb-4">
                    <div class="flex items-center gap-2">
                        <span class="w-4 h-4 text-slate-600">📍</span>
                        <span>{{ $event->location }}{{ $event->city ? ', ' . $event->city : '' }}</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-4 h-4 text-slate-600">📅</span>
                        <span>{{ \Carbon\Carbon::parse($event->event_date)->format('M d, Y') }}</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-4 h-4 text-slate-600">🕐</span>
                        <span>{{ \Carbon\Carbon::parse($event->start_time)->format('g:i A') }} – {{ \Carbon\Carbon::parse($event->end_time)->format('g:i A') }}</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-4 h-4 text-slate-600">👥</span>
                        <span>{{ $event->volunteers->count() }}/{{ $event->capacity }} volunteers</span>
                    </div>
                </div>

                {{-- Volunteer Button --}}
                @if (auth()->user())
                    @if (in_array($event->id, $volunteeredEventIds))
                        <span class="px-3 py-1 rounded-lg bg-slate-800 text-slate-400 text-[10px] font-bold border border-slate-700">
                            Registered
                        </span>
                    @elseif ($event->isFull())
                        <span class="px-3 py-1 rounded-lg bg-red-900/50 text-red-400 text-[10px] font-bold border border-red-500/40">
                            Full
                        </span>
                    @else
                        <form method="POST" action="{{ route('camp.volunteer', ['eventId' => $event->id]) }}">
                            @csrf
                            <select name="role" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-2 py-1.5 text-xs text-white focus:border-purple-500 focus:outline-none transition mb-1">
                                <option value="general">General Volunteer</option>
                                <option value="intake">Intake Desk</option>
                                <option value="screening">Screening</option>
                                <option value="refreshment">Refreshment</option>
                            </select>
                            <button type="submit" class="w-full py-1.5 rounded-xl bg-purple-600 hover:bg-purple-500 text-white text-xs font-bold transition">
                                Volunteer
                            </button>
                        </form>
                    @endif
                @else
                    <a href="{{ route('login') }}" class="w-full py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold border border-slate-700 transition text-center">
                        Sign in to volunteer
                    </a>
                @endif
            </div>
            @endforeach
        @endif
    </div>

    {{-- Pagination --}}
    <div class="flex justify-center">
        {{ $events->links() }}
    </div>

</div>
@endsection