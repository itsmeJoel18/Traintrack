@props(['title', 'value', 'subtitle' => null, 'icon' => 'bi-bar-chart', 'accent' => ''])

<div class="card tt-stat-card {{ $accent }} h-100">
    <div class="card-body d-flex align-items-center justify-content-between">
        <div>
            <div class="text-muted small fw-semibold text-uppercase mb-1">{{ $title }}</div>
            <div class="fs-3 fw-bold lh-1 mb-1">{{ $value }}</div>
            @if($subtitle)
                <div class="small text-muted">{{ $subtitle }}</div>
            @endif
        </div>
        <div class="tt-stat-icon bg-light text-primary">
            <i class="bi {{ $icon }}"></i>
        </div>
    </div>
</div>
