@extends('layouts.app', ['title' => 'Submit Institutional Verification - LifePulse'])

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
    <div>
        <a href="{{ route('verification.index') }}" class="text-xs font-semibold text-slate-400 hover:text-white">&larr; Back to Verification</a>
        <h1 class="text-2xl font-extrabold text-white mt-2">Apply for Institutional Verification (KYC)</h1>
        <p class="text-xs text-slate-400 mt-1">Provide your official registration details and attach a valid license document (PDF/JPG/PNG, max 5 MB).</p>
    </div>

    <form method="POST" action="{{ route('verification.store') }}" enctype="multipart/form-data" class="bg-slate-900 border border-slate-800 rounded-2xl p-6 space-y-4">
        @csrf

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-300 mb-1">Institution Name</label>
                <input type="text" name="institution_name" value="{{ old('institution_name') }}" required placeholder="e.g. Dhaka Medical College Blood Bank" class="w-full rounded-xl bg-slate-950 border border-slate-700 text-slate-200 text-xs px-3 py-2.5">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Institution Type</label>
                <select name="institution_type" required class="w-full rounded-xl bg-slate-950 border border-slate-700 text-slate-200 text-xs px-3 py-2.5">
                    @foreach ($types as $key => $label)
                        <option value="{{ $key }}" {{ old('institution_type') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">License / Registration Number</label>
                <input type="text" name="license_number" value="{{ old('license_number') }}" required placeholder="e.g. DGHS-BB-2026-0042" class="w-full rounded-xl bg-slate-950 border border-slate-700 text-slate-200 text-xs px-3 py-2.5">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Registration Authority</label>
                <input type="text" name="registration_authority" value="{{ old('registration_authority') }}" placeholder="e.g. Ministry of Health / DGHS" class="w-full rounded-xl bg-slate-950 border border-slate-700 text-slate-200 text-xs px-3 py-2.5">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">License Expiry Date (optional)</label>
                <input type="date" name="license_expires_at" value="{{ old('license_expires_at') }}" min="{{ now()->addDay()->toDateString() }}" class="w-full rounded-xl bg-slate-950 border border-slate-700 text-slate-200 text-xs px-3 py-2.5">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Authorized Contact Person</label>
                <input type="text" name="contact_person" value="{{ old('contact_person', auth()->user()->name) }}" required class="w-full rounded-xl bg-slate-950 border border-slate-700 text-slate-200 text-xs px-3 py-2.5">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Contact Phone</label>
                <input type="text" name="contact_phone" value="{{ old('contact_phone', auth()->user()->phone) }}" required placeholder="+880-1XXX-XXXXXX" class="w-full rounded-xl bg-slate-950 border border-slate-700 text-slate-200 text-xs px-3 py-2.5">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Official Email</label>
                <input type="email" name="official_email" value="{{ old('official_email', auth()->user()->email) }}" required class="w-full rounded-xl bg-slate-950 border border-slate-700 text-slate-200 text-xs px-3 py-2.5">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">City</label>
                <input type="text" name="city" value="{{ old('city', auth()->user()->city) }}" required placeholder="e.g. Dhaka" class="w-full rounded-xl bg-slate-950 border border-slate-700 text-slate-200 text-xs px-3 py-2.5">
            </div>

            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-300 mb-1">Street Address</label>
                <input type="text" name="address" value="{{ old('address', auth()->user()->address) }}" required class="w-full rounded-xl bg-slate-950 border border-slate-700 text-slate-200 text-xs px-3 py-2.5">
            </div>

            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-300 mb-1">License Document (PDF, JPG, JPEG, or PNG &bull; max 5 MB)</label>
                <input type="file" name="document" accept=".pdf,.jpg,.jpeg,.png" class="w-full rounded-xl bg-slate-950 border border-slate-700 text-slate-300 text-xs px-3 py-2 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-emerald-600/20 file:text-emerald-300 file:font-semibold">
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route('verification.index') }}" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold transition">Cancel</a>
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold shadow-md shadow-emerald-600/20 transition">
                Submit KYC Application
            </button>
        </div>
    </form>
</div>
@endsection
