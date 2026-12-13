@extends('layouts.app')
@section('title', 'Assessment Referrals & Outcomes')
@section('page_title', 'TESDA Competency Assessment Referrals & Results')

@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-primary text-white">Create Assessment Referral</div>
            <div class="card-body">
                <form method="POST" action="{{ route('assessments.referrals.store') }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Trainee Enrollment *</label>
                        <select name="batch_enrollment_id" class="form-select form-select-sm" required>
                            @foreach($eligibleEnrollments as $e)
                                <option value="{{ $e->id }}">{{ $e->traineeProfile?->applicant?->full_name }} — {{ $e->trainingBatch?->batch_code }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2"><label class="form-label small fw-semibold">Referred Date *</label><input type="date" name="referred_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                    <div class="mb-2"><label class="form-label small fw-semibold">Accredited Assessment Center *</label><input name="assessment_center" value="TESDA Provincial Assessment Center" class="form-control form-control-sm" required></div>
                    <div class="mb-2"><label class="form-label small fw-semibold">Scheduled Date</label><input type="date" name="scheduled_date" class="form-control form-control-sm"></div>
                    <div class="mb-3"><label class="form-label small fw-semibold">Remarks</label><textarea name="remarks" rows="2" class="form-control form-control-sm"></textarea></div>
                    <button class="btn btn-navy btn-sm w-100">Record Referral</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">Assessment Referrals & Outcome Recording</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead><tr><th>Referral #</th><th>Trainee & Qualification</th><th>Center / Date</th><th>Status</th><th>Record Official Outcome</th></tr></thead>
                    <tbody>
                        @forelse($referrals as $ref)
                            <tr>
                                <td class="fw-bold small">{{ $ref->referral_code }}</td>
                                <td class="small"><strong>{{ $ref->traineeProfile?->applicant?->full_name }}</strong><br><span class="text-muted">{{ $ref->qualification?->code }} &middot; {{ $ref->trainingBatch?->batch_code }}</span></td>
                                <td class="small">{{ $ref->assessment_center }}<br><span class="text-muted">{{ $ref->referred_date->format('M d, Y') }}</span></td>
                                <td>
                                    <x-status-badge :status="$ref->status" />
                                    @if($ref->result)<div class="mt-1"><x-status-badge :status="$ref->result->outcome" /></div>@endif
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('assessments.results.store', $ref) }}" class="d-flex gap-1 flex-wrap">
                                        @csrf
                                        <input type="hidden" name="assessment_date" value="{{ now()->toDateString() }}">
                                        <input name="assessor_name" value="{{ $ref->result?->assessor_name ?? 'TESDA Assessor' }}" class="form-control form-control-sm" style="width:120px" required>
                                        <select name="outcome" class="form-select form-select-sm" style="width:140px">
                                            @foreach(['Competent','Not Yet Competent','Absent','Pending'] as $o)
                                                <option @selected($ref->result?->outcome === $o)>{{ $o }}</option>
                                            @endforeach
                                        </select>
                                        <button class="btn btn-sm btn-navy py-0">Save</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center py-4 text-muted">No assessment referrals recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white">{{ $referrals->links() }}</div>
        </div>
    </div>
</div>
@endsection
