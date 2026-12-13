@extends('layouts.app')
@section('title', 'Applications Management')
@section('page_title', 'Applicant Applications Management')

@section('content')
<div class="card mb-4">
    <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
        <form method="GET" class="d-flex gap-2 flex-wrap">
            <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm" style="width:200px" placeholder="Search name, code, app #...">
            <select name="status" class="form-select form-select-sm" style="width:180px">
                <option value="">All Statuses</option>
                @foreach(\App\Models\ApplicantApplication::STATUSES as $st)
                    <option value="{{ $st }}" @selected($status === $st)>{{ $st }}</option>
                @endforeach
            </select>
            <select name="training_program_id" class="form-select form-select-sm" style="width:200px">
                <option value="">All Programs</option>
                @foreach($programs as $p)
                    <option value="{{ $p->id }}" @selected($programId == $p->id)>{{ $p->title }}</option>
                @endforeach
            </select>
            <select name="source" class="form-select form-select-sm" style="width:120px">
                <option value="">All Sources</option>
                <option value="online" @selected($source==='online')>Online</option>
                <option value="walk_in" @selected($source==='walk_in')>Walk-In</option>
            </select>
            <button class="btn btn-sm btn-outline-primary">Filter</button>
        </form>
        <button class="btn btn-sm btn-navy" data-bs-toggle="modal" data-bs-target="#walkInModal"><i class="bi bi-person-plus me-1"></i>Encode Walk-In Applicant</button>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>App #</th><th>Applicant</th><th>Program</th><th>Source / Pref</th><th>Docs</th><th>Eligibility</th><th>Status</th><th>Aging</th><th></th></tr>
            </thead>
            <tbody>
                @forelse($applications as $app)
                    <tr>
                        <td class="fw-bold small">{{ $app->application_number }}</td>
                        <td>
                            <div class="fw-semibold small">{{ $app->applicant?->full_name }}</div>
                            <div class="text-muted" style="font-size:0.75rem;">{{ $app->applicant?->phone }}</div>
                        </td>
                        <td class="small">{{ \Illuminate\Support\Str::limit($app->trainingProgram?->title, 28) }}</td>
                        <td class="small text-capitalize">{{ str_replace('_',' ',$app->application_source) }} &middot; {{ $app->schedule_preference }}</td>
                        <td class="small">{{ $app->documents->where('status','Verified')->count() }}/{{ $app->documents->count() }}</td>
                        <td>
                            @if($app->latestEligibility)
                                <x-status-badge :status="$app->latestEligibility->status" />
                            @else
                                <span class="text-muted small">Pending</span>
                            @endif
                        </td>
                        <td><x-status-badge :status="$app->status" /></td>
                        <td class="small">{{ $app->daysInCurrentStage() }}d</td>
                        <td><a href="{{ route('applications.show', $app) }}" class="btn btn-sm btn-outline-primary">Review</a></td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center py-4 text-muted">No applications found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $applications->links() }}</div>
</div>

<!-- Walk-In Modal -->
<div class="modal fade" id="walkInModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="{{ route('applications.walk-in') }}" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title fw-bold">Encode Walk-In Applicant</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-2">
                    <div class="col-md-4"><label class="form-label small fw-semibold">First Name *</label><input name="first_name" class="form-control form-control-sm" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Middle Name</label><input name="middle_name" class="form-control form-control-sm"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Last Name *</label><input name="last_name" class="form-control form-control-sm" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Date of Birth *</label><input type="date" name="birth_date" class="form-control form-control-sm" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Phone *</label><input name="phone" class="form-control form-control-sm" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Email</label><input type="email" name="email" class="form-control form-control-sm"></div>
                    <div class="col-md-8"><label class="form-label small fw-semibold">Address *</label><input name="address" class="form-control form-control-sm" required></div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Highest Education *</label>
                        <select name="highest_education" class="form-select form-select-sm" required>
                            @foreach(['Elementary Graduate', 'High School Level', 'High School Graduate', 'Senior High School Graduate', 'Vocational / Tech-Voc', 'College Level', 'College Graduate'] as $edu)
                                <option>{{ $edu }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Training Program (1st Choice) *</label>
                        <select name="training_program_id" class="form-select form-select-sm" required>
                            @foreach($programs as $p)<option value="{{ $p->id }}">{{ $p->title }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">2nd Choice Program (Optional)</label>
                        <select name="second_choice_program_id" class="form-select form-select-sm">
                            <option value="">None</option>
                            @foreach($programs as $p)<option value="{{ $p->id }}">{{ $p->title }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Schedule Preference *</label>
                        <select name="schedule_preference" class="form-select form-select-sm">
                            <option value="weekday">Weekday</option><option value="weekend">Weekend</option><option value="either">Either</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Delivery Stream</label>
                        <select name="delivery_stream_preference" class="form-select form-select-sm">
                            <option>Institution-Based</option><option>LBE</option><option>Community-Based</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-navy">Save Walk-In Application</button></div>
        </form>
    </div>
</div>
@endsection
