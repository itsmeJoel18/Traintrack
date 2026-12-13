@extends('layouts.app')
@section('title', 'Applicant Dashboard')
@section('page_title', 'Applicant Dashboard')

@section('content')
<div class="alert alert-light border d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h5 class="fw-bold mb-1" style="color:var(--tt-navy);">Welcome, {{ $applicant->full_name }}!</h5>
        <div class="small text-muted">Applicant Code: <strong>{{ $applicant->applicant_code }}</strong> &middot; Track your applications, upload documents, and browse approved TESDA qualifications.</div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('applicant.personal-info') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-person-vcard me-1"></i>Personal Info</a>
        <a href="{{ route('applicant.programs') }}" class="btn btn-navy btn-sm"><i class="bi bi-search me-1"></i>Browse Programs</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3"><x-stat-card title="My Applications" :value="$applications->count()" icon="bi-file-earmark-text" /></div>
    <div class="col-md-3"><x-stat-card title="Eligible / Approved" :value="$applications->whereIn('status', ['Eligible','Approved'])->count()" icon="bi-check-circle" accent="accent-success" /></div>
    <div class="col-md-3"><x-stat-card title="Waitlisted" :value="$applications->where('status', 'Waitlisted')->count()" icon="bi-hourglass-split" accent="accent-gold" /></div>
    <div class="col-md-3"><x-stat-card title="Available Programs" :value="$approvedPrograms->count()" icon="bi-journal-bookmark" accent="accent-info" /></div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-list-check me-2 text-primary"></i>My Applications & Status Tracking</span>
                <a href="{{ route('applicant.programs') }}" class="btn btn-sm btn-navy">+ Apply to a Program</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Application #</th>
                            <th>Program / Qualification</th>
                            <th>Schedule</th>
                            <th>Status</th>
                            <th>Batch / Waitlist</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($applications as $app)
                            <tr>
                                <td class="fw-semibold">{{ $app->application_number }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $app->trainingProgram?->title }}</div>
                                    <div class="small text-muted">{{ $app->trainingProgram?->qualification?->name }}</div>
                                </td>
                                <td class="text-capitalize small">{{ $app->schedule_preference }}</td>
                                <td>
                                    <x-status-badge :status="$app->status" />
                                    @if($app->latestEligibility)
                                        <div class="small text-muted mt-1">Eligibility: {{ $app->latestEligibility->status }}</div>
                                    @endif
                                </td>
                                <td class="small">
                                    @if($app->enrollment)
                                        <span class="text-success fw-semibold"><i class="bi bi-check2-circle"></i> Enrolled: {{ $app->enrollment->trainingBatch?->batch_code }}</span>
                                    @elseif($app->waitlistEntry && $app->waitlistEntry->status === 'Waiting')
                                        <span class="text-warning fw-semibold">Waitlist #{{ $app->waitlistEntry->position }} ({{ $app->waitlistEntry->trainingBatch?->batch_code }})</span>
                                    @elseif($app->trainingBatch)
                                        {{ $app->trainingBatch->batch_code }}
                                    @else
                                        <span class="text-muted">Pending allocation</span>
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ route('applicant.applications.show', $app) }}" class="btn btn-sm btn-outline-primary">View / Docs</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">
                                    You have not submitted any training applications yet. <a href="{{ route('applicant.programs') }}">Browse approved programs</a> to apply.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Approved TESDA Programs Open for Application</div>
            <div class="card-body">
                <div class="row g-3">
                    @foreach($approvedPrograms as $prog)
                        <div class="col-md-6">
                            <div class="border rounded p-3 h-100 d-flex flex-column justify-content-between">
                                <div>
                                    <span class="badge bg-primary mb-1">{{ $prog->qualification?->code }}</span>
                                    <h6 class="fw-bold mb-1">{{ $prog->title }}</h6>
                                    <div class="small text-muted mb-2">
                                        {{ $prog->duration_hours }} hrs &middot; {{ $prog->duration_days }} days &middot;
                                        <strong>{{ $prog->batches->sum(fn($b) => $b->availableSlots()) }}</strong> slots open
                                    </div>
                                </div>
                                <a href="{{ route('applicant.programs.show', $prog) }}" class="btn btn-sm btn-outline-primary w-100">View Details & Apply</a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-bell me-2 text-warning"></i>Recent Notifications</div>
            <div class="list-group list-group-flush">
                @forelse($notifications as $n)
                    <div class="list-group-item">
                        <div class="fw-semibold small">{{ $n->title }}</div>
                        <div class="small text-muted">{{ $n->message }}</div>
                        <div class="text-muted mt-1" style="font-size:0.72rem;">{{ $n->created_at->diffForHumans() }}</div>
                    </div>
                @empty
                    <div class="list-group-item text-muted small text-center py-4">No notifications yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
