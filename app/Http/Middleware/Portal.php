<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class Portal
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->guest(route('login'));
        }

        if ($user->status !== 'active') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Your account is not active. Please contact the municipal office.',
            ]);
        }

        $allowed = match ($role) {
            'admin' => in_array($user->role, ['admin', 'super_admin', 'staff'], true),
            'farmer' => $user->role === 'farmer',
            'any' => true,
            default => $user->role === $role,
        };

        abort_unless($allowed, 403);

        return $next($request);
    }
}
