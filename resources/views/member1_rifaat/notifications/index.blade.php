@extends('layouts.app', ['title' => 'Notification Center - LifePulse'])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-2xl font-bold text-white tracking-tight">User Notification Center</h1>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold font-mono {{ $unreadCount > 0 ? 'bg-red-500/15 text-red-400 border border-red-500/30' : 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' }}">
                    {{ $unreadCount }} Unread
                </span>
            </div>
            <p class="text-xs text-slate-400 mt-1">Manage your in-app alerts, email dispatch preferences, and verified delivery audit logs</p>
        </div>

        <div class="flex items-center gap-2">
            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="px-4 py-2 bg-red-600 hover:bg-red-500 text-white font-bold text-xs rounded-xl shadow-md shadow-red-600/20 transition">
                        Mark All as Read
                    </button>
                </form>
            @endif
            <a href="{{ route('dashboard') }}" class="px-3.5 py-2 bg-slate-900 border border-slate-800 text-slate-400 hover:text-white font-semibold text-xs rounded-xl transition">
                &larr; Dashboard
            </a>
        </div>
    </div>

    <!-- Main Layout: Inbox (2 cols) + Preferences & Test Dispatch (1 col) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left/Main: Notification Feed -->
        <div class="lg:col-span-2 space-y-4">
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-sm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-slate-800">
                    <div>
                        <h2 class="text-sm font-bold text-white">In-App Alerts Inbox</h2>
                        <p class="text-[11px] text-slate-400">Real-time outreach invitations, expiry warnings, and clinical updates</p>
                    </div>

                    <!-- Category & Read Filters -->
                    <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                        @foreach (['all' => 'All', 'outreach' => 'Outreach', 'expiry' => 'Expiry', 'eligibility' => 'Eligibility', 'emergency' => 'Emergency'] as $key => $label)
                            <a href="{{ route('notifications.index', ['category' => $key, 'filter' => $selectedFilter]) }}"
                               class="px-2.5 py-1 rounded-lg font-semibold transition {{ $selectedCategory === $key ? 'bg-red-600 text-white' : 'bg-slate-800 text-slate-400 hover:text-white' }}">
                                {{ $label }}
                            </a>
                        @endforeach
                        <a href="{{ route('notifications.index', ['category' => $selectedCategory, 'filter' => $selectedFilter === 'unread' ? 'all' : 'unread']) }}"
                           class="px-2.5 py-1 rounded-lg font-semibold border transition {{ $selectedFilter === 'unread' ? 'bg-amber-500/20 text-amber-300 border-amber-500/40' : 'bg-slate-950 text-slate-400 border-slate-800 hover:text-white' }}">
                            Unread Only
                        </a>
                    </div>
                </div>

                @if ($notifications->isEmpty())
                    <div class="text-center py-12 text-slate-500 text-xs">
                        No notifications match the current filter.
                    </div>
                @else
                    <div class="space-y-3">
                        @foreach ($notifications as $item)
                            <div class="p-4 rounded-xl border transition {{ $item->is_read ? 'bg-slate-950/60 border-slate-800/80 opacity-80' : 'bg-slate-950 border-red-500/40 shadow-sm' }}">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="space-y-1 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            @if (! $item->is_read)
                                                <span class="w-2 h-2 rounded-full bg-red-500 animate-pulse"></span>
                                            @endif
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase
                                                @if ($item->severity === 'critical') bg-red-600 text-white
                                                @elseif ($item->severity === 'warning') bg-amber-500/20 text-amber-300 border border-amber-500/30
                                                @else bg-blue-500/15 text-blue-300 border border-blue-500/30 @endif">
                                                {{ $item->severity }}
                                            </span>
                                            <span class="px-2 py-0.5 rounded bg-slate-800 text-slate-300 text-[10px] font-semibold uppercase">
                                                {{ $item->category }}
                                            </span>
                                            <span class="text-[11px] text-slate-500 font-mono">
                                                {{ $item->created_at->diffForHumans() }}
                                            </span>
                                        </div>

                                        <h3 class="text-sm font-bold text-white">{{ $item->title }}</h3>
                                        <p class="text-xs text-slate-300 leading-relaxed">{{ $item->message }}</p>

                                        @if ($item->action_url || !empty($item->metadata['decline_url']))
                                            <div class="flex flex-wrap items-center gap-2 pt-2">
                                                @if ($item->action_url)
                                                    <a href="{{ $item->action_url }}" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-[11px] font-bold transition">
                                                        {{ $item->action_label ?? 'Open Link' }}
                                                    </a>
                                                @endif
                                                @if (!empty($item->metadata['decline_url']))
                                                    <a href="{{ $item->metadata['decline_url'] }}" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-[11px] font-semibold transition">
                                                        Decline Request
                                                    </a>
                                                @endif
                                            </div>
                                        @endif
                                    </div>

                                    <div class="flex items-center gap-1.5 shrink-0">
                                        @if (! $item->is_read)
                                            <form method="POST" action="{{ route('notifications.read', $item->id) }}">
                                                @csrf
                                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-emerald-400 text-[11px] font-semibold border border-slate-700 transition">
                                                    Mark Read
                                                </button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('notifications.destroy', $item->id) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2 py-1 rounded-lg bg-slate-900 hover:bg-red-950/60 text-slate-500 hover:text-red-400 text-[11px] border border-slate-800 transition" title="Delete notification">
                                                &times;
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <!-- Right Sidebar: Preference Toggles & Test Dispatch -->
        <div class="space-y-6">
            <!-- Preference Toggles -->
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-sm space-y-4">
                <div class="pb-3 border-b border-slate-800">
                    <h2 class="text-sm font-bold text-white">Notification Preferences</h2>
                    <p class="text-[11px] text-slate-400">Control delivery channels and alert categories</p>
                </div>

                <form method="POST" action="{{ route('notifications.preferences') }}" class="space-y-3 text-xs">
                    @csrf

                    <label class="flex items-center justify-between p-3 rounded-xl bg-slate-950 border border-slate-800 cursor-pointer">
                        <div>
                            <span class="font-semibold text-white block">In-App Bell Alerts</span>
                            <span class="text-[11px] text-slate-400">Show alerts in your notification feed</span>
                        </div>
                        <input type="checkbox" name="in_app_enabled" value="1" {{ $preferences->in_app_enabled ? 'checked' : '' }} class="w-4 h-4 accent-red-600 rounded">
                    </label>

                    <label class="flex items-center justify-between p-3 rounded-xl bg-slate-950 border border-slate-800 cursor-pointer">
                        <div>
                            <span class="font-semibold text-white block">Email Alert Dispatch</span>
                            <span class="text-[11px] text-slate-400">Send emails to {{ $user->email }}</span>
                        </div>
                        <input type="checkbox" name="email_enabled" value="1" {{ $preferences->email_enabled ? 'checked' : '' }} class="w-4 h-4 accent-red-600 rounded">
                    </label>

                    <label class="flex items-center justify-between p-3 rounded-xl bg-slate-950 border border-slate-800 cursor-pointer">
                        <div>
                            <span class="font-semibold text-white block">Batch Outreach Requests</span>
                            <span class="text-[11px] text-slate-400">Donor matching invitations</span>
                        </div>
                        <input type="checkbox" name="outreach_alerts" value="1" {{ $preferences->outreach_alerts ? 'checked' : '' }} class="w-4 h-4 accent-red-600 rounded">
                    </label>

                    <label class="flex items-center justify-between p-3 rounded-xl bg-slate-950 border border-slate-800 cursor-pointer">
                        <div>
                            <span class="font-semibold text-white block">Inventory Expiry Alerts</span>
                            <span class="text-[11px] text-slate-400">Stock &amp; shelf-life warnings</span>
                        </div>
                        <input type="checkbox" name="expiry_alerts" value="1" {{ $preferences->expiry_alerts ? 'checked' : '' }} class="w-4 h-4 accent-red-600 rounded">
                    </label>

                    <label class="flex items-center justify-between p-3 rounded-xl bg-slate-950 border border-slate-800 cursor-pointer">
                        <div>
                            <span class="font-semibold text-white block">Eligibility &amp; Cooldown</span>
                            <span class="text-[11px] text-slate-400">Medical status updates</span>
                        </div>
                        <input type="checkbox" name="eligibility_alerts" value="1" {{ $preferences->eligibility_alerts ? 'checked' : '' }} class="w-4 h-4 accent-red-600 rounded">
                    </label>

                    <label class="flex items-center justify-between p-3 rounded-xl bg-slate-950 border border-red-500/20 cursor-pointer">
                        <div>
                            <span class="font-semibold text-rose-300 block">Critical Emergency Override</span>
                            <span class="text-[11px] text-slate-400">Always receive SOS critical alerts</span>
                        </div>
                        <input type="checkbox" name="emergency_override" value="1" {{ $preferences->emergency_override ? 'checked' : '' }} class="w-4 h-4 accent-red-600 rounded">
                    </label>

                    <button type="submit" class="w-full py-2.5 bg-red-600 hover:bg-red-500 text-white font-bold text-xs rounded-xl shadow-md shadow-red-600/20 transition">
                        Save Preferences
                    </button>
                </form>
            </div>

            <!-- Test Dispatch Simulator -->
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-sm space-y-4">
                <div class="pb-3 border-b border-slate-800">
                    <h2 class="text-sm font-bold text-white">Send Test Notification</h2>
                    <p class="text-[11px] text-slate-400">Test preference filtering, email dispatch, and audit log tracking</p>
                </div>

                <form method="POST" action="{{ route('notifications.test') }}" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="text-[11px] text-slate-400 block mb-1">Category</label>
                        <select name="category" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white">
                            <option value="outreach">Outreach</option>
                            <option value="expiry">Expiry</option>
                            <option value="eligibility">Eligibility</option>
                            <option value="emergency">Emergency</option>
                            <option value="system">System</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-[11px] text-slate-400 block mb-1">Severity</label>
                        <select name="severity" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white">
                            <option value="info">Info</option>
                            <option value="warning">Warning</option>
                            <option value="critical">Critical</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-[11px] text-slate-400 block mb-1">Title (Optional)</label>
                        <input type="text" name="title" placeholder="Test Alert Verification" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-3 py-2 text-white">
                    </div>
                    <button type="submit" class="w-full py-2.5 bg-slate-800 hover:bg-slate-700 text-white font-bold text-xs rounded-xl border border-slate-700 transition">
                        Dispatch Test Alert
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Delivery Audit Logs Table -->
    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-sm space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-800">
            <div>
                <h2 class="text-sm font-bold text-white">Delivery Audit Logs</h2>
                <p class="text-[11px] text-slate-400">Immutable record of in-app and email alert dispatches (including preference-skipped channels)</p>
            </div>
            <span class="text-xs font-mono text-slate-400">{{ $deliveryLogs->count() }} log record(s)</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-800 text-slate-400 text-[11px] uppercase tracking-wider">
                        <th class="py-2.5 px-3">Dispatched At</th>
                        <th class="py-2.5 px-3">Channel</th>
                        <th class="py-2.5 px-3">Category</th>
                        <th class="py-2.5 px-3">Recipient</th>
                        <th class="py-2.5 px-3">Subject</th>
                        <th class="py-2.5 px-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @forelse ($deliveryLogs as $log)
                        <tr class="hover:bg-slate-800/30">
                            <td class="py-2.5 px-3 font-mono text-slate-400">{{ $log->dispatched_at->format('M d, H:i:s') }}</td>
                            <td class="py-2.5 px-3 font-mono uppercase text-slate-300">{{ $log->channel }}</td>
                            <td class="py-2.5 px-3 uppercase text-slate-400">{{ $log->category }}</td>
                            <td class="py-2.5 px-3 font-mono text-slate-300">{{ $log->recipient_address }}</td>
                            <td class="py-2.5 px-3 text-white">{{ $log->subject }}</td>
                            <td class="py-2.5 px-3">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase
                                    @if (in_array($log->status, ['delivered', 'sent'])) bg-emerald-500/15 text-emerald-400
                                    @elseif ($log->status === 'skipped_by_preference') bg-amber-500/15 text-amber-300
                                    @else bg-red-500/15 text-red-400 @endif">
                                    {{ str_replace('_', ' ', $log->status) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-8 text-slate-500">
                                No delivery audit records logged yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
