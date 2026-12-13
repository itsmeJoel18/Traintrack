@extends('layouts.app')
@section('title', $trainer->full_name)
@section('page_title', 'Trainer Profile: '.$trainer->full_name)

@section('content')
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card mb-4">
            <div class="card-header">Edit Profile, Qualifications & Availability</div>
            <div class="card-body">
                <form method="POST" action="{{ route('trainers.update', $trainer) }}">
                    @csrf @method('PUT')
                    <div class="row g-2">
                        <div class="col-md-6"><label class="form-label small fw-semibold">First Name</label><input name="first_name" value="{{ $trainer->first_name }}" class="form-control form-control-sm" required></div>
                        <div class="col-md-6"><label class="form-label small fw-semibold">Last Name</label><input name="last_name" value="{{ $trainer->last_name }}" class="form-control form-control-sm" required></div>
                        <div class="col-md-6"><label class="form-label small fw-semibold">Email</label><input type="email" name="email" value="{{ $trainer->email }}" class="form-control form-control-sm" required></div>
                        <div class="col-md-6"><label class="form-label small fw-semibold">Phone</label><input name="phone" value="{{ $trainer->phone }}" class="form-control form-control-sm"></div>
                        <div class="col-md-6"><label class="form-label small fw-semibold">Specialization</label><input name="specialization" value="{{ $trainer->specialization }}" class="form-control form-control-sm"></div>
                        <div class="col-md-3"><label class="form-label small fw-semibold">Employment</label><input name="employment_type" value="{{ $trainer->employment_type }}" class="form-control form-control-sm"></div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Status</label>
                            <select name="status" class="form-select form-select-sm">
                                @foreach(['Active','Inactive','On Leave'] as $s)<option @selected($trainer->status === $s)>{{ $s }}</option>@endforeach
                            </select>
                        </div>
                    </div>
                    <div class="row g-2 mt-2">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Qualifications</label>
                            @php $heldQuals = $trainer->qualifications->pluck('id')->all(); @endphp
                            @foreach($qualifications as $q)
                                <div class="form-check"><input class="form-check-input" type="checkbox" name="qualification_ids[]" value="{{ $q->id }}" @checked(in_array($q->id, $heldQuals))><label class="form-check-label small">{{ $q->code }}</label></div>
                            @endforeach
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Available Days</label>
                            @php $availDays = $trainer->availabilities->where('is_available', true)->pluck('day_of_week')->all(); @endphp
                            @foreach(['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'] as $day)
                                <div class="form-check"><input class="form-check-input" type="checkbox" name="available_days[]" value="{{ $day }}" @checked(in_array($day, $availDays))><label class="form-check-label small">{{ $day }}</label></div>
                            @endforeach
                        </div>
                    </div>
                    <button type="submit" class="btn btn-navy btn-sm mt-3">Save Changes</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card mb-4">
            <div class="card-header">Credentials (TM I / NTTC / NC)</div>
            <div class="card-body">
                <form method="POST" action="{{ route('trainers.credentials.store', $trainer) }}" enctype="multipart/form-data" class="row g-2 mb-3 bg-light p-2 rounded border">
                    @csrf
                    <div class="col-md-6"><input name="credential_type" class="form-control form-control-sm" placeholder="Type (e.g., NTTC I)" required></div>
                    <div class="col-md-6"><input name="credential_number" class="form-control form-control-sm" placeholder="Certificate No."></div>
                    <div class="col-md-4"><input name="issuing_body" value="TESDA" class="form-control form-control-sm" required></div>
                    <div class="col-md-4"><input type="date" name="issue_date" class="form-control form-control-sm"></div>
                    <div class="col-md-4"><input type="date" name="expiry_date" class="form-control form-control-sm"></div>
                    <div class="col-md-8"><input type="file" name="file" class="form-control form-control-sm"></div>
                    <div class="col-md-4"><button class="btn btn-navy btn-sm w-100">Add Credential</button></div>
                </form>

                <table class="table table-sm mb-0 small">
                    <thead><tr><th>Type</th><th>Number</th><th>Expiry</th><th>Status</th></tr></thead>
                    <tbody>
                        @foreach($trainer->credentials as $c)
                            <tr>
                                <td class="fw-semibold">{{ $c->credential_type }}</td>
                                <td>{{ $c->credential_number ?? '—' }}</td>
                                <td>{{ $c->expiry_date?->format('M d, Y') ?? '—' }}</td>
                                <td><x-status-badge :status="$c->status" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Assigned Training Batches</div>
            <div class="list-group list-group-flush small">
                @forelse($trainer->batches as $b)
                    <a href="{{ route('batches.show', $b) }}" class="list-group-item list-group-item-action d-flex justify-content-between">
                        <span><strong>{{ $b->batch_code }}</strong> — {{ $b->trainingProgram?->title }}</span>
                        <x-status-badge :status="$b->status" />
                    </a>
                @empty
                    <div class="list-group-item text-muted">No batches assigned.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
