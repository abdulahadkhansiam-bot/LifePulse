@extends('layouts.app', ['title' => 'Donor Milestones & Digital Card - LifePulse'])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
    <!-- Header Banner -->
    <div class="bg-gradient-to-r from-rose-950/70 via-slate-900 to-slate-900 border border-slate-800 rounded-2xl p-6 sm:p-8 flex flex-col md:flex-row md:items-center justify-between gap-6 shadow-xl">
        <div>
            <span class="px-2.5 py-0.5 rounded-full bg-rose-600/20 border border-rose-500/30 text-rose-300 font-bold uppercase text-[10px] tracking-wider">
                Feature R2 &bull; Donor Recognition
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight mt-2">Milestones &amp; Digital Donor Card</h1>
            <p class="text-sm text-slate-400 mt-1">
                Track verified blood donations, unlock lifesaver badges, and generate a verifiable digital donor card.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            @if ($activeCard)
                <a href="{{ route('milestones.card', $activeCard->id) }}" class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold border border-slate-700 transition">
                    View Active Card
                </a>
                <a href="{{ route('milestones.card.download', $activeCard->id) }}" class="px-4 py-2.5 rounded-xl bg-emerald-600/20 hover:bg-emerald-600/30 text-emerald-300 text-xs font-bold border border-emerald-500/30 transition">
                    Download SVG
                </a>
            @endif
            <form method="POST" action="{{ route('milestones.card.generate') }}">
                @csrf
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-red-600 hover:bg-red-500 text-white text-xs font-bold shadow-md shadow-red-600/20 transition">
                    {{ $activeCard ? 'Refresh Donor Card' : 'Generate Donor Card' }}
                </button>
            </form>
        </div>
    </div>

    <!-- Summary Metric Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-slate-900/80 border border-slate-800 rounded-2xl p-5">
            <span class="text-xs text-slate-400 font-medium block">Verified Donations</span>
            <div class="mt-1 text-3xl font-extrabold text-white">{{ $evaluation['total_donations'] }}</div>
            <span class="text-[11px] text-slate-400 mt-1 block">Confirmed by hospital staff</span>
        </div>

        <div class="bg-slate-900/80 border border-slate-800 rounded-2xl p-5">
            <span class="text-xs text-slate-400 font-medium block">Estimated Lives Impacted</span>
            <div class="mt-1 text-3xl font-extrabold text-emerald-400">{{ $evaluation['lives_impacted'] }}</div>
            <span class="text-[11px] text-slate-400 mt-1 block">Up to 3 lives per donation</span>
        </div>

        <div class="bg-slate-900/80 border border-slate-800 rounded-2xl p-5">
            <span class="text-xs text-slate-400 font-medium block">Current Tier</span>
            <div class="mt-1 flex items-center gap-2">
                <span class="text-2xl">{{ $evaluation['current_tier_meta']['icon'] ?? '🩸' }}</span>
                <span class="text-lg font-bold text-rose-400">{{ $evaluation['current_tier'] }}</span>
            </div>
            <span class="text-[11px] text-slate-400 mt-1 block">{{ $evaluation['unlocked']->count() }} of {{ count($tiers) }} badges unlocked</span>
        </div>

        <div class="bg-slate-900/80 border border-slate-800 rounded-2xl p-5">
            <span class="text-xs text-slate-400 font-medium block">Active Digital Card</span>
            @if ($activeCard)
                <div class="mt-1 text-sm font-mono font-bold text-white break-all">{{ $activeCard->card_number }}</div>
                <span class="text-[11px] text-emerald-400 mt-1 block font-semibold">Valid until {{ $activeCard->expires_at?->format('d M Y') ?? '—' }}</span>
            @else
                <div class="mt-1 text-sm font-semibold text-slate-400">Not generated yet</div>
                <span class="text-[11px] text-slate-500 mt-1 block">Click Generate Donor Card above</span>
            @endif
        </div>
    </div>

    <!-- Progress Toward Next Milestone -->
    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-white">Progress to Next Milestone</h2>
                @if ($evaluation['next_tier'])
                    <p class="text-xs text-slate-400">
                        {{ $evaluation['donations_to_next'] }} more verified donation(s) to unlock
                        <span class="font-bold text-rose-300">{{ $evaluation['next_tier']['icon'] }} {{ $evaluation['next_tier']['name'] }}</span>.
                    </p>
                @else
                    <p class="text-xs text-emerald-400 font-semibold">Congratulations! You have unlocked every milestone tier.</p>
                @endif
            </div>
            <span class="text-sm font-extrabold text-white">{{ $evaluation['progress_percent'] }}%</span>
        </div>
        <div class="w-full h-3 rounded-full bg-slate-800 overflow-hidden">
            <div class="h-full bg-gradient-to-r from-red-600 to-rose-400 transition-all duration-500" style="width: {{ $evaluation['progress_percent'] }}%"></div>
        </div>
    </div>

    <!-- Milestone Badges Grid -->
    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6">
        <h2 class="text-base font-bold text-white mb-4">Lifesaver Badge Gallery</h2>
        @php
            $unlockedMap = $evaluation['unlocked']->keyBy('tier_key');
        @endphp
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($tiers as $tier)
                @php
                    $earned = $unlockedMap->get($tier['key']);
                @endphp
                <div class="p-4 rounded-xl border {{ $earned ? 'bg-slate-950 border-rose-500/40' : 'bg-slate-950/40 border-slate-800 opacity-60' }} flex items-start gap-3">
                    <div class="w-12 h-12 rounded-xl flex items-center justify-center text-2xl shrink-0 {{ $earned ? 'bg-rose-600/20 border border-rose-500/30' : 'bg-slate-800 border border-slate-700' }}">
                        {{ $tier['icon'] }}
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-sm font-bold text-white truncate">{{ $tier['name'] }}</h3>
                            @if ($earned)
                                <span class="px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 text-[10px] font-bold uppercase shrink-0">Unlocked</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full bg-slate-800 text-slate-400 text-[10px] font-bold shrink-0">{{ $tier['required'] }} req</span>
                            @endif
                        </div>
                        <p class="text-xs text-slate-400 mt-1">{{ $tier['description'] }}</p>
                        @if ($earned)
                            <p class="text-[10px] text-slate-500 mt-1">Achieved {{ $earned->achieved_at->format('d M Y') }}</p>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Log Donation Form -->
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6">
            <h2 class="text-base font-bold text-white mb-1">Log Blood Donation</h2>
            <p class="text-xs text-slate-400 mb-4">
                {{ in_array($user->role, ['hospital', 'admin']) ? 'Staff-logged donations are verified immediately.' : 'Self-logged donations await hospital verification.' }}
            </p>
            <form method="POST" action="{{ route('milestones.donations.store') }}" class="space-y-3">
                @csrf
                @if (in_array($user->role, ['hospital', 'admin']))
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Donor (optional, defaults to you)</label>
                        <select name="donor_id" class="w-full rounded-xl bg-slate-950 border border-slate-700 text-slate-200 text-xs px-3 py-2">
                            <option value="">— Select Donor —</option>
                            @foreach ($donors as $d)
                                <option value="{{ $d->id }}">{{ $d->name }} ({{ $d->blood_group ?? 'N/A' }})</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Donation Date</label>
                        <input type="date" name="donation_date" value="{{ old('donation_date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required class="w-full rounded-xl bg-slate-950 border border-slate-700 text-slate-200 text-xs px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Blood Group</label>
                        <select name="blood_group" required class="w-full rounded-xl bg-slate-950 border border-slate-700 text-slate-200 text-xs px-3 py-2">
                            @foreach ($bloodGroups as $bg)
                                <option value="{{ $bg }}" {{ old('blood_group', $user->blood_group) === $bg ? 'selected' : '' }}>{{ $bg }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Component</label>
                        <select name="component_type" required class="w-full rounded-xl bg-slate-950 border border-slate-700 text-slate-200 text-xs px-3 py-2">
                            @foreach ($components as $key => $label)
                                <option value="{{ $key }}" {{ old('component_type') === $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Volume (ml)</label>
                        <input type="number" name="volume_ml" value="{{ old('volume_ml', 450) }}" min="100" max="600" required class="w-full rounded-xl bg-slate-950 border border-slate-700 text-slate-200 text-xs px-3 py-2">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Hospital / Center Name</label>
                    <input type="text" name="center_name" value="{{ old('center_name') }}" placeholder="e.g. Dhaka Medical College Blood Bank" required class="w-full rounded-xl bg-slate-950 border border-slate-700 text-slate-200 text-xs px-3 py-2">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Notes (optional)</label>
                    <textarea name="notes" rows="2" class="w-full rounded-xl bg-slate-950 border border-slate-700 text-slate-200 text-xs px-3 py-2">{{ old('notes') }}</textarea>
                </div>

                <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-red-600 hover:bg-red-500 text-white text-xs font-bold transition">
                    Record Donation
                </button>
            </form>
        </div>

        <!-- Donation History -->
        <div class="lg:col-span-2 bg-slate-900 border border-slate-800 rounded-2xl p-6">
            <h2 class="text-base font-bold text-white mb-4">Your Donation History</h2>
            @if ($donations->isEmpty())
                <div class="p-8 text-center rounded-xl bg-slate-950/60 border border-slate-800 text-xs text-slate-400">
                    No donations logged yet. Record your first donation to start unlocking milestone badges.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="text-slate-400 border-b border-slate-800 uppercase text-[10px]">
                            <tr>
                                <th class="py-2 pr-3">Date</th>
                                <th class="py-2 pr-3">Center</th>
                                <th class="py-2 pr-3">Group / Type</th>
                                <th class="py-2 pr-3">Volume</th>
                                <th class="py-2">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/70">
                            @foreach ($donations as $donation)
                                <tr>
                                    <td class="py-2.5 pr-3 text-slate-200 whitespace-nowrap">{{ $donation->donation_date->format('d M Y') }}</td>
                                    <td class="py-2.5 pr-3 text-slate-300">{{ $donation->center_name }}</td>
                                    <td class="py-2.5 pr-3">
                                        <span class="font-bold text-red-400">{{ $donation->blood_group }}</span>
                                        <span class="text-slate-500">&bull; {{ $components[$donation->component_type] ?? $donation->component_type }}</span>
                                    </td>
                                    <td class="py-2.5 pr-3 text-slate-300">{{ $donation->volume_ml }} ml</td>
                                    <td class="py-2.5">
                                        @if ($donation->status === 'verified')
                                            <span class="px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 text-[10px] font-bold uppercase">Verified</span>
                                        @elseif ($donation->status === 'rejected')
                                            <span class="px-2 py-0.5 rounded-full bg-red-500/20 text-red-300 text-[10px] font-bold uppercase">Rejected</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full bg-amber-500/20 text-amber-300 text-[10px] font-bold uppercase">Pending</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <!-- Staff Verification Queue -->
    @if (in_array($user->role, ['hospital', 'admin']) && $pendingQueue->isNotEmpty())
        <div class="bg-slate-900 border border-amber-500/30 rounded-2xl p-6">
            <h2 class="text-base font-bold text-amber-300 mb-3">Pending Donation Verifications ({{ $pendingQueue->count() }})</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="text-slate-400 border-b border-slate-800 uppercase text-[10px]">
                        <tr>
                            <th class="py-2 pr-3">Donor</th>
                            <th class="py-2 pr-3">Date</th>
                            <th class="py-2 pr-3">Center</th>
                            <th class="py-2 pr-3">Group / Volume</th>
                            <th class="py-2 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/70">
                        @foreach ($pendingQueue as $pending)
                            <tr>
                                <td class="py-2.5 pr-3 text-white font-semibold">{{ $pending->donor?->name ?? 'Unknown' }}</td>
                                <td class="py-2.5 pr-3 text-slate-300">{{ $pending->donation_date->format('d M Y') }}</td>
                                <td class="py-2.5 pr-3 text-slate-300">{{ $pending->center_name }}</td>
                                <td class="py-2.5 pr-3 text-slate-300">{{ $pending->blood_group }} &bull; {{ $pending->volume_ml }} ml</td>
                                <td class="py-2.5 text-right">
                                    <form method="POST" action="{{ route('milestones.donations.verify', $pending->id) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="px-3 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-[11px] font-bold transition">
                                            Verify &amp; Award
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Community Leaderboard -->
    @if ($leaderboard->isNotEmpty())
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6">
            <h2 class="text-base font-bold text-white mb-4">Top Donors Leaderboard</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach ($leaderboard as $index => $entry)
                    <div class="p-3.5 rounded-xl bg-slate-950/70 border border-slate-800 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-7 h-7 rounded-lg bg-slate-800 text-xs font-extrabold text-rose-400 flex items-center justify-center shrink-0">#{{ $index + 1 }}</span>
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-white truncate">{{ $entry['donor']?->name ?? 'Donor' }}</p>
                                <p class="text-[10px] text-slate-400">{{ $entry['icon'] }} {{ $entry['tier'] }} &bull; {{ $entry['donor']?->blood_group ?? 'N/A' }}</p>
                            </div>
                        </div>
                        <span class="text-xs font-extrabold text-emerald-400 shrink-0">{{ $entry['verified_count'] }} dons</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
