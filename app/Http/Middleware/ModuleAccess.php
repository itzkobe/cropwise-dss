<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ModuleAccess
{
    public function handle(Request $request, Closure $next, string $module): Response
    {
        $user = $request->user();
        abort_unless($user, 401);

        if ($user->role === 'super_admin') {
            return $next($request);
        }

        $access = $user->module_access ?? [];
        if ($module === 'dashboard') {
            abort_unless(count(array_intersect(['farmers', 'crops', 'rules', 'logs'], $access)) === 4, 403,
                'The overview requires access to the farmer, crop, rules, and audit modules.');
        } else {
            abort_unless(in_array($module, $access, true), 403, 'You do not have permission to access this module.');
        }

        return $next($request);
    }
}
