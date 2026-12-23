@extends('member1_siam.layouts.app')

@section('title', 'Donor Matching - Blood Requests')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h1 class="h3 mb-1"><i class="bi bi-people-fill text-danger"></i> Donor Matching</h1>
            <p class="text-muted mb-0">Open &amp; partial blood requests - click <em>Find donors</em> to rank compatible donors.</p>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            @if ($bloodRequests->isEmpty())
                <div class="p-5 text-center text-muted">
                    <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                    No open or partial blood requests right now.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Patient</th>
                                <th>Blood Group</th>
                                <th>Component</th>
                                <th>Units</th>
                                <th>Urgency</th>
                                <th>Center</th>
                                <th>Status</th>
                                <th>Deadline</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($bloodRequests as $index => $br)
                                <tr>
                                    <td>{{ $bloodRequests->firstItem() + $index }}</td>
                                    <td>{{ $br->patient_name }}</td>
                                    <td>
                                        <span class="badge text-bg-danger fs-6">{{ $br->blood_group }}</span>
                                    </td>
                                    <td>{{ ucfirst((string) $br->component) }}</td>
                                    <td>
                                        {{ $br->units_fulfilled }} / {{ $br->units_required }}
                                    </td>
                                    <td>
                                        @if ($br->urgency === 'critical')
                                            <span class="badge text-bg-danger">Critical</span>
                                        @elseif ($br->urgency === 'urgent')
                                            <span class="badge text-bg-warning">Urgent</span>
                                        @else
                                            <span class="badge text-bg-secondary">{{ ucfirst((string) $br->urgency) }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $br->center?->name ?? '-' }}</td>
                                    <td>@include('member1_siam.partials.status_badge', ['status' => $br->status])</td>
                                    <td>{{ $br->deadline?->format('Y-m-d H:i') ?? '-' }}</td>
                                    <td class="text-end">
                                        <a href="{{ route('member1_siam.donor-matching.match', $br) }}"
                                           class="btn btn-sm btn-blood">
                                            <i class="bi bi-search"></i> Find donors
                                        </a>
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
        {{ $bloodRequests->links() }}
    </div>
@endsection
