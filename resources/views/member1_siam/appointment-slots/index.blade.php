@extends('member1_siam.layouts.app')
@section('title', 'Appointment Slots · ' . config('app.name'))

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h4 mb-0"><i class="bi bi-calendar3"></i> Appointment Slots</h2>
        <a href="{{ route('member1_siam.appointment-slots.create') }}" class="btn btn-blood btn-sm">
            <i class="bi bi-plus-lg"></i> New Slot
        </a>
    </div>

    {{-- Filter form --}}
    <form method="GET" class="card shadow-sm border-0 mb-3">
        <div class="card-body">
            <div class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small">Blood center</label>
                    <select name="center_id" class="form-select form-select-sm">
                        <option value="">(all centers)</option>
                        @foreach($centers as $c)
                            <option value="{{ $c->id }}" @selected(request('center_id') == $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small">From</label>
                    <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-5 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-blood"><i class="bi bi-funnel"></i> Filter</button>
                    <a href="{{ route('member1_siam.appointment-slots.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </div>
        </div>
    </form>

    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            <table class="table table-hover mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Center</th>
                        <th>Starts</th>
                        <th>Ends</th>
                        <th class="text-center">Capacity</th>
                        <th class="text-center">Booked</th>
                        <th class="text-center">Remaining</th>
                        <th class="text-center">Open</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($slots as $slot)
                        @php
                            $remaining = $slot->remainingCapacity();
                            $hasScheduled = $slot->appointments->contains(fn ($a) => $a->status === 'scheduled');
                            $remClass = $remaining === 0 ? 'text-bg-danger'
                                      : ($remaining <= 1 ? 'text-bg-warning' : 'text-bg-success');
                        @endphp
                        <tr>
                            <td>{{ $slot->center?->name ?? '—' }}</td>
                            <td>{{ $slot->starts_at->format('Y-m-d H:i') }}</td>
                            <td>{{ $slot->ends_at->format('H:i') }}</td>
                            <td class="text-center">{{ $slot->max_capacity }}</td>
                            <td class="text-center">{{ $slot->current_bookings }}</td>
                            <td class="text-center">
                                <span class="badge {{ $remClass }}">{{ $remaining }}</span>
                            </td>
                            <td class="text-center">
                                @if($slot->is_open)
                                    <span class="badge text-bg-success">Open</span>
                                @else
                                    <span class="badge text-bg-secondary">Closed</span>
                                @endif
                            </td>
                            <td class="text-end">
                                @if($hasScheduled)
                                    <button type="button" class="btn btn-sm btn-outline-danger" disabled
                                            title="Slot has scheduled appointments and cannot be deleted.">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                @else
                                    <form method="POST" action="{{ route('member1_siam.appointment-slots.destroy', $slot) }}"
                                          class="d-inline"
                                          onsubmit="return confirm('Delete this slot?');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" title="Delete slot">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">No slots match your filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white">
            {{ $slots->links() }}
        </div>
    </div>
@endsection
