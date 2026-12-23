@extends('member1_siam.layouts.app')
@section('title', 'Appointments · ' . config('app.name'))

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h4 mb-0"><i class="bi bi-calendar-week"></i> Appointments</h2>
        <a href="{{ route('member1_siam.appointments.create') }}" class="btn btn-blood btn-sm">
            <i class="bi bi-plus-lg"></i> Book Appointment
        </a>
    </div>

    {{-- Filter form --}}
    <form method="GET" class="card shadow-sm border-0 mb-3">
        <div class="card-body">
            <div class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small">Blood center</label>
                    <select name="center_id" class="form-select form-select-sm">
                        <option value="">(all centers)</option>
                        @foreach($centers as $c)
                            <option value="{{ $c->id }}" @selected(request('center_id') == $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">(all)</option>
                        @foreach(['scheduled','completed','cancelled','rescheduled','no_show'] as $s)
                            <option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst(str_replace('_', ' ', $s)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small">From</label>
                    <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-2">
                    <label class="form-label small">To</label>
                    <input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-blood"><i class="bi bi-funnel"></i> Filter</button>
                    <a href="{{ route('member1_siam.appointments.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </div>
        </div>
    </form>

    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            <table class="table table-hover mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Donor</th>
                        <th>Center</th>
                        <th>Slot starts</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($appointments as $apt)
                        @php
                            $future    = $apt->slot && $apt->slot->starts_at?->isFuture();
                            $scheduled = $apt->status === 'scheduled';
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $apt->donor?->name ?? '—' }}</div>
                                <small class="text-muted">{{ $apt->donor?->email }}</small>
                            </td>
                            <td>{{ $apt->center?->name ?? '—' }}</td>
                            <td>
                                <div>{{ $apt->slot?->starts_at?->format('Y-m-d H:i') ?? '—' }}</div>
                                @if($apt->previous_slot_id)
                                    <small class="text-muted">prev: {{ $apt->previousSlot?->starts_at?->format('Y-m-d H:i') }}</small>
                                @endif
                            </td>
                            <td>@include('member1_siam.partials.status_badge', ['status' => $apt->status])</td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('member1_siam.appointments.show', $apt) }}" class="btn btn-outline-secondary" title="Show">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    @if($scheduled && $future)
                                        <a href="{{ route('member1_siam.appointments.edit', $apt) }}" class="btn btn-outline-primary" title="Reschedule">
                                            <i class="bi bi-clock-history"></i>
                                        </a>
                                    @endif
                                    @if($apt->isCancelable())
                                        <form method="POST" action="{{ route('member1_siam.appointments.destroy', $apt) }}" class="d-inline" onsubmit="return confirm('Cancel this appointment?');">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-outline-warning" title="Cancel">
                                                <i class="bi bi-x-circle"></i>
                                            </button>
                                        </form>
                                    @endif
                                    @if($isStaff && $scheduled)
                                        <form method="POST" action="{{ route('member1_siam.appointments.update', $apt) }}" class="d-inline">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="action" value="complete">
                                            <button class="btn btn-outline-success" title="Mark completed" onclick="return confirm('Mark donor as completed?');">
                                                <i class="bi bi-check2-circle"></i>
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('member1_siam.appointments.update', $apt) }}" class="d-inline">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="action" value="no_show">
                                            <button class="btn btn-outline-danger" title="Mark no-show" onclick="return confirm('Mark donor as no-show?');">
                                                <i class="bi bi-person-x"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No appointments match your filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white">
            {{ $appointments->links() }}
        </div>
    </div>
@endsection
