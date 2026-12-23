@extends('member1_siam.layouts.app')

@section('title', 'Blood Unit ' . $unit->unit_code)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">
        <i class="bi bi-droplet-half text-danger"></i>
        Unit <span class="font-monospace">{{ $unit->unit_code }}</span>
    </h1>
    <div class="d-flex gap-2">
        <a href="{{ route('member1_siam.blood-units.edit', $unit) }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-pencil"></i> Edit
        </a>
        <a href="{{ route('member1_siam.blood-units.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> Back
        </a>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white border-0 fw-bold">Unit Details</div>
            <div class="card-body">
                <table class="table table-borderless mb-0">
                    <tbody>
                        <tr><th class="w-25 text-muted">Unit Code</th><td class="font-monospace">{{ $unit->unit_code }}</td></tr>
                        <tr><th class="text-muted">Blood Group</th><td><span class="badge text-bg-danger">{{ $unit->blood_group }}</span></td></tr>
                        <tr><th class="text-muted">Component</th><td>{{ ucfirst($unit->component) }}</td></tr>
                        <tr><th class="text-muted">Volume</th><td>{{ $unit->volume_ml }} ml</td></tr>
                        <tr><th class="text-muted">Status</th><td>@include('member1_siam.partials.status_badge', ['status' => $unit->status])</td></tr>
                        <tr>
                            <th class="text-muted">Collection Date</th>
                            <td>{{ $unit->collection_date?->format('Y-m-d') }}</td>
                        </tr>
                        <tr>
                            <th class="text-muted">Expiry Date</th>
                            <td>
                                {{ $unit->expiry_date?->format('Y-m-d') }}
                                @php $daysLeft = $unit->daysUntilExpiry(); @endphp
                                <span class="badge text-bg-{{ $daysLeft < 0 ? 'danger' : ($daysLeft <= 7 ? 'danger' : ($daysLeft <= 14 ? 'warning' : 'success')) }}">
                                    @if($daysLeft < 0) expired @else {{ $daysLeft }} days left @endif
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <th class="text-muted">Created</th>
                            <td>{{ $unit->created_at?->format('Y-m-d H:i') }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white border-0 fw-bold">Location &amp; Donor</div>
            <div class="card-body">
                <table class="table table-borderless mb-0">
                    <tbody>
                        <tr><th class="w-40 text-muted">Center</th><td>{{ $unit->center?->name ?? '-' }}</td></tr>
                        <tr><th class="text-muted">Center Code</th><td class="font-monospace">{{ $unit->center?->code ?? '-' }}</td></tr>
                        <tr><th class="text-muted">Donor</th><td>{{ $unit->donor?->name ?? 'Anonymous' }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white border-0 fw-bold">Reservation / Issue History</div>
            <div class="card-body">
                @if($unit->issued_to_request_id)
                    <p class="mb-1">
                        <i class="bi bi-box-arrow-up-right text-info"></i>
                        <strong>Issued</strong> to request
                        <a href="#">#{{ $unit->issued_to_request_id }}</a>
                    </p>
                    <p class="text-muted small mb-0">
                        Issued at: {{ $unit->issued_at?->format('Y-m-d H:i') ?? '-' }}
                    </p>
                @elseif($unit->reserved_for_request_id)
                    <p class="mb-0">
                        <i class="bi bi-bookmark-fill text-warning"></i>
                        <strong>Reserved</strong> for request #{{ $unit->reserved_for_request_id }}
                    </p>
                @else
                    <p class="text-muted mb-0">
                        <i class="bi bi-droplet text-success"></i>
                        This unit is in inventory and not currently committed to any request.
                    </p>
                @endif
            </div>
        </div>

        @if($unit->status !== 'issued')
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <form method="POST" action="{{ route('member1_siam.blood-units.destroy', $unit) }}"
                      onsubmit="return confirm('Delete this blood unit? This cannot be undone.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger btn-sm w-100">
                        <i class="bi bi-trash"></i> Delete Unit
                    </button>
                </form>
            </div>
        </div>
        @else
        <div class="card shadow-sm border-0 border-start border-danger border-4">
            <div class="card-body text-muted small mb-0">
                <i class="bi bi-info-circle"></i>
                This unit has been issued and cannot be deleted (it is part of an audit trail).
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
