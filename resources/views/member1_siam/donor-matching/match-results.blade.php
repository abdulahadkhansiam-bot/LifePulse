@extends('member1_siam.layouts.app')

@section('title', 'Matched Donors - ' . $bloodRequest->blood_group)

@section('content')
    <div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
        <div>
            <h1 class="h3 mb-1">
                <i class="bi bi-diagram-3-fill text-danger"></i>
                Donor Matches
            </h1>
            <p class="text-muted mb-0">
                {{ $bloodRequest->patient_name }} &middot;
                <span class="badge text-bg-danger">{{ $bloodRequest->blood_group }}</span>
                &middot; {{ $bloodRequest->units_required }} units required
            </p>
        </div>
        <a href="{{ route('member1_siam.donor-matching.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> Back to list
        </a>
    </div>

    {{-- Radius filter --}}
    <div class="card shadow-sm mb-3">
        <div class="card-body py-2">
            <form method="GET" action="{{ route('member1_siam.donor-matching.match', $bloodRequest) }}"
                  class="d-flex align-items-center gap-2 flex-wrap">
                <label class="form-label mb-0 text-muted small">Search radius:</label>
                <select name="radius" class="form-select form-select-sm" style="max-width:140px">
                    @foreach ([10, 25, 50, 100, 250] as $option)
                        <option value="{{ $option }}" @selected((float) $option === $radius)>{{ $option }} km</option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-sm btn-outline-danger">
                    <i class="bi bi-funnel"></i> Apply
                </button>

                <span class="ms-auto text-muted small">
                    Compatible donor groups:
                    @foreach ($compatibleGroups as $g)
                        <span class="badge text-bg-light border">{{ $g }}</span>
                    @endforeach
                </span>
            </form>
        </div>
    </div>

    @if ($ranked->isEmpty())
        <div class="card shadow-sm">
            <div class="card-body p-5 text-center text-muted">
                <i class="bi bi-emoji-frown fs-1 d-block mb-2"></i>
                <strong>No eligible donors</strong> were found within {{ (int) $radius }} km
                for blood group {{ $bloodRequest->blood_group }}.<br>
                Consider widening the radius or escalating the request.
            </div>
        </div>
    @else
        <form method="POST" action="{{ route('member1_siam.donor-matching.notify', $bloodRequest) }}">
            @csrf

            <div class="card shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center bg-white">
                    <span>
                        <i class="bi bi-list-ol"></i>
                        {{ $ranked->count() }} ranked donor(s) within {{ (int) $radius }} km
                    </span>
                    <div class="d-flex align-items-center gap-2">
                        <label class="form-label mb-0 text-muted small">Batch size:</label>
                        <input type="number" name="batch_size" value="10" min="1" max="100"
                               class="form-control form-control-sm" style="max-width:90px">
                        <button type="submit" class="btn btn-sm btn-blood">
                            <i class="bi bi-bell"></i> Notify selected
                        </button>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>
                                        <input type="checkbox" class="form-check-input" id="select-all" checked>
                                    </th>
                                    <th>Donor</th>
                                    <th>Blood Group</th>
                                    <th>Distance</th>
                                    <th>Score</th>
                                    <th>Score Breakdown</th>
                                    <th>Reliability</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($ranked as $index => $entry)
                                    <tr>
                                        <td>{{ $index + 1 }}</td>
                                        <td>
                                            <input type="checkbox" name="donor_ids[]"
                                                   value="{{ $entry->donor_profile->user_id }}"
                                                   class="form-check-input donor-select" checked>
                                        </td>
                                        <td>
                                            <div class="fw-semibold">{{ $entry->user?->name ?? 'Unknown' }}</div>
                                            <div class="text-muted small">{{ $entry->donor_profile->city ?? '' }}</div>
                                        </td>
                                        <td>
                                            <span class="badge text-bg-danger">{{ $entry->blood_group }}</span>
                                        </td>
                                        <td>{{ $entry->distance_km }} km</td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="progress flex-grow-1" style="max-width:80px; height:8px">
                                                    <div class="progress-bar bg-danger"
                                                         style="width: {{ (int) $entry->score }}%"></div>
                                                </div>
                                                <span class="fw-semibold">{{ $entry->score }}</span>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="text-muted small">
                                                Compat: {{ $entry->score_breakdown['compatibility'] }}
                                                · Dist: {{ $entry->score_breakdown['distance'] }}
                                                · Rel: {{ $entry->score_breakdown['reliability'] }}
                                                · Avail: {{ $entry->score_breakdown['availability'] }}
                                            </div>
                                        </td>
                                        <td>{{ $entry->donor_profile->reliability_score ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </form>
    @endif
@endsection

@push('scripts')
    <script>
        document.getElementById('select-all')?.addEventListener('change', function () {
            document.querySelectorAll('.donor-select').forEach(function (cb) {
                cb.checked = this.checked;
            }, this);
        });
    </script>
@endpush
