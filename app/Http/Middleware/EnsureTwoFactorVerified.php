<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTwoFactorVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (
            $user !== null
            && $user->hasTwoFactorEnabled()
            && $request->session()->get('two_factor_verified_user_id') !== $user->id
            && ! $request->routeIs('two-factor.challenge', 'two-factor.verify', 'logout')
        ) {
            return redirect()->route('two-factor.challenge');
        }

        return $next($request);
    }
}
