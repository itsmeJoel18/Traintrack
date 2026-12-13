@extends('layouts.guest')
@section('title', 'Sign In')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <div class="text-center mb-4">
                        <div class="tt-brand-badge mx-auto mb-2">TT</div>
                        <h4 class="fw-bold mb-1" style="color:var(--tt-navy);">Sign In to TrainTrack</h4>
                        <p class="text-muted small mb-0">TESDA Training Enrollment & Decision Support Portal</p>
                    </div>

                    @if(session('success'))
                        <div class="alert alert-success small">{{ session('success') }}</div>
                    @endif
                    @if($errors->any())
                        <div class="alert alert-danger small mb-3">
                            @foreach($errors->all() as $err)
                                <div>{{ $err }}</div>
                            @endforeach
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login.post') }}">
                        @csrf
                        <div class="mb-3">
                            <label for="email" class="form-label fw-semibold">Email Address</label>
                            <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control" required autofocus>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label fw-semibold">Password</label>
                            <input type="password" id="password" name="password" class="form-control" required>
                        </div>
                        <div class="form-check mb-3">
                            <input type="checkbox" class="form-check-input" id="remember" name="remember">
                            <label class="form-check-label small" for="remember">Keep me signed in</label>
                        </div>
                        <button type="submit" class="btn btn-navy w-100 py-2 fw-semibold">Sign In</button>
                    </form>

                    <div class="text-center mt-3 small">
                        New applicant? <a href="{{ route('register') }}" class="fw-semibold">Create an Applicant Account</a>
                    </div>
                </div>
            </div>

            <div class="card mt-3 border-info">
                <div class="card-body py-3 small">
                    <div class="fw-bold text-primary mb-2"><i class="bi bi-info-circle me-1"></i>Demonstration Accounts (Password: <code>Password123!</code>)</div>
                    <div class="d-flex flex-wrap gap-1">
                        <button type="button" class="btn btn-xs btn-outline-secondary btn-sm py-0" onclick="fillDemo('applicant@traintrack.tesda.gov.ph')">Applicant</button>
                        <button type="button" class="btn btn-xs btn-outline-secondary btn-sm py-0" onclick="fillDemo('trainee@traintrack.tesda.gov.ph')">Trainee</button>
                        <button type="button" class="btn btn-xs btn-outline-secondary btn-sm py-0" onclick="fillDemo('staff@traintrack.tesda.gov.ph')">TESDA Staff</button>
                        <button type="button" class="btn btn-xs btn-outline-secondary btn-sm py-0" onclick="fillDemo('director@traintrack.tesda.gov.ph')">Management</button>
                        <button type="button" class="btn btn-xs btn-outline-secondary btn-sm py-0" onclick="fillDemo('admin@traintrack.tesda.gov.ph')">System Admin</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function fillDemo(email) {
    document.getElementById('email').value = email;
    document.getElementById('password').value = 'Password123!';
}
</script>
@endpush
