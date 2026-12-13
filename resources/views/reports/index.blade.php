@extends('layouts.app')
@section('title', 'Reports & Exports')
@section('page_title', 'Reports & Official Exports (PDF / Excel)')

@section('content')
<div class="card mb-4">
    <div class="card-header">Report Filters & Download</div>
    <div class="card-body">
        <form method="GET" action="{{ route('reports.index') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Report Type</label>
                <select name="report_type" class="form-select form-select-sm">
                    @foreach($reportTypes as $key => $label)
                        <option value="{{ $key }}" @selected($reportType === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2"><label class="form-label small fw-semibold">Year</label><input type="number" name="year" value="{{ $filters['year'] ?? '' }}" placeholder="All" class="form-control form-control-sm"></div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Qualification</label>
                <select name="qualification_id" class="form-select form-select-sm">
                    <option value="">All</option>
                    @foreach($qualifications as $q)<option value="{{ $q->id }}" @selected(($filters['qualification_id'] ?? '') == $q->id)>{{ $q->code }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Batch</label>
                <select name="batch_id" class="form-select form-select-sm">
                    <option value="">All</option>
                    @foreach($batches as $b)<option value="{{ $b->id }}" @selected(($filters['batch_id'] ?? '') == $b->id)>{{ $b->batch_code }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-1">
                <button type="submit" class="btn btn-navy btn-sm flex-grow-1">Preview</button>
                <a href="{{ route('reports.export', array_merge($filters, ['report_type' => $reportType, 'format' => 'pdf'])) }}" class="btn btn-danger btn-sm"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
                <a href="{{ route('reports.export', array_merge($filters, ['report_type' => $reportType, 'format' => 'xlsx'])) }}" class="btn btn-success btn-sm"><i class="bi bi-file-earmark-excel"></i> Excel</a>
            </div>
        </form>
    </div>
</div>

@if(!empty($dataset['summary']))
<div class="row g-3 mb-4">
    @foreach($dataset['summary'] as $k => $v)
        <div class="col-md-3"><x-stat-card :title="$k" :value="$v" icon="bi-file-bar-graph" /></div>
    @endforeach
</div>
@endif

<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>{{ $dataset['title'] }} ({{ count($dataset['rows']) }} records)</span>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-striped align-middle mb-0 small">
            <thead>
                <tr>@foreach($dataset['headers'] as $h)<th>{{ $h }}</th>@endforeach</tr>
            </thead>
            <tbody>
                @forelse($dataset['rows'] as $row)
                    <tr>@foreach($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
                @empty
                    <tr><td colspan="{{ count($dataset['headers']) }}" class="text-center py-4 text-muted">No records matched the selected report filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header">Recent Export History</div>
    <div class="table-responsive">
        <table class="table table-sm mb-0 small">
            <thead><tr><th>Timestamp</th><th>User</th><th>Report</th><th>Format</th><th>File Name</th></tr></thead>
            <tbody>
                @forelse($recentExports as $ex)
                    <tr>
                        <td>{{ $ex->created_at->format('M d, Y H:i') }}</td>
                        <td>{{ $ex->user?->name }}</td>
                        <td>{{ $reportTypes[$ex->report_type] ?? $ex->report_type }}</td>
                        <td><span class="badge bg-secondary text-uppercase">{{ $ex->format }}</span></td>
                        <td><code>{{ $ex->file_name }}</code></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-3">No report exports generated yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
