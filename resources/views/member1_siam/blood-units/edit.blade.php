@extends('member1_siam.layouts.app')

@section('title', 'Edit Blood Unit')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="h3 mb-0"><i class="bi bi-pencil text-danger"></i> Edit Blood Unit</h1>
            <a href="{{ route('member1_siam.blood-units.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left"></i> Back
            </a>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-body">
                <form method="POST" action="{{ route('member1_siam.blood-units.update', $bloodUnit) }}">
                    @csrf
                    @method('PUT')

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Center <span class="text-danger">*</span></label>
                            <select name="center_id" class="form-select @error('center_id') is-invalid @enderror" required>
                                @foreach($centers as $id => $name)
                                    <option value="{{ $id }}" @if(old('center_id', $bloodUnit->center_id) == $id) selected @endif>{{ $name }}</option>
                                @endforeach
                            </select>
                            @error('center_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Unit Code</label>
                            <input type="text" name="unit_code" class="form-control font-monospace @error('unit_code') is-invalid @enderror"
                                   value="{{ old('unit_code', $bloodUnit->unit_code) }}" maxlength="24">
                            @error('unit_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Blood Group <span class="text-danger">*</span></label>
                            <select name="blood_group" class="form-select @error('blood_group') is-invalid @enderror" required>
                                @foreach($groups as $g)
                                    <option value="{{ $g }}" @if(old('blood_group', $bloodUnit->blood_group) === $g) selected @endif>{{ $g }}</option>
                                @endforeach
                            </select>
                            @error('blood_group')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Component <span class="text-danger">*</span></label>
                            <select name="component" class="form-select @error('component') is-invalid @enderror" required>
                                @foreach($components as $value => $label)
                                    <option value="{{ $value }}" @if(old('component', $bloodUnit->component) === $value) selected @endif>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('component')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Volume (ml) <span class="text-danger">*</span></label>
                            <input type="number" name="volume_ml" class="form-control @error('volume_ml') is-invalid @enderror"
                                   value="{{ old('volume_ml', $bloodUnit->volume_ml) }}" min="50" max="600" required>
                            @error('volume_ml')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Collection Date <span class="text-danger">*</span></label>
                            <input type="date" name="collection_date" class="form-control @error('collection_date') is-invalid @enderror"
                                   value="{{ old('collection_date', $bloodUnit->collection_date?->format('Y-m-d')) }}" required>
                            @error('collection_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Expiry Date <span class="text-danger">*</span></label>
                            <input type="date" name="expiry_date" class="form-control @error('expiry_date') is-invalid @enderror"
                                   value="{{ old('expiry_date', $bloodUnit->expiry_date?->format('Y-m-d')) }}" required>
                            @error('expiry_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Donor (optional)</label>
                            <input type="text" name="donor_id" class="form-control @error('donor_id') is-invalid @enderror"
                                   value="{{ old('donor_id', $bloodUnit->donor_id) }}">
                            @error('donor_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select @error('status') is-invalid @enderror">
                                @foreach($statuses as $s)
                                    <option value="{{ $s }}" @if(old('status', $bloodUnit->status) === $s) selected @endif>{{ ucfirst($s) }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">Manually override status here if needed.</div>
                            @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-blood"><i class="bi bi-check-lg"></i> Save Changes</button>
                        <a href="{{ route('member1_siam.blood-units.show', $bloodUnit) }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
