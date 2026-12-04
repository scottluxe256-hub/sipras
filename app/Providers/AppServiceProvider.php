<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\View\View as ViewInstance;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        RateLimiter::for('public', function (Request $request): Limit {
            return Limit::perMinute(300)->by('public-ip:'.$request->ip());
        });

        RateLimiter::for('login', function (Request $request): array {
            $identifier = Str::lower((string) $request->input('identifier', $request->input('email', '')));

            return [
                Limit::perMinute(60)->by('login-ip:'.$request->ip()),
                Limit::perMinute(10)->by('login-identity:'.$request->ip().':'.hash('sha256', $identifier)),
            ];
        });

        RateLimiter::for('password-reset', function (Request $request): array {
            $email = Str::lower((string) $request->input('email', ''));

            return [
                Limit::perMinute(10)->by('password-reset-ip:'.$request->ip()),
                Limit::perMinute(3)->by('password-reset-email:'.$request->ip().':'.hash('sha256', $email)),
            ];
        });

        RateLimiter::for('complaints', function (Request $request): array {
            return [
                Limit::perMinute(5)->by('complaints-user:'.$request->user()->id),
                Limit::perMinute(60)->by('complaints-ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('authenticated', function (Request $request): Limit {
            return Limit::perMinute(120)->by('authenticated-user:'.$request->user()->id);
        });

        RateLimiter::for('api', function (Request $request): Limit {
            return Limit::perMinute(120)->by('api-ip:'.$request->ip());
        });

        RateLimiter::for('reports', function (Request $request): Limit {
            return Limit::perMinute(8)->by('reports-user:'.$request->user()->id);
        });

        View::composer(['layouts.admin', 'layouts.guru', 'layouts.user', 'notifications.index', 'components.notifications-dropdown'], function (ViewInstance $view): void {
            $user = Auth::user();

            $view->with([
                'recentNotifications' => $user?->notifications()->latest()->take(5)->get() ?? collect(),
                'unreadNotificationCount' => $user?->notifications()->whereNull('dibaca_pada')->count() ?? 0,
            ]);
        });

        ResetPassword::toMailUsing(function (mixed $notifiable, string $token): MailMessage {
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));

            return (new MailMessage)
                ->subject('Atur Ulang Kata Sandi SIPRAS')
                ->line('Halo,')
                ->line('Kami menerima permintaan atur ulang kata sandi untuk akun SIPRAS '.$notifiable->getEmailForPasswordReset().'.')
                ->action('Atur Ulang Kata Sandi', $url)
                ->line('Tautan ini berakhir umur dalam '.config('auth.passwords.users.expire').' menit.')
                ->line('Jika Anda tidak meminta hal ini, tidak ada tindakan lebih lanjut diperlukan.');
        });
    }
}
