@extends('layouts.app')
@section('title', 'Certifications')
@section('page_title', 'TESDA National Certification (NC / COC) Tracking')

@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-primary text-white">Issue Certification Record</div>
            <div class="card-body">
                <form method="POST" action="{{ route('certifications.store') }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Competent Assessment Result *</label>
                        <select name="assessment_result_id" class="form-select form-select-sm" required>
                            @forelse($competentResults as $cr)
                                <option value="{{ $cr->id }}">{{ $cr->traineeProfile?->applicant?->full_name }} — {{ $cr->referral?->qualification?->code }}</option>
                            @empty
                                <option value="">No uncertified Competent results</option>
                            @endforelse
                        </select>
                    </div>
                    <div class="mb-2"><label class="form-label small fw-semibold">Certificate Number</label><input name="certificate_number" class="form-control form-control-sm" placeholder="NC2-2026-00001"></div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Type *</label>
                            <select name="certificate_type" class="form-select form-select-sm"><option>NC I</option><option selected>NC II</option><option>NC III</option><option>NC IV</option><option>COC</option></select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Status *</label>
                            <select name="status" class="form-select form-select-sm"><option>Pending</option><option selected>Issued</option><option>Released</option></select>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6"><label class="form-label small fw-semibold">Issued Date</label><input type="date" name="issued_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm"></div>
                        <div class="col-6"><label class="form-label small fw-semibold">Expiry Date</label><input type="date" name="expiry_date" value="{{ now()->addYears(5)->toDateString() }}" class="form-control form-control-sm"></div>
                    </div>
                    <button class="btn btn-navy btn-sm w-100" @disabled($competentResults->isEmpty())>Record Certification</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">Issued & Pending Certifications</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead><tr><th>Cert #</th><th>Trainee</th><th>Qualification</th><th>Type</th><th>Status</th><th>Update</th></tr></thead>
                    <tbody>
                        @forelse($certifications as $c)
                            <tr>
                                <td class="small fw-bold">{{ $c->certificate_number ?? 'Pending' }}</td>
                                <td class="small">{{ $c->traineeProfile?->applicant?->full_name }}</td>
                                <td class="small">{{ $c->qualification?->name }}</td>
                                <td><span class="badge bg-light text-dark border">{{ $c->certificate_type }}</span></td>
                                <td><x-status-badge :status="$c->status" /></td>
                                <td>
                                    <form method="POST" action="{{ route('certifications.status', $c) }}" class="d-flex gap-1">
                                        @csrf
                                        <select name="status" class="form-select form-select-sm" style="width:110px">
                                            @foreach(['Pending','Issued','Released','Expired','Revoked'] as $st)
                                                <option @selected($c->status === $st)>{{ $st }}</option>
                                            @endforeach
                                        </select>
                                        <button class="btn btn-sm btn-outline-primary py-0">Save</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center py-4 text-muted">No certification records yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white">{{ $certifications->links() }}</div>
        </div>
    </div>
</div>
@endsection
