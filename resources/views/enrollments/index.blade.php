@extends('layouts.app')
@section('title', 'Enrollments & Waitlists')
@section('page_title', 'Trainee Enrollments & Waitlist Management')

@section('content')
<div class="card mb-4">
    <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
        <form method="GET" class="d-flex gap-2 flex-wrap">
            <input name="search" value="{{ $search }}" class="form-control form-control-sm" style="width:200px" placeholder="Search trainee name or #...">
            <select name="training_batch_id" class="form-select form-select-sm" style="width:200px">
                <option value="">All Batches</option>
                @foreach($batches as $b)<option value="{{ $b->id }}" @selected($batchId == $b->id)>{{ $b->batch_code }}</option>@endforeach
            </select>
            <select name="status" class="form-select form-select-sm" style="width:150px">
                <option value="">All Statuses</option>
                @foreach(['Enrolled','Ongoing','Completed','Withdrawn'] as $st)<option @selected($status===$st)>{{ $st }}</option>@endforeach
            </select>
            <button class="btn btn-sm btn-outline-primary">Filter</button>
        </form>
        <a href="{{ route('seat-allocation.index') }}" class="btn btn-sm btn-navy"><i class="bi bi-diagram-3 me-1"></i>Gale-Shapley Seat Allocation</a>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header">Enrolled Trainees</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Trainee #</th><th>Name</th><th>Batch</th><th>Qualification</th><th>Status</th><th>At-Risk</th><th>Readiness</th><th></th></tr></thead>
            <tbody>
                @forelse($enrollments as $e)
                    <tr>
                        <td class="fw-semibold small">{{ $e->traineeProfile?->trainee_number }}</td>
                        <td class="small">{{ $e->traineeProfile?->applicant?->full_name }}</td>
                        <td class="small">{{ $e->trainingBatch?->batch_code }}</td>
                        <td class="small">{{ $e->trainingBatch?->trainingProgram?->qualification?->code }}</td>
                        <td><x-status-badge :status="$e->enrollment_status" /></td>
                        <td>@if($e->latestAtRisk)<x-status-badge :status="$e->latestAtRisk->risk_level" />@else — @endif</td>
                        <td>@if($e->latestAssessmentReadiness)<x-status-badge :status="$e->latestAssessmentReadiness->readiness_status" />@else — @endif</td>
                        <td><a href="{{ route('trainees.enrollment.show', $e) }}" class="btn btn-sm btn-outline-primary">Profile & Progress</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center py-4 text-muted">No enrollments found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $enrollments->links() }}</div>
</div>

<div class="card">
    <div class="card-header">Active Batch Waitlists ({{ $waitlists->count() }})</div>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead><tr><th>Batch</th><th>Pos</th><th>Applicant</th><th>Application #</th><th>Batch Open Slots</th><th>Action</th></tr></thead>
            <tbody>
                @forelse($waitlists as $wl)
                    <tr>
                        <td class="fw-semibold small">{{ $wl->trainingBatch?->batch_code }}</td>
                        <td><span class="badge bg-warning text-dark">#{{ $wl->position }}</span></td>
                        <td class="small">{{ $wl->applicant?->full_name }}</td>
                        <td class="small">{{ $wl->application?->application_number }}</td>
                        <td class="small">{{ $wl->trainingBatch?->availableSlots() }}</td>
                        <td>
                            @if($wl->trainingBatch && $wl->trainingBatch->availableSlots() > 0)
                                <form method="POST" action="{{ route('waitlists.promote', $wl) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-success py-0">Promote to Enrolled</button>
                                </form>
                            @else
                                <span class="text-muted small">Batch Full</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center py-3 text-muted small">No applicants currently waiting on waitlists.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
