@extends('member1_siam.layouts.app')
@section('title', 'Reschedule Appointment · ' . config('app.name'))

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h4 mb-0"><i class="bi bi-clock-history"></i> Reschedule / Cancel</h2>
        <a href="{{ route('member1_siam.appointments.show', $appointment) }}" class="btn btn-link btn-sm text-decoration-none">
            <i class="bi bi-arrow-left"></i> Back to appointment
        </a>
    </div>

    <div class="card shadow-sm border-0 mb-3">
        <div class="card-body">
            <h6 class="text-muted mb-3">Current booking</h6>
            <dl class="row mb-0">
                <dt class="col-sm-3">Donor</dt>
                <dd class="col-sm-9">{{ $appointment->donor?->name ?? '—' }}</dd>

                <dt class="col-sm-3">Center</dt>
                <dd class="col-sm-9">{{ $appointment->slot?->center?->name ?? $appointment->center?->name }}</dd>

                <dt class="col-sm-3">Current slot</dt>
                <dd class="col-sm-9">
                    {{ $appointment->slot?->starts_at?->format('Y-m-d H:i') ?? '—' }}
                    &rarr; {{ $appointment->slot?->ends_at?->format('H:i') ?? '' }}
                    <span class="badge text-bg-light ms-2">
                        {{ $appointment->slot?->remainingCapacity() }} / {{ $appointment->slot?->max_capacity }} remaining
                    </span>
                </dd>

                <dt class="col-sm-3">Status</dt>
                <dd class="col-sm-9">@include('member1_siam.partials.status_badge', ['status' => $appointment->status])</dd>
            </dl>
        </div>
    </div>

    <div class="row g-3">
        {{-- Reschedule form --}}
        <div class="col-lg-7">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h5 class="card-title mb-3">Move to a different slot</h5>
                    @if($availableSlots->isEmpty())
                        <div class="alert alert-info mb-0">
                            There are no other open, future slots at this center right now.
                        </div>
                    @else
                        <form method="POST" action="{{ route('member1_siam.appointments.update', $appointment) }}">
                            @csrf
                            @method('PUT')
                            <div class="mb-3">
                                <label class="form-label" for="new_slot_id">New slot</label>
                                <select id="new_slot_id" name="new_slot_id" class="form-select @error('new_slot_id') is-invalid @enderror" required>
                                    <option value="">— select a new slot —</option>
                                    @foreach($availableSlots as $s)
                                        <option value="{{ $s->id }}">
                                            {{ $s->starts_at->format('Y-m-d H:i') }}
                                            &rarr; {{ $s->ends_at->format('H:i') }}
                                            ({{ $s->remainingCapacity() }} left)
                                        </option>
                                    @endforeach
                                </select>
                                @error('new_slot_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <button type="submit" class="btn btn-blood">
                                <i class="bi bi-arrow-repeat"></i> Reschedule
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        {{-- Cancel form (separate action) --}}
        <div class="col-lg-5">
            <div class="card shadow-sm border-0 h-100 border-start border-warning border-3">
                <div class="card-body">
                    <h5 class="card-title mb-3 text-warning">Cancel appointment</h5>
                    @if($appointment->isCancelable())
                        <p class="text-muted small">
                            Cancelling within 24h of the slot start will lower the donor's
                            reliability score by 5 points.
                        </p>
                        <form method="POST" action="{{ route('member1_siam.appointments.update', $appointment) }}"
                              onsubmit="return confirm('Cancel this appointment?');">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="action" value="cancel">
                            <button type="submit" class="btn btn-outline-warning">
                                <i class="bi bi-x-circle"></i> Cancel Appointment
                            </button>
                        </form>
                    @else
                        <div class="alert alert-secondary mb-0">
                            This appointment cannot be cancelled (it is not scheduled or the slot has already started).
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
