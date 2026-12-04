<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Services\TotpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class TwoFactorController extends Controller
{
    private const SESSION_KEY = 'two_factor_verified_user_id';

    public function show(Request $request, TotpService $totp): View
    {
        $user = $request->user();

        return view('auth.two-factor', [
            'enabled' => $user->hasTwoFactorEnabled(),
            'secret' => $user->two_factor_secret,
            'qrCode' => $user->two_factor_secret !== null
                ? QrCode::format('svg')->size(240)->margin(1)->generate($totp->provisioningUri(config('app.name', 'SIPRAS'), $user->email, $user->two_factor_secret))
                : null,
            'recoveryCodes' => $user->two_factor_recovery_codes ?? [],
        ]);
    }

    public function enable(Request $request, TotpService $totp): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasTwoFactorEnabled()) {
            return redirect()->route('two-factor.show')->with('error', 'Autentikasi dua faktor sudah aktif.');
        }

        $user->forceFill([
            'two_factor_secret' => $totp->generateSecret(),
            'two_factor_recovery_codes' => $totp->generateRecoveryCodes(),
            'two_factor_confirmed_at' => null,
        ])->save();

        return redirect()->route('two-factor.show')->with('status', 'Pindai kode QR dengan aplikasi authenticator, lalu masukkan kode 6 digit untuk mengaktifkan.');
    }

    public function confirm(Request $request, TotpService $totp): RedirectResponse
    {
        $validated = $request->validate(['code' => ['required', 'string', 'size:6']]);
        $user = $request->user();

        if ($user->two_factor_secret === null) {
            return redirect()->route('two-factor.show')->with('error', 'Mulai pengaturan dua faktor terlebih dahulu.');
        }

        if (! $totp->verify($user->two_factor_secret, $validated['code'])) {
            throw ValidationException::withMessages(['code' => 'Kode autentikator tidak valid.']);
        }

        $user->forceFill(['two_factor_confirmed_at' => now()])->save();
        request()->session()->put(self::SESSION_KEY, $user->id);

        Activity::create([
            'user_id' => $user->id,
            'aktivitas' => 'Mengaktifkan autentikasi dua faktor',
            'referensi' => null,
        ]);

        return redirect()->route('two-factor.show')->with('status', 'Autentikasi dua faktor aktif.');
    }

    public function disable(Request $request): RedirectResponse
    {
        $validated = $request->validate(['password' => ['required', 'current_password']]);
        $user = $request->user();

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        Activity::create([
            'user_id' => $user->id,
            'aktivitas' => 'Menonaktifkan autentikasi dua faktor',
            'referensi' => null,
        ]);

        return redirect()->route('two-factor.show')->with('status', 'Autentikasi dua faktor dinonaktifkan.');
    }

    public function challenge(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if (! $user->hasTwoFactorEnabled() || $request->session()->get(self::SESSION_KEY) === $user->id) {
            return redirect()->route('dashboard');
        }

        return view('auth.two-factor-challenge');
    }

    public function verify(Request $request, TotpService $totp): RedirectResponse
    {
        $validated = $request->validate(['code' => ['required', 'string']]);
        $user = $request->user();

        if (! $user->hasTwoFactorEnabled()) {
            return redirect()->route('dashboard');
        }

        $normalized = strtoupper(trim($validated['code']));
        $recoveryCodes = collect($user->two_factor_recovery_codes ?? [])->map(fn (string $code): string => strtoupper($code));

        if ($totp->verify((string) $user->two_factor_secret, $validated['code'])) {
            $request->session()->put(self::SESSION_KEY, $user->id);

            return redirect()->intended(route('dashboard'));
        }

        if ($recoveryCodes->contains($normalized)) {
            $remaining = $recoveryCodes->reject(fn (string $code): bool => $code === $normalized)->values()->all();
            $user->forceFill(['two_factor_recovery_codes' => $remaining])->save();
            $request->session()->put(self::SESSION_KEY, $user->id);

            return redirect()->intended(route('dashboard'))->with('warning', 'Kode pemulihan terpakai. Sisa kode: '.count($remaining).'.');
        }

        throw ValidationException::withMessages(['code' => 'Kode tidak valid.']);
    }

    public static function clearSession(Request $request): void
    {
        $request->session()->forget(self::SESSION_KEY);
    }
}
