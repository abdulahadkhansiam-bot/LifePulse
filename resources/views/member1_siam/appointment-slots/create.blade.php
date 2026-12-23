@extends('member1_siam.layouts.app')
@section('title', 'New Slot · ' . config('app.name'))

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h4 mb-0"><i class="bi bi-calendar2-plus"></i> Create Appointment Slot</h2>
        <a href="{{ route('member1_siam.appointment-slots.index') }}" class="btn btn-link btn-sm text-decoration-none">
            <i class="bi bi-arrow-left"></i> Back to slots
        </a>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <form method="POST" action="{{ route('member1_siam.appointment-slots.store') }}">
                @csrf

                <div class="mb-3">
                    <label class="form-label" for="center_id">Blood center <span class="text-danger">*</span></label>
                    <select id="center_id" name="center_id" class="form-select @error('center_id') is-invalid @enderror" required>
                        <option value="">— select center —</option>
                        @foreach($centers as $c)
                            <option value="{{ $c->id }}" @selected(old('center_id') == $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                    @error('center_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="starts_at">Starts at <span class="text-danger">*</span></label>
                        <input type="datetime-local" id="starts_at" name="starts_at"
                               value="{{ old('starts_at') }}"
                               class="form-control @error('starts_at') is-invalid @enderror" required>
                        @error('starts_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <small class="text-muted">Must be in the future.</small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="ends_at">Ends at <span class="text-danger">*</span></label>
                        <input type="datetime-local" id="ends_at" name="ends_at"
                               value="{{ old('ends_at') }}"
                               class="form-control @error('ends_at') is-invalid @enderror" required>
                        @error('ends_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <small class="text-muted">Must be after the start time.</small>
                    </div>
                </div>

                <div class="mt-3" style="max-width:240px">
                    <label class="form-label" for="max_capacity">Max capacity <span class="text-danger">*</span></label>
                    <input type="number" id="max_capacity" name="max_capacity" min="1" max="50"
                           value="{{ old('max_capacity', 5) }}"
                           class="form-control @error('max_capacity') is-invalid @enderror" required>
                    @error('max_capacity')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-blood"><i class="bi bi-check2"></i> Create Slot</button>
                    <a href="{{ route('member1_siam.appointment-slots.index') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
