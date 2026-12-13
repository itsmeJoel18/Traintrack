@extends('layouts.guest')
@section('title', 'Applicant Registration')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h4 class="fw-bold mb-1" style="color:var(--tt-navy);">Applicant Account Registration</h4>
                    <p class="text-muted small mb-4">Create your TrainTrack account to apply for approved TESDA training qualifications.</p>

                    @if($errors->any())
                        <div class="alert alert-danger small">
                            <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('register.post') }}">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">First Name *</label>
                                <input type="text" name="first_name" value="{{ old('first_name') }}" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Middle Name</label>
                                <input type="text" name="middle_name" value="{{ old('middle_name') }}" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Last Name *</label>
                                <input type="text" name="last_name" value="{{ old('last_name') }}" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Email Address *</label>
                                <input type="email" name="email" value="{{ old('email') }}" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Mobile / Phone Number *</label>
                                <input type="text" name="phone" value="{{ old('phone') }}" class="form-control" placeholder="09XXXXXXXXX" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Date of Birth *</label>
                                <input type="date" name="birth_date" value="{{ old('birth_date') }}" class="form-control" required>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label fw-semibold">Highest Educational Attainment *</label>
                                <select name="highest_education" class="form-select" required>
                                    <option value="">Select attainment...</option>
                                    @foreach(['Elementary Graduate', 'High School Level', 'High School Graduate', 'Senior High School Graduate', 'Vocational / Tech-Voc', 'College Level', 'College Graduate'] as $edu)
                                        <option value="{{ $edu }}" @selected(old('highest_education') === $edu)>{{ $edu }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">Complete Home Address *</label>
                                <input type="text" name="address" value="{{ old('address') }}" class="form-control" placeholder="Street, Barangay, Municipality/City, Province" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Password (min 8 chars) *</label>
                                <input type="password" name="password" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Confirm Password *</label>
                                <input type="password" name="password_confirmation" class="form-control" required>
                            </div>
                        </div>
                        <div class="mt-4 d-flex justify-content-between align-items-center">
                            <a href="{{ route('login') }}" class="small">Already have an account? Sign In</a>
                            <button type="submit" class="btn btn-navy px-4 fw-semibold">Register Account</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
