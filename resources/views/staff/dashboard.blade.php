@extends('layouts.app')
@section('title', 'TESDA Staff Dashboard')
@section('page_title', 'TESDA Staff Operations Dashboard')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3"><x-stat-card title="Total Applicants" :value="$totalApplicants" :subtitle="$flaggedDuplicates.' suspected duplicate(s)'" icon="bi-people" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat-card title="Enrolled Trainees" :value="$totalEnrolledTrainees" :subtitle="$waitlistedCount.' on waitlist'" icon="bi-mortarboard" accent="accent-success" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat-card title="Pending Applications" :value="$pendingApplications" :subtitle="$incompleteApplications.' incomplete docs'" icon="bi-hourglass-split" accent="accent-gold" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat-card title="Active Batches / Slots" :value="$activeBatchesCount.' / '.$availableSlots" :subtitle="$completedBatchesCount.' completed batch(es)'" icon="bi-calendar3" accent="accent-info" /></div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-funnel me-2 text-primary"></i>Application Pipeline Funnel</span>
                <a href="{{ route('applications.index') }}" class="btn btn-sm btn-outline-primary">Manage Applications</a>
            </div>
            <div class="card-body">
                <canvas id="staffFunnelChart" height="120"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-exclamation-triangle me-2 text-danger"></i>Attendance Concerns ({{ $attendanceConcerns->count() }})</span>
                <a href="{{ route('attendance.index') }}" class="btn btn-sm btn-outline-danger">Attendance Log</a>
            </div>
            <div class="list-group list-group-flush small">
                @forelse($attendanceConcerns->take(6) as $row)
                    <a href="{{ route('trainees.enrollment.show', $row['enrollment']) }}" class="list-group-item list-group-item-action">
                        <div class="d-flex justify-content-between align-items-center">
                            <strong>{{ $row['enrollment']->traineeProfile?->applicant?->full_name }}</strong>
                            <span class="badge {{ $row['summary']['exceeded_threshold'] ? 'bg-danger' : 'bg-warning text-dark' }}">
                                {{ $row['summary']['absent'] }} absent ({{ $row['summary']['attendance_percentage'] }}%)
                            </span>
                        </div>
                        <div class="text-muted">{{ $row['enrollment']->trainingBatch?->batch_code }} &middot; {{ $row['enrollment']->trainingBatch?->trainingProgram?->title }}</div>
                    </a>
                @empty
                    <div class="list-group-item text-muted text-center py-4">No active trainees currently at or approaching absence thresholds.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-clock-history me-2 text-warning"></i>Pipeline Aging — Applications Requiring Follow-up</span>
                <a href="{{ route('seat-allocation.index') }}" class="btn btn-sm btn-navy">Run Seat Allocation</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead><tr><th>App #</th><th>Applicant</th><th>Program</th><th>Stage</th><th>Days in Stage</th><th></th></tr></thead>
                    <tbody>
                        @forelse($agingApplications as $app)
                            @php $days = $app->daysInCurrentStage(); @endphp
                            <tr>
                                <td class="fw-semibold small">{{ $app->application_number }}</td>
                                <td class="small">{{ $app->applicant?->full_name }}</td>
                                <td class="small">{{ \Illuminate\Support\Str::limit($app->trainingProgram?->title, 26) }}</td>
                                <td><x-status-badge :status="$app->status" /></td>
                                <td>
                                    <span class="badge {{ $days >= 7 ? 'bg-danger' : ($days >= 3 ? 'bg-warning text-dark' : 'bg-light text-dark border') }}">{{ $days }} day(s)</span>
                                </td>
                                <td><a href="{{ route('applications.show', $app) }}" class="btn btn-xs btn-sm btn-outline-primary py-0">Review</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-3">No pending applications in pipeline.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card">
            <div class="card-header"><i class="bi bi-activity me-2 text-primary"></i>Recent System Activity</div>
            <div class="list-group list-group-flush small">
                @forelse($recentActivities as $log)
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between">
                            <strong>{{ str_replace('_', ' ', ucfirst($log->action)) }}</strong>
                            <span class="text-muted">{{ $log->created_at->diffForHumans() }}</span>
                        </div>
                        <div class="text-muted">{{ $log->module }} &middot; {{ $log->record_reference }} by {{ $log->user?->name ?? 'System' }}</div>
                    </div>
                @empty
                    <div class="list-group-item text-muted text-center py-3">No recent activity logged.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
new Chart(document.getElementById('staffFunnelChart'), {
    type: 'bar',
    data: {
        labels: @json(array_keys($funnelCounts)),
        datasets: [{
            label: 'Applicants / Trainees',
            data: @json(array_values($funnelCounts)),
            backgroundColor: '#134074',
            borderRadius: 5
        }]
    },
    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
});
</script>
@endpush
