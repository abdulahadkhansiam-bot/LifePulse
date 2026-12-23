@extends('member1_siam.layouts.app')
@section('title', 'Reminder · ' . $reminder->title)

@section('content')
    <a href="{{ route('member1_siam.reminders.index') }}"
       class="btn btn-link text-decoration-none ps-0 mb-2">
        <i class="bi bi-arrow-left"></i> Back to reminders
    </a>

    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <strong>{{ $reminder->title }}</strong>
            @include('member1_siam.partials.status_badge', ['status' => $reminder->status])
        </div>
        <div class="card-body">
            <p class="mb-3">{{ $reminder->body }}</p>

            <div class="row">
                <div class="col-md-6">
                    <p>
                        <strong>Type:</strong>
                        @if($reminder->type === 'eligible_again')
                            <span class="badge text-bg-info">Eligible again</span>
                        @else
                            <span class="badge text-bg-primary">Appointment</span>
                        @endif
                    </p>
                    <p><strong>Scheduled at:</strong>
                        {{ $reminder->scheduled_at?->format('Y-m-d H:i:s') }}
                    </p>
                    <p><strong>Sent at:</strong>
                        {{ $reminder->sent_at?->format('Y-m-d H:i:s') ?? '—' }}
                    </p>
                    <p class="mb-0"><strong>Recipient:</strong>
                        {{ $reminder->user?->name ?? '—' }}
                        @if($reminder->user)
                            <span class="badge text-bg-secondary">
                                {{ ucfirst($reminder->user->role) }}
                            </span>
                        @endif
                    </p>
                </div>
                <div class="col-md-6">
                    <label class="text-muted small">Payload</label>
                    <pre class="bg-light p-2 rounded small mb-0"
                         style="max-height:280px; overflow:auto">{{ json_encode($reminder->payload, JSON_PRETTY_PRINT) }}</pre>
                </div>
            </div>
        </div>
        @if($reminder->status === 'pending')
            <div class="card-footer bg-white">
                <form method="POST"
                      action="{{ route('member1_siam.reminders.destroy', $reminder) }}"
                      class="d-inline"
                      onsubmit="return confirm('Cancel this reminder?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger">
                        <i class="bi bi-x-circle"></i> Cancel reminder
                    </button>
                </form>
            </div>
        @endif
    </div>
@endsection
