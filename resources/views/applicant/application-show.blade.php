@extends('layouts.app')
@section('title', 'Application '.$application->application_number)
@section('page_title', 'Application Details: '.$application->application_number)

@section('content')
<div class="row g-4">
    <div class="col-lg-7">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Application Summary</span>
                <x-status-badge :status="$application->status" />
            </div>
            <div class="card-body">
                <div class="row g-3 small">
                    <div class="col-md-6"><strong>Program:</strong><br>{{ $application->trainingProgram?->title }}</div>
                    <div class="col-md-6"><strong>Qualification:</strong><br>{{ $application->trainingProgram?->qualification?->name }}</div>
                    <div class="col-md-4"><strong>Schedule Preference:</strong><br><span class="text-capitalize">{{ $application->schedule_preference }}</span></div>
                    <div class="col-md-4"><strong>Submitted Date:</strong><br>{{ $application->submitted_at?->format('M d, Y h:i A') ?? '—' }}</div>
                    <div class="col-md-4"><strong>Assigned Batch:</strong><br>{{ $application->trainingBatch?->batch_code ?? 'Pending Allocation' }}</div>
                </div>

                @if($application->waitlistEntry && $application->waitlistEntry->status === 'Waiting')
                    <div class="alert alert-warning mt-3 mb-0 small">
                        <i class="bi bi-hourglass-split me-1"></i>
                        <strong>Waitlist Position #{{ $application->waitlistEntry->position }}</strong> for batch {{ $application->waitlistEntry->trainingBatch?->batch_code }}. You will be notified if a slot opens.
                    </div>
                @endif

                @if($application->enrollment)
                    <div class="alert alert-success mt-3 mb-0 small">
                        <i class="bi bi-check-circle-fill me-1"></i>
                        <strong>Officially Enrolled!</strong> Batch {{ $application->enrollment->trainingBatch?->batch_code }} ({{ $application->enrollment->trainingBatch?->start_date->format('M d, Y') }} – {{ $application->enrollment->trainingBatch?->end_date->format('M d, Y') }}).
                    </div>
                @endif

                @if(!in_array($application->status, ['Approved', 'Withdrawn', 'Rejected']))
                    <form method="POST" action="{{ route('applicant.applications.withdraw', $application) }}" class="mt-3" onsubmit="return confirm('Withdraw this application?');">
                        @csrf
                        <button class="btn btn-sm btn-outline-danger">Withdraw Application</button>
                    </form>
                @endif
            </div>
        </div>

        <!-- Upload Documents -->
        <div class="card mb-4">
            <div class="card-header">Required Documents & Verification Status</div>
            <div class="card-body">
                <form method="POST" action="{{ route('documents.upload', $application) }}" enctype="multipart/form-data" class="row g-2 align-items-end mb-4 p-3 bg-light rounded border">
                    @csrf
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Document Type *</label>
                        <select name="document_type_id" class="form-select form-select-sm" required>
                            @foreach($documentTypes as $dt)
                                <option value="{{ $dt->id }}">{{ $dt->name }} ({{ $dt->allowed_extensions }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Select File (PDF/JPG/PNG) *</label>
                        <input type="file" name="file" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-navy btn-sm w-100"><i class="bi bi-upload"></i> Upload</button>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Document</th><th>Filename</th><th>Status</th><th>Remarks</th><th></th></tr></thead>
                        <tbody>
                            @forelse($application->documents as $doc)
                                <tr>
                                    <td class="fw-semibold small">{{ $doc->documentType?->name }}</td>
                                    <td class="small">{{ $doc->original_filename }}</td>
                                    <td><x-status-badge :status="$doc->status" /></td>
                                    <td class="small text-muted">{{ $doc->remarks ?? '—' }}</td>
                                    <td><a href="{{ route('documents.download', $doc) }}" class="btn btn-xs btn-sm btn-outline-secondary py-0"><i class="bi bi-download"></i></a></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-3 small">No documents uploaded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        @if($application->latestEligibility)
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Eligibility Check (Advisory)</span>
                    <x-status-badge :status="$application->latestEligibility->status" />
                </div>
                <div class="card-body small">
                    <p class="text-muted">{{ $application->latestEligibility->explanation }}</p>
                    @foreach($application->latestEligibility->passed_rules ?? [] as $r)
                        <div class="text-success mb-1"><i class="bi bi-check-circle-fill me-1"></i><strong>{{ $r['name'] }}:</strong> {{ $r['detail'] }}</div>
                    @endforeach
                    @foreach($application->latestEligibility->failed_rules ?? [] as $r)
                        <div class="text-danger mb-1"><i class="bi bi-x-circle-fill me-1"></i><strong>{{ $r['name'] }}:</strong> {{ $r['detail'] }}</div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="card">
            <div class="card-header">Application Status History</div>
            <div class="list-group list-group-flush small">
                @forelse($application->statusHistories as $h)
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between">
                            <strong>{{ $h->to_status }}</strong>
                            <span class="text-muted">{{ $h->created_at->format('M d, Y H:i') }}</span>
                        </div>
                        <div class="text-muted">{{ $h->remarks }}</div>
                    </div>
                @empty
                    <div class="list-group-item text-muted">No history entries.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
