@extends('member1_siam.layouts.app')

@section('title', 'Issue Units for Request #' . $bloodRequest->id)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">
        <i class="bi bi-box-arrow-up-right text-danger"></i>
        Issue Units &mdash; Request #{{ $bloodRequest->id }}
    </h1>
    <a href="{{ route('member1_siam.blood-units.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left"></i> Back to Inventory
    </a>
</div>

{{-- Request summary --}}
<div class="card shadow-sm border-0 mb-4">
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-3">
                <div class="text-muted small">Patient</div>
                <div class="fw-bold">{{ $bloodRequest->patient_name ?? 'Unspecified' }}</div>
            </div>
            <div class="col-md-3">
                <div class="text-muted small">Blood Group / Component</div>
                <div>
                    <span class="badge text-bg-danger">{{ $bloodRequest->blood_group }}</span>
                    {{ ucfirst($bloodRequest->component) }}
                </div>
            </div>
            <div class="col-md-2">
                <div class="text-muted small">Required</div>
                <div class="fw-bold">{{ $bloodRequest->units_required }}</div>
            </div>
            <div class="col-md-2">
                <div class="text-muted small">Fulfilled</div>
                <div class="fw-bold text-success">{{ $bloodRequest->units_fulfilled }}</div>
            </div>
            <div class="col-md-2">
                <div class="text-muted small">Remaining</div>
                <div class="fw-bold text-danger">{{ $remaining }}</div>
            </div>
        </div>
        <div class="mt-2 text-muted small">
            <i class="bi bi-geo-alt"></i> Center: {{ $bloodRequest->center?->name ?? '-' }}
            &middot; Status: @include('member1_siam.partials.status_badge', ['status' => $bloodRequest->status])
        </div>
    </div>
</div>

@if($remaining < 1)
    <div class="alert alert-success">
        <i class="bi bi-check-circle"></i> This request is already fully fulfilled.
    </div>
@else
    <form method="POST" action="{{ route('member1_siam.inventory.issue', $bloodRequest) }}">
        @csrf
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white border-0 fw-bold d-flex justify-content-between align-items-center">
                <span><i class="bi bi-list-ol"></i> FEFO Pick-List (oldest-expiry first)</span>
                <span class="text-muted small">{{ $units->count() }} matching units available</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width:32px"></th>
                                <th>Unit Code</th>
                                <th>Group</th>
                                <th>Component</th>
                                <th>Volume</th>
                                <th>Collected</th>
                                <th>Expires</th>
                                <th>Days Left</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($units as $unit)
                                @php
                                    $daysLeft = $unit->daysUntilExpiry();
                                    $isChecked = in_array($unit->id, $preselectedIds);
                                @endphp
                                <tr class="{{ $isChecked ? 'table-light' : '' }}">
                                    <td>
                                        @if($units->count() > 0)
                                            {{-- FEFO recommendation: pre-check the first N units --}}
                                            <span class="text-{{ $isChecked ? 'success' : 'muted' }}">
                                                @if($isChecked) <i class="bi bi-check2-circle"></i> @endif
                                            </span>
                                        @endif
                                    </td>
                                    <td class="font-monospace small">{{ $unit->unit_code }}</td>
                                    <td><span class="badge text-bg-danger">{{ $unit->blood_group }}</span></td>
                                    <td>{{ ucfirst($unit->component) }}</td>
                                    <td>{{ $unit->volume_ml }} ml</td>
                                    <td>{{ $unit->collection_date?->format('Y-m-d') }}</td>
                                    <td>{{ $unit->expiry_date?->format('Y-m-d') }}</td>
                                    <td>
                                        <span class="badge text-bg-{{ $daysLeft <= 3 ? 'danger' : ($daysLeft <= 7 ? 'warning' : 'success') }}">
                                            {{ $daysLeft }}d
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">
                                        No available units match this request's group + component at this center.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        @if($units->isNotEmpty())
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label">Units to issue (FEFO)</label>
                        <input type="number" name="units"
                               value="{{ min($remaining, $units->count()) }}"
                               min="1" max="{{ $remaining }}"
                               class="form-control" required>
                        <div class="form-text">Max {{ $remaining }} (remaining need).</div>
                    </div>
                    <div class="col-md-9 d-flex justify-content-end gap-2">
                        <a href="{{ route('member1_siam.blood-units.index') }}" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-blood">
                            <i class="bi bi-box-arrow-up-right"></i> Issue Units
                        </button>
                    </div>
                </div>
            </div>
        </div>
        @endif
    </form>
@endif
@endsection
