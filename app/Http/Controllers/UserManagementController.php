<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function __construct(private AuditLogService $audit) {}

    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();
        $roleId = $request->integer('role_id');
        $status = $request->string('status')->trim()->toString();

        $users = User::with('role')
            ->when($search, fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
            ->when($roleId, fn ($q) => $q->where('role_id', $roleId))
            ->when($status, function ($q) use ($status) {
                $legacyStatus = $status === '1' ? 'Active' : ($status === '0' ? 'Inactive' : $status);

                return $q->whereIn('status', [$status, $legacyStatus]);
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $roles = Role::with('permissions')->get();

        return view('admin.users', compact('users', 'roles', 'search', 'roleId', 'status'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'role_id' => ['required', 'exists:roles,id'],
            'status' => ['required', 'in:1,0'],
            'password' => ['required', Password::min(8)],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'role_id' => $data['role_id'],
            'status' => $data['status'],
            'password' => Hash::make($data['password']),
            'deactivated_at' => (int) $data['status'] === 0 ? now() : null,
        ]);

        $this->audit->log('user_created', 'UserManagement', 'USER-'.$user->id, null, [
            'email' => $user->email,
            'role_id' => $user->role_id,
            'status' => $user->status,
        ]);

        return back()->with('success', "User account {$user->name} created.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email,'.$user->id],
            'phone' => ['nullable', 'string', 'max:30'],
            'role_id' => ['required', 'exists:roles,id'],
            'status' => ['required', 'in:1,0'],
            'password' => ['nullable', Password::min(8)],
        ]);

        if ($user->id === Auth::id() && (int) $data['status'] === 0) {
            return back()->with('error', 'You cannot deactivate your own active administrator account.');
        }

        $prev = $user->only(['role_id', 'status', 'email']);

        $update = [
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'role_id' => $data['role_id'],
            'status' => $data['status'],
            'deactivated_at' => (int) $data['status'] === 0 ? ($user->deactivated_at ?? now()) : null,
        ];
        if (! empty($data['password'])) {
            $update['password'] = Hash::make($data['password']);
        }

        $user->update($update);

        $this->audit->log('user_updated', 'UserManagement', 'USER-'.$user->id, $prev, [
            'role_id' => $user->role_id,
            'status' => $user->status,
            'email' => $user->email,
        ]);

        return back()->with('success', "User {$user->name} updated.");
    }

    public function toggleStatus(User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'You cannot deactivate your own active administrator account.');
        }

        $old = $user->status;
        $newStatus = $user->isActive() ? '0' : '1';

        $user->update([
            'status' => $newStatus,
            'deactivated_at' => $newStatus === '0' ? now() : null,
        ]);

        $this->audit->log(
            $newStatus === '1' ? 'user_activated' : 'user_deactivated',
            'UserManagement',
            'USER-'.$user->id,
            ['status' => $old],
            ['status' => $newStatus]
        );

        $displayStatus = $newStatus === '1' ? 'Active' : 'Inactive';

        return back()->with('success', "User {$user->name} status changed to {$displayStatus}.");
    }
}
