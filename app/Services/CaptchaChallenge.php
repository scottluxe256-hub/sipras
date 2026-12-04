<?php

namespace App\Services;

class CaptchaChallenge
{
    private const SESSION_KEY = 'auth_captcha_hash';

    public function issue(): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';
        $characters = [
            $alphabet[random_int(0, 25)],
            $alphabet[random_int(26, 51)],
        ];

        for ($index = 0; $index < 3; $index++) {
            $characters[] = $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        shuffle($characters);
        $answer = implode('', $characters);
        session([self::SESSION_KEY => hash_hmac('sha256', $answer, (string) config('app.key'))]);

        return 'data:image/svg+xml;base64,'.base64_encode($this->svg($characters));
    }

    public function matches(string $answer): bool
    {
        $storedHash = session(self::SESSION_KEY);

        return is_string($storedHash)
            && hash_equals($storedHash, hash_hmac('sha256', $answer, (string) config('app.key')));
    }

    public function forget(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    /**
     * @param  list<string>  $characters
     */
    private function svg(array $characters): string
    {
        $text = '';

        foreach ($characters as $index => $character) {
            $x = 24 + ($index * 30);
            $y = random_int(36, 52);
            $rotation = random_int(-12, 12);
            $escapedCharacter = htmlspecialchars($character, ENT_QUOTES | ENT_XML1, 'UTF-8');
            $color = dechex(random_int(35, 95)).'5a9a';
            $text .= '<text x="'.$x.'" y="'.$y.'" transform="rotate('.$rotation.' '.$x.' '.$y.')" fill="#'.$color.'" font-family="Verdana,sans-serif" font-size="27" font-weight="700">'.$escapedCharacter.'</text>';
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" width="174" height="68" viewBox="0 0 174 68"><rect width="174" height="68" rx="8" fill="#fff8dc"/><path d="M5 18 Q45 44 90 14 T170 44 M8 55 Q50 24 100 55 T170 20" fill="none" stroke="#d8c781" stroke-width="2"/>'.$text.'</svg>';
    }
}
