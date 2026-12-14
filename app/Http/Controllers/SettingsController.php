<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SettingsController extends Controller
{
    public function edit(Request $request)
    {
        return view('settings', ['user' => $request->user()]);
    }

    public function profile(Request $request)
    {
        $d = $request->validate([
            'name'      => 'required|string|max:80',
            'phone'     => 'nullable|string|max:30',
            'community' => 'nullable|string|max:60',
            'address'   => 'nullable|string|max:200',
        ]);

        $request->user()->update($d);
        AuditLog::record('Profile updated');

        return back()->with('status', 'Profile saved.');
    }

    public function password(Request $request)
    {
        $d = $request->validate([
            'current_password' => 'required|current_password',
            'password'         => ['required', 'confirmed', \Illuminate\Validation\Rules\Password::min(10)->letters()->numbers()],
        ]);

        $request->user()->update(['password' => $d['password']]);
        Auth::logoutOtherDevices($d['password']);
        $request->session()->regenerate();
        AuditLog::record('Password changed');

        return back()->with('status', 'Password updated.');
    }
}
