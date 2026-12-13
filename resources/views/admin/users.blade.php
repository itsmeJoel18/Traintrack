@extends('layouts.app')
@section('title', 'User Management')
@section('page_title', 'User Accounts & Role-Based Access Control')

@section('content')
<div class="card mb-4">
    <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
        <form method="GET" class="d-flex gap-2 flex-wrap">
            <input name="search" value="{{ $search }}" class="form-control form-control-sm" style="width:200px" placeholder="Search name or email...">
            <select name="role_id" class="form-select form-select-sm" style="width:180px">
                <option value="">All Roles</option>
                @foreach($roles as $r)<option value="{{ $r->id }}" @selected($roleId == $r->id)>{{ $r->name }}</option>@endforeach
            </select>
            <select name="status" class="form-select form-select-sm" style="width:130px">
                <option value="">All Status</option>
                <option value="1" @selected($status==='1')>Active</option>
                <option value="0" @selected($status==='0')>Inactive</option>
            </select>
            <button class="btn btn-sm btn-outline-primary">Filter</button>
        </form>
        <button class="btn btn-sm btn-navy" data-bs-toggle="modal" data-bs-target="#newUserModal"><i class="bi bi-person-plus me-1"></i>Create User Account</button>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Last Login</th><th>Actions</th></tr></thead>
            <tbody>
                @foreach($users as $u)
                    <tr>
                        <td class="fw-semibold">{{ $u->name }}</td>
                        <td>{{ $u->email }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $u->role?->name }}</span></td>
                        <td><x-status-badge :status="$u->status" /></td>
                        <td class="text-muted">{{ $u->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                        <td class="d-flex gap-1">
                            <button class="btn btn-sm btn-outline-primary py-0" data-bs-toggle="modal" data-bs-target="#editUser{{ $u->id }}">Edit</button>
                            @if($u->id !== auth()->id())
                                <form method="POST" action="{{ route('admin.users.toggle', $u) }}">
                                    @csrf
                                    <button class="btn btn-sm {{ $u->isActive() ? 'btn-outline-danger' : 'btn-outline-success' }} py-0">
                                        {{ $u->isActive() ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                            @endif

                            <div class="modal fade" id="editUser{{ $u->id }}" tabindex="-1">
                                <div class="modal-dialog">
                                    <form method="POST" action="{{ route('admin.users.update', $u) }}" class="modal-content">
                                        @csrf @method('PUT')
                                        <div class="modal-header"><h6 class="modal-title fw-bold">Edit User: {{ $u->name }}</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                        <div class="modal-body">
                                            <div class="mb-2"><label class="form-label small fw-semibold">Name</label><input name="name" value="{{ $u->name }}" class="form-control form-control-sm" required></div>
                                            <div class="mb-2"><label class="form-label small fw-semibold">Email</label><input type="email" name="email" value="{{ $u->email }}" class="form-control form-control-sm" required></div>
                                            <div class="mb-2"><label class="form-label small fw-semibold">Role</label><select name="role_id" class="form-select form-select-sm">@foreach($roles as $r)<option value="{{ $r->id }}" @selected($u->role_id==$r->id)>{{ $r->name }}</option>@endforeach</select></div>
                                            <div class="mb-2"><label class="form-label small fw-semibold">Status</label><select name="status" class="form-select form-select-sm"><option value="1" @selected($u->isActive())>Active (1)</option><option value="0" @selected(! $u->isActive())>Inactive (0)</option></select></div>
                                            <div class="mb-2"><label class="form-label small fw-semibold">Reset Password (Optional)</label><input type="password" name="password" class="form-control form-control-sm"></div>
                                        </div>
                                        <div class="modal-footer"><button type="submit" class="btn btn-navy btn-sm">Update User</button></div>
                                    </form>
                                </div>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $users->links() }}</div>
</div>

<div class="modal fade" id="newUserModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('admin.users.store') }}" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title fw-bold">Create User Account</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2"><label class="form-label small fw-semibold">Full Name *</label><input name="name" class="form-control form-control-sm" required></div>
                <div class="mb-2"><label class="form-label small fw-semibold">Email *</label><input type="email" name="email" class="form-control form-control-sm" required></div>
                <div class="mb-2"><label class="form-label small fw-semibold">Phone</label><input name="phone" class="form-control form-control-sm"></div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label small fw-semibold">Role *</label><select name="role_id" class="form-select form-select-sm">@foreach($roles as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach</select></div>
                    <div class="col-6"><label class="form-label small fw-semibold">Status *</label><select name="status" class="form-select form-select-sm"><option value="1">Active (1)</option><option value="0">Inactive (0)</option></select></div>
                </div>
                <div class="mb-2"><label class="form-label small fw-semibold">Initial Password *</label><input type="password" name="password" class="form-control form-control-sm" required></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-navy btn-sm">Create User</button></div>
        </form>
    </div>
</div>
@endsection
