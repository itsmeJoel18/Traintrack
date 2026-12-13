<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — TrainTrack TESDA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/traintrack.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
@php
    $user = auth()->user();
    $roleSlug = $user?->role?->slug ?? 'applicant';
    $unreadCount = $user ? $user->unreadNotificationsCount() : 0;
    $recentNotifs = $user ? $user->userNotifications()->take(6)->get() : collect();
@endphp

<div class="tt-wrapper">
    <!-- Sidebar -->
    <aside class="tt-sidebar" id="ttSidebar">
        <a href="{{ $user ? $user->dashboardRoute() : url('/') }}" class="tt-sidebar-brand">
            <div class="tt-brand-badge">TT</div>
            <div>
                <div class="fw-bold lh-sm fs-6">TrainTrack</div>
                <div class="small text-white-50" style="font-size:0.72rem;">TESDA Training & DSS</div>
            </div>
        </a>

        <nav class="tt-sidebar-nav">
            @if($roleSlug === 'applicant')
                <div class="tt-nav-section">Applicant Portal</div>
                <a href="{{ route('applicant.dashboard') }}" class="tt-nav-link {{ request()->routeIs('applicant.dashboard') ? 'active' : '' }}">
                    <i class="bi bi-speedometer2"></i> Dashboard
                </a>
                <a href="{{ route('applicant.programs') }}" class="tt-nav-link {{ request()->routeIs('applicant.programs*') ? 'active' : '' }}">
                    <i class="bi bi-journal-bookmark"></i> Training Programs
                </a>
                <a href="{{ route('applicant.personal-info') }}" class="tt-nav-link {{ request()->routeIs('applicant.personal-info*') ? 'active' : '' }}">
                    <i class="bi bi-person-vcard"></i> Personal Information
                </a>
            @elseif($roleSlug === 'trainee')
                <div class="tt-nav-section">Trainee Portal</div>
                <a href="{{ route('trainee.dashboard') }}" class="tt-nav-link {{ request()->routeIs('trainee.dashboard') ? 'active' : '' }}">
                    <i class="bi bi-mortarboard"></i> Trainee Dashboard
                </a>
                <a href="{{ route('trainee.history') }}" class="tt-nav-link {{ request()->routeIs('trainee.history') ? 'active' : '' }}">
                    <i class="bi bi-clock-history"></i> Training History
                </a>
                <a href="{{ route('applicant.programs') }}" class="tt-nav-link {{ request()->routeIs('applicant.programs*') ? 'active' : '' }}">
                    <i class="bi bi-journal-bookmark"></i> Browse Programs
                </a>
            @elseif($roleSlug === 'staff')
                <div class="tt-nav-section">Operations</div>
                <a href="{{ route('staff.dashboard') }}" class="tt-nav-link {{ request()->routeIs('staff.dashboard') ? 'active' : '' }}">
                    <i class="bi bi-speedometer2"></i> Staff Dashboard
                </a>
                <a href="{{ route('applications.index') }}" class="tt-nav-link {{ request()->routeIs('applications.index', 'applications.show') ? 'active' : '' }}">
                    <i class="bi bi-file-earmark-person"></i> Applications
                </a>
                <a href="{{ route('applications.duplicates') }}" class="tt-nav-link {{ request()->routeIs('applications.duplicates') ? 'active' : '' }}">
                    <i class="bi bi-people-fill"></i> Duplicate Check
                </a>
                <a href="{{ route('enrollments.index') }}" class="tt-nav-link {{ request()->routeIs('enrollments.*') ? 'active' : '' }}">
                    <i class="bi bi-person-check"></i> Enrollments & Waitlists
                </a>
                <a href="{{ route('seat-allocation.index') }}" class="tt-nav-link {{ request()->routeIs('seat-allocation.*') ? 'active' : '' }}">
                    <i class="bi bi-diagram-3"></i> Seat Allocation (DSS)
                </a>

                <div class="tt-nav-section">Training Management</div>
                <a href="{{ route('qualifications.index') }}" class="tt-nav-link {{ request()->routeIs('qualifications.*') ? 'active' : '' }}">
                    <i class="bi bi-award"></i> Qualifications
                </a>
                <a href="{{ route('programs.index') }}" class="tt-nav-link {{ request()->routeIs('programs.*') ? 'active' : '' }}">
                    <i class="bi bi-collection"></i> Training Programs
                </a>
                <a href="{{ route('batches.index') }}" class="tt-nav-link {{ request()->routeIs('batches.index', 'batches.show') ? 'active' : '' }}">
                    <i class="bi bi-calendar3"></i> Training Batches
                </a>
                <a href="{{ route('batches.scheduler') }}" class="tt-nav-link {{ request()->routeIs('batches.scheduler') ? 'active' : '' }}">
                    <i class="bi bi-calendar-check"></i> Auto Scheduler
                </a>
                <a href="{{ route('trainers.index') }}" class="tt-nav-link {{ request()->routeIs('trainers.*') ? 'active' : '' }}">
                    <i class="bi bi-person-workspace"></i> Trainers
                </a>

                <div class="tt-nav-section">Monitoring & Records</div>
                <a href="{{ route('attendance.index') }}" class="tt-nav-link {{ request()->routeIs('attendance.*') ? 'active' : '' }}">
                    <i class="bi bi-clipboard-check"></i> Attendance
                </a>
                <a href="{{ route('assessments.index') }}" class="tt-nav-link {{ request()->routeIs('assessments.*') ? 'active' : '' }}">
                    <i class="bi bi-patch-check"></i> Assessments
                </a>
                <a href="{{ route('certifications.index') }}" class="tt-nav-link {{ request()->routeIs('certifications.*') ? 'active' : '' }}">
                    <i class="bi bi-file-earmark-medical"></i> Certifications
                </a>
                <a href="{{ route('reports.index') }}" class="tt-nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                    <i class="bi bi-file-bar-graph"></i> Reports
                </a>
            @elseif($roleSlug === 'management')
                <div class="tt-nav-section">Executive Overview</div>
                <a href="{{ route('management.dashboard') }}" class="tt-nav-link {{ request()->routeIs('management.dashboard') ? 'active' : '' }}">
                    <i class="bi bi-graph-up-arrow"></i> Management Dashboard
                </a>
                <a href="{{ route('programs.index') }}" class="tt-nav-link {{ request()->routeIs('programs.*') ? 'active' : '' }}">
                    <i class="bi bi-check2-square"></i> Program Approvals
                </a>
                <a href="{{ route('batches.index') }}" class="tt-nav-link {{ request()->routeIs('batches.*') ? 'active' : '' }}">
                    <i class="bi bi-calendar2-check"></i> Batch Approvals
                </a>

                <div class="tt-nav-section">Forecasting & Decision Support</div>
                <a href="{{ route('forecasting.index') }}" class="tt-nav-link {{ request()->routeIs('forecasting.*') ? 'active' : '' }}">
                    <i class="bi bi-activity"></i> Demand Forecasting
                </a>
                <a href="{{ route('priorities.index') }}" class="tt-nav-link {{ request()->routeIs('priorities.*') ? 'active' : '' }}">
                    <i class="bi bi-trophy"></i> Course Priority (AHP/TOPSIS)
                </a>
                <a href="{{ route('budgets.index') }}" class="tt-nav-link {{ request()->routeIs('budgets.*') ? 'active' : '' }}">
                    <i class="bi bi-cash-coin"></i> Budget Monitoring
                </a>
                <a href="{{ route('reports.index') }}" class="tt-nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                    <i class="bi bi-file-earmark-spreadsheet"></i> Reports & Exports
                </a>
            @elseif($roleSlug === 'admin')
                <div class="tt-nav-section">Administration</div>
                <a href="{{ route('admin.dashboard') }}" class="tt-nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    <i class="bi bi-shield-lock"></i> Admin Dashboard
                </a>
                <a href="{{ route('admin.users.index') }}" class="tt-nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                    <i class="bi bi-people"></i> User Management
                </a>
                <a href="{{ route('admin.settings') }}" class="tt-nav-link {{ request()->routeIs('admin.settings*') ? 'active' : '' }}">
                    <i class="bi bi-sliders"></i> System & Algo Settings
                </a>
                <a href="{{ route('admin.data-quality') }}" class="tt-nav-link {{ request()->routeIs('admin.data-quality*') ? 'active' : '' }}">
                    <i class="bi bi-clipboard-data"></i> Data Quality Engine
                </a>
                <a href="{{ route('admin.ml-readiness') }}" class="tt-nav-link {{ request()->routeIs('admin.ml-readiness*') ? 'active' : '' }}">
                    <i class="bi bi-cpu"></i> ML-Readiness Monitor
                </a>
                <a href="{{ route('admin.audit-logs') }}" class="tt-nav-link {{ request()->routeIs('admin.audit-logs') ? 'active' : '' }}">
                    <i class="bi bi-journal-text"></i> Audit Logs
                </a>
                <a href="{{ route('admin.backup') }}" class="tt-nav-link {{ request()->routeIs('admin.backup') ? 'active' : '' }}">
                    <i class="bi bi-database-down"></i> Backup Guide
                </a>

                <div class="tt-nav-section">System Modules</div>
                <a href="{{ route('staff.dashboard') }}" class="tt-nav-link"><i class="bi bi-speedometer2"></i> Staff View</a>
                <a href="{{ route('management.dashboard') }}" class="tt-nav-link"><i class="bi bi-graph-up"></i> Management View</a>
                <a href="{{ route('programs.index') }}" class="tt-nav-link"><i class="bi bi-collection"></i> Programs</a>
                <a href="{{ route('batches.index') }}" class="tt-nav-link"><i class="bi bi-calendar3"></i> Batches</a>
                <a href="{{ route('applications.index') }}" class="tt-nav-link"><i class="bi bi-file-earmark-person"></i> Applications</a>
                <a href="{{ route('forecasting.index') }}" class="tt-nav-link"><i class="bi bi-activity"></i> Forecasting</a>
                <a href="{{ route('priorities.index') }}" class="tt-nav-link"><i class="bi bi-trophy"></i> Priorities</a>
                <a href="{{ route('budgets.index') }}" class="tt-nav-link"><i class="bi bi-cash-coin"></i> Budgets</a>
                <a href="{{ route('reports.index') }}" class="tt-nav-link"><i class="bi bi-file-bar-graph"></i> Reports</a>
            @endif
        </nav>

        <div class="tt-sidebar-footer">
            <div class="d-flex align-items-center justify-content-between">
                <div class="text-truncate me-2">
                    <div class="small fw-semibold text-white text-truncate">{{ $user->name }}</div>
                    <div class="text-white-50" style="font-size:0.72rem;">{{ $user->role?->name }}</div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-light" title="Log Out">
                        <i class="bi bi-box-arrow-right"></i>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <!-- Main Area -->
    <div class="tt-main" id="ttMain">
        <header class="tt-topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-sm btn-outline-secondary" id="ttSidebarToggle" type="button" aria-label="Toggle sidebar">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <h5 class="mb-0 fw-bold" style="color:var(--tt-navy);">@yield('page_title', 'Dashboard')</h5>
                    @hasSection('breadcrumb')
                        <nav aria-label="breadcrumb">
                            <ol class="breadcrumb mb-0 small">@yield('breadcrumb')</ol>
                        </nav>
                    @endif
                </div>
            </div>

            <div class="d-flex align-items-center gap-2">
                <!-- Notifications -->
                <div class="dropdown">
                    <button class="btn btn-light position-relative border" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-bell"></i>
                        @if($unreadCount > 0)
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">{{ $unreadCount }}</span>
                        @endif
                    </button>
                    <div class="dropdown-menu dropdown-menu-end shadow p-0" style="width: 340px;">
                        <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom bg-light">
                            <span class="fw-semibold small">Notifications</span>
                            @if($unreadCount > 0)
                                <form method="POST" action="{{ route('notifications.read-all') }}">
                                    @csrf
                                    <button class="btn btn-link btn-sm p-0 text-decoration-none">Mark all read</button>
                                </form>
                            @endif
                        </div>
                        <div style="max-height: 280px; overflow-y:auto;">
                            @forelse($recentNotifs as $n)
                                <a href="{{ $n->link ?: '#' }}" class="dropdown-item py-2 border-bottom text-wrap {{ $n->is_read ? '' : 'bg-light' }}">
                                    <div class="fw-semibold small">{{ $n->title }}</div>
                                    <div class="small text-muted">{{ \Illuminate\Support\Str::limit($n->message, 90) }}</div>
                                    <div class="text-muted" style="font-size:0.7rem;">{{ $n->created_at->diffForHumans() }}</div>
                                </a>
                            @empty
                                <div class="p-3 text-center text-muted small">No notifications yet.</div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <!-- Profile dropdown -->
                <div class="dropdown">
                    <button class="btn btn-light border dropdown-toggle d-flex align-items-center gap-2" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle text-primary"></i>
                        <span class="d-none d-md-inline small fw-semibold">{{ $user->name }}</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow">
                        <li><span class="dropdown-item-text small text-muted">{{ $user->role?->name }}</span></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person-gear me-2"></i>Account Profile</a></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Log Out</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="tt-content">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show d-flex align-items-center" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    <div>{{ session('success') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if(session('warning'))
                <div class="alert alert-warning alert-dismissible fade show d-flex align-items-center" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <div>{{ session('warning') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center" role="alert">
                    <i class="bi bi-x-octagon-fill me-2"></i>
                    <div>{{ session('error') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show">
                    <div class="fw-semibold mb-1"><i class="bi bi-exclamation-circle me-1"></i>Please check the form fields:</div>
                    <ul class="mb-0 small">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @yield('content')
        </main>

        <footer class="px-4 py-2 bg-white border-top small text-muted d-flex justify-content-between flex-wrap">
            <span><strong>TrainTrack</strong> — Web-Based TESDA Training Enrollment & Records Management System</span>
            <span>All algorithmic & forecasting outputs are advisory; authorized TESDA personnel retain final authority.</span>
        </footer>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
    document.getElementById('ttSidebarToggle')?.addEventListener('click', function () {
        const sidebar = document.getElementById('ttSidebar');
        const main = document.getElementById('ttMain');
        if (window.innerWidth < 992) {
            sidebar.classList.toggle('mobile-open');
        } else {
            sidebar.classList.toggle('collapsed');
            main.classList.toggle('expanded');
        }
    });
</script>
@stack('scripts')
</body>
</html>
