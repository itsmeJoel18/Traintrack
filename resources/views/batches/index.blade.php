@extends('layouts.app')
@section('title', 'Training Batches')
@section('page_title', 'Training Batches Management')

@section('content')
<div class="card mb-4">
    <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
        <form method="GET" class="d-flex gap-2 flex-wrap">
            <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm" style="width:190px" placeholder="Batch code or room...">
            <select name="status" class="form-select form-select-sm" style="width:180px">
                <option value="">All Statuses</option>
                @foreach(\App\Models\TrainingBatch::STATUSES as $st)
                    <option value="{{ $st }}" @selected($status === $st)>{{ $st }}</option>
                @endforeach
            </select>
            <button class="btn btn-sm btn-outline-primary">Filter</button>
        </form>
        @if(auth()->user()->hasRole(['staff', 'admin']))
            <div class="d-flex gap-2">
                <a href="{{ route('batches.scheduler') }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-calendar-check me-1"></i>Auto Scheduler</a>
                <button class="btn btn-sm btn-navy" data-bs-toggle="modal" data-bs-target="#newBatchModal"><i class="bi bi-plus-lg me-1"></i>Create Batch</button>
            </div>
        @endif
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Batch Code</th><th>Program / Qualification</th><th>Trainer</th><th>Stream / Sched</th><th>Dates</th><th>Slots (Enrolled/Cap)</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
                @forelse($batches as $b)
                    <tr>
                        <td class="fw-bold small">{{ $b->batch_code }}</td>
                        <td>
                            <div class="fw-semibold small">{{ $b->trainingProgram?->title }}</div>
                            <div class="text-muted" style="font-size:0.76rem;">{{ $b->trainingProgram?->qualification?->code }}</div>
                        </td>
                        <td class="small">{{ $b->trainer?->full_name ?? 'Unassigned' }}</td>
                        <td class="small">{{ $b->delivery_stream }}<br><span class="text-muted text-capitalize">{{ $b->schedule_type }}</span></td>
                        <td class="small">{{ $b->start_date->format('M d') }} – {{ $b->end_date->format('M d, Y') }}</td>
                        <td class="small">
                            <strong>{{ $b->enrolledCount() }} / {{ $b->max_capacity }}</strong>
                            <div class="progress mt-1" style="height:5px;width:90px;">
                                <div class="progress-bar {{ $b->fillRate() >= 90 ? 'bg-success' : 'bg-primary' }}" style="width:{{ min(100,$b->fillRate()) }}%"></div>
                            </div>
                        </td>
                        <td><x-status-badge :status="$b->status" /></td>
                        <td><a href="{{ route('batches.show', $b) }}" class="btn btn-sm btn-outline-primary">Open</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center py-4 text-muted">No batches found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $batches->links() }}</div>
</div>

@if(auth()->user()->hasRole(['staff', 'admin']))
<div class="modal fade" id="newBatchModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="{{ route('batches.store') }}" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title fw-bold">Create Training Batch</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-5"><label class="form-label small fw-semibold">Batch Reference Code *</label><input name="batch_code" class="form-control" placeholder="e.g., DRV-2026-B03" required></div>
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold">Approved Training Program *</label>
                        <select name="training_program_id" class="form-select" required>
                            @foreach($programs as $p)<option value="{{ $p->id }}">{{ $p->code }} — {{ $p->title }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Assigned Trainer</label>
                        <select name="trainer_id" class="form-select">
                            <option value="">Assign later...</option>
                            @foreach($trainers as $t)<option value="{{ $t->id }}">{{ $t->full_name }} ({{ $t->specialization }})</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Delivery Stream *</label>
                        <select name="delivery_stream" class="form-select">
                            <option>Institution-Based</option><option>LBE</option><option>Community-Based</option>
                        </select>
                    </div>
                    <div class="col-md-3"><label class="form-label small fw-semibold">Max Capacity *</label><input type="number" name="max_capacity" value="{{ $defaultCapacity }}" class="form-control" min="1" required></div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Schedule Type *</label>
                        <select name="schedule_type" class="form-select"><option value="weekday">Weekday (Mon–Fri)</option><option value="weekend">Weekend (Sat–Sun)</option><option value="custom">Custom</option></select>
                    </div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Start Date *</label><input type="date" name="start_date" value="{{ now()->addDays(14)->toDateString() }}" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">End Date *</label><input type="date" name="end_date" value="{{ now()->addDays(35)->toDateString() }}" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Daily Start Time *</label><input type="time" name="daily_start_time" value="08:00" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Daily End Time *</label><input type="time" name="daily_end_time" value="17:00" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Training Room / Lab</label><input name="room_name" class="form-control" placeholder="e.g., Workshop A"></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-navy">Create Batch & Generate Schedule</button></div>
        </form>
    </div>
</div>
@endif
@endsection
