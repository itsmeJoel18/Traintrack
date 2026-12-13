@extends('layouts.app')
@section('title', 'System Administrator Dashboard')
@section('page_title', 'System Administrator Dashboard')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3"><x-stat-card title="Total Users" :value="$totalUsers" :subtitle="$activeUsers.' Active / '.$inactiveUsers.' Inactive'" icon="bi-people" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat-card title="Data Quality Score" :value="$latestQuality->overall_score.'%'" :subtitle="$latestQuality->issues_count.' issue(s) flagged'" icon="bi-clipboard-data" :accent="$latestQuality->overall_score >= 85 ? 'accent-success' : 'accent-gold'" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat-card title="ML-Readiness Score" :value="$latestMl->readiness_score.'%'" :subtitle="$latestMl->meets_threshold ? 'Meets Future Threshold' : 'Not Yet Ready (Phase 1)'" icon="bi-cpu" accent="accent-info" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat-card title="Audit Events" :value="\App\Models\AuditLog::count()" subtitle="Full immutable trail" icon="bi-journal-text" accent="accent-navy" /></div>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Users by Role</span>
                <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-navy">Manage Users</a>
            </div>
            <div class="card-body">
                <canvas id="adminRolesChart" height="170"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Recent System Audit Logs</span>
                <a href="{{ route('admin.audit-logs') }}" class="btn btn-sm btn-outline-primary">View All Logs</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Timestamp</th><th>User</th><th>Module</th><th>Action</th><th>Ref</th></tr></thead>
                    <tbody>
                        @foreach($recentLogs as $log)
                            <tr>
                                <td class="small text-muted">{{ $log->created_at->format('M d H:i') }}</td>
                                <td class="small fw-semibold">{{ $log->user?->name ?? 'System' }}</td>
                                <td class="small">{{ $log->module }}</td>
                                <td class="small"><code>{{ $log->action }}</code></td>
                                <td class="small text-muted">{{ $log->record_reference ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
new Chart(document.getElementById('adminRolesChart'), {
    type: 'doughnut',
    data: {
        labels: @json($rolesBreakdown->pluck('name')),
        datasets: [{
            data: @json($rolesBreakdown->pluck('users_count')),
            backgroundColor: ['#0B2545', '#134074', '#1D5B9E', '#D99B26', '#198754']
        }]
    }
});
</script>
@endpush
