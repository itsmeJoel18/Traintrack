@extends('layouts.app')
@section('title', 'Duplicate Detection')
@section('page_title', 'Suspected Duplicate Applicant Records')

@section('content')
<div class="tt-advisory-banner mb-4">
    <i class="bi bi-shield-exclamation me-1"></i>
    TrainTrack uses weighted similarity scoring (normalized name, date of birth, phone, email) to flag potential duplicate records. <strong>No record is ever deleted or merged automatically</strong>—authorized staff must investigate and document resolution.
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Applicant A</th><th>Matched Applicant B</th><th>Similarity</th><th>Matched Fields</th><th>Status</th><th>Staff Investigation</th></tr></thead>
            <tbody>
                @forelse($flags as $f)
                    <tr>
                        <td class="small"><strong>{{ $f->applicant?->full_name }}</strong><br><span class="text-muted">{{ $f->applicant?->applicant_code }} &middot; {{ $f->applicant?->phone }}</span></td>
                        <td class="small"><strong>{{ $f->matchedApplicant?->full_name }}</strong><br><span class="text-muted">{{ $f->matchedApplicant?->applicant_code }} &middot; {{ $f->matchedApplicant?->phone }}</span></td>
                        <td><span class="badge bg-danger">{{ round($f->similarity_score * 100, 1) }}%</span></td>
                        <td class="small">
                            @foreach($f->matched_fields ?? [] as $field => $desc)
                                <div><code>{{ $field }}</code>: {{ $desc }}</div>
                            @endforeach
                        </td>
                        <td><x-status-badge :status="$f->status" /></td>
                        <td>
                            <form method="POST" action="{{ route('applications.duplicates.resolve', $f) }}" class="d-flex gap-1">
                                @csrf
                                <select name="status" class="form-select form-select-sm" style="width:140px">
                                    <option value="Confirmed Duplicate">Confirmed Duplicate</option>
                                    <option value="False Positive">False Positive</option>
                                    <option value="Resolved">Resolved</option>
                                </select>
                                <input name="review_remarks" value="{{ $f->review_remarks }}" class="form-control form-control-sm" placeholder="Remarks *" required>
                                <button class="btn btn-sm btn-navy">Save</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center py-4 text-muted">No suspected duplicate applicant pairs detected.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $flags->links() }}</div>
</div>
@endsection
