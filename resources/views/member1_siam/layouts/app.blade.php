<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Member 1 (Siam) - LifePulse')</title>

    {{-- Bootstrap 5 via CDN.
        The team's main layout uses Tailwind; Member 1 (Siam)'s pages use
        Bootstrap 5 for the form / table-heavy inventory + appointment UIs.
        Loading Bootstrap only on Member 1's pages keeps the two CSS systems
        isolated from the rest of the app. --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background:#f5f7fa; }
        .navbar-brand img { height:32px; }
        .card.stat-card { border:none; border-radius:.75rem; }
        .stat-card .stat-value { font-size:1.75rem; font-weight:700; line-height:1; }
        .table thead th { background:#eef2f7; font-weight:600; }
        .badge-status { font-size:.85em; }
        .nav-link.active { font-weight:600; color:#dc2626 !important; }
        .btn-blood { background:#dc2626; border-color:#dc2626; color:#fff; }
        .btn-blood:hover { background:#b91c1c; border-color:#b91c1c; color:#fff; }
        footer.app-footer { padding:2rem 0; color:#6b7280; font-size:.9rem; }
    </style>
</head>
<body>
<div class="d-flex flex-column min-vh-100">

    {{-- Simplified nav - only Member 1's sections. The team's main nav lives
         on the dashboard / other members' pages. --}}
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold text-danger" href="{{ route('dashboard') }}">
                <i class="bi bi-droplet-half-fill"></i> Member 1 (Siam) · LifePulse
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navM2">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navM2">
                @auth
                    <ul class="navbar-nav me-auto">
                        @if(in_array(auth()->user()->role, ['admin','hospital']))
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('member1_siam.donor-matching.*') ? 'active' : '' }}"
                               href="{{ route('member1_siam.donor-matching.index') }}">Donor Matching</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('member1_siam.blood-units.*', 'member1_siam.inventory.*') ? 'active' : '' }}"
                               href="{{ route('member1_siam.blood-units.index') }}">Inventory</a>
                        </li>
                        @endif
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('member1_siam.appointments.*', 'member1_siam.appointment-slots.*') ? 'active' : '' }}"
                               href="{{ route('member1_siam.appointments.index') }}">Appointments</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('member1_siam.reminders.*') ? 'active' : '' }}"
                               href="{{ route('member1_siam.reminders.index') }}">Reminders</a>
                        </li>
                        @if(auth()->user()->role === 'admin')
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('member1_siam.audit-logs.*') ? 'active' : '' }}"
                               href="{{ route('member1_siam.audit-logs.index') }}">Audit Trail</a>
                        </li>
                        @endif
                    </ul>
                @endauth
                <ul class="navbar-nav ms-auto">
                    @auth
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('dashboard') }}">← Back to main dashboard</a>
                        </li>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" data-bs-toggle="dropdown" href="#">
                                <i class="bi bi-person-circle"></i>
                                {{ auth()->user()->name }}
                                <span class="badge text-bg-secondary">{{ ucfirst(auth()->user()->role) }}</span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="{{ route('dashboard') }}">Dashboard</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="dropdown-item text-danger">
                                            <i class="bi bi-box-arrow-right"></i> Logout
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </li>
                    @endauth
                </ul>
            </div>
        </div>
    </nav>

    @if(session('success'))
        <div class="container mt-3">
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
    @endif
    @if(session('error'))
        <div class="container mt-3">
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
    @endif

    <main class="container py-4 flex-grow-1">
        @yield('content')
    </main>

    <footer class="app-footer bg-white border-top mt-auto">
        <div class="container text-center">
            Member 1 (Siam) · Features R4, R7, R9, R12, R18 · Laravel 11 MVC · LifePulse
        </div>
    </footer>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
