@extends('layouts.app')
@section('title', 'Review '.$application->application_number)
@section('page_title', 'Application Review: '.$application->application_number)

@section('content')
@if($duplicates->where('status', 'Flagged')->isNotEmpty())
    <div class="alert alert-danger d-flex justify-content-between align-items-center">
        <div><i class="bi bi-exclamation-octagon-fill me-2"></i><strong>Possible Duplicate Applicant Flagged!</strong> Review matched records before approving enrollment.</div>
        <a href="{{ route('applications.duplicates') }}" class="btn btn-sm btn-danger">Investigate Duplicates</a>
    </div>
@endif

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Applicant & Program Details</span>
                <x-status-badge :status="$application->status" />
            </div>
            <div class="card-body small">
                <div class="row g-3">
                    <div class="col-md-4"><strong>Applicant:</strong><br>{{ $application->applicant?->full_name }} ({{ $application->applicant?->applicant_code }})</div>
                    <div class="col-md-4"><strong>Birth Date:</strong><br>{{ $application->applicant?->birth_date?->format('M d, Y') ?? 'Missing' }}</div>
                    <div class="col-md-4"><strong>Contact:</strong><br>{{ $application->applicant?->phone }} / {{ $application->applicant?->email }}</div>
                    <div class="col-md-6"><strong>Address:</strong><br>{{ $application->applicant?->address }}</div>
                    <div class="col-md-6"><strong>Education:</strong><br>{{ $application->applicant?->highest_education ?? '—' }}</div>
                    <div class="col-md-6"><strong>1st Choice Program:</strong><br>{{ $application->trainingProgram?->title }}</div>
                    <div class="col-md-3"><strong>Schedule Pref:</strong><br><span class="text-capitalize">{{ $application->schedule_preference }}</span></div>
                    <div class="col-md-3"><strong>Source:</strong><br>{{ strtoupper($application->application_source) }}</div>
                </div>
            </div>
        </div>

        <!-- Document Verification -->
        <div class="card mb-4">
            <div class="card-header">Submitted Documents Verification</div>
            <div class="card-body">
                <div class="table-responsive mb-3">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Type</th><th>File</th><th>Status</th><th>Verify / Reject Action</th></tr></thead>
                        <tbody>
                            @forelse($application->documents as $doc)
                                <tr>
                                    <td class="small fw-semibold">{{ $doc->documentType?->name }}</td>
                                    <td class="small"><a href="{{ route('documents.download', $doc) }}">{{ $doc->original_filename }}</a></td>
                                    <td><x-status-badge :status="$doc->status" /></td>
                                    <td>
                                        <form method="POST" action="{{ route('documents.verify', $doc) }}" class="d-flex gap-1">
                                            @csrf
                                            <select name="status" class="form-select form-select-sm" style="width:130px">
                                                <option value="Verified" @selected($doc->status==='Verified')>Verify</option>
                                                <option value="Resubmission Required" @selected($doc->status==='Resubmission Required')>Resubmit</option>
                                                <option value="Rejected" @selected($doc->status==='Rejected')>Reject</option>
                                            </select>
                                            <input name="remarks" value="{{ $doc->remarks }}" class="form-control form-control-sm" placeholder="Remarks">
                                            <button class="btn btn-sm btn-navy">Save</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-3 small">No documents uploaded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Staff Upload on behalf of walk-in -->
                <form method="POST" action="{{ route('documents.upload', $application) }}" enctype="multipart/form-data" class="row g-2 bg-light p-2 rounded border">
                    @csrf
                    <div class="col-md-5">
                        <select name="document_type_id" class="form-select form-select-sm" required>
                            @foreach($documentTypes as $dt)<option value="{{ $dt->id }}">{{ $dt->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-5"><input type="file" name="file" class="form-control form-control-sm" required></div>
                    <div class="col-md-2"><button class="btn btn-sm btn-outline-primary w-100">Upload</button></div>
                </form>
            </div>
        </div>

        <!-- Eligibility Engine -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Eligibility Rule Engine (Explainable Advisory)</span>
                <form method="POST" action="{{ route('applications.eligibility', $application) }}">
                    @csrf
                    <button class="btn btn-sm btn-outline-primary"><i class="bi bi-arrow-repeat me-1"></i>Re-Run Eligibility Check</button>
                </form>
            </div>
            <div class="card-body small">
                @if($application->latestEligibility)
                    <div class="mb-2">Result: <x-status-badge :status="$application->latestEligibility->status" /> — {{ $application->latestEligibility->explanation }}</div>
                    <div class="row g-2">
                        <div class="col-md-6">
                            <strong class="text-success">Passed Rules</strong>
                            <ul class="mb-0">@foreach($application->latestEligibility->passed_rules ?? [] as $r)<li>{{ $r['name'] }}: {{ $r['detail'] }}</li>@endforeach</ul>
                        </div>
                        <div class="col-md-6">
                            <strong class="text-danger">Failed / Missing Rules</strong>
                            <ul class="mb-0">
                                @forelse($application->latestEligibility->failed_rules ?? [] as $r)
                                    <li>{{ $r['name'] }}: {{ $r['detail'] }}</li>
                                @empty
                                    <li class="text-muted">None!</li>
                                @endforelse
                            </ul>
                        </div>
                    </div>
                @else
                    <div class="text-muted">Not evaluated yet. Click "Re-Run Eligibility Check".</div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <!-- Update Application Status -->
        <div class="card mb-4">
            <div class="card-header">Update Application Status</div>
            <div class="card-body">
                <form method="POST" action="{{ route('applications.status', $application) }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="status" class="form-select form-select-sm">
                            @foreach(['Submitted','Under Review','Requirements Incomplete','Verified','Eligible','Approved','Waitlisted','Rejected','Withdrawn'] as $st)
                                <option value="{{ $st }}" @selected($application->status === $st)>{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2"><label class="form-label small fw-semibold">Staff Remarks</label><textarea name="review_remarks" rows="2" class="form-control form-control-sm">{{ $application->review_remarks }}</textarea></div>
                    <button class="btn btn-navy btn-sm w-100">Update Status</button>
                </form>
            </div>
        </div>

        <!-- Enroll or Waitlist -->
        @if(!$application->enrollment)
            <div class="card mb-4 border-success">
                <div class="card-header bg-success text-white">Official Enrollment / Waitlist</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('enrollments.enroll', $application) }}" class="mb-3">
                        @csrf
                        <label class="form-label small fw-semibold">Select Approved Batch</label>
                        <select name="training_batch_id" class="form-select form-select-sm mb-2" required>
                            @forelse($availableBatches as $b)
                                <option value="{{ $b->id }}">{{ $b->batch_code }} ({{ $b->availableSlots() }}/{{ $b->max_capacity }} open)</option>
                            @empty
                                <option value="">No open batches for this program</option>
                            @endforelse
                        </select>
                        <button type="submit" class="btn btn-success btn-sm w-100" @disabled($availableBatches->isEmpty())>Approve & Officially Enroll</button>
                    </form>
                    <hr>
                    <form method="POST" action="{{ route('enrollments.waitlist', $application) }}">
                        @csrf
                        <select name="training_batch_id" class="form-select form-select-sm mb-2" required>
                            @foreach($availableBatches as $b)
                                <option value="{{ $b->id }}">{{ $b->batch_code }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-outline-warning text-dark btn-sm w-100" @disabled($availableBatches->isEmpty())>Add to Batch Waitlist</button>
                    </form>
                </div>
            </div>
        @else
            <div class="alert alert-success small">
                Enrolled in <strong>{{ $application->enrollment->trainingBatch?->batch_code }}</strong>.
                <a href="{{ route('trainees.enrollment.show', $application->enrollment) }}" class="d-block mt-1 fw-bold">Open Trainee Record &rarr;</a>
            </div>
        @endif

        <!-- Status History -->
        <div class="card">
            <div class="card-header">Status Audit Trail</div>
            <div class="list-group list-group-flush small">
                @foreach($application->statusHistories as $h)
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between"><strong>{{ $h->to_status }}</strong><span class="text-muted">{{ $h->created_at->format('M d H:i') }}</span></div>
                        <div class="text-muted">{{ $h->remarks }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
