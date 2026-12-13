@extends('layouts.app')
@section('title', 'Data Quality Engine')
@section('page_title', 'Data Quality Monitoring Engine')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <p class="text-muted small mb-0">Audits required fields, suspected duplicates, date validity, batch capacities, enrollments, attendance completeness, status alignment, and historical consistency.</p>
    <form method="POST" action="{{ route('admin.data-quality.run') }}">
        @csrf
        <button class="btn btn-navy btn-sm"><i class="bi bi-play-fill me-1"></i>Run Data Quality Scan</button>
    </form>
</div>

@if($latest)
<div class="row g-3 mb-4">
    <div class="col-md-4"><x-stat-card title="Overall Quality Score" :value="$latest->overall_score.'%'" icon="bi-clipboard-check" :accent="$latest->overall_score >= 85 ? 'accent-success' : 'accent-gold'" /></div>
    <div class="col-md-4"><x-stat-card title="Checks Passed" :value="$latest->passed_checks.' / '.$latest->total_checks" icon="bi-check2-all" accent="accent-info" /></div>
    <div class="col-md-4"><x-stat-card title="Total Flagged Issues" :value="$latest->issues_count" icon="bi-exclamation-triangle" :accent="$latest->issues_count > 0 ? 'accent-danger' : 'accent-success'" /></div>
</div>

<div class="card mb-4">
    <div class="card-header">Detailed Findings ({{ $latest->created_at->format('M d, Y H:i') }})</div>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0 small">
            <thead><tr><th>Check</th><th>Result</th><th>Issues</th><th>Severity</th><th>Details</th></tr></thead>
            <tbody>
                @foreach($latest->findings ?? [] as $f)
                    <tr>
                        <td class="fw-semibold">{{ $f['check'] }}</td>
                        <td><span class="badge {{ $f['passed'] ? 'bg-success' : 'bg-danger' }}">{{ $f['passed'] ? 'Passed' : 'Action Needed' }}</span></td>
                        <td class="fw-bold">{{ $f['issue_count'] }}</td>
                        <td class="text-uppercase">{{ $f['severity'] }}</td>
                        <td class="text-muted">{{ $f['detail'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif
@endsection
