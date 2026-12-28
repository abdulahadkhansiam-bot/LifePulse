@php
    $isAdmin = auth()->user() && auth()->user()->role === 'admin';
@endphp

<a href="{{ route('dashboard') }}" class="flex items-center px-3 py-2 md:py-1.5 rounded-lg text-sm {{ request()->routeIs('dashboard') ? 'bg-red-600/10 text-red-400 font-semibold border border-red-500/20' : 'text-slate-300 hover:text-white hover:bg-slate-800' }} transition">
    Dashboard
</a>
<a href="{{ route('donor.eligibility') }}" class="flex items-center px-3 py-2 md:py-1.5 rounded-lg text-sm {{ request()->routeIs('donor.eligibility*') ? 'bg-red-600/10 text-red-400 font-semibold border border-red-500/20' : 'text-slate-300 hover:text-white hover:bg-slate-800' }} transition">
    Donor Eligibility
</a>
<a href="{{ route('inventory.alerts') }}" class="flex items-center px-3 py-2 md:py-1.5 rounded-lg text-sm {{ request()->routeIs('inventory.alerts*') ? 'bg-red-600/10 text-red-400 font-semibold border border-red-500/20' : 'text-slate-300 hover:text-white hover:bg-slate-800' }} transition">
    Stock &amp; Expiry Alerts
</a>
<a href="{{ route('search.nearby') }}" class="flex items-center px-3 py-2 md:py-1.5 rounded-lg text-sm {{ request()->routeIs('search.nearby*') ? 'bg-red-600/10 text-red-400 font-semibold border border-red-500/20' : 'text-slate-300 hover:text-white hover:bg-slate-800' }} transition">
    Nearby Search
</a>
@if (auth()->user() && in_array(auth()->user()->role, ['hospital', 'admin']))
    <a href="{{ route('outreach.status') }}" class="flex items-center px-3 py-2 md:py-1.5 rounded-lg text-sm {{ request()->routeIs('outreach.*') ? 'bg-red-600/10 text-red-400 font-semibold border border-red-500/20' : 'text-slate-300 hover:text-white hover:bg-slate-800' }} transition">
        Outreach
    </a>
@endif
<a href="{{ route('blood.requests') }}" class="flex items-center px-3 py-2 md:py-1.5 rounded-lg text-sm {{ request()->routeIs('blood.requests*') ? 'bg-red-600/10 text-red-400 font-semibold border border-red-500/20' : 'text-slate-300 hover:text-white hover:bg-slate-800' }} transition">
    Blood Requests
</a>
<a href="{{ route('emergency.broadcast') }}" class="flex items-center px-3 py-2 md:py-1.5 rounded-lg text-sm {{ request()->routeIs('emergency.*') ? 'bg-red-600/10 text-red-400 font-semibold border border-red-500/20' : 'text-slate-300 hover:text-white hover:bg-slate-800' }} transition">
    <span aria-hidden="true">🚨</span> Emergency
</a>
<a href="{{ route('screening.index') }}" class="flex items-center px-3 py-2 md:py-1.5 rounded-lg text-sm {{ request()->routeIs('screening.*') ? 'bg-emerald-600/10 text-emerald-400 font-semibold border border-emerald-500/20' : 'text-slate-300 hover:text-white hover:bg-slate-800' }} transition">
    <span aria-hidden="true">🩺</span> Screening
</a>
<a href="{{ route('allocation.index') }}" class="flex items-center px-3 py-2 md:py-1.5 rounded-lg text-sm {{ request()->routeIs('allocation.*') ? 'bg-indigo-600/10 text-indigo-400 font-semibold border border-indigo-500/20' : 'text-slate-300 hover:text-white hover:bg-slate-800' }} transition">
    <span aria-hidden="true">🩸</span> Allocation
</a>
<a href="{{ route('camp.index') }}" class="flex items-center px-3 py-2 md:py-1.5 rounded-lg text-sm {{ request()->routeIs('camp.*') ? 'bg-purple-600/10 text-purple-400 font-semibold border border-purple-500/20' : 'text-slate-300 hover:text-white hover:bg-slate-800' }} transition">
    <span aria-hidden="true">🏕️</span> Camps
</a>
<a href="{{ route('analytics.index') }}" class="flex items-center px-3 py-2 md:py-1.5 rounded-lg text-sm {{ request()->routeIs('analytics') ? 'bg-slate-600/10 text-slate-400 font-semibold border border-slate-500/20' : 'text-slate-300 hover:text-white hover:bg-slate-800' }} transition">
    <span aria-hidden="true">📊</span> Analytics
</a>
@if ($isAdmin)
    <a href="{{ route('abuse.index') }}" class="flex items-center px-3 py-2 md:py-1.5 rounded-lg text-sm {{ request()->routeIs('abuse.*') ? 'bg-red-600/10 text-red-400 font-semibold border border-red-500/20' : 'text-slate-300 hover:text-white hover:bg-slate-800' }} transition">
        <span aria-hidden="true">🛡️</span> Fraud
    </a>
@endif
<a href="{{ route('profile.edit') }}" class="flex items-center px-3 py-2 md:py-1.5 rounded-lg text-sm {{ request()->routeIs('profile.*') ? 'bg-red-600/10 text-red-400 font-semibold border border-red-500/20' : 'text-slate-300 hover:text-white hover:bg-slate-800' }} transition">
    Profile
</a>