<?php

namespace App\Services;

use Illuminate\Http\Request;

class VisitorContextParser
{
    /**
     * Parse visitor telemetry from the incoming HTTP request and optional widget payload.
     *
     * @return array{
     *     country_code: ?string,
     *     device_type: string,
     *     os_name: ?string,
     *     browser_name: ?string,
     *     language: ?string,
     *     referrer_url: ?string,
     *     visitor_ip_hash: ?string
     * }
     */
    public function parse(Request $request, ?string $payloadLanguage = null, ?string $payloadReferrer = null): array
    {
        $userAgent = trim((string) $request->userAgent());

        return [
            'country_code' => $this->parseCountryCode($request),
            'device_type' => $this->parseDeviceType($userAgent),
            'os_name' => $this->parseOsName($userAgent),
            'browser_name' => $this->parseBrowserName($userAgent),
            'language' => $this->parseLanguage($payloadLanguage, $request->header('Accept-Language')),
            'referrer_url' => $this->sanitizeReferrer($payloadReferrer),
            'visitor_ip_hash' => $this->hashIp($request->ip()),
        ];
    }

    public function parseCountryCode(Request $request): ?string
    {
        $candidates = [
            $request->header('CF-IPCountry'),
            $request->header('X-AppEngine-Country'),
            $request->header('X-Country-Code'),
        ];

        foreach ($candidates as $candidate) {
            if (! is_string($candidate)) {
                continue;
            }

            $code = strtoupper(trim($candidate));
            if ($code === '' || in_array($code, ['XX', 'T1', 'ZZ'], true)) {
                continue;
            }

            if (preg_match('/^[A-Z]{2}$/', $code) === 1) {
                return $code;
            }
        }

        return null;
    }

    public function parseDeviceType(string $userAgent): string
    {
        if ($userAgent === '') {
            return 'unknown';
        }

        if (preg_match('/bot|crawl|spider|slurp|mediapartners|facebookexternalhit|bingpreview|lighthouse|headlesschrome|curl\/|wget\/|python-requests/i', $userAgent) === 1) {
            return 'bot';
        }

        if (preg_match('/ipad|tablet|playbook|silk|kindle/i', $userAgent) === 1) {
            return 'tablet';
        }

        if (preg_match('/android/i', $userAgent) === 1 && preg_match('/mobile/i', $userAgent) !== 1) {
            return 'tablet';
        }

        if (preg_match('/mobile|iphone|ipod|android|blackberry|iemobile|opera mini|windows phone/i', $userAgent) === 1) {
            return 'mobile';
        }

        if (preg_match('/windows|macintosh|mac os x|linux|x11|cros/i', $userAgent) === 1) {
            return 'desktop';
        }

        return 'unknown';
    }

    public function parseOsName(string $userAgent): ?string
    {
        if ($userAgent === '') {
            return null;
        }

        if (preg_match('/iphone|ipad|ipod/i', $userAgent) === 1) {
            return 'iOS';
        }

        if (preg_match('/android/i', $userAgent) === 1) {
            return 'Android';
        }

        if (preg_match('/windows phone/i', $userAgent) === 1) {
            return 'Windows Phone';
        }

        if (preg_match('/windows/i', $userAgent) === 1) {
            return 'Windows';
        }

        if (preg_match('/cros/i', $userAgent) === 1) {
            return 'ChromeOS';
        }

        if (preg_match('/macintosh|mac os x/i', $userAgent) === 1) {
            return 'macOS';
        }

        if (preg_match('/linux|ubuntu|x11/i', $userAgent) === 1) {
            return 'Linux';
        }

        return null;
    }

    public function parseBrowserName(string $userAgent): ?string
    {
        if ($userAgent === '') {
            return null;
        }

        if (preg_match('/edg(?:a|ios)?\/|edge\//i', $userAgent) === 1) {
            return 'Edge';
        }

        if (preg_match('/opr\/|opera/i', $userAgent) === 1) {
            return 'Opera';
        }

        if (preg_match('/samsungbrowser/i', $userAgent) === 1) {
            return 'Samsung Internet';
        }

        if (preg_match('/firefox|fxios/i', $userAgent) === 1) {
            return 'Firefox';
        }

        if (preg_match('/chrome|crios/i', $userAgent) === 1) {
            return 'Chrome';
        }

        if (preg_match('/safari/i', $userAgent) === 1) {
            return 'Safari';
        }

        if (preg_match('/msie|trident/i', $userAgent) === 1) {
            return 'Internet Explorer';
        }

        return null;
    }

    public function parseLanguage(?string $payloadLanguage, ?string $acceptLanguageHeader): ?string
    {
        $raw = null;

        if (is_string($payloadLanguage) && trim($payloadLanguage) !== '') {
            $raw = trim($payloadLanguage);
        } elseif (is_string($acceptLanguageHeader) && trim($acceptLanguageHeader) !== '') {
            $firstPart = explode(',', $acceptLanguageHeader)[0] ?? '';
            $raw = trim(explode(';', $firstPart)[0] ?? '');
        }

        if ($raw === null || $raw === '' || $raw === '*') {
            return null;
        }

        $sanitized = preg_replace('/[^A-Za-z0-9_-]/', '', $raw);
        if (! is_string($sanitized) || $sanitized === '') {
            return null;
        }

        return substr($sanitized, 0, 20);
    }

    public function sanitizeReferrer(?string $referrer): ?string
    {
        if (! is_string($referrer)) {
            return null;
        }

        $clean = trim(preg_replace('/[\x00-\x1F\x7F]+/', '', $referrer) ?? '');
        if ($clean === '') {
            return null;
        }

        $parts = parse_url($clean);
        if (! is_array($parts)) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = (string) ($parts['host'] ?? '');

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            return null;
        }

        return mb_substr($clean, 0, 500);
    }

    public function hashIp(?string $ip): ?string
    {
        if (! is_string($ip) || trim($ip) === '') {
            return null;
        }

        $salt = (string) config('app.key', 'helpkiwi');

        return hash('sha256', $salt.'|'.trim($ip));
    }
}
