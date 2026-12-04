<?php

namespace App\Api\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class ApiAuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'identifier' => ['required_without:email', 'nullable', 'string', 'max:255'],
            'email' => ['required_without:identifier', 'nullable', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);
        $identifier = trim($validated['identifier'] ?? $validated['email']);
        $user = filter_var($identifier, FILTER_VALIDATE_EMAIL)
            ? User::query()->where('email', Str::lower($identifier))->first()
            : User::query()
                ->where('nis', $identifier)
                ->whereIn('role', ['user', 'siswa'])
                ->first()
                ?? User::query()->where('nip', $identifier)->where('role', 'guru')->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json(['message' => 'NIS, NIP, email, atau password tidak cocok.'], 401);
        }

        if (! $user->isActive()) {
            return response()->json(['message' => 'Akun sedang dinonaktifkan.'], 403);
        }

        $plainTextToken = Str::random(64);
        $expiresAt = now()->addDays(30);

        DB::table('api_access_tokens')->insert([
            'user_id' => $user->id,
            'name' => $validated['device_name'] ?? 'postman',
            'token_hash' => hash('sha256', $plainTextToken),
            'expires_at' => $expiresAt,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'data' => [
                'token' => $plainTextToken,
                'token_type' => 'Bearer',
                'expires_at' => $expiresAt->toISOString(),
                'user' => $this->publicUser($user),
            ],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->publicUser($request->user())]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email,'.$user->id.',id,deleted_at,NULL'],
        ]);

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return response()->json(['data' => $this->publicUser($user->fresh())]);
    }

    public function updateNotificationPreferences(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'notify_email_enabled' => ['sometimes', 'required', 'boolean'],
        ]);
        $user = $request->user();
        $user->update([
            'notify_email_enabled' => (bool) ($validated['notify_email_enabled'] ?? $user->notify_email_enabled),
        ]);

        return response()->json(['data' => $this->publicUser($user->fresh())]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', Password::defaults(), 'confirmed'],
        ]);
        $user = $request->user();

        if (! Hash::check($validated['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'Kata sandi saat ini tidak cocok.',
            ]);
        }

        DB::transaction(function () use ($user, $validated): void {
            $user->update([
                'password' => Hash::make($validated['password']),
                'must_change_password' => false,
            ]);

            DB::table('api_access_tokens')
                ->where('user_id', $user->id)
                ->delete();
        });

        return response()->json(['message' => 'Kata sandi berhasil diperbarui.']);
    }

    public function logout(Request $request): JsonResponse
    {
        DB::table('api_access_tokens')
            ->where('id', $request->attributes->get('api_token_id'))
            ->delete();

        return response()->json(['message' => 'Token berhasil dicabut.']);
    }

    /**
     * @return array{id: int, name: string, email: string, role: string|null, status: string|null, must_change_password: bool, phone: string|null, position: string|null, notify_email_enabled: bool}
     */
    private function publicUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'status' => $user->status,
            'must_change_password' => (bool) $user->must_change_password,
            'phone' => $user->phone,
            'position' => $user->position,
            'notify_email_enabled' => (bool) $user->notify_email_enabled,
        ];
    }
}
