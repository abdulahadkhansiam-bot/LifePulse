@extends('member1_siam.layouts.app')
@section('title', 'Book Appointment · ' . config('app.name'))

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h4 mb-0"><i class="bi bi-calendar-plus"></i> Book an Appointment</h2>
        <a href="{{ route('member1_siam.appointments.index') }}" class="btn btn-link btn-sm text-decoration-none">
            <i class="bi bi-arrow-left"></i> Back to list
        </a>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <form method="POST" action="{{ route('member1_siam.appointments.store') }}">
                @csrf

                {{-- Donor selection: staff can pick, donors are fixed to themselves --}}
                @if($isStaff)
                    <div class="mb-3">
                        <label class="form-label" for="donor_id">Donor <span class="text-danger">*</span></label>
                        <select id="donor_id" name="donor_id" class="form-select @error('donor_id') is-invalid @enderror" required>
                            <option value="">— select donor —</option>
                            @foreach($donors as $d)
                                <option value="{{ $d->id }}" @selected(old('donor_id', $preselectedDonorId) == $d->id)>
                                    {{ $d->name }} ({{ $d->email }})
                                </option>
                            @endforeach
                        </select>
                        @error('donor_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                @else
                    <input type="hidden" name="donor_id" value="{{ auth()->id() }}">
                    <div class="mb-3">
                        <label class="form-label">Donor</label>
                        <input type="text" class="form-control" value="{{ auth()->user()->name }}" disabled>
                    </div>
                @endif

                {{-- Center + slot: a flat list of future open slots; JS hides
                          options whose data-center doesn't match the selection --}}
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="center_filter">Filter by center</label>
                        <select id="center_filter" class="form-select">
                            <option value="">(all centers)</option>
                            @foreach($centers as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="slot_id">Slot <span class="text-danger">*</span></label>
                        <select id="slot_id" name="slot_id" class="form-select @error('slot_id') is-invalid @enderror" required>
                            <option value="">— select a slot —</option>
                            @foreach($slots as $s)
                                <option value="{{ $s->id }}"
                                        data-center="{{ $s->center_id }}"
                                        @selected(old('slot_id', $preselectedSlotId) == $s->id)>
                                    {{ $s->starts_at->format('Y-m-d H:i') }} · {{ $s->center?->name }}
                                    ({{ $s->remainingCapacity() }} left)
                                </option>
                            @endforeach
                        </select>
                        @error('slot_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="mt-3">
                    <label class="form-label" for="blood_request_id">Linked blood request (optional)</label>
                    <select id="blood_request_id" name="blood_request_id" class="form-select @error('blood_request_id') is-invalid @enderror">
                        <option value="">— none —</option>
                        @foreach($bloodRequests as $br)
                            <option value="{{ $br->id }}" @selected(old('blood_request_id') == $br->id)>
                                #{{ $br->id }} · {{ $br->patient_name }} · {{ $br->blood_group }} · {{ ucfirst($br->status) }}
                            </option>
                        @endforeach
                    </select>
                    @error('blood_request_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mt-3">
                    <label class="form-label" for="notes">Notes</label>
                    <textarea id="notes" name="notes" rows="3" class="form-control @error('notes') is-invalid @enderror"
                              placeholder="Anything staff should know...">{{ old('notes') }}</textarea>
                    @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-blood"><i class="bi bi-check2"></i> Confirm Booking</button>
                    <a href="{{ route('member1_siam.appointments.index') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    var centerSel = document.getElementById('center_filter');
    var slotSel   = document.getElementById('slot_id');
    if (!centerSel || !slotSel) return;

    function applyFilter() {
        var cid = centerSel.value;
        Array.prototype.forEach.call(slotSel.options, function (opt) {
            if (!opt.value) return;            // keep the placeholder
            var matches = !cid || opt.dataset.center === cid;
            opt.hidden = !matches;
            if (!matches && opt.selected) {
                slotSel.selectedIndex = 0;
            }
        });
    }

    centerSel.addEventListener('change', applyFilter);
    applyFilter();
})();
</script>
@endpush
