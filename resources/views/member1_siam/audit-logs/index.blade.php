@extends('member1_siam.layouts.app')
@section('title', 'Audit Trail · ' . config('app.name'))

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h4 mb-0"><i class="bi bi-shield-check"></i> Audit Trail &amp; Reports</h2>
        <div class="dropdown">
            <button class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                <i class="bi bi-download"></i> Export
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li>
                    <a class="dropdown-item" href="{{ route('member1_siam.audit-logs.export.pdf', request()->query()) }}">
                        <i class="bi bi-file-pdf"></i> PDF report
                    </a>
                </li>
                <li>
                    <a class="dropdown-item" href="{{ route('member1_siam.audit-logs.export.csv', request()->query()) }}">
                        <i class="bi bi-file-spreadsheet"></i> CSV
                    </a>
                </li>
            </ul>
        </div>
    </div>

    {{-- Filter form --}}
    <form method="GET" class="card shadow-sm border-0 mb-3">
        <div class="card-body">
            <div class="row g-2">
                <div class="col-md-3">
                    <label class="form-label small">Search</label>
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="action or entity">
                </div>
                <div class="col-md-3">
                    <label class="form-label small">Action</label>
                    <select name="action" class="form-select form-select-sm">
                        <option value="">(all)</option>
                        @foreach($actions as $a)
                            <option value="{{ $a }}" @selected(request('action') === $a)>{{ $a }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small">From</label>
                    <input type="date" name="from" value="{{ request('from') }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-2">
                    <label class="form-label small">To</label>
                    <input type="date" name="to" value="{{ request('to') }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-sm btn-blood w-100"><i class="bi bi-funnel"></i> Filter</button>
                </div>
            </div>
        </div>
    </form>

    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width:160px">When</th>
                        <th>Action</th>
                        <th>Entity</th>
                        <th>By</th>
                        <th>IP</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td>{{ $log->created_at?->format('Y-m-d H:i') }}</td>
                            <td><span class="badge text-bg-light">{{ $log->action }}</span></td>
                            <td>{{ $log->entity_label }}</td>
                            <td>{{ $log->user?->name ?? 'System' }}</td>
                            <td><code>{{ $log->ip_address }}</code></td>
                            <td>
                                <a href="{{ route('member1_siam.audit-logs.show', $log) }}" class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No audit entries match your filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white">
            {{ $logs->links() }}
        </div>
    </div>
@endsection
