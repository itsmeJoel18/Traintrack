<?php

namespace App\Http\Controllers;

use App\Models\Applicant;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(private AuditLogService $audit) {}

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if ($user && ! $user->isActive()) {
            $user->notifyAdministratorsOfDeactivationAttempt();

            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Your account is currently inactive. Please contact the TESDA System Administrator.']);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Invalid email address or password.']);
        }

        $request->session()->regenerate();
        $user = Auth::user();
        $user->update(['last_login_at' => now()]);

        $this->audit->log('user_login', 'Authentication', 'USER-'.$user->id, null, ['email' => $user->email], $user->id);

        return redirect()->intended($user->dashboardRoute());
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'middle_name' => ['nullable', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30'],
            'birth_date' => ['required', 'date', 'before:today'],
            'address' => ['required', 'string', 'max:255'],
            'highest_education' => ['required', 'string', 'max:100'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $applicantRole = Role::where('slug', 'applicant')->firstOrFail();

        $user = DB::transaction(function () use ($data, $applicantRole) {
            $fullName = trim($data['first_name'].' '.(! empty($data['middle_name']) ? $data['middle_name'].' ' : '').$data['last_name']);

            $user = User::create([
                'role_id' => $applicantRole->id,
                'name' => $fullName,
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => Hash::make($data['password']),
                'status' => '1',
                'last_login_at' => now(),
            ]);

            $code = 'APP-'.now()->year.'-'.str_pad((string) (Applicant::max('id') + 1), 4, '0', STR_PAD_LEFT);

            Applicant::create([
                'user_id' => $user->id,
                'applicant_code' => $code,
                'first_name' => $data['first_name'],
                'middle_name' => $data['middle_name'] ?? null,
                'last_name' => $data['last_name'],
                'birth_date' => $data['birth_date'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'address' => $data['address'],
                'highest_education' => $data['highest_education'],
                'is_walk_in' => false,
            ]);

            $this->audit->log('applicant_registered', 'Authentication', $code, null, ['email' => $user->email], $user->id);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('applicant.dashboard')
            ->with('success', 'Welcome to TrainTrack! Your applicant account has been created.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if ($user) {
            $this->audit->log('user_logout', 'Authentication', 'USER-'.$user->id, null, null, $user->id);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'You have been securely logged out.');
    }

    public function profile(): View
    {
        return view('profile.edit', ['user' => Auth::user()->load('role', 'applicant')]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ]);

        $update = ['name' => $data['name'], 'phone' => $data['phone'] ?? $user->phone];
        if (! empty($data['password'])) {
            $update['password'] = Hash::make($data['password']);
        }
        $user->update($update);

        $this->audit->log('profile_updated', 'Profile', 'USER-'.$user->id, null, ['name' => $user->name], $user->id);

        return back()->with('success', 'Account profile updated successfully.');
    }

    public function markNotificationsRead(): RedirectResponse
    {
        Auth::user()->userNotifications()->where('is_read', false)->update([
            'is_read' => true,
            'read_at' => now(),
        ]);

        return back()->with('success', 'All notifications marked as read.');
    }
}
