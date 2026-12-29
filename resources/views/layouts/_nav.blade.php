@php
    $isAdmin = auth()->user() && auth()->user()->role === 'admin';
    $navLinkBase = 'flex items-center gap-1 px-2.5 py-2 md:py-1 rounded-lg text-xs lg:text-sm whitespace-nowrap shrink-0 transition';
@endphp

<a href="{{ route('dashboard') }}" class="{{ $navLinkBase }} {{ request()->routeIs('dashboard') ? 'bg-red-600/10 text-red-400 font-semibold border border-red-500/20' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
    Dashboard
</a>
<a href="{{ route('donor.eligibility') }}" class="{{ $navLinkBase }} {{ request()->routeIs('donor.eligibility*') ? 'bg-red-600/10 text-red-400 font-semibold border border-red-500/20' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
    Donor Eligibility
</a>
<a href="{{ route('inventory.alerts') }}" class="{{ $navLinkBase }} {{ request()->routeIs('inventory.alerts*') ? 'bg-red-600/10 text-red-400 font-semibold border border-red-500/20' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
    Stock &amp; Expiry Alerts
</a>
<a href="{{ route('search.nearby') }}" class="{{ $navLinkBase }} {{ request()->routeIs('search.nearby*') ? 'bg-red-600/10 text-red-400 font-semibold border border-red-500/20' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
    Nearby Search
</a>
@if (auth()->user() && in_array(auth()->user()->role, ['hospital', 'admin']))
    <a href="{{ route('outreach.status') }}" class="{{ $navLinkBase }} {{ request()->routeIs('outreach.*') ? 'bg-red-600/10 text-red-400 font-semibold border border-red-500/20' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
        Outreach
    </a>
@endif
<a href="{{ route('blood.requests') }}" class="{{ $navLinkBase }} {{ request()->routeIs('blood.requests*') ? 'bg-red-600/10 text-red-400 font-semibold border border-red-500/20' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
    Blood Requests
</a>
<a href="{{ route('emergency.broadcast') }}" class="{{ $navLinkBase }} {{ request()->routeIs('emergency.*') ? 'bg-red-600/10 text-red-400 font-semibold border border-red-500/20' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
    <span aria-hidden="true">🚨</span> Emergency
</a>
<a href="{{ route('screening.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('screening.*') ? 'bg-emerald-600/10 text-emerald-400 font-semibold border border-emerald-500/20' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
    <span aria-hidden="true">🩺</span> Screening
</a>
<a href="{{ route('allocation.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('allocation.*') ? 'bg-indigo-600/10 text-indigo-400 font-semibold border border-indigo-500/20' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
    <span aria-hidden="true">🩸</span> Allocation
</a>
<a href="{{ route('camp.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('camp.*') ? 'bg-purple-600/10 text-purple-400 font-semibold border border-purple-500/20' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
    <span aria-hidden="true">🏕️</span> Camps
</a>
<a href="{{ route('analytics.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('analytics') ? 'bg-slate-600/10 text-slate-400 font-semibold border border-slate-500/20' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
    <span aria-hidden="true">📊</span> Analytics
</a>
<a href="{{ route('milestones.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('milestones.*') ? 'bg-rose-600/10 text-rose-400 font-semibold border border-rose-500/20' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
    Milestones
</a>
<a href="{{ route('reliability.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('reliability.*') ? 'bg-blue-600/10 text-blue-400 font-semibold border border-blue-500/20' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
    Reliability
</a>
<a href="{{ route('verification.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('verification.*') ? 'bg-emerald-600/10 text-emerald-400 font-semibold border border-emerald-500/20' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
    KYC Verification
</a>
@if ($isAdmin)
    <a href="{{ route('abuse.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('abuse.*') ? 'bg-red-600/10 text-red-400 font-semibold border border-red-500/20' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
        <span aria-hidden="true">🛡️</span> Fraud
    </a>
@endif
<a href="{{ route('profile.edit') }}" class="{{ $navLinkBase }} {{ request()->routeIs('profile.*') ? 'bg-red-600/10 text-red-400 font-semibold border border-red-500/20' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}">
    Profile
</a>