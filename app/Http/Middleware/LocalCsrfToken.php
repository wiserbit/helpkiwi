<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Symfony\Component\HttpFoundation\Cookie;

class LocalCsrfToken extends ValidateCsrfToken
{
    public const COOKIE = 'HELPKIWI-XSRF-TOKEN';

    protected function newCookie($request, $config): Cookie
    {
        if (! app()->environment('local', 'testing')) {
            return parent::newCookie($request, $config);
        }

        // Local Laravel apps share cookies across ports.
        return new Cookie(
            self::COOKIE,
            $request->session()->token(),
            $this->availableAt(60 * $config['lifetime']),
            $config['path'],
            $config['domain'],
            $config['secure'],
            httpOnly: false,
            sameSite: $config['same_site'] ?? null,
            partitioned: $config['partitioned'] ?? false,
        );
    }
}
