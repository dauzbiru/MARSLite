<?php

namespace App\Http\Middleware;

use App\Services\UserPermissionService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            abort(403, 'Akses khusus admin.');
        }

        $user = Auth::user();
        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        $access = app(UserPermissionService::class)->checkRequestAccess($user, $request);
        if ($access !== null) {
            abort_unless($access, 403, 'Anda tidak memiliki hak akses untuk fitur ini.');

            return $next($request);
        }

        if (! in_array($user->role, ['admin', 'superadmin'], true)) {
            abort(403, 'Akses khusus admin.');
        }

        return $next($request);
    }
}
