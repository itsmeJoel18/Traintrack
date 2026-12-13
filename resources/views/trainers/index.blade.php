@extends('layouts.app')
@section('title', 'Trainers')
@section('page_title', 'TESDA Trainers Directory')

@section('content')
<div class="card mb-4">
    <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
        <form method="GET" class="d-flex gap-2">
            <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="Search trainer name or code...">
            <button class="btn btn-sm btn-outline-primary">Search</button>
        </form>
        <button class="btn btn-sm btn-navy" data-bs-toggle="modal" data-bs-target="#addTrainerModal"><i class="bi bi-person-plus me-1"></i>Add Trainer</button>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Code</th><th>Trainer</th><th>Specialization</th><th>Qualifications</th><th>Batches</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse($trainers as $t)
                    <tr>
                        <td class="fw-bold small">{{ $t->employee_code }}</td>
                        <td><div class="fw-semibold">{{ $t->full_name }}</div><div class="small text-muted">{{ $t->email }}</div></td>
                        <td class="small">{{ $t->specialization ?? '—' }}</td>
                        <td class="small">{{ $t->qualifications->pluck('code')->implode(', ') ?: '—' }}</td>
                        <td class="small">{{ $t->batches->count() }}</td>
                        <td><x-status-badge :status="$t->status" /></td>
                        <td><a href="{{ route('trainers.show', $t) }}" class="btn btn-sm btn-outline-primary">Profile & Credentials</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center py-4 text-muted">No trainers found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $trainers->links() }}</div>
</div>

<div class="modal fade" id="addTrainerModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="{{ route('trainers.store') }}" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title fw-bold">Add TESDA Trainer</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4"><label class="form-label small fw-semibold">Employee Code *</label><input name="employee_code" class="form-control" placeholder="TRN-006" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">First Name *</label><input name="first_name" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Last Name *</label><input name="last_name" class="form-control" required></div>
                    <div class="col-md-6"><label class="form-label small fw-semibold">Email *</label><input type="email" name="email" class="form-control" required></div>
                    <div class="col-md-6"><label class="form-label small fw-semibold">Phone</label><input name="phone" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label small fw-semibold">Specialization</label><input name="specialization" class="form-control"></div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Employment Type *</label>
                        <select name="employment_type" class="form-select"><option>Full-Time</option><option>Part-Time</option><option>Accredited Visiting Trainer</option></select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Accredited Qualifications</label>
                        @foreach($qualifications as $q)
                            <div class="form-check"><input class="form-check-input" type="checkbox" name="qualification_ids[]" value="{{ $q->id }}" id="tq_{{ $q->id }}"><label class="form-check-label small" for="tq_{{ $q->id }}">{{ $q->code }} — {{ $q->name }}</label></div>
                        @endforeach
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Available Days</label>
                        @foreach(['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'] as $day)
                            <div class="form-check"><input class="form-check-input" type="checkbox" name="available_days[]" value="{{ $day }}" id="td_{{ $day }}" @checked(!in_array($day,['Saturday','Sunday']))><label class="form-check-label small" for="td_{{ $day }}">{{ $day }}</label></div>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-navy">Add Trainer</button></div>
        </form>
    </div>
</div>
@endsection
