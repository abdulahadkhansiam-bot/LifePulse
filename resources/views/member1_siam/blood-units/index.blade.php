@extends('member1_siam.layouts.app')

@section('title', 'Blood Units - Inventory')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0"><i class="bi bi-droplet-half text-danger"></i> Blood Units Inventory</h1>
    <a href="{{ route('member1_siam.blood-units.create') }}" class="btn btn-blood">
        <i class="bi bi-plus-lg"></i> Add Unit
    </a>
</div>

<div class="card shadow-sm border-0 mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('member1_siam.blood-units.index') }}" class="row g-2 align-items-end">
            <div class="col-md-2">
                <label class="form-label small mb-1">Center</label>
                <select name="center_id" class="form-select form-select-sm">
                    <option value="">All</option>
                    @foreach($centers as $id => $name)
                        <option value="{{ $id }}" @if(request('center_id') == $id) selected @endif>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Blood Group</label>
                <select name="blood_group" class="form-select form-select-sm">
                    <option value="">All</option>
                    @foreach($groups as $g)
                        <option value="{{ $g }}" @if(request('blood_group') === $g) selected @endif>{{ $g }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Component</label>
                <select name="component" class="form-select form-select-sm">
                    <option value="">All</option>
                    @foreach($components as $c)
                        <option value="{{ $c }}" @if(request('component') === $c) selected @endif>{{ ucfirst($c) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All</option>
                    @foreach($statuses as $s)
                        <option value="{{ $s }}" @if(request('status') === $s) selected @endif>{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Expiry &le;</label>
                <input type="date" name="expiry_before" value="{{ request('expiry_before') }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-blood btn-sm flex-grow-1"><i class="bi bi-funnel"></i> Filter</button>
                <a href="{{ route('member1_siam.blood-units.index') }}" class="btn btn-outline-secondary btn-sm">Clear</a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Unit Code</th>
                        <th>Group</th>
                        <th>Component</th>
                        <th>Volume</th>
                        <th>Center</th>
                        <th>Collected</th>
                        <th>Expires</th>
                        <th>Days Left</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($units as $unit)
                        @php
                            $daysLeft = $unit->daysUntilExpiry();
                            $daysClass = $daysLeft < 0 ? 'text-danger fw-bold'
                                : ($daysLeft <= 7 ? 'text-danger'
                                : ($daysLeft <= 14 ? 'text-warning' : 'text-success'));
                        @endphp
                        <tr>
                            <td class="font-monospace small">{{ $unit->unit_code }}</td>
                            <td><span class="badge text-bg-danger">{{ $unit->blood_group }}</span></td>
                            <td>{{ ucfirst($unit->component) }}</td>
                            <td>{{ $unit->volume_ml }} ml</td>
                            <td>{{ $unit->center?->name ?? '-' }}</td>
                            <td>{{ $unit->collection_date?->format('Y-m-d') }}</td>
                            <td>{{ $unit->expiry_date?->format('Y-m-d') }}</td>
                            <td class="{{ $daysClass }}">{{ $daysLeft < 0 ? 'expired' : $daysLeft . 'd' }}</td>
                            <td>@include('member1_siam.partials.status_badge', ['status' => $unit->status])</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('member1_siam.blood-units.show', $unit) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a>
                                <a href="{{ route('member1_siam.blood-units.edit', $unit) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                                @if($unit->status !== 'issued')
                                <form method="POST" action="{{ route('member1_siam.blood-units.destroy', $unit) }}" class="d-inline" onsubmit="return confirm('Delete this blood unit?');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center text-muted py-4">No blood units match these filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($units->hasPages())
    <div class="card-footer bg-white border-0">
        {{ $units->links() }}
    </div>
    @endif
</div>
@endsection
