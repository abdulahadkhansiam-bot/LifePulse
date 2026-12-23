@extends('member1_siam.layouts.app')

@section('title', 'My Pending Responses')

@section('content')
    <div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
        <div>
            <h1 class="h3 mb-1">
                <i class="bi bi-bell text-danger"></i>
                My Pending Responses
            </h1>
            <p class="text-muted mb-0">Blood requests waiting for you to accept or decline.</p>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            @if ($responses->isEmpty())
                <div class="p-5 text-center text-muted">
                    <i class="bi bi-check-circle fs-1 d-block mb-2 text-success"></i>
                    You have no pending donor responses. Thank you!
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Rank</th>
                                <th>Blood Request</th>
                                <th>Blood Group</th>
                                <th>Distance</th>
                                <th>Requested By</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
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
                                        <div class="fw-semibold">{{ $response->bloodRequest?->patient_name ?? '-' }}</div>
                                        <div class="text-muted small">
                                            {{ $response->bloodRequest?->component ?? '' }}
                                            &middot; {{ $response->bloodRequest?->units_required ?? 0 }} units
                                        </div>
                                    </td>
                                    <td>
                                        @if ($response->bloodRequest?->blood_group)
                                            <span class="badge text-bg-danger">{{ $response->bloodRequest->blood_group }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $response->distance_km ? $response->distance_km . ' km' : '-' }}</td>
                                    <td>{{ $response->bloodRequest?->requester?->name ?? '-' }}</td>
                                    <td>@include('member1_siam.partials.status_badge', ['status' => $response->status])</td>
                                    <td class="text-end">
                                        @if ($response->status === 'pending')
                                            <form method="POST"
                                                  action="{{ route('member1_siam.donor-matching.respond', $response) }}"
                                                  class="d-inline">
                                                @csrf
                                                <input type="hidden" name="status" value="accepted">
                                                <button type="submit" class="btn btn-sm btn-blood">
                                                    <i class="bi bi-hand-thumbs-up"></i> Accept
                                                </button>
                                            </form>
                                            <form method="POST"
                                                  action="{{ route('member1_siam.donor-matching.respond', $response) }}"
                                                  class="d-inline">
                                                @csrf
                                                <input type="hidden" name="status" value="declined">
                                                <button type="submit"
                                                        class="btn btn-sm btn-outline-secondary">
                                                    <i class="bi bi-hand-thumbs-down"></i> Decline
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-muted small">
                                                Responded {{ $response->responded_at?->diffForHumans() }}
                                            </span>
                                        @endif
                                    </td>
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
