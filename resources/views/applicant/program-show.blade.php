@extends('layouts.app')
@section('title', $program->title)
@section('page_title', $program->title)

@section('content')
<div class="row g-4">
    <div class="col-lg-7">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Qualification Details</span>
                <span class="badge bg-primary">{{ $program->qualification?->code }} &middot; {{ $program->qualification?->nc_level }}</span>
            </div>
            <div class="card-body">
                <h5 class="fw-bold">{{ $program->qualification?->name }}</h5>
                <p class="text-muted">{{ $program->description }}</p>
                <div class="row g-3 small">
                    <div class="col-sm-4"><strong>Duration:</strong><br>{{ $program->duration_hours }} hours ({{ $program->duration_days }} days)</div>
                    <div class="col-sm-4"><strong>Delivery Streams:</strong><br>{{ implode(', ', $program->delivery_streams ?? []) }}</div>
                    <div class="col-sm-4"><strong>Default Batch Size:</strong><br>{{ $program->default_capacity }} trainees</div>
                </div>

                <hr>
                <h6 class="fw-bold mb-2">Required Documents</h6>
                <ul class="small mb-0">
                    @forelse($program->requirements as $req)
                        <li><strong>{{ $req->requirement_name }}</strong> @if($req->is_mandatory)<span class="text-danger">*</span>@endif — {{ $req->description }}</li>
                    @empty
                        <li class="text-muted">Standard TESDA applicant requirements apply.</li>
                    @endforelse
                </ul>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Available Training Batches & Schedules</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr><th>Batch Code</th><th>Schedule</th><th>Dates</th><th>Stream</th><th>Slots</th></tr>
                    </thead>
                    <tbody>
                        @forelse($program->batches as $b)
                            <tr>
                                <td class="fw-semibold">{{ $b->batch_code }}</td>
                                <td class="small text-capitalize">{{ $b->schedule_type }} ({{ substr($b->daily_start_time, 0, 5) }}–{{ substr($b->daily_end_time, 0, 5) }})</td>
                                <td class="small">{{ $b->start_date->format('M d') }} – {{ $b->end_date->format('M d, Y') }}</td>
                                <td class="small">{{ $b->delivery_stream }}</td>
                                <td><span class="badge bg-success">{{ $b->availableSlots() }} / {{ $b->max_capacity }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-3 small">No open batch scheduled yet; you may still submit an application for upcoming allocation.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card">
            <div class="card-header bg-primary text-white"><i class="bi bi-send me-2"></i>Submit Training Application</div>
            <div class="card-body">
                <form method="POST" action="{{ route('applicant.applications.store') }}">
                    @csrf
                    <input type="hidden" name="training_program_id" value="{{ $program->id }}">

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Preferred Batch (Optional)</label>
                        <select name="training_batch_id" class="form-select">
                            <option value="">Any Available Batch</option>
                            @foreach($program->batches as $b)
                                <option value="{{ $b->id }}">{{ $b->batch_code }} — {{ ucfirst($b->schedule_type) }} ({{ $b->availableSlots() }} slots left)</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Schedule Preference *</label>
                        <select name="schedule_preference" class="form-select" required>
                            <option value="weekday">Weekday (Monday–Friday)</option>
                            <option value="weekend">Weekend (Saturday–Sunday)</option>
                            <option value="either">Either Weekday or Weekend</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Delivery Stream Preference</label>
                        <select name="delivery_stream_preference" class="form-select">
                            @foreach($program->delivery_streams ?? ['Institution-Based'] as $st)
                                <option value="{{ $st }}">{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">2nd Choice Qualification (Optional, for Seat Allocation)</label>
                        <select name="second_choice_program_id" class="form-select">
                            <option value="">None</option>
                            @foreach($otherPrograms as $op)
                                <option value="{{ $op->id }}">{{ $op->title }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">3rd Choice Qualification (Optional)</label>
                        <select name="third_choice_program_id" class="form-select">
                            <option value="">None</option>
                            @foreach($otherPrograms as $op)
                                <option value="{{ $op->id }}">{{ $op->title }}</option>
                            @endforeach
                        </select>
                    </div>

                    <button type="submit" class="btn btn-navy w-100 fw-semibold">Submit Application</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
