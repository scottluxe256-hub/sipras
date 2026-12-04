<?php

namespace App\Api\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $plainTextToken = $request->bearerToken();

        if (! $plainTextToken) {
            return new JsonResponse(['message' => 'Token tidak disertakan.'], 401);
        }

        $token = DB::table('api_access_tokens')
            ->join('users', 'users.id', '=', 'api_access_tokens.user_id')
            ->where('api_access_tokens.token_hash', hash('sha256', $plainTextToken))
            ->where('api_access_tokens.expires_at', '>', now())
            ->whereNull('users.deleted_at')
            ->where(fn ($query) => $query->whereNull('users.status')->orWhereNotIn('users.status', ['nonaktif', 'inactive']))
            ->select('api_access_tokens.id as token_id', 'users.id as user_id')
            ->first();

        if (! $token) {
            return new JsonResponse(['message' => 'Token tidak valid, kedaluwarsa, atau akun tidak aktif.'], 401);
        }

        $user = User::query()->findOrFail($token->user_id);
        $request->attributes->set('api_token_id', $token->token_id);
        $request->setUserResolver(fn (): User => $user);

        if (
            $user->must_change_password
            && ! $request->routeIs('api.auth.me', 'api.auth.logout', 'api.auth.password')
        ) {
            return new JsonResponse([
                'message' => 'Ganti kata sandi sementara sebelum menggunakan fitur SIPRAS lainnya.',
                'code' => 'password_change_required',
            ], 403);
        }

        return $next($request);
    }
}
