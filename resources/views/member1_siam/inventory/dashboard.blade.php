@extends('member1_siam.layouts.app')

@section('title', 'Inventory Dashboard')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0"><i class="bi bi-boxes text-danger"></i> Inventory Dashboard</h1>
    <a href="{{ route('member1_siam.blood-units.create') }}" class="btn btn-blood">
        <i class="bi bi-plus-lg"></i> Add Unit
    </a>
</div>

<form method="GET" action="{{ route('member1_siam.inventory.dashboard') }}" class="card shadow-sm border-0 mb-4">
    <div class="card-body py-2">
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small mb-1">Center</label>
                <select name="center_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    @foreach($centers as $c)
                        <option value="{{ $c->id }}" @if((string) $centerId === (string) $c->id) selected @endif>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>
</form>

{{-- Status stat cards --}}
<div class="row g-3 mb-4">
    @php
        $statCards = [
            'available' => ['icon' => 'droplet-half', 'color' => 'success', 'label' => 'Available'],
            'reserved'  => ['icon' => 'bookmark-fill', 'color' => 'warning', 'label' => 'Reserved'],
            'issued'    => ['icon' => 'box-arrow-up-right', 'color' => 'info', 'label' => 'Issued'],
            'expired'   => ['icon' => 'exclamation-triangle', 'color' => 'danger', 'label' => 'Expired'],
        ];
    @endphp
    @foreach($statCards as $status => $cfg)
        <div class="col-6 col-md-3">
            <div class="card stat-card shadow-sm border-0 h-100">
                <div class="card-body d-flex align-items-center">
                    <div class="me-3">
                        <span class="badge text-bg-{{ $cfg['color'] }} rounded-pill p-2">
                            <i class="bi bi-{{ $cfg['icon'] }}"></i>
                        </span>
                    </div>
                    <div>
                        <div class="stat-value text-{{ $cfg['color'] }}">{{ number_format($statusCounts->get($status, 0)) }}</div>
                        <div class="text-muted small">{{ $cfg['label'] }}</div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-3">
    {{-- Stock grid --}}
    <div class="col-lg-7">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white border-0 fw-bold">
                <i class="bi bi-table"></i> Stock by Group &times; Component
                <span class="text-muted small">(available units)</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Group</th>
                                @foreach($components as $c)
                                    <th class="text-center">{{ ucfirst($c) }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($groups as $g)
                                <tr>
                                    <td><span class="badge text-bg-danger">{{ $g }}</span></td>
                                    @foreach($components as $c)
                                        @php
                                            $count = $stockRows->get($g . '|' . $c)?->count ?? 0;
                                        @endphp
                                        <td class="text-center">
                                            <span class="badge text-bg-{{ $count > 0 ? 'light' : 'secondary' }} fs-6">{{ $count }}</span>
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Low stock alerts --}}
    <div class="col-lg-5">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white border-0 fw-bold">
                <i class="bi bi-exclamation-triangle text-danger"></i> Low Stock Alerts
            </div>
            <div class="card-body">
                @forelse($lowStock as $entry)
                    <div class="d-flex justify-content-between align-items-center py-1">
                        <div>
                            <span class="badge text-bg-danger">{{ $entry['blood_group'] }}</span>
                            <span class="ms-1">{{ ucfirst($entry['component']) }}</span>
                        </div>
                        <div>
                            <span class="badge text-bg-danger">{{ $entry['count'] }} / {{ $entry['threshold'] }}</span>
                        </div>
                    </div>
                @empty
                    <p class="text-success mb-0">
                        <i class="bi bi-check-circle"></i> No low-stock conditions at this center.
                    </p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Expiring soon --}}
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white border-0 fw-bold">
                <i class="bi bi-clock-history text-warning"></i> Units Expiring Soon
                <span class="text-muted small">(within 7 days)</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Unit Code</th>
                                <th>Group</th>
                                <th>Component</th>
                                <th>Expires</th>
                                <th>Days Left</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($expiringSoon as $unit)
                                @php $daysLeft = $unit->daysUntilExpiry(); @endphp
                                <tr>
                                    <td class="font-monospace small">{{ $unit->unit_code }}</td>
                                    <td><span class="badge text-bg-danger">{{ $unit->blood_group }}</span></td>
                                    <td>{{ ucfirst($unit->component) }}</td>
                                    <td>{{ $unit->expiry_date?->format('Y-m-d') }}</td>
                                    <td><span class="badge text-bg-{{ $daysLeft <= 3 ? 'danger' : 'warning' }}">{{ $daysLeft }}d</span></td>
                                    <td>@include('member1_siam.partials.status_badge', ['status' => $unit->status])</td>
                                    <td class="text-end">
                                        <a href="{{ route('member1_siam.blood-units.show', $unit) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-3">No units expiring soon.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
