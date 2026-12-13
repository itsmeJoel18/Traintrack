@extends('layouts.app')
@section('title', 'Management Dashboard')
@section('page_title', 'Approving Officer / Management Dashboard')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3"><x-stat-card title="Applications / Enrolled" :value="$totalApplications.' / '.$totalEnrollments" :subtitle="'Completion Rate: '.$completionRate.'%'" icon="bi-people" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat-card title="Batch Utilization" :value="$batchUtilization.'%'" :subtitle="$availableCapacity.' open slots remaining'" icon="bi-pie-chart" accent="accent-info" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat-card title="Assessment & Certs" :value="$competentCount.' / '.$totalAssessed" :subtitle="$certificationCount.' NC issued/released'" icon="bi-patch-check" accent="accent-success" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat-card title="Budget Utilization" :value="$budgetSummary['utilization_percentage'].'%'" :subtitle="'Remaining: PHP '.number_format($budgetSummary['remaining_balance'], 0)" icon="bi-cash-coin" accent="accent-gold" /></div>
</div>

@if($pendingProgramApprovals->isNotEmpty() || $pendingBatchApprovals->isNotEmpty())
<div class="card border-warning mb-4">
    <div class="card-header bg-warning-subtle text-dark d-flex justify-content-between align-items-center">
        <span><i class="bi bi-bell-fill me-2"></i>Pending Approvals Requiring Your Decision</span>
        <span class="badge bg-dark">{{ $pendingProgramApprovals->count() + $pendingBatchApprovals->count() }} Pending</span>
    </div>
    <div class="card-body">
        <div class="row g-3">
            @foreach($pendingProgramApprovals as $prog)
                <div class="col-md-6">
                    <div class="border rounded p-3 d-flex justify-content-between align-items-center">
                        <div>
                            <span class="badge bg-primary">Program Proposal</span>
                            <div class="fw-bold">{{ $prog->title }}</div>
                            <div class="small text-muted">{{ $prog->qualification?->name }} &middot; Proposed by {{ $prog->creator?->name }}</div>
                        </div>
                        <a href="{{ route('programs.show', $prog) }}" class="btn btn-sm btn-navy">Review</a>
                    </div>
                </div>
            @endforeach
            @foreach($pendingBatchApprovals as $b)
                <div class="col-md-6">
                    <div class="border rounded p-3 d-flex justify-content-between align-items-center">
                        <div>
                            <span class="badge bg-info text-dark">Batch Proposal</span>
                            <div class="fw-bold">{{ $b->batch_code }} — {{ $b->trainingProgram?->title }}</div>
                            <div class="small text-muted">Cap: {{ $b->max_capacity }} &middot; {{ $b->start_date->format('M d, Y') }} – {{ $b->end_date->format('M d, Y') }}</div>
                        </div>
                        <a href="{{ route('batches.show', $b) }}" class="btn btn-sm btn-navy">Review</a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endif

<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header">Applications vs Enrollments by Qualification</div>
            <div class="card-body">
                <canvas id="mgmtQualChart" height="125"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-trophy me-2 text-warning"></i>Course Priority Ranking (AHP-TOPSIS)</span>
                <a href="{{ route('priorities.index') }}" class="btn btn-sm btn-outline-primary">Open DSS</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Rank</th><th>Program</th><th>Closeness C*</th></tr></thead>
                    <tbody>
                        @forelse($topPriorities as $rank)
                            <tr>
                                <td><span class="badge bg-navy bg-dark">#{{ $rank->rank_position }}</span></td>
                                <td class="small fw-semibold">{{ $rank->trainingProgram?->title }}</td>
                                <td class="small">{{ number_format((float)$rank->closeness_coefficient, 4) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center py-4 text-muted small">No priority ranking executed yet. <a href="{{ route('priorities.index') }}">Run AHP-TOPSIS now</a>.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-activity me-2 text-primary"></i>Recent Demand Forecasts</span>
                <a href="{{ route('forecasting.index') }}" class="btn btn-sm btn-navy">Forecasting Dashboard</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Qualification</th><th>Method</th><th>Projected</th><th>Cap Gap</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse($latestForecasts as $run)
                            @php $rec = $run->results->firstWhere('is_recommended', true) ?? $run->results->first(); @endphp
                            <tr>
                                <td class="small fw-semibold">{{ $run->qualification?->name }}</td>
                                <td class="small text-capitalize">{{ str_replace('_', ' ', $run->selected_method) }}</td>
                                <td class="small fw-bold">{{ $rec?->projected_demand ?? '—' }}</td>
                                <td class="small {{ ($rec?->capacity_gap ?? 0) > 0 ? 'text-danger fw-bold' : 'text-success' }}">{{ $rec?->capacity_gap ?? '—' }}</td>
                                <td><x-status-badge :status="$run->has_insufficient_data ? 'Warning' : 'Completed'" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center py-4 text-muted small">No forecasts executed yet. <a href="{{ route('forecasting.index') }}">Run Demand Forecast</a>.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-geo-alt me-2 text-success"></i>Community Training Requests</span>
                <a href="{{ route('priorities.index') }}#community" class="btn btn-sm btn-outline-primary">Review All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Organization</th><th>Qualification</th><th>Pax</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse($communityRequests as $cr)
                            <tr>
                                <td class="small fw-semibold">{{ $cr->barangay_or_org }}</td>
                                <td class="small">{{ $cr->qualification?->code }}</td>
                                <td class="small">{{ $cr->requested_participants }}</td>
                                <td><x-status-badge :status="$cr->status" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center py-4 text-muted small">No community requests logged.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
new Chart(document.getElementById('mgmtQualChart'), {
    type: 'bar',
    data: {
        labels: @json($qualLabels),
        datasets: [
            { label: 'Applications', data: @json($qualAppCounts), backgroundColor: '#134074' },
            { label: 'Enrolled Trainees', data: @json($qualEnrCounts), backgroundColor: '#D99B26' }
        ]
    },
    options: { scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
});
</script>
@endpush
