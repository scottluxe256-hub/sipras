<?php

namespace App\Http\Requests\Auth;

use App\Models\Activity;
use App\Models\User;
use App\Services\CaptchaChallenge;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'captcha' => ['required', 'string', 'size:5', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! is_string($value) || ! app(CaptchaChallenge::class)->matches($value)) {
                    $fail('Kode captcha tidak sesuai. Silakan coba kode yang baru.');
                }
            }],
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'identifier.required' => 'NIS, NIP, atau email wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ];
    }

    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();
        app(CaptchaChallenge::class)->forget();

        $identifier = trim((string) $this->input('identifier'));
        $password = (string) $this->input('password');

        if ($identifier === '' || $password === '') {
            throw ValidationException::withMessages([
                'identifier' => 'NIS, NIP, atau email wajib diisi.',
            ]);
        }

        $user = filter_var($identifier, FILTER_VALIDATE_EMAIL)
            ? User::query()->where('email', Str::lower($identifier))->first()
            : User::query()
                ->where('nis', $identifier)
                ->whereIn('role', ['user', 'siswa'])
                ->first()
                ?? User::query()->where('nip', $identifier)->where('role', 'guru')->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            RateLimiter::hit($this->throttleKey());
            $this->recordFailedAttempt($identifier);

            throw ValidationException::withMessages([
                'identifier' => 'NIS, NIP, email, atau password tidak sesuai.',
            ]);
        }

        if ($user->status === 'nonaktif' || $user->status === 'inactive') {
            $this->recordFailedAttempt($identifier, 'akun nonaktif');

            throw ValidationException::withMessages([
                'identifier' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi administrator.',
            ]);
        }

        if (! Auth::attempt(['email' => $user->email, 'password' => $password])) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'identifier' => 'NIS, NIP, email, atau password tidak sesuai.',
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'identifier' => 'NIS, NIP, email, atau password tidak sesuai.',
        ]);
    }

    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('identifier')).'|'.$this->ip());
    }

    private function recordFailedAttempt(string $identifier, ?string $reason = null): void
    {
        Activity::create([
            'user_id' => null,
            'aktivitas' => 'Percobaan login gagal'.($reason !== null ? ' ('.$reason.')' : '').' dari IP '.$this->ip(),
            'referensi' => Str::limit($identifier, 60),
        ]);
    }
}
