@extends('member1_siam.layouts.app')

@section('title', 'My Donor Profile')

@section('content')
    <div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
        <div>
            <h1 class="h3 mb-1">
                <i class="bi bi-person-vcard text-danger"></i>
                My Donor Profile
            </h1>
            <p class="text-muted mb-0">Keep your details current so the matching engine can reach you.</p>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST" action="{{ route('member1_siam.donor-profile.update') }}">
                @csrf

                <div class="row g-3">
                    {{-- Identity --}}
                    <div class="col-md-6">
                        <label class="form-label">Blood Group <span class="text-danger">*</span></label>
                        <select name="blood_group" class="form-select @error('blood_group') is-invalid @enderror">
                            @foreach (['O-','O+','A-','A+','B-','B+','AB-','AB+'] as $g)
                                <option value="{{ $g }}" @selected(old('blood_group', $profile->blood_group) === $g)>
                                    {{ $g }}
                                </option>
                            @endforeach
                        </select>
                        @error('blood_group') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Weight (kg) <span class="text-danger">*</span></label>
                        <input type="number" step="0.1" name="weight_kg"
                               value="{{ old('weight_kg', $profile->weight_kg) }}"
                               class="form-control @error('weight_kg') is-invalid @enderror">
                        @error('weight_kg') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Height (cm)</label>
                        <input type="number" step="0.1" name="height_cm"
                               value="{{ old('height_cm', $profile->height_cm) }}"
                               class="form-control @error('height_cm') is-invalid @enderror">
                        @error('height_cm') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Date of Birth <span class="text-danger">*</span></label>
                        <input type="date" name="date_of_birth"
                               value="{{ old('date_of_birth', $profile->date_of_birth?->format('Y-m-d')) }}"
                               class="form-control @error('date_of_birth') is-invalid @enderror">
                        @error('date_of_birth') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Gender</label>
                        <select name="gender" class="form-select">
                            @foreach (['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('gender', $profile->gender) === $value)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Last Donation Date</label>
                        <input type="date" name="last_donation_date"
                               value="{{ old('last_donation_date', $profile->last_donation_date?->format('Y-m-d')) }}"
                               class="form-control @error('last_donation_date') is-invalid @enderror">
                        @error('last_donation_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        @if ($profile->next_eligible_date)
                            <div class="form-text">
                                Next eligible: {{ $profile->next_eligible_date->format('Y-m-d') }}
                            </div>
                        @endif
                    </div>

                    {{-- Availability --}}
                    <div class="col-12">
                        <div class="form-check">
                            <input type="checkbox" name="is_available" value="1" id="is_available"
                                   class="form-check-input"
                                   @checked(old('is_available', $profile->is_available))>
                            <label class="form-check-label" for="is_available">
                                I am currently available to donate
                            </label>
                        </div>
                    </div>

                    {{-- Location --}}
                    <div class="col-md-6">
                        <label class="form-label">Latitude</label>
                        <input type="number" step="any" name="latitude" id="latitude"
                               value="{{ old('latitude', $profile->latitude) }}"
                               placeholder="e.g. 12.9716"
                               class="form-control @error('latitude') is-invalid @enderror">
                        @error('latitude') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Longitude</label>
                        <input type="number" step="any" name="longitude" id="longitude"
                               value="{{ old('longitude', $profile->longitude) }}"
                               placeholder="e.g. 77.5946"
                               class="form-control @error('longitude') is-invalid @enderror">
                        @error('longitude') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Address Line</label>
                        <input type="text" name="address_line" maxlength="200"
                               value="{{ old('address_line', $profile->address_line) }}"
                               class="form-control @error('address_line') is-invalid @enderror">
                        @error('address_line') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">City</label>
                        <input type="text" name="city" maxlength="200"
                               value="{{ old('city', $profile->city) }}"
                               class="form-control @error('city') is-invalid @enderror">
                        @error('city') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6 d-flex align-items-end">
                        <button type="button" id="use-location"
                                class="btn btn-outline-danger w-100">
                            <i class="bi bi-geo-alt"></i> Use my current location
                        </button>
                    </div>

                    {{-- Health --}}
                    <div class="col-12">
                        <label class="form-label">Health Declaration</label>
                        <textarea name="health_declaration" rows="3" maxlength="2000"
                                  class="form-control @error('health_declaration') is-invalid @enderror">{{ old('health_declaration', $profile->health_declaration) }}</textarea>
                        @error('health_declaration') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="form-text">Mention any condition, medication or recent travel that might affect eligibility.</div>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-4">
                    <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" class="btn btn-blood">
                        <i class="bi bi-save"></i> Save Profile
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.getElementById('use-location')?.addEventListener('click', function () {
            if (!navigator.geolocation) {
                alert('Geolocation is not supported by your browser.');
                return;
            }
            var btn = this;
            var originalHTML = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="bi bi-arrow-repeat"></i> Locating...';

            navigator.geolocation.getCurrentPosition(function (pos) {
                document.getElementById('latitude').value  = pos.coords.latitude.toFixed(6);
                document.getElementById('longitude').value = pos.coords.longitude.toFixed(6);
                btn.disabled = false;
                btn.innerHTML = originalHTML;
            }, function (err) {
                alert('Unable to fetch your location: ' + err.message);
                btn.disabled = false;
                btn.innerHTML = originalHTML;
            }, { enableHighAccuracy: true, timeout: 10000 });
        });
    </script>
@endpush
