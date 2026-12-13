@extends('layouts.app')
@section('title', 'Qualifications')
@section('page_title', 'TESDA Qualifications Management')

@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-primary text-white">Add New Qualification</div>
            <div class="card-body">
                <form method="POST" action="{{ route('qualifications.store') }}">
                    @csrf
                    <div class="mb-2"><label class="form-label small fw-semibold">Qualification Code *</label><input name="code" class="form-control form-control-sm" placeholder="e.g., EIM-NC2" required></div>
                    <div class="mb-2"><label class="form-label small fw-semibold">Qualification Name *</label><input name="name" class="form-control form-control-sm" required></div>
                    <div class="mb-2"><label class="form-label small fw-semibold">Sector</label><input name="sector" class="form-control form-control-sm" placeholder="e.g., Construction"></div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">NC Level *</label>
                            <select name="nc_level" class="form-select form-select-sm">
                                @foreach(['NC I', 'NC II', 'NC III', 'NC IV', 'COC'] as $lvl)
                                    <option value="{{ $lvl }}" @selected($lvl==='NC II')>{{ $lvl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6"><label class="form-label small fw-semibold">Nominal Hours *</label><input type="number" name="nominal_hours" value="118" class="form-control form-control-sm" required></div>
                    </div>
                    <div class="mb-3"><label class="form-label small fw-semibold">Description</label><textarea name="description" rows="3" class="form-control form-control-sm"></textarea></div>
                    <button type="submit" class="btn btn-navy btn-sm w-100">Create Qualification</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span>Registered Qualifications</span>
                <form method="GET" class="d-flex gap-2">
                    <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="Search code, name, sector...">
                    <button class="btn btn-sm btn-outline-primary">Search</button>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Code</th><th>Qualification</th><th>Level</th><th>Hours</th><th>Programs</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                        @forelse($qualifications as $q)
                            <tr>
                                <td class="fw-bold small">{{ $q->code }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $q->name }}</div>
                                    <div class="small text-muted">{{ $q->sector }}</div>
                                </td>
                                <td><span class="badge bg-light text-dark border">{{ $q->nc_level }}</span></td>
                                <td class="small">{{ $q->nominal_hours }}h</td>
                                <td class="small">{{ $q->training_programs_count }}</td>
                                <td><x-status-badge :status="$q->is_active ? 'Active' : 'Inactive'" /></td>
                                <td>
                                    <form method="POST" action="{{ route('qualifications.destroy', $q) }}" class="d-inline" onsubmit="return confirm('Delete this qualification?');">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger py-0" title="Delete"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center py-4 text-muted">No qualifications found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white">{{ $qualifications->links() }}</div>
        </div>
    </div>
</div>
@endsection
