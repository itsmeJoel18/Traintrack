@extends('layouts.app')
@section('title', 'System Audit Logs')
@section('page_title', 'System Audit Trail & Algorithm Override Logs')

@section('content')
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-2">
            <div class="col-md-3">
                <select name="module" class="form-select form-select-sm">
                    <option value="">All Modules</option>
                    @foreach($modules as $m)<option value="{{ $m }}" @selected($module===$m)>{{ $m }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-3"><input name="action" value="{{ $action }}" class="form-control form-control-sm" placeholder="Filter by action..."></div>
            <div class="col-md-4"><input name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="Search user or record ref..."></div>
            <div class="col-md-2"><button class="btn btn-navy btn-sm w-100">Filter</button></div>
        </form>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header">Audit Events</div>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0 small">
            <thead><tr><th>Timestamp</th><th>User</th><th>Module</th><th>Action</th><th>Reference</th><th>Details</th></tr></thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td class="text-muted text-nowrap">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                        <td class="fw-semibold">{{ $log->user?->name ?? 'System' }}</td>
                        <td>{{ $log->module }}</td>
                        <td><code>{{ $log->action }}</code></td>
                        <td>{{ $log->record_reference ?? '—' }}</td>
                        <td class="text-muted" style="max-width:320px;overflow-wrap:anywhere;">
                            @if($log->previous_value)<strong>Prev:</strong> {{ json_encode($log->previous_value) }}<br>@endif
                            @if($log->new_value)<strong>New:</strong> {{ json_encode($log->new_value) }}@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center py-4 text-muted">No audit logs found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $logs->links() }}</div>
</div>

<div class="card">
    <div class="card-header">Algorithm Recommendation Override Logs</div>
    <div class="table-responsive">
        <table class="table table-sm mb-0 small">
            <thead><tr><th>Timestamp</th><th>Officer</th><th>Algorithm</th><th>Recommended</th><th>Overridden To</th><th>Documented Reason</th></tr></thead>
            <tbody>
                @forelse($overrides as $ov)
                    <tr>
                        <td>{{ $ov->created_at->format('M d, Y H:i') }}</td>
                        <td class="fw-semibold">{{ $ov->user?->name }}</td>
                        <td>{{ $ov->algorithm_name }}</td>
                        <td>{{ $ov->recommended_action }}</td>
                        <td class="fw-semibold text-primary">{{ $ov->overridden_action }}</td>
                        <td>{{ $ov->reason }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center py-3 text-muted">No algorithm overrides recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
