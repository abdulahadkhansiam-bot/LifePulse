@extends('layouts.app', ['title' => 'Create Camp - LifePulse'])

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

    {{-- Header --}}
    <div class="bg-gradient-to-r from-purple-950/70 via-slate-900 to-slate-900 border border-purple-800/40 rounded-2xl p-6 shadow-xl">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-white tracking-tight">Create Community Camp</h1>
                <p class="text-sm text-slate-400 mt-1">Publish a public blood-donation camp event and open volunteer registration.</p>
            </div>
            <a href="{{ route('camp.index') }}" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold border border-slate-700 transition">
                ← Back to Camps
            </a>
        </div>
    </div>

    {{-- Create Form --}}
    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-sm">
        <h2 class="text-base font-bold text-white mb-4">Camp Event Details</h2>

        <form method="POST" action="{{ route('camp.store') }}" class="space-y-5">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label for="title" class="block text-xs font-semibold text-slate-300 mb-1">Camp Title *</label>
                    <input type="text" name="title" id="title" value="{{ old('title') }}" required maxlength="150"
                        class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-white placeholder-slate-500 focus:border-purple-500 focus:outline-none transition"
                        placeholder="e.g. City Blood Donation Drive">
                </div>

                <div>
                    <label for="city" class="block text-xs font-semibold text-slate-300 mb-1">City</label>
                    <input type="text" name="city" id="city" value="{{ old('city') }}" maxlength="100"
                        class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-white placeholder-slate-500 focus:border-purple-500 focus:outline-none transition"
                        placeholder="e.g. Dhaka">
                </div>

                <div>
                    <label for="location" class="block text-xs font-semibold text-slate-300 mb-1">Location *</label>
                    <input type="text" name="location" id="location" value="{{ old('location') }}" required maxlength="200"
                        class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-white placeholder-slate-500 focus:border-purple-500 focus:outline-none transition"
                        placeholder="e.g. Central Hospital Grounds">
                </div>

                <div>
                    <label for="capacity" class="block text-xs font-semibold text-slate-300 mb-1">Volunteer Capacity *</label>
                    <input type="number" name="capacity" id="capacity" value="{{ old('capacity', 20) }}" min="1" max="500" required
                        class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-white focus:border-purple-500 focus:outline-none transition">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label for="event_date" class="block text-xs font-semibold text-slate-300 mb-1">Event Date *</label>
                    <input type="date" name="event_date" id="event_date" required
                        class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-white focus:border-purple-500 focus:outline-none transition">
                </div>

                <div>
                    <label for="start_time" class="block text-xs font-semibold text-slate-300 mb-1">Start Time *</label>
                    <input type="time" name="start_time" id="start_time" required
                        class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-white focus:border-purple-500 focus:outline-none transition">
                </div>

                <div>
                    <label for="end_time" class="block text-xs font-semibold text-slate-300 mb-1">End Time *</label>
                    <input type="time" name="end_time" id="end_time" required
                        class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-white focus:border-purple-500 focus:outline-none transition">
                </div>
            </div>

            <div>
                <label for="description" class="block text-xs font-semibold text-slate-300 mb-1">Description</label>
                <textarea name="description" id="description" rows="4" placeholder="Tell donors what to expect..."
                    class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-white placeholder-slate-500 focus:border-purple-500 focus:outline-none transition"></textarea>
            </div>

            <div class="pt-4 flex justify-end gap-3">
                <a href="{{ route('camp.index') }}" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold border border-slate-700 transition">
                    Cancel
                </a>
                <button type="submit" class="px-6 py-2 rounded-xl bg-purple-600 hover:bg-purple-500 text-white text-xs font-bold shadow-md shadow-purple-600/30 transition">
                    Publish Camp
                </button>
            </div>
        </form>
    </div>

</div>
@endsection