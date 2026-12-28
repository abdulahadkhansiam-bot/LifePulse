@extends('layouts.app', ['title' => 'Verification Application Details - LifePulse'])

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <a href="{{ route('verification.index') }}" class="text-xs font-semibold text-slate-400 hover:text-white">&larr; Back to Verification Queue</a>
            <h1 class="text-2xl font-extrabold text-white mt-1">{{ $verification->institution_name }}</h1>
            <p class="text-xs text-slate-400">{{ $verification->typeLabel() }} &bull; License: <span class="font-mono text-white">{{ $verification->license_number }}</span></p>
        </div>

        @php
            $statusBadge = match ($verification->status) {
                'approved' => 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40',
                'under_review' => 'bg-blue-500/20 text-blue-300 border-blue-500/40',
                'rejected' => 'bg-red-500/20 text-red-300 border-red-500/40',
                'suspended' => 'bg-rose-500/20 text-rose-300 border-rose-500/40',
                default => 'bg-amber-500/20 text-amber-300 border-amber-500/40',
            };
        @endphp
        <span class="px-3 py-1.5 rounded-full border text-xs font-bold uppercase {{ $statusBadge }}">
            {{ $verification->statusLabel() }}
        </span>
    </div>

    @if ($verification->verified_badge_code)
        <div class="p-4 rounded-2xl bg-emerald-950/50 border border-emerald-500/40 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <p class="text-xs font-bold text-emerald-300 uppercase tracking-wider">Verified LifePulse Institution</p>
                <p class="text-xs text-slate-300 mt-0.5">This institution has passed official KYC verification and appears in the public directory.</p>
            </div>
            <span class="font-mono text-sm font-extrabold text-white px-3 py-1.5 rounded-xl bg-slate-950 border border-emerald-500/40">
                {{ $verification->verified_badge_code }}
            </span>
        </div>
    @endif

    @if ($verification->rejection_reason)
        <div class="p-4 rounded-2xl bg-red-950/40 border border-red-500/40 text-xs text-red-200">
            <strong class="block text-red-300 uppercase text-[10px] mb-1">Rejection / Suspension Reason</strong>
            {{ $verification->rejection_reason }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Application Metadata -->
        <div class="lg:col-span-2 bg-slate-900 border border-slate-800 rounded-2xl p-6 space-y-4">
            <h2 class="text-base font-bold text-white">Institutional Details</h2>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                <div><dt class="text-slate-400">Registration Authority</dt><dd class="text-white font-semibold mt-0.5">{{ $verification->registration_authority ?: '—' }}</dd></div>
                <div><dt class="text-slate-400">License Expiry</dt><dd class="text-white font-semibold mt-0.5">{{ $verification->license_expires_at?->format('d M Y') ?? 'Not specified' }}</dd></div>
                <div><dt class="text-slate-400">Contact Person</dt><dd class="text-white font-semibold mt-0.5">{{ $verification->contact_person }}</dd></div>
                <div><dt class="text-slate-400">Contact Phone</dt><dd class="text-white font-semibold mt-0.5">{{ $verification->contact_phone }}</dd></div>
                <div><dt class="text-slate-400">Official Email</dt><dd class="text-white font-semibold mt-0.5">{{ $verification->official_email }}</dd></div>
                <div><dt class="text-slate-400">City</dt><dd class="text-white font-semibold mt-0.5">{{ $verification->city }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-slate-400">Address</dt><dd class="text-white font-semibold mt-0.5">{{ $verification->address }}</dd></div>
                <div><dt class="text-slate-400">Submitted At</dt><dd class="text-slate-200 mt-0.5">{{ $verification->submitted_at?->format('d M Y H:i') ?? '—' }}</dd></div>
                <div><dt class="text-slate-400">Reviewed By</dt><dd class="text-slate-200 mt-0.5">{{ $verification->reviewer?->name ?? 'Pending review' }}</dd></div>
            </dl>

            <div class="border-t border-slate-800 pt-4">
                <h3 class="text-xs font-bold text-slate-300 mb-2">Attached License Document</h3>
                @if ($verification->document_path)
                    <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-slate-950 border border-slate-800 text-xs">
                        <div class="min-w-0">
                            <p class="font-semibold text-white truncate">{{ $verification->document_original_name ?: 'license_document' }}</p>
                            <p class="text-[11px] text-slate-400">{{ $verification->document_mime ?: 'file' }} &bull; {{ $verification->document_size_kb }} KB</p>
                        </div>
                        <a href="{{ route('verification.document', $verification->id) }}" class="px-3 py-1.5 rounded-lg bg-emerald-600/20 hover:bg-emerald-600/30 text-emerald-300 font-bold border border-emerald-500/30 shrink-0 transition">
                            Download
                        </a>
                    </div>
                @else
                    <p class="text-xs text-slate-500">No document attached to this application.</p>
                @endif
            </div>
        </div>

        <!-- Admin Review Panel -->
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 space-y-4">
            <h2 class="text-base font-bold text-white">{{ $isAdmin ? 'Admin Review Actions' : 'Review Status' }}</h2>
            @if ($isAdmin && count($allowedTransitions) > 0)
                <form method="POST" action="{{ route('verification.review', $verification->id) }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Transition To</label>
                        <select name="status" required class="w-full rounded-xl bg-slate-950 border border-slate-700 text-slate-200 text-xs px-3 py-2">
                            @foreach ($allowedTransitions as $nextStatus)
                                <option value="{{ $nextStatus }}">{{ $statusLabels[$nextStatus] ?? $nextStatus }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Review Notes</label>
                        <textarea name="review_notes" rows="2" placeholder="Optional verification remarks..." class="w-full rounded-xl bg-slate-950 border border-slate-700 text-slate-200 text-xs px-3 py-2"></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Rejection / Suspension Reason</label>
                        <textarea name="rejection_reason" rows="2" placeholder="Required if rejecting or suspending..." class="w-full rounded-xl bg-slate-950 border border-slate-700 text-slate-200 text-xs px-3 py-2"></textarea>
                    </div>
                    <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold transition">
                        Update Verification Status
                    </button>
                </form>
            @elseif ($isAdmin)
                <p class="text-xs text-slate-400">No further transitions available from current state.</p>
            @else
                <p class="text-xs text-slate-400 leading-relaxed">
                    Your application is reviewed by LifePulse administrators. You will receive a notification once its status changes.
                </p>
            @endif
        </div>
    </div>

    <!-- Verification Audit Timeline -->
    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6">
        <h2 class="text-base font-bold text-white mb-4">Audit Timeline</h2>
        <div class="space-y-3">
            @forelse ($verification->logs as $log)
                <div class="p-3.5 rounded-xl bg-slate-950/70 border border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                    <div>
                        <span class="font-bold text-white">{{ $log->from_status ? ($statusLabels[$log->from_status] ?? $log->from_status) . ' → ' : '' }}{{ $statusLabels[$log->to_status] ?? $log->to_status }}</span>
                        @if ($log->notes)
                            <p class="text-slate-400 mt-0.5">{{ $log->notes }}</p>
                        @endif
                    </div>
                    <div class="text-[11px] text-slate-500 shrink-0">
                        {{ $log->actor?->name ?? 'System' }} &bull; {{ $log->created_at?->format('d M Y H:i') }}
                    </div>
                </div>
            @empty
                <p class="text-xs text-slate-500">No audit entries recorded yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
