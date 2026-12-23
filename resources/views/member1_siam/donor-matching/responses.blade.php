@extends('member1_siam.layouts.app')

@section('title', 'Donor Responses')

@section('content')
    <div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
        <div>
            <h1 class="h3 mb-1">
                <i class="bi bi-chat-left-text text-danger"></i>
                Donor Responses
            </h1>
            <p class="text-muted mb-0">
                {{ $bloodRequest->patient_name }} &middot;
                <span class="badge text-bg-danger">{{ $bloodRequest->blood_group }}</span>
                &middot; {{ $bloodRequest->units_fulfilled }} / {{ $bloodRequest->units_required }} units
            </p>
        </div>
        <a href="{{ route('member1_siam.donor-matching.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> Back to list
        </a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            @if ($responses->isEmpty())
                <div class="p-5 text-center text-muted">
                    <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                    No donors have been notified for this request yet.<br>
                    <a href="{{ route('member1_siam.donor-matching.match', $bloodRequest) }}" class="btn btn-sm btn-blood mt-2">
                        <i class="bi bi-search"></i> Find donors
                    </a>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Rank</th>
                                <th>Donor</th>
                                <th>Distance</th>
                                <th>Status</th>
                                <th>Responded At</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($responses as $response)
                                <tr>
                                    <td>
                                        @if ($response->rank)
                                            <span class="badge text-bg-light border">#{{ $response->rank }}</span>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td>
                                        <div class="fw-semibold">{{ $response->donor?->name ?? 'Unknown' }}</div>
                                        <div class="text-muted small">
                                            {{ $response->donor?->donorProfile?->blood_group ?? '' }}
                                            @if ($response->donor?->phone)
                                                &middot; <i class="bi bi-telephone"></i> {{ $response->donor->phone }}
                                            @endif
                                        </div>
                                    </td>
                                    <td>{{ $response->distance_km ? $response->distance_km . ' km' : '-' }}</td>
                                    <td>@include('member1_siam.partials.status_badge', ['status' => $response->status])</td>
                                    <td>{{ $response->responded_at?->format('Y-m-d H:i') ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="mt-3">
        {{ $responses->links() }}
    </div>
@endsection
