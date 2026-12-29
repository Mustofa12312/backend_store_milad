<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Autentikasi diperlukan.',
            ], 401);
        }

        $allowedRoles = array_map(fn (string $role) => UserRole::from($role), $roles);

        if (! empty($allowedRoles) && ! $user->hasRole($allowedRoles) && ! $user->isSuperAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki hak akses untuk tindakan ini.',
            ], 403);
        }

        return $next($request);
    }
}
