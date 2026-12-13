@extends('layouts.app')
@section('title', 'Demand Forecasting')
@section('page_title', 'Training Program Demand Forecasting Dashboard')

@section('content')
<div class="tt-advisory-banner mb-4">
    <i class="bi bi-activity me-1"></i>
    Forecasts <strong>applicant demand per qualification and comparable training period</strong> (never employment demand). Limited historical data (such as 1 baseline Driving NC II batch of ~25 trainees) triggers explicit insufficient-data warnings; zero-actual periods are handled safely in MAPE calculations.
</div>

<!-- Controls -->
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Forecast Configuration & Execution</span>
        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#addHistoricalModal">+ Record Historical Period</button>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('forecasting.execute') }}" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Qualification *</label>
                <select name="qualification_id" class="form-select form-select-sm" required onchange="window.location='?qualification_id='+this.value+'&period_type={{ $periodType }}'">
                    @foreach($qualifications as $q)
                        <option value="{{ $q->id }}" @selected($selectedQualId == $q->id)>{{ $q->code }} — {{ $q->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Period Type</label>
                <select name="period_type" class="form-select form-select-sm">
                    @foreach(['quarterly'=>'Quarterly','monthly'=>'Monthly','batch_cycle'=>'Batch Cycle','annual'=>'Annual'] as $k=>$v)
                        <option value="{{ $k }}" @selected($periodType===$k)>{{ $v }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2"><label class="form-label small fw-semibold">Planned Capacity</label><input type="number" name="planned_capacity" value="25" min="1" class="form-control form-control-sm" required></div>
            <div class="col-md-1"><label class="form-label small fw-semibold">MA (k)</label><input type="number" name="moving_average_window" value="{{ $defaultWindow }}" min="2" max="12" class="form-control form-control-sm" required></div>
            <div class="col-md-1"><label class="form-label small fw-semibold">Alpha</label><input type="number" step="0.05" name="ses_alpha" value="{{ $defaultAlpha }}" min="0.05" max="0.95" class="form-control form-control-sm" required></div>
            <div class="col-md-1">
                <div class="form-check small mt-3">
                    <input class="form-check-input" type="checkbox" name="include_demo_data" value="1" id="incDemo" checked>
                    <label class="form-check-label" for="incDemo">Demo</label>
                </div>
            </div>
            <div class="col-md-2"><button type="submit" class="btn btn-navy btn-sm w-100"><i class="bi bi-play-fill me-1"></i>Generate Forecast</button></div>
        </form>
    </div>
</div>

@if($latestRun)
    @if($latestRun->has_insufficient_data)
        <div class="alert alert-warning d-flex align-items-start gap-2 mb-4">
            <i class="bi bi-exclamation-triangle-fill fs-5"></i>
            <div>
                <strong>Insufficient-Data Warning:</strong> {{ $latestRun->warning_message }}
            </div>
        </div>
    @endif

    @php $rec = $latestRun->results->firstWhere('is_recommended', true) ?? $latestRun->results->first(); @endphp

    <div class="row g-3 mb-4">
        <div class="col-md-3"><x-stat-card title="Projected Demand" :value="$rec ? number_format((float)$rec->projected_demand, 1) : '—'" :subtitle="'Target: '.($rec?->target_period_label ?? 'Next')" icon="bi-graph-up" /></div>
        <div class="col-md-3"><x-stat-card title="Planned Capacity" :value="$latestRun->planned_capacity" :subtitle="'Gap: '.($rec ? number_format((float)$rec->capacity_gap, 1) : '—')" icon="bi-people" :accent="($rec?->capacity_gap ?? 0) > 0 ? 'accent-danger' : 'accent-success'" /></div>
        <div class="col-md-3"><x-stat-card title="Selected Method" :value="str_replace('_',' ',ucfirst($latestRun->selected_method))" :subtitle="$latestRun->historical_periods_count.' historical period(s)'" icon="bi-cpu" accent="accent-info" /></div>
        <div class="col-md-3"><x-stat-card title="Backtest MAE / MAPE" :value="($rec && $rec->mae !== null ? number_format((float)$rec->mae, 2) : 'N/A').' / '.($rec && $rec->mape !== null ? number_format((float)$rec->mape, 1).'%' : 'N/A')" subtitle="Rolling-origin error" icon="bi-bullseye" accent="accent-gold" /></div>
    </div>

    <div class="alert alert-light border mb-4 small">
        <strong><i class="bi bi-lightbulb text-warning me-1"></i>Management Advisory:</strong> {{ $latestRun->recommendation_summary }}
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header">Historical vs Projected Applicant Demand & Planned Capacity</div>
                <div class="card-body"><canvas id="forecastSeriesChart" height="130"></canvas></div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header">Method Comparison (Projected Demand)</div>
                <div class="card-body"><canvas id="forecastMethodChart" height="130"></canvas></div>
            </div>
        </div>
    </div>

    <!-- All Methods Table -->
    <div class="card mb-4">
        <div class="card-header">Forecasting Methods Comparison & Error Metrics (Run #{{ $latestRun->id }})</div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Method</th><th>Supported</th><th>Projected</th><th>Capacity Gap</th><th>MAE</th><th>MAPE</th><th>Explanation / Notes</th></tr></thead>
                <tbody>
                    @foreach($latestRun->results as $res)
                        <tr class="{{ $res->is_recommended ? 'table-primary' : '' }}">
                            <td class="fw-semibold small text-capitalize">
                                {{ str_replace('_', ' ', $res->method) }}
                                @if($res->is_recommended)<span class="badge bg-navy bg-dark ms-1">Recommended</span>@endif
                            </td>
                            <td><span class="badge {{ $res->is_supported ? 'bg-success' : 'bg-secondary' }}">{{ $res->is_supported ? 'Yes' : 'Insufficient Data' }}</span></td>
                            <td class="fw-bold small">{{ $res->is_supported ? number_format((float)$res->projected_demand, 2) : '—' }}</td>
                            <td class="small {{ $res->capacity_gap > 0 ? 'text-danger fw-bold' : 'text-success' }}">{{ $res->is_supported ? number_format((float)$res->capacity_gap, 2) : '—' }}</td>
                            <td class="small">{{ $res->mae !== null ? number_format((float)$res->mae, 3) : 'N/A' }}</td>
                            <td class="small">{{ $res->mape !== null ? number_format((float)$res->mape, 2).'%' : 'N/A' }}</td>
                            <td class="small text-muted">{{ $res->explanation }} @if($res->mape_note)<div class="text-warning-emphasis">{{ $res->mape_note }}</div>@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @if($latestRun->backtests->isNotEmpty())
    <div class="card mb-4">
        <div class="card-header">Rolling-Origin Backtesting Results ({{ $latestRun->backtests->count() }} Evaluations)</div>
        <div class="table-responsive" style="max-height:260px;">
            <table class="table table-sm mb-0 small">
                <thead><tr><th>Method</th><th>Period</th><th>Actual</th><th>Predicted</th><th>Absolute Error</th><th>% Error</th></tr></thead>
                <tbody>
                    @foreach($latestRun->backtests as $bt)
                        <tr>
                            <td class="text-capitalize">{{ str_replace('_',' ',$bt->method) }}</td>
                            <td>{{ $bt->period_label }}</td>
                            <td>{{ $bt->actual_value }}</td>
                            <td>{{ $bt->predicted_value }}</td>
                            <td>{{ $bt->absolute_error }}</td>
                            <td>{{ $bt->percentage_error !== null ? $bt->percentage_error.'%' : 'Excluded (Actual=0)' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif
@else
    <div class="alert alert-info">Select a qualification above and click <strong>Generate Forecast</strong> to compute demand projections, backtesting errors, and capacity gap analysis.</div>
@endif

<!-- Historical Data Table -->
<div class="card">
    <div class="card-header">Historical Applicant & Enrollment Data ({{ $historical->count() }} Periods)</div>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0 small">
            <thead><tr><th>Period</th><th>Applicants</th><th>Enrolled</th><th>Completed</th><th>Withdrawn</th><th>Capacity</th><th>Data Source</th><th>Notes</th></tr></thead>
            <tbody>
                @forelse($historical as $h)
                    <tr>
                        <td class="fw-semibold">{{ $h->period_label }}</td>
                        <td>{{ $h->applicant_count }}</td>
                        <td>{{ $h->enrolled_count }}</td>
                        <td>{{ $h->completed_count }}</td>
                        <td>{{ $h->withdrawn_count }}</td>
                        <td>{{ $h->planned_capacity }}</td>
                        <td>
                            <span class="badge {{ $h->is_demo ? 'bg-warning text-dark' : 'bg-success' }}">
                                {{ $h->is_demo ? 'Demonstration Sample' : 'Actual TESDA Data' }}
                            </span>
                        </td>
                        <td class="text-muted">{{ $h->notes }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center py-3 text-muted">No historical periods recorded for this qualification and period type.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Add Historical Data Modal -->
<div class="modal fade" id="addHistoricalModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('forecasting.historical.store') }}" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title fw-bold">Record Historical Training Data</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-2">
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Qualification *</label>
                        <select name="qualification_id" class="form-select form-select-sm" required>
                            @foreach($qualifications as $q)<option value="{{ $q->id }}" @selected($selectedQualId == $q->id)>{{ $q->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Period Label *</label><input name="period_label" class="form-control form-control-sm" placeholder="2026-Q2" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Year *</label><input type="number" name="period_year" value="2026" class="form-control form-control-sm" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Period # *</label><input type="number" name="period_number" value="2" min="1" max="12" class="form-control form-control-sm" required></div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Period Type</label>
                        <select name="period_type" class="form-select form-select-sm"><option value="quarterly">Quarterly</option><option value="monthly">Monthly</option><option value="batch_cycle">Batch Cycle</option><option value="annual">Annual</option></select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Data Source *</label>
                        <select name="data_source" class="form-select form-select-sm"><option value="actual_tesda">Actual TESDA Data</option><option value="demonstration_sample">Demonstration Sample</option></select>
                    </div>
                    <div class="col-md-3"><label class="form-label small fw-semibold">Applicants *</label><input type="number" name="applicant_count" value="28" min="0" class="form-control form-control-sm" required></div>
                    <div class="col-md-3"><label class="form-label small fw-semibold">Enrolled *</label><input type="number" name="enrolled_count" value="25" min="0" class="form-control form-control-sm" required></div>
                    <div class="col-md-3"><label class="form-label small fw-semibold">Completed *</label><input type="number" name="completed_count" value="23" min="0" class="form-control form-control-sm" required></div>
                    <div class="col-md-3"><label class="form-label small fw-semibold">Withdrawn *</label><input type="number" name="withdrawn_count" value="2" min="0" class="form-control form-control-sm" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Planned Cap *</label><input type="number" name="planned_capacity" value="25" min="1" class="form-control form-control-sm" required></div>
                    <div class="col-md-8"><label class="form-label small fw-semibold">Notes</label><input name="notes" class="form-control form-control-sm"></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-navy">Save Period</button></div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
@if($latestRun)
<script>
const histLabels = @json($historical->pluck('period_label')->values());
const histCounts = @json($historical->pluck('applicant_count')->values());
const recTarget = @json($rec?->target_period_label ?? 'Next Period');
const recDemand = @json((float)($rec?->projected_demand ?? 0));
const plannedCap = @json((int)$latestRun->planned_capacity);

new Chart(document.getElementById('forecastSeriesChart'), {
    type: 'line',
    data: {
        labels: [...histLabels, recTarget],
        datasets: [
            { label: 'Historical Applicants', data: [...histCounts, null], borderColor: '#134074', backgroundColor: 'rgba(19,64,116,0.12)', fill: true, tension: 0.2 },
            { label: 'Projected Demand', data: [...histCounts.map((_, i) => i === histCounts.length - 1 ? histCounts[i] : null), recDemand], borderColor: '#D99B26', borderDash: [6,4], pointRadius: 6, tension: 0.2 },
            { label: 'Planned Capacity', data: Array(histLabels.length + 1).fill(plannedCap), borderColor: '#198754', borderDash: [3,3], pointRadius: 0 }
        ]
    },
    options: { scales: { y: { beginAtZero: true } } }
});

const supportedResults = @json($latestRun->results->where('is_supported', true)->values());
new Chart(document.getElementById('forecastMethodChart'), {
    type: 'bar',
    data: {
        labels: supportedResults.map(r => r.method.replaceAll('_', ' ')),
        datasets: [{
            label: 'Projected Demand',
            data: supportedResults.map(r => parseFloat(r.projected_demand)),
            backgroundColor: supportedResults.map(r => r.is_recommended ? '#0B2545' : '#6C92C0'),
            borderRadius: 5
        }]
    },
    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
});
</script>
@endif
@endpush
