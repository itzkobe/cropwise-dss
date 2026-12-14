<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    private function homeRoute(User $user): string
    {
        if ($user->role === 'farmer') return 'farmer.dashboard';
        if ($user->role === 'super_admin') return 'admin.dashboard';
        $access = $user->module_access ?? [];
        if (count(array_intersect(['farmers', 'crops', 'rules', 'logs'], $access)) === 4) return 'admin.dashboard';

        foreach (['farmers' => 'admin.farmers', 'crops' => 'admin.crops', 'rules' => 'admin.rules', 'logs' => 'admin.logs', 'users' => 'admin.users'] as $module => $route) {
            if (in_array($module, $access, true)) return $route;
        }

        return 'settings';
    }

    public function show()
    {
        return view('auth.login');
    }

    public function attempt(Request $request)
    {
        $data = $request->validate([
            'portal' => 'required|in:farmer,admin',
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $data['email'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => 'These credentials do not match our records.']);
        }

        $adminRoles = ['admin', 'super_admin', 'staff'];
        $matchesPortal = $data['portal'] === 'admin'
            ? in_array($user->role, $adminRoles, true)
            : $user->role === 'farmer';

        if (! $matchesPortal) {
            throw ValidationException::withMessages(['email' => 'Please choose the correct portal for this account.']);
        }
        if ($user->status !== 'active') {
            throw ValidationException::withMessages(['email' => 'Your account is not active. Please contact the municipal office.']);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
        AuditLog::record('User login');

        return redirect()->intended(route($this->homeRoute($user)));
    }

    public function register()
    {
        return view('auth.register', ['communities' => User::farmers()->whereNotNull('community')->distinct()->orderBy('community')->pluck('community')]);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'name' => 'required|string|max:80',
            'email' => 'required|email|max:120|unique:users,email',
            'phone' => 'required|string|max:30',
            'community' => 'required|string|max:60',
            'government_id_type' => ['required', Rule::in(array_keys(User::ID_TYPES))],
            'government_id' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'password' => ['required', 'confirmed', PasswordRule::min(10)->letters()->numbers()],
        ], [
            'government_id.required' => 'Please upload a photo or scan of a valid government-issued ID.',
            'government_id.mimes' => 'The ID must be a JPG, PNG, or PDF file.',
            'government_id.max' => 'The ID file may not be larger than 5 MB.',
            'government_id.uploaded' => 'The ID could not be uploaded. Make sure the file is 5 MB or smaller.',
        ]);

        // Stored on the private disk (storage/app/private); only admins can view it through a protected route.
        $path = $request->file('government_id')->store('government-ids');
        unset($d['government_id']);

        try {
            $user = User::create($d + [
                'role' => 'farmer',
                'status' => 'pending',
                'government_id_path' => $path,
                'government_id_status' => 'pending',
            ]);
        } catch (\Throwable $e) {
            Storage::delete($path);
            throw $e;
        }
        AuditLog::record('New farmer registration (ID submitted)', 'Review', $user->name, $user->id);

        return redirect()->route('login')->with('status', 'Account created. The municipal office will verify your ID and activate your account.');
    }

    public function forgot()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        Password::sendResetLink($request->only('email'));

        return back()->with('status', 'If an account matches that email, a password reset link will be sent.');
    }

    public function resetForm(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => ['required', 'confirmed', PasswordRule::min(10)->letters()->numbers()],
        ]);

        $status = Password::reset($data, function (User $user, string $password) {
            $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', __($status))
            : back()->withErrors(['email' => __($status)]);
    }

    public function logout(Request $request)
    {
        AuditLog::record('User logout');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
