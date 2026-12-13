@extends('layouts.app')
@section('title', 'Trainee Record')
@section('page_title', 'Trainee Progress & Monitoring: '.$enrollment->traineeProfile?->applicant?->full_name)

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-3"><x-stat-card title="Trainee No." :value="$enrollment->traineeProfile?->trainee_number" :subtitle="$enrollment->trainingBatch?->batch_code" icon="bi-person-badge" /></div>
    <div class="col-md-3"><x-stat-card title="Attendance" :value="$attendanceSummary['attendance_percentage'].'%'" :subtitle="$attendanceSummary['absent'].' absent / '.$attendanceSummary['total_sessions'].' sessions'" icon="bi-clipboard-check" :accent="$attendanceSummary['exceeded_threshold'] ? 'accent-danger' : 'accent-success'" /></div>
    <div class="col-md-3"><x-stat-card title="At-Risk Indicator" :value="$enrollment->latestAtRisk?->risk_level ?? 'Normal'" subtitle="Advisory rule-based check" icon="bi-activity" :accent="($enrollment->latestAtRisk?->risk_level ?? 'Normal') === 'Attention Required' ? 'accent-danger' : 'accent-gold'" /></div>
    <div class="col-md-3"><x-stat-card title="Assessment Readiness" :value="$enrollment->latestAssessmentReadiness?->readiness_status ?? 'Not Evaluated'" subtitle="Advisory only" icon="bi-patch-check" accent="accent-info" /></div>
</div>

@if($enrollment->latestAtRisk)
    <div class="alert {{ $enrollment->latestAtRisk->risk_level === 'Attention Required' ? 'alert-danger' : ($enrollment->latestAtRisk->risk_level === 'Watch' ? 'alert-warning' : 'alert-success') }} small">
        <strong>At-Risk Explanation:</strong> {{ $enrollment->latestAtRisk->explanation }}
    </div>
@endif

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card mb-4">
            <div class="card-header">Expected vs Actual Progress Chart</div>
            <div class="card-body"><canvas id="staffTraineeChart" height="120"></canvas></div>
        </div>

        <div class="card mb-4">
            <div class="card-header">Record Progress Checkpoint</div>
            <div class="card-body">
                <form method="POST" action="{{ route('trainees.progress.store', $enrollment) }}" class="row g-2">
                    @csrf
                    <div class="col-md-4"><label class="form-label small fw-semibold">Date</label><input type="date" name="recorded_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Expected %</label><input type="number" step="0.1" name="expected_percentage" value="75" class="form-control form-control-sm" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Actual %</label><input type="number" step="0.1" name="actual_percentage" value="75" class="form-control form-control-sm" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Competencies Done</label><input type="number" name="competencies_completed" value="3" class="form-control form-control-sm" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Total Competencies</label><input type="number" name="total_competencies" value="5" class="form-control form-control-sm" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Remarks</label><input name="remarks" class="form-control form-control-sm"></div>
                    <div class="col-12 text-end"><button class="btn btn-navy btn-sm">Log Progress Checkpoint</button></div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Trainer Observations</div>
            <div class="card-body">
                <form method="POST" action="{{ route('trainees.observations.store', $enrollment) }}" class="row g-2 mb-3">
                    @csrf
                    <div class="col-md-3"><input type="date" name="observation_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                    <div class="col-md-3">
                        <select name="category" class="form-select form-select-sm"><option>Performance</option><option>Attendance</option><option>Conduct</option><option>Readiness</option></select>
                    </div>
                    <div class="col-md-2"><input type="number" name="rating" min="1" max="5" value="4" class="form-control form-control-sm" placeholder="1-5"></div>
                    <div class="col-md-4"><button class="btn btn-outline-primary btn-sm w-100">Add Observation</button></div>
                    <div class="col-12"><textarea name="notes" rows="2" class="form-control form-control-sm" placeholder="Enter qualitative trainer observation..." required></textarea></div>
                </form>

                @foreach($enrollment->observations as $obs)
                    <div class="border-top pt-2 mt-2 small">
                        <div class="d-flex justify-content-between"><strong>{{ $obs->category }} @if($obs->rating)({{ $obs->rating }}/5)@endif</strong><span class="text-muted">{{ $obs->observation_date->format('M d, Y') }}</span></div>
                        <div class="text-muted">{{ $obs->notes }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Assessment Readiness Checker</span>
                <form method="POST" action="{{ route('trainees.readiness', $enrollment) }}">
                    @csrf
                    <button class="btn btn-sm btn-navy">Evaluate Readiness</button>
                </form>
            </div>
            <div class="card-body small">
                @if($enrollment->latestAssessmentReadiness)
                    <div class="mb-2"><x-status-badge :status="$enrollment->latestAssessmentReadiness->readiness_status" /></div>
                    <p class="text-muted">{{ $enrollment->latestAssessmentReadiness->explanation }}</p>
                    <ul class="mb-0">
                        @foreach($enrollment->latestAssessmentReadiness->criteria_breakdown ?? [] as $c)
                            <li><strong>{{ $c['criterion'] }} ({{ $c['status'] }}):</strong> {{ $c['detail'] }}</li>
                        @endforeach
                    </ul>
                @else
                    <div class="text-muted">Click "Evaluate Readiness" to check attendance, sessions, progress, and trainer observations.</div>
                @endif
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header">Official Training Completion / Withdrawal</div>
            <div class="card-body">
                @if($enrollment->enrollment_status !== 'Completed' && $enrollment->enrollment_status !== 'Withdrawn')
                    <form method="POST" action="{{ route('trainees.complete', $enrollment) }}" class="mb-3">
                        @csrf
                        <button class="btn btn-success btn-sm w-100" onclick="return confirm('Mark this trainee as Completed?')"><i class="bi bi-check2-all me-1"></i>Mark Training Completed</button>
                    </form>
                    <hr>
                    <form method="POST" action="{{ route('trainees.withdraw', $enrollment) }}">
                        @csrf
                        <div class="mb-2"><label class="form-label small fw-semibold">Withdrawal Date</label><input type="date" name="withdrawal_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Reason Category</label>
                            <select name="reason_category" class="form-select form-select-sm"><option>Employment Opportunity</option><option>Health / Medical</option><option>Family / Personal</option><option>Relocation</option><option>Excessive Absences</option><option>Other</option></select>
                        </div>
                        <div class="mb-2"><textarea name="reason_details" rows="2" class="form-control form-control-sm" placeholder="Withdrawal details..."></textarea></div>
                        <button class="btn btn-outline-danger btn-sm w-100" onclick="return confirm('Record official trainee withdrawal?')">Record Withdrawal</button>
                    </form>
                @else
                    <div class="alert alert-secondary small mb-0">Enrollment status is <strong>{{ $enrollment->enrollment_status }}</strong>.</div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
new Chart(document.getElementById('staffTraineeChart'), {
    type: 'line',
    data: {
        labels: @json($progressChart['labels']),
        datasets: [
            { label: 'Expected %', data: @json($progressChart['expected']), borderColor: '#6C757D', borderDash: [5,5] },
            { label: 'Actual %', data: @json($progressChart['actual']), borderColor: '#134074', backgroundColor: 'rgba(19,64,116,0.12)', fill: true }
        ]
    },
    options: { scales: { y: { min: 0, max: 100 } } }
});
</script>
@endpush
