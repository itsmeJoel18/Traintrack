@extends('layouts.app')
@section('title', 'System Settings')
@section('page_title', 'Configurable Rules, Thresholds & Algorithm Settings')

@section('content')
<div class="row g-4">
    <div class="col-lg-8">
        <form method="POST" action="{{ route('admin.settings.update') }}">
            @csrf
            @foreach($settings as $group => $items)
                <div class="card mb-4">
                    <div class="card-header text-capitalize">{{ str_replace('_', ' ', $group) }} Rules</div>
                    <div class="card-body">
                        @foreach($items as $s)
                            <div class="row align-items-center mb-3">
                                <div class="col-md-7">
                                    <label class="fw-semibold small mb-0">{{ $s->label }}</label>
                                    @if($s->pending_tesda_confirmation)
                                        <span class="badge bg-warning text-dark ms-1">Pending TESDA Confirmation</span>
                                    @endif
                                    <div class="text-muted" style="font-size:0.78rem;">{{ $s->description }}</div>
                                </div>
                                <div class="col-md-5">
                                    <input name="settings[{{ $s->key }}]" value="{{ $s->value }}" class="form-control form-control-sm">
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach

            <div class="card mb-4">
                <div class="card-header">Forecasting Default Settings</div>
                <div class="card-body">
                    @foreach($forecastSettings as $fs)
                        <div class="row align-items-center mb-2">
                            <div class="col-md-7 small"><strong>{{ $fs->key }}</strong><div class="text-muted">{{ $fs->description }}</div></div>
                            <div class="col-md-5"><input name="forecast_settings[{{ $fs->key }}]" value="{{ $fs->value }}" class="form-control form-control-sm"></div>
                        </div>
                    @endforeach
                </div>
            </div>

            <button type="submit" class="btn btn-navy mb-4"><i class="bi bi-save me-1"></i>Save All Configurations</button>
        </form>
    </div>

    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-header">Document Requirement Types</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.document-types.store') }}" class="mb-3 p-2 bg-light rounded border">
                    @csrf
                    <div class="mb-2"><input name="code" class="form-control form-control-sm" placeholder="Code (e.g., NBI_CLR)" required></div>
                    <div class="mb-2"><input name="name" class="form-control form-control-sm" placeholder="Document Name" required></div>
                    <div class="row g-1 mb-2">
                        <div class="col-7"><input name="allowed_extensions" value="pdf,jpg,jpeg,png" class="form-control form-control-sm" required></div>
                        <div class="col-5"><input type="number" name="max_size_kb" value="5120" class="form-control form-control-sm" required></div>
                    </div>
                    <button class="btn btn-navy btn-sm w-100">Add Document Type</button>
                </form>

                <ul class="list-group list-group-flush small">
                    @foreach($documentTypes as $dt)
                        <li class="list-group-item px-0">
                            <strong>{{ $dt->name }}</strong> (<code>{{ $dt->code }}</code>)
                            <div class="text-muted">{{ $dt->allowed_extensions }} &middot; max {{ $dt->max_size_kb }} KB</div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
