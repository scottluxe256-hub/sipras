<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        $normalizeRole = static fn (string $role): string => match ($role) {
            'siswa' => 'user',
            'super_admin' => 'admin',
            default => $role,
        };
        $roleSet = array_map($normalizeRole, $roles);

        abort_unless($user && in_array($normalizeRole($user->role), $roleSet, true), 403);

        return $next($request);
    }
}
