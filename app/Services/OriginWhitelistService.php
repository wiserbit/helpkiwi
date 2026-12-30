<?php

namespace App\Services;

use App\Models\Site;
use Illuminate\Http\Request;

class OriginWhitelistService
{
    public function isAllowed(Site $site, Request $request): bool
    {
        $allowedDomains = $site->allowed_domains ?? [];

        if (! is_array($allowedDomains) || $allowedDomains === []) {
            return true;
        }

        $requestHost = $this->extractRequestHost($request);
        if ($requestHost === null) {
            return false;
        }

        foreach ($allowedDomains as $allowed) {
            if (! is_string($allowed)) {
                continue;
            }

            $normalizedAllowed = strtolower(trim($allowed, ". \t\n\r\0\x0B"));
            if ($normalizedAllowed === '') {
                continue;
            }

            if (str_starts_with($normalizedAllowed, '*.')) {
                $suffix = substr($normalizedAllowed, 1); // ".example.com"
                if (str_ends_with($requestHost, $suffix)) {
                    return true;
                }
            } elseif ($requestHost === $normalizedAllowed) {
                return true;
            }
        }

        return false;
    }

    public function extractRequestHost(Request $request): ?string
    {
        $header = $request->headers->get('Origin');
        if (! is_string($header) || trim($header) === '' || strtolower(trim($header)) === 'null') {
            $header = $request->headers->get('Referer');
        }

        if (! is_string($header) || trim($header) === '') {
            return null;
        }

        $host = parse_url(trim($header), PHP_URL_HOST);
        if (! is_string($host) || $host === '') {
            return null;
        }

        return strtolower(trim($host, '.'));
    }
}
