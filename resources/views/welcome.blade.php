@extends('layouts.guest')
@section('title', 'TESDA Training Enrollment & Decision Support')

@section('content')
<section class="tt-hero py-5">
    <div class="container py-4">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <span class="badge bg-warning text-dark mb-3 px-3 py-2 fw-semibold">
                    <i class="bi bi-shield-check me-1"></i> TESDA Training Enrollment & Records Management
                </span>
                <h1 class="display-5 fw-bold mb-3">Centralized Skills Training Enrollment with Demand Forecasting & Decision Support</h1>
                <p class="lead text-white-50 mb-4">
                    Apply online for TESDA-approved qualifications, track document verification and batch slots in real time, and empower training administrators with explainable forecasting and algorithmic decision support.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('register') }}" class="btn btn-gold btn-lg px-4"><i class="bi bi-person-plus me-2"></i>Apply for Training</a>
                    <a href="{{ route('login') }}" class="btn btn-outline-light btn-lg px-4"><i class="bi bi-box-arrow-in-right me-2"></i>Portal Sign In</a>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card text-dark shadow-lg border-0">
                    <div class="card-body p-4">
                        <h6 class="fw-bold text-uppercase text-primary mb-3"><i class="bi bi-cpu me-1"></i>Core Platform Capabilities</h6>
                        <ul class="list-unstyled mb-0 small">
                            <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i>Online & Walk-in Application + Document Verification</li>
                            <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i>Explainable Eligibility Checking & Duplicate Detection</li>
                            <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i>Gale-Shapley Stable Matching Seat Allocation</li>
                            <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i>Attendance Analytics, At-Risk & Assessment Readiness</li>
                            <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i>Demand Forecasting (Naive, MA, SES, Holt-Winters, Croston)</li>
                            <li><i class="bi bi-check-circle-fill text-success me-2"></i>AHP-TOPSIS Course Priority Ranking & PDF/Excel Reports</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold mb-0" style="color:var(--tt-navy);">Approved TESDA Training Programs</h3>
                <p class="text-muted small mb-0">Register an applicant account to view open batches and apply online.</p>
            </div>
            <a href="{{ route('register') }}" class="btn btn-navy btn-sm">Create Applicant Account</a>
        </div>
        <div class="row g-4">
            @forelse($programs as $program)
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <span class="badge bg-primary mb-2">{{ $program->qualification?->code }}</span>
                            <h5 class="fw-bold">{{ $program->title }}</h5>
                            <p class="text-muted small">{{ \Illuminate\Support\Str::limit($program->description, 110) }}</p>
                            <div class="small text-muted mb-2">
                                <i class="bi bi-clock me-1"></i>{{ $program->duration_hours }} hrs ({{ $program->duration_days }} days)
                                &middot;
                                <i class="bi bi-people me-1"></i>{{ $program->batches->sum(fn($b) => $b->availableSlots()) }} open slots
                            </div>
                        </div>
                        <div class="card-footer bg-white border-top-0">
                            <a href="{{ route('register') }}" class="btn btn-sm btn-outline-primary w-100">Register & Apply</a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12"><div class="alert alert-info">No approved programs currently listed.</div></div>
            @endforelse
        </div>
    </div>
</section>
@endsection
