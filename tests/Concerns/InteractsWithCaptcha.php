<?php

namespace Tests\Concerns;

trait InteractsWithCaptcha
{
    /**
     * @return array<string, string>
     */
    protected function captchaSession(string $answer = 'AbCde'): array
    {
        return [
            'auth_captcha_hash' => hash_hmac('sha256', $answer, (string) config('app.key')),
        ];
    }
}
