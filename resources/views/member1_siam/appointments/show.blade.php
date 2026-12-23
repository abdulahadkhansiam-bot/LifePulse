@extends('member1_siam.layouts.app')
@section('title', 'Appointment #' . $appointment->id . ' · ' . config('app.name'))

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h4 mb-0">
            <i class="bi bi-calendar-check"></i> Appointment #{{ $appointment->id }}
        </h2>
        <div class="btn-group">
            @if($appointment->isCancelable())
                <a href="{{ route('member1_siam.appointments.edit', $appointment) }}" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-clock-history"></i> Reschedule
                </a>
            @endif
            <a href="{{ route('member1_siam.appointments.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back
            </a>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-3">
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">Status</dt>
                <dd class="col-sm-9">@include('member1_siam.partials.status_badge', ['status' => $appointment->status])</dd>

                <dt class="col-sm-3">Donor</dt>
                <dd class="col-sm-9">
                    {{ $appointment->donor?->name ?? '—' }}
                    @if($appointment->donor?->donorProfile)
                        <span class="badge text-bg-light ms-2">
                            {{ $appointment->donor->donorProfile->blood_group ?? '?' }}
                        </span>
                        <span class="badge text-bg-light ms-1">
                            Reliability {{ $appointment->donor->donorProfile->reliability_score ?? '—' }}
                        </span>
                    @endif
                </dd>

                <dt class="col-sm-3">Center</dt>
                <dd class="col-sm-9">{{ $appointment->center?->name ?? '—' }}</dd>

                <dt class="col-sm-3">Slot</dt>
                <dd class="col-sm-9">
                    {{ $appointment->slot?->starts_at?->format('Y-m-d H:i') ?? '—' }}
                    &rarr; {{ $appointment->slot?->ends_at?->format('H:i') ?? '' }}
                    <small class="text-muted d-block">
                        Capacity {{ $appointment->slot?->max_capacity }} ·
                        Booked {{ $appointment->slot?->current_bookings }}
                    </small>
                </dd>

                @if($appointment->blood_request_id)
                    <dt class="col-sm-3">Blood request</dt>
                    <dd class="col-sm-9">
                        #{{ $appointment->bloodRequest?->id }}
                        &middot; {{ $appointment->bloodRequest?->patient_name ?? '—' }}
                        &middot; {{ $appointment->bloodRequest?->blood_group }}
                        &middot; {{ ucfirst($appointment->bloodRequest?->status ?? '') }}
                    </dd>
                @endif

                @if($appointment->notes)
                    <dt class="col-sm-3">Notes</dt>
                    <dd class="col-sm-9"><pre class="mb-0 small bg-light p-2 rounded">{{ $appointment->notes }}</pre></dd>
                @endif

                <dt class="col-sm-3">Created at</dt>
                <dd class="col-sm-9">{{ $appointment->created_at?->format('Y-m-d H:i') }}</dd>

                @if($appointment->rescheduled_at)
                    <dt class="col-sm-3">Rescheduled at</dt>
                    <dd class="col-sm-9">
                        {{ $appointment->rescheduled_at->format('Y-m-d H:i') }}
                        @if($appointment->previousSlot)
                            <small class="text-muted d-block">
                                Previous slot: {{ $appointment->previousSlot->starts_at->format('Y-m-d H:i') }}
                                @ {{ $appointment->previousSlot->center?->name }}
                            </small>
                        @endif
                    </dd>
                @endif
            </dl>
        </div>
    </div>
@endsection
