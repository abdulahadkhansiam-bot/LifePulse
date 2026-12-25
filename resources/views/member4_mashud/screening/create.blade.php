@extends('layouts.app', ['title' => 'Record Clinical Screening - LifePulse'])

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

    {{-- Header --}}
    <div class="bg-gradient-to-r from-emerald-950/70 via-slate-900 to-slate-900 border border-emerald-800/40 rounded-2xl p-6 shadow-xl">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-white tracking-tight">Record Clinical Screening</h1>
                <p class="text-sm text-slate-400 mt-1">Screening for <strong class="text-white">{{ $donor->name }}</strong> ({{ $donor->blood_group }})</p>
            </div>
            <a href="{{ route('screening.index') }}" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold border border-slate-700 transition">
                ← Back to Screenings
            </a>
        </div>
    </div>

    {{-- Previous Screening Info --}}
    @if ($previous)
    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5">
        <div class="flex items-center gap-3 mb-3">
            <span class="text-sm font-semibold text-slate-400 uppercase tracking-wider">Previous Screening</span>
        </div>
        <div class="text-sm text-slate-400">
            Recorded {{ $previous->screening_date->format('M d, Y H:i') }} by <strong>{{ $previous->screener->name ?? '—' }}</strong>.
        </div>
        <div class="text-sm text-slate-400 mt-2">
            Deferral: <span class="font-semibold text-{{ $previous->deferral_type === \App\Models\Member4_Mashud\ClinicalScreeningRecord::DEFERRAL_NONE ? 'emerald' : ($previous->deferral_type === \App\Models\Member4_Mashud\ClinicalScreeningRecord::DEFERRAL_TEMPORARY ? 'amber' : 'red') }}-400">{{ ucfirst($previous->deferral_type) }}</span>
        </div>
        @if ($previous->deferral_until)
            <div class="text-sm text-amber-400 mt-1">
                Deferral until: {{ $previous->deferral_until->format('M d, Y') }}
            </div>
        @endif
    </div>
    @endif

    {{-- Screening Form --}}
    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-sm">
        <h2 class="text-base font-bold text-white mb-4">Donor Vitals &amp; Health Declaration</h2>

        <form method="POST" action="{{ route('screening.store', ['donorId' => $donor->id]) }}" class="space-y-5">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label for="date_of_birth" class="block text-xs font-semibold text-slate-300 mb-1">Date of Birth *</label>
                    <input type="date" name="date_of_birth" id="date_of_birth" required
                        class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-white focus:border-emerald-500 focus:outline-none transition">
                </div>

                <div>
                    <label for="gender" class="block text-xs font-semibold text-slate-300 mb-1">Gender *</label>
                    <select name="gender" id="gender" required
                        class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-white focus:border-emerald-500 focus:outline-none transition">
                        <option value="male">Male</option>
                        <option value="female">Female</option>
                        <option value="other">Other</option>
                    </select>
                </div>

                <div>
                    <label for="weight_kg" class="block text-xs font-semibold text-slate-300 mb-1">Weight (kg) *</label>
                    <input type="number" name="weight_kg" id="weight_kg" step="0.1" min="30" max="200" required value="{{ old('weight_kg') }}"
                        class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-white focus:border-emerald-500 focus:outline-none transition">
                    <p class="text-[11px] text-slate-500 mt-1">Minimum 50 kg required</p>
                </div>

                <div>
                    <label for="blood_group" class="block text-xs font-semibold text-slate-300 mb-1">Blood Group *</label>
                    <select name="blood_group" id="blood_group" required
                        class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-white focus:border-emerald-500 focus:outline-none transition">
                        <option value="A+">A+</option><option value="A-">A-</option><option value="B+">B+</option>
                        <option value="B-">B-</option><option value="AB+">AB+</option><option value="AB-">AB-</option>
                        <option value="O+">O+</option><option value="O-">O-</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label for="heart_rate" class="block text-xs font-semibold text-slate-300 mb-1">Heart Rate (bpm)</label>
                    <input type="number" name="heart_rate" id="heart_rate" min="30" max="200" value="{{ old('heart_rate') }}"
                        class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-white focus:border-emerald-500 focus:outline-none transition">
                    <p class="text-[11px] text-slate-500 mt-1">Safe range: 50–100 bpm</p>
                </div>

                <div>
                    <label for="blood_pressure_systolic" class="block text-xs font-semibold text-slate-300 mb-1">Blood Pressure Systolic (mmHg)</label>
                    <input type="number" name="blood_pressure_systolic" id="bp_systolic" min="60" max="240" value="{{ old('blood_pressure_systolic') }}"
                        class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-white focus:border-emerald-500 focus:outline-none transition">
                </div>

                <div>
                    <label for="blood_pressure_diastolic" class="block text-xs font-semibold text-slate-300 mb-1">Blood Pressure Diastolic (mmHg)</label>
                    <input type="number" name="blood_pressure_diastolic" id="bp_diastolic" min="30" max="160" value="{{ old('blood_pressure_diastolic') }}"
                        class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-white focus:border-emerald-500 focus:outline-none transition">
                </div>

                <div>
                    <label for="temperature_c" class="block text-xs font-semibold text-slate-300 mb-1">Temperature (°C)</label>
                    <input type="number" name="temperature_c" id="temperature_c" step="0.1" min="30" max="42" value="{{ old('temperature_c') }}"
                        class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-white focus:border-emerald-500 focus:outline-none transition">
                    <p class="text-[11px] text-slate-500 mt-1">Above 37.5°C suggests infection</p>
                </div>

                <div>
                    <label for="hemoglobin_g_dl" class="block text-xs font-semibold text-slate-300 mb-1">Hemoglobin (g/dL)</label>
                    <input type="number" name="hemoglobin_g_dl" id="hemoglobin_g_dl" step="0.1" min="4" max="22" value="{{ old('hemoglobin_g_dl') }}"
                        class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-white focus:border-emerald-500 focus:outline-none transition">
                    <p class="text-[11px] text-slate-500 mt-1">Minimum 12.5 g/dL required</p>
                </div>
            </div>

            <div class="border-t border-slate-800 pt-5">
                <h3 class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-3">Health Declaration</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    @foreach ([
                        'has_recent_tattoo' => 'Recent Tattoo (within 6 months)',
                        'has_recent_surgery' => 'Recent Surgery (within 6 months)',
                        'has_fever_infection' => 'Fever / Active Infection',
                        'has_chronic_illness' => 'Chronic Illness',
                        'is_pregnant_or_breastfeeding' => 'Pregnant or Breastfeeding',
                    ] as $field => $label)
                        <div class="flex items-center gap-2">
                            <input type="checkbox" name="{{ $field }}" id="{{ $field }}" value="1"
                                class="w-4 h-4 rounded bg-slate-950 border border-slate-700 text-emerald-600 focus:ring-emerald-500 focus:ring-offset-slate-900">
                            <label for="{{ $field }}" class="text-sm text-slate-400">{{ $label }}</label>
                        </div>
                    @endforeach
                </div>
            </div>

            <div>
                <label for="notes" class="block text-xs font-semibold text-slate-300 mb-1">Notes</label>
                <textarea name="notes" id="notes" rows="3" placeholder="Additional observations..."
                    class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-sm text-white focus:border-emerald-500 focus:outline-none transition"></textarea>
            </div>

            <div class="pt-4 flex justify-end gap-3">
                <a href="{{ route('screening.index') }}" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold border border-slate-700 transition">
                    Cancel
                </a>
                <button type="submit" class="px-6 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold shadow-md shadow-emerald-600/30 transition">
                    Record Screening
                </button>
            </div>
        </form>
    </div>

</div>
@endsection