@extends('layouts.app')
@section('title', 'Attendance Management')
@section('page_title', 'Daily Attendance & Threshold Analytics')

@section('content')
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small fw-semibold">Select Training Batch</label>
                <select name="training_batch_id" class="form-select form-select-sm">
                    @foreach($batches as $b)
                        <option value="{{ $b->id }}" @selected($selectedBatch?->id === $b->id)>{{ $b->batch_code }} — {{ $b->trainingProgram?->title }} ({{ $b->status }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Attendance Date</label>
                <input type="date" name="attendance_date" value="{{ $attendanceDate }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-3">
                <button class="btn btn-navy btn-sm w-100">Load Attendance Sheet</button>
            </div>
        </form>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        @if($selectedBatch)
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Daily Sheet: <strong>{{ $selectedBatch->batch_code }}</strong> ({{ $attendanceDate }})</span>
                <span class="badge bg-info text-dark">Threshold: {{ \App\Models\SystemSetting::getVal('max_absences_threshold', 3) }} absences (configurable)</span>
            </div>
            <div class="card-body">
                @if($selectedBatch->enrollments->isEmpty())
                    <div class="text-center text-muted py-4">No trainees enrolled in this batch yet.</div>
                @else
                    <form method="POST" action="{{ route('attendance.store') }}">
                        @csrf
                        <input type="hidden" name="training_batch_id" value="{{ $selectedBatch->id }}">
                        <input type="hidden" name="attendance_date" value="{{ $attendanceDate }}">
                        <div class="table-responsive">
                            <table class="table table-sm align-middle">
                                <thead><tr><th>Trainee</th><th>Status</th><th>Remarks</th></tr></thead>
                                <tbody>
                                    @foreach($selectedBatch->enrollments as $enr)
                                        @php $ex = $existingByEnrollment[$enr->id] ?? null; @endphp
                                        <tr>
                                            <td class="small">
                                                <a href="{{ route('trainees.enrollment.show', $enr) }}" class="fw-semibold text-decoration-none">{{ $enr->traineeProfile?->applicant?->full_name }}</a>
                                                <div class="text-muted" style="font-size:0.74rem;">{{ $enr->traineeProfile?->trainee_number }}</div>
                                            </td>
                                            <td style="width:150px;">
                                                <select name="records[{{ $enr->id }}][status]" class="form-select form-select-sm">
                                                    @foreach(\App\Models\AttendanceRecord::STATUSES as $st)
                                                        <option value="{{ $st }}" @selected(($ex?->status ?? 'Present') === $st)>{{ $st }}</option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td>
                                                <input name="records[{{ $enr->id }}][remarks]" value="{{ $ex?->remarks }}" class="form-control form-control-sm" placeholder="Optional note...">
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="text-end mt-3">
                            <button type="submit" class="btn btn-navy"><i class="bi bi-save me-1"></i>Save Daily Attendance</button>
                        </div>
                    </form>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header">Batch Attendance Analytics Summary</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Trainee</th><th>Sessions</th><th>P / L / E / A</th><th>Rate %</th><th>Flag</th></tr></thead>
                    <tbody>
                        @foreach($batchSummaries as $row)
                            <tr>
                                <td class="small fw-semibold">{{ $row['enrollment']->traineeProfile?->applicant?->full_name }}</td>
                                <td class="small">{{ $row['summary']['total_sessions'] }}</td>
                                <td class="small">{{ $row['summary']['present'] }} / {{ $row['summary']['late'] }} / {{ $row['summary']['excused'] }} / <strong class="text-danger">{{ $row['summary']['absent'] }}</strong></td>
                                <td class="small fw-bold">{{ $row['summary']['attendance_percentage'] }}%</td>
                                <td><span class="badge {{ $row['summary']['exceeded_threshold'] ? 'bg-danger' : ($row['summary']['approaching_threshold'] ? 'bg-warning text-dark' : 'bg-success') }}">{{ $row['summary']['status_flag'] }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>

    <div class="col-lg-4">
        <div class="card border-danger">
            <div class="card-header bg-danger text-white"><i class="bi bi-exclamation-triangle me-1"></i>Trainees Approaching / At Absence Threshold</div>
            <div class="list-group list-group-flush small">
                @forelse($concerns as $c)
                    <a href="{{ route('trainees.enrollment.show', $c['enrollment']) }}" class="list-group-item list-group-item-action">
                        <div class="d-flex justify-content-between">
                            <strong>{{ $c['enrollment']->traineeProfile?->applicant?->full_name }}</strong>
                            <span class="badge bg-danger">{{ $c['summary']['absent'] }} abs</span>
                        </div>
                        <div class="text-muted">{{ $c['enrollment']->trainingBatch?->batch_code }} &middot; {{ $c['summary']['attendance_percentage'] }}% attendance</div>
                    </a>
                @empty
                    <div class="list-group-item text-muted text-center py-4">All active trainees are within acceptable attendance limits.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
