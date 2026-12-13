@extends('layouts.app')
@section('title', 'Training Programs')
@section('page_title', 'Training Programs Management')

@section('content')
<div class="card mb-4">
    <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
        <form method="GET" class="d-flex gap-2 flex-wrap">
            <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm" style="width:220px" placeholder="Search program code or title...">
            <select name="status" class="form-select form-select-sm" style="width:190px">
                <option value="">All Statuses</option>
                @foreach(\App\Models\TrainingProgram::STATUSES as $st)
                    <option value="{{ $st }}" @selected($status === $st)>{{ $st }}</option>
                @endforeach
            </select>
            <button class="btn btn-sm btn-outline-primary">Filter</button>
        </form>
        @if(auth()->user()->hasRole(['staff', 'admin']))
            <button class="btn btn-sm btn-navy" data-bs-toggle="modal" data-bs-target="#newProgramModal"><i class="bi bi-plus-lg me-1"></i>New Training Program</button>
        @endif
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Code</th><th>Program Title / Qualification</th><th>Duration</th><th>Streams</th><th>Batches</th><th>Status</th><th>Action</th></tr>
            </thead>
            <tbody>
                @forelse($programs as $p)
                    <tr>
                        <td class="fw-bold small">{{ $p->code }}</td>
                        <td>
                            <div class="fw-semibold">{{ $p->title }}</div>
                            <div class="small text-muted">{{ $p->qualification?->name }}</div>
                        </td>
                        <td class="small">{{ $p->duration_hours }}h / {{ $p->duration_days }}d</td>
                        <td class="small">{{ implode(', ', $p->delivery_streams ?? []) }}</td>
                        <td class="small">{{ $p->batches_count }}</td>
                        <td><x-status-badge :status="$p->status" /></td>
                        <td><a href="{{ route('programs.show', $p) }}" class="btn btn-sm btn-outline-primary">Manage / Review</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center py-4 text-muted">No training programs found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $programs->links() }}</div>
</div>

@if(auth()->user()->hasRole(['staff', 'admin']))
<div class="modal fade" id="newProgramModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="{{ route('programs.store') }}" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title fw-bold">Create Training Program</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Qualification *</label>
                        <select name="qualification_id" class="form-select" required>
                            @foreach($qualifications as $q)
                                <option value="{{ $q->id }}">{{ $q->code }} — {{ $q->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6"><label class="form-label small fw-semibold">Program Code *</label><input name="code" class="form-control" placeholder="e.g., TP-DRV-2026B" required></div>
                    <div class="col-12"><label class="form-label small fw-semibold">Program Title *</label><input name="title" class="form-control" required></div>
                    <div class="col-12"><label class="form-label small fw-semibold">Description</label><textarea name="description" rows="2" class="form-control"></textarea></div>
                    <div class="col-md-3"><label class="form-label small fw-semibold">Duration (Hours) *</label><input type="number" name="duration_hours" value="118" class="form-control" required></div>
                    <div class="col-md-3"><label class="form-label small fw-semibold">Duration (Days) *</label><input type="number" name="duration_days" value="15" class="form-control" required></div>
                    <div class="col-md-3"><label class="form-label small fw-semibold">Default Capacity *</label><input type="number" name="default_capacity" value="{{ $defaultCapacity }}" class="form-control" required></div>
                    <div class="col-md-3"><label class="form-label small fw-semibold">Est. Cost / Batch (PHP)</label><input type="number" step="0.01" name="estimated_cost_per_batch" value="150000" class="form-control"></div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Available Delivery Streams *</label>
                        @foreach(\App\Models\TrainingProgram::DELIVERY_STREAMS as $st)
                            <div class="form-check"><input class="form-check-input" type="checkbox" name="delivery_streams[]" value="{{ $st }}" id="ds_{{ $loop->index }}" @checked($loop->first)><label class="form-check-label small" for="ds_{{ $loop->index }}">{{ $st }}</label></div>
                        @endforeach
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Required Documents</label>
                        @foreach($documentTypes as $dt)
                            <div class="form-check"><input class="form-check-input" type="checkbox" name="document_type_ids[]" value="{{ $dt->id }}" id="dt_{{ $dt->id }}" @checked($dt->is_required_default)><label class="form-check-label small" for="dt_{{ $dt->id }}">{{ $dt->name }}</label></div>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-navy">Create Program (Draft)</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
