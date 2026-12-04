<?php

namespace App\Support;

final class PrivateFilePath
{
    public static function isSafe(?string $path): bool
    {
        if (! is_string($path) || $path === '') {
            return false;
        }

        if (str_contains($path, "\0")
            || str_contains($path, '\\')
            || str_starts_with($path, '/')
            || preg_match('/^[A-Za-z]:/', $path) === 1
            || preg_match('/(?:^|\/)\.{1,2}(?:\/|$)/', $path) === 1) {
            return false;
        }

        $segments = explode('/', $path);

        return ! in_array('', $segments, true)
            && count($segments) === count(array_filter($segments, fn (string $segment): bool => trim($segment) !== ''))
            && ! preg_match('/[\x00-\x1F\x7F]/', $path);
    }
}
