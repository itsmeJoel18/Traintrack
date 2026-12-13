@extends('layouts.app')
@section('title', 'Personal Information')
@section('page_title', 'Applicant Personal Information')

@section('content')
<div class="card">
    <div class="card-header">Manage Personal Profile ({{ $applicant->applicant_code }})</div>
    <div class="card-body">
        <form method="POST" action="{{ route('applicant.personal-info.update') }}">
            @csrf
            @method('PUT')
            <div class="row g-3">
                <div class="col-md-3"><label class="form-label small fw-semibold">First Name *</label><input name="first_name" value="{{ old('first_name', $applicant->first_name) }}" class="form-control" required></div>
                <div class="col-md-3"><label class="form-label small fw-semibold">Middle Name</label><input name="middle_name" value="{{ old('middle_name', $applicant->middle_name) }}" class="form-control"></div>
                <div class="col-md-3"><label class="form-label small fw-semibold">Last Name *</label><input name="last_name" value="{{ old('last_name', $applicant->last_name) }}" class="form-control" required></div>
                <div class="col-md-3"><label class="form-label small fw-semibold">Suffix</label><input name="suffix" value="{{ old('suffix', $applicant->suffix) }}" class="form-control"></div>

                <div class="col-md-4"><label class="form-label small fw-semibold">Date of Birth *</label><input type="date" name="birth_date" value="{{ old('birth_date', $applicant->birth_date?->format('Y-m-d')) }}" class="form-control" required></div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Sex</label>
                    <select name="sex" class="form-select">
                        <option value="">Select...</option>
                        @foreach(['Male', 'Female', 'Prefer not to say'] as $s)
                            <option value="{{ $s }}" @selected(old('sex', $applicant->sex) === $s)>{{ $s }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4"><label class="form-label small fw-semibold">Phone *</label><input name="phone" value="{{ old('phone', $applicant->phone) }}" class="form-control" required></div>

                <div class="col-md-6"><label class="form-label small fw-semibold">Street / House Address *</label><input name="address" value="{{ old('address', $applicant->address) }}" class="form-control" required></div>
                <div class="col-md-2"><label class="form-label small fw-semibold">Barangay</label><input name="barangay" value="{{ old('barangay', $applicant->barangay) }}" class="form-control"></div>
                <div class="col-md-2"><label class="form-label small fw-semibold">Municipality</label><input name="municipality" value="{{ old('municipality', $applicant->municipality) }}" class="form-control"></div>
                <div class="col-md-2"><label class="form-label small fw-semibold">Province</label><input name="province" value="{{ old('province', $applicant->province) }}" class="form-control"></div>

                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Highest Educational Attainment *</label>
                    <select name="highest_education" class="form-select" required>
                        @foreach(['Elementary Graduate', 'High School Level', 'High School Graduate', 'Senior High School Graduate', 'Vocational / Tech-Voc', 'College Level', 'College Graduate'] as $edu)
                            <option value="{{ $edu }}" @selected(old('highest_education', $applicant->highest_education) === $edu)>{{ $edu }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4"><label class="form-label small fw-semibold">Emergency Contact Name</label><input name="emergency_contact_name" value="{{ old('emergency_contact_name', $applicant->emergency_contact_name) }}" class="form-control"></div>
                <div class="col-md-4"><label class="form-label small fw-semibold">Emergency Contact Phone</label><input name="emergency_contact_phone" value="{{ old('emergency_contact_phone', $applicant->emergency_contact_phone) }}" class="form-control"></div>
            </div>
            <div class="mt-4 text-end">
                <button type="submit" class="btn btn-navy">Save Personal Information</button>
            </div>
        </form>
    </div>
</div>
@endsection
