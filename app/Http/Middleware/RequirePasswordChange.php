<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequirePasswordChange
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (
            $user?->must_change_password
            && ! $request->routeIs('profile.edit', 'password.update', 'logout')
        ) {
            return redirect()
                ->route('profile.edit')
                ->with('password-change-required', 'Ganti kata sandi sementara sebelum menggunakan fitur SIPRAS lainnya.');
        }

        return $next($request);
    }
}
