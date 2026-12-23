@extends('member1_siam.layouts.app')
@section('title', 'Reminders · ' . config('app.name', 'Blood Donation Platform'))

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h4 mb-0"><i class="bi bi-bell"></i> Reminders</h2>
        @if(auth()->user()->isAdmin())
            <form method="POST" action="{{ route('member1_siam.reminders.trigger-now') }}">
                @csrf
                <button type="submit" class="btn btn-sm btn-blood"
                        onclick="return confirm('Send all due reminders now?')">
                    <i class="bi bi-send"></i> Send due reminders now
                </button>
            </form>
        @endif
    </div>

    @if(auth()->user()->isAdmin())
        {{-- Filter form (admin only) --}}
        <form method="GET" class="card shadow-sm border-0 mb-3">
            <div class="card-body">
                <div class="row g-2">
                    <div class="col-md-3">
                        <label class="form-label small">Status</label>
                        <select name="status" class="form-select form-select-sm">
                            <option value="">(all)</option>
                            <option value="pending"   @selected(request('status') === 'pending')>Pending</option>
                            <option value="sent"      @selected(request('status') === 'sent')>Sent</option>
                            <option value="failed"    @selected(request('status') === 'failed')>Failed</option>
                            <option value="cancelled" @selected(request('status') === 'cancelled')>Cancelled</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small">Type</label>
                        <select name="type" class="form-select form-select-sm">
                            <option value="">(all)</option>
                            <option value="eligible_again" @selected(request('type') === 'eligible_again')>Eligible again</option>
                            <option value="appointment"    @selected(request('type') === 'appointment')>Appointment</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small">User ID</label>
                        <input type="number" name="user_id" value="{{ request('user_id') }}"
                               class="form-control form-control-sm" min="1">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small">From</label>
                        <input type="date" name="from" value="{{ request('from') }}"
                               class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small">To</label>
                        <input type="date" name="to" value="{{ request('to') }}"
                               class="form-control form-control-sm">
                    </div>
                </div>
                <div class="row g-2 mt-1">
                    <div class="col-md-12 d-flex justify-content-end">
                        <button type="submit" class="btn btn-sm btn-blood">
                            <i class="bi bi-funnel"></i> Apply filters
                        </button>
                    </div>
                </div>
            </div>
        </form>
    @endif

    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            <table class="table table-hover mb-0 align-middle">
                <thead>
                    <tr>
                        <th style="width:150px">Scheduled at</th>
                        @if(auth()->user()->isAdmin())<th>Recipient</th>@endif
                        <th>Type</th>
                        <th>Title</th>
                        <th>Status</th>
                        <th>Sent at</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($reminders as $reminder)
                        <tr>
                            <td>
                                <span class="text-nowrap">
                                    {{ $reminder->scheduled_at?->format('Y-m-d H:i') }}
                                </span>
                            </td>
                            @if(auth()->user()->isAdmin())
                                <td>{{ $reminder->user?->name ?? '—' }}</td>
                            @endif
                            <td>
                                @if($reminder->type === 'eligible_again')
                                    <span class="badge text-bg-info">Eligible again</span>
                                @else
                                    <span class="badge text-bg-primary">Appointment</span>
                                @endif
                            </td>
                            <td>{{ $reminder->title }}</td>
                            <td>@include('member1_siam.partials.status_badge', ['status' => $reminder->status])</td>
                            <td>{{ $reminder->sent_at?->format('Y-m-d H:i') ?? '—' }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('member1_siam.reminders.show', $reminder) }}"
                                   class="btn btn-sm btn-outline-secondary" title="View">
                                    <i class="bi bi-eye"></i>
                                </a>
                                @if($reminder->status === 'pending')
                                    <form method="POST"
                                          action="{{ route('member1_siam.reminders.destroy', $reminder) }}"
                                          class="d-inline"
                                          onsubmit="return confirm('Cancel this reminder?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="btn btn-sm btn-outline-danger" title="Cancel reminder">
                                            <i class="bi bi-x-circle"></i>
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()->isAdmin() ? 7 : 6 }}"
                                class="text-center text-muted py-4">No reminders found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white">
            {{ $reminders->links() }}
        </div>
    </div>
@endsection
