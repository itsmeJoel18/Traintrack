@extends('layouts.app')
@section('title', 'Trainee Dashboard')
@section('page_title', 'Trainee Dashboard')

@section('content')
@if(!$profile || !$currentEnrollment)
    <div class="alert alert-info">You do not have an active batch enrollment yet. Once enrolled by TESDA staff, your schedule, attendance, progress, and assessment status will appear here.</div>
@else
    @php
        $batch = $currentEnrollment->trainingBatch;
        $program = $batch?->trainingProgram;
    @endphp
    <div class="alert alert-light border d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <span class="badge bg-primary mb-1">{{ $profile->trainee_number }}</span>
            <h5 class="fw-bold mb-0" style="color:var(--tt-navy);">{{ $program?->qualification?->name }} — {{ $batch?->batch_code }}</h5>
            <div class="small text-muted">
                Trainer: <strong>{{ $batch?->trainer?->full_name ?? 'TBA' }}</strong> &middot;
                Room: <strong>{{ $batch?->room_name ?? 'TBA' }}</strong> &middot;
                Schedule: {{ implode(', ', $batch?->session_days ?? []) }} ({{ substr($batch?->daily_start_time,0,5) }}–{{ substr($batch?->daily_end_time,0,5) }})
            </div>
        </div>
        <x-status-badge :status="$currentEnrollment->enrollment_status" class="fs-6" />
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3"><x-stat-card title="Attendance Rate" :value="($attendanceSummary['attendance_percentage'] ?? 100).'%'" :subtitle="($attendanceSummary['total_sessions'] ?? 0).' sessions logged'" icon="bi-clipboard-check" accent="accent-success" /></div>
        <div class="col-md-3"><x-stat-card title="Absences" :value="$attendanceSummary['absent'] ?? 0" :subtitle="'Threshold: '.($attendanceSummary['absence_threshold'] ?? 3).' (configurable)'" icon="bi-calendar-x" :accent="($attendanceSummary['exceeded_threshold'] ?? false) ? 'accent-danger' : 'accent-gold'" /></div>
        <div class="col-md-3"><x-stat-card title="Assessment Referrals" :value="$profile->assessmentReferrals->count()" :subtitle="$profile->assessmentReferrals->first()?->status ?? 'Not yet referred'" icon="bi-patch-check" accent="accent-info" /></div>
        <div class="col-md-3"><x-stat-card title="Certifications" :value="$profile->certifications->count()" :subtitle="$profile->certifications->first()?->status ?? 'Pending'" icon="bi-award" accent="accent-navy" /></div>
    </div>

    @if($currentEnrollment->latestAtRisk && $currentEnrollment->latestAtRisk->risk_level !== 'Normal')
        <div class="alert alert-warning mb-4">
            <strong><i class="bi bi-exclamation-triangle-fill me-1"></i>Progress Advisory ({{ $currentEnrollment->latestAtRisk->risk_level }}):</strong>
            {{ $currentEnrollment->latestAtRisk->explanation }}
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card mb-4">
                <div class="card-header">Training Progress Chart (Expected vs Actual %)</div>
                <div class="card-body">
                    <canvas id="traineeProgressChart" height="120"></canvas>
                </div>
            </div>

            <div class="card">
                <div class="card-header">Attendance Records (Read-Only Official Log)</div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Date</th><th>Status</th><th>Remarks</th></tr></thead>
                        <tbody>
                            @forelse($currentEnrollment->attendanceRecords as $ar)
                                <tr>
                                    <td>{{ $ar->attendance_date->format('M d, Y') }}</td>
                                    <td><x-status-badge :status="$ar->status" /></td>
                                    <td class="small text-muted">{{ $ar->remarks ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-3 small">No attendance records logged yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card mb-4">
                <div class="card-header">Assessment & Certification Status</div>
                <div class="card-body small">
                    <h6 class="fw-bold">Assessment Referrals</h6>
                    @forelse($profile->assessmentReferrals as $ref)
                        <div class="border rounded p-2 mb-2">
                            <div class="d-flex justify-content-between"><strong>{{ $ref->referral_code }}</strong><x-status-badge :status="$ref->status" /></div>
                            <div class="text-muted">{{ $ref->assessment_center }} &middot; Outcome: <strong>{{ $ref->result?->outcome ?? 'Pending' }}</strong></div>
                        </div>
                    @empty
                        <p class="text-muted">No assessment referral recorded yet.</p>
                    @endforelse

                    <h6 class="fw-bold mt-3">Certification Records</h6>
                    @forelse($profile->certifications as $cert)
                        <div class="border rounded p-2 mb-2">
                            <div class="d-flex justify-content-between"><strong>{{ $cert->certificate_type }} ({{ $cert->certificate_number ?? 'Pending' }})</strong><x-status-badge :status="$cert->status" /></div>
                            <div class="text-muted">{{ $cert->qualification?->name }}</div>
                        </div>
                    @empty
                        <p class="text-muted mb-0">No certification issued yet.</p>
                    @endforelse
                </div>
            </div>

            <div class="card">
                <div class="card-header">Upcoming Batch Sessions</div>
                <div class="list-group list-group-flush small">
                    @foreach($batch->schedules->take(6) as $s)
                        <div class="list-group-item d-flex justify-content-between">
                            <span>Session {{ $s->session_number }}: {{ $s->session_date->format('D, M d, Y') }}</span>
                            <span class="text-muted">{{ substr($s->start_time,0,5) }}–{{ substr($s->end_time,0,5) }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endif
@endsection

@push('scripts')
@if($currentEnrollment)
<script>
new Chart(document.getElementById('traineeProgressChart'), {
    type: 'line',
    data: {
        labels: @json($progressChart['labels']),
        datasets: [
            { label: 'Expected Progress (%)', data: @json($progressChart['expected']), borderColor: '#6C757D', borderDash: [5,5], tension: 0.25 },
            { label: 'Actual Progress (%)', data: @json($progressChart['actual']), borderColor: '#134074', backgroundColor: 'rgba(19,64,116,0.12)', fill: true, tension: 0.25 }
        ]
    },
    options: { scales: { y: { min: 0, max: 100 } } }
});
</script>
@endif
@endpush
