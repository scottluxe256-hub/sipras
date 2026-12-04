<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class EmailNotifier
{
    public function send(User $recipient, string $subject, string $message, ?Notification $notification = null): void
    {
        if (! $recipient->notify_email_enabled) {
            return;
        }

        if (! filled($recipient->email) || ! filled(config('mail.from.address'))) {
            return;
        }

        try {
            Mail::raw($message, function ($mail) use ($recipient, $subject): void {
                $mail->to($recipient->email, $recipient->name)
                    ->subject($subject);
            });
        } catch (Throwable $exception) {
            Log::warning('Email notifikasi SIPRAS gagal dikirim.', [
                'user_id' => $recipient->id,
                'notification_id' => $notification?->id,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
