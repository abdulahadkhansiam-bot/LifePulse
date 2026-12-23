@extends('member1_siam.layouts.app')
@section('title', 'Audit Entry #' . $log->id)

@section('content')
    <a href="{{ route('member1_siam.audit-logs.index') }}" class="btn btn-link text-decoration-none ps-0 mb-2">
        <i class="bi bi-arrow-left"></i> Back to audit trail
    </a>

    <div class="card shadow-sm border-0 mb-3">
        <div class="card-header bg-white d-flex justify-content-between">
            <strong>{{ $log->action_label }}</strong>
            <span class="text-muted small">{{ $log->created_at?->format('Y-m-d H:i:s') }}</span>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <p><strong>Entity:</strong> {{ $log->entity_label }}</p>
                    <p><strong>Performed by:</strong> {{ $log->user?->name ?? 'System' }}
                        @if($log->user) <span class="badge text-bg-secondary">{{ ucfirst($log->user->role) }}</span> @endif
                    </p>
                    <p><strong>IP address:</strong> <code>{{ $log->ip_address }}</code></p>
                    <p class="mb-0"><strong>User agent:</strong>
                        <span class="text-muted small">{{ $log->user_agent }}</span>
                    </p>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="text-muted small">Before</label>
                        <pre class="bg-light p-2 rounded small">{{ json_encode($log->before, JSON_PRETTY_PRINT) }}</pre>
                    </div>
                    <div>
                        <label class="text-muted small">After</label>
                        <pre class="bg-light p-2 rounded small">{{ json_encode($log->after, JSON_PRETTY_PRINT) }}</pre>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
