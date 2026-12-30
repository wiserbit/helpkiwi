<?php

namespace App\Services;

use Closure;
use InvalidArgumentException;

class SsrfUrlValidator
{
    private const BLOCKED_IPV4_CIDRS = [
        ['0.0.0.0', 8],          // Current network
        ['10.0.0.0', 8],         // Private RFC1918
        ['100.64.0.0', 10],      // Carrier-grade NAT
        ['127.0.0.0', 8],        // Loopback
        ['169.254.0.0', 16],     // Link-local / Cloud metadata
        ['172.16.0.0', 12],      // Private RFC1918
        ['192.0.0.0', 24],       // IETF protocol assignments
        ['192.0.2.0', 24],       // TEST-NET-1
        ['192.168.0.0', 16],     // Private RFC1918
        ['198.18.0.0', 15],      // Benchmarking
        ['198.51.100.0', 24],    // TEST-NET-2
        ['203.0.113.0', 24],     // TEST-NET-3
        ['224.0.0.0', 4],        // Multicast
        ['240.0.0.0', 4],        // Reserved / Broadcast
    ];

    private const BLOCKED_IPV6_CIDRS = [
        ['::', 128],             // Unspecified
        ['::1', 128],            // Loopback
        ['fc00::', 7],           // Unique local (ULA)
        ['fe80::', 10],          // Link-local
        ['ff00::', 8],           // Multicast
        ['2001:db8::', 32],      // Documentation
    ];

    private ?Closure $dnsResolver;

    /**
     * @param  (callable(string): list<string>)|null  $dnsResolver
     */
    public function __construct(?callable $dnsResolver = null)
    {
        $this->dnsResolver = $dnsResolver !== null ? Closure::fromCallable($dnsResolver) : null;
    }

    /**
     * @return array{valid: bool, error: ?string, url: ?string, ips: list<string>}
     */
    public function validate(string $url): array
    {
        $trimmed = trim($url);
        if ($trimmed === '') {
            return $this->fail('URL cannot be empty.');
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts)) {
            return $this->fail('Malformed URL.');
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (! in_array($scheme, ['http', 'https'], true)) {
            return $this->fail('Only http and https URLs are allowed.');
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            return $this->fail('URLs with embedded credentials are not allowed.');
        }

        $rawHost = (string) ($parts['host'] ?? '');
        if ($rawHost === '') {
            return $this->fail('URL must include a valid host.');
        }

        $host = strtolower(trim($rawHost, '[]'));
        $hostWithoutTrailingDot = rtrim($host, '.');

        if ($hostWithoutTrailingDot === '') {
            return $this->fail('URL must include a valid host.');
        }

        if ($this->allowsLocalLoopback($hostWithoutTrailingDot)) {
            return [
                'valid' => true,
                'error' => null,
                'url' => $trimmed,
                'ips' => ['127.0.0.1'],
            ];
        }

        if (
            $hostWithoutTrailingDot === 'localhost'
            || str_ends_with($hostWithoutTrailingDot, '.localhost')
            || str_ends_with($hostWithoutTrailingDot, '.local')
            || str_ends_with($hostWithoutTrailingDot, '.internal')
        ) {
            return $this->fail('Local and internal hostnames are not allowed.');
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            if ($this->isBlockedIp($host)) {
                return $this->fail('Target IP address is in a blocked private or reserved range.');
            }

            return [
                'valid' => true,
                'error' => null,
                'url' => $trimmed,
                'ips' => [$host],
            ];
        }

        $ips = $this->resolveHost($hostWithoutTrailingDot);
        if ($ips === []) {
            return $this->fail('Unable to resolve target hostname.');
        }

        foreach ($ips as $ip) {
            if (! is_string($ip) || filter_var($ip, FILTER_VALIDATE_IP) === false || $this->isBlockedIp($ip)) {
                return $this->fail('Resolved IP address is in a blocked private or reserved range.');
            }
        }

        return [
            'valid' => true,
            'error' => null,
            'url' => $trimmed,
            'ips' => array_values(array_unique($ips)),
        ];
    }

    public function isSafe(string $url): bool
    {
        return $this->validate($url)['valid'];
    }

    private function allowsLocalLoopback(string $host): bool
    {
        if (! in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
            return false;
        }

        return function_exists('app')
            && app()->bound('env')
            && app()->environment('local')
            && (bool) config('helpkiwi.crawler.allow_local_crawl', false);
    }

    /**
     * @throws InvalidArgumentException
     */
    public function assertSafe(string $url): string
    {
        $result = $this->validate($url);

        if (! $result['valid'] || $result['url'] === null) {
            throw new InvalidArgumentException($result['error'] ?? 'URL failed SSRF validation.');
        }

        return $result['url'];
    }

    public function isBlockedIp(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            foreach (self::BLOCKED_IPV4_CIDRS as [$network, $prefix]) {
                if ($this->ipMatchesCidr($ip, $network, $prefix)) {
                    return true;
                }
            }

            return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false) {
            // Check IPv4-mapped IPv6 addresses (::ffff:a.b.c.d)
            $packed = @inet_pton($ip);
            if ($packed !== false && strlen($packed) === 16) {
                $v4MappedPrefix = "\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\xff\xff";
                if (substr($packed, 0, 12) === $v4MappedPrefix) {
                    $embeddedIpv4 = inet_ntop(substr($packed, 12, 4));
                    if ($embeddedIpv4 !== false && $this->isBlockedIp($embeddedIpv4)) {
                        return true;
                    }
                }
            }

            foreach (self::BLOCKED_IPV6_CIDRS as [$network, $prefix]) {
                if ($this->ipMatchesCidr($ip, $network, $prefix)) {
                    return true;
                }
            }

            return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
        }

        return true;
    }

    /**
     * @return list<string>
     */
    protected function resolveHost(string $host): array
    {
        if ($this->dnsResolver !== null) {
            $resolved = ($this->dnsResolver)($host);

            return is_array($resolved) ? array_values($resolved) : [];
        }

        $ips = [];
        $records = @dns_get_record($host, DNS_A | DNS_AAAA);

        if (is_array($records)) {
            foreach ($records as $record) {
                if (isset($record['ip']) && is_string($record['ip'])) {
                    $ips[] = $record['ip'];
                }
                if (isset($record['ipv6']) && is_string($record['ipv6'])) {
                    $ips[] = $record['ipv6'];
                }
            }
        }

        if ($ips === []) {
            $ipv4s = @gethostbynamel($host);
            if (is_array($ipv4s)) {
                $ips = $ipv4s;
            }
        }

        return array_values(array_unique($ips));
    }

    protected function ipMatchesCidr(string $ip, string $network, int $prefixLength): bool
    {
        $ipBin = @inet_pton($ip);
        $netBin = @inet_pton($network);

        if ($ipBin === false || $netBin === false || strlen($ipBin) !== strlen($netBin)) {
            return false;
        }

        $fullBytes = intdiv($prefixLength, 8);
        $remainingBits = $prefixLength % 8;

        if ($fullBytes > 0 && substr($ipBin, 0, $fullBytes) !== substr($netBin, 0, $fullBytes)) {
            return false;
        }

        if ($remainingBits === 0) {
            return true;
        }

        $mask = (0xFF << (8 - $remainingBits)) & 0xFF;

        return (ord($ipBin[$fullBytes]) & $mask) === (ord($netBin[$fullBytes]) & $mask);
    }

    /**
     * @return array{valid: false, error: string, url: null, ips: list<string>}
     */
    private function fail(string $error): array
    {
        return [
            'valid' => false,
            'error' => $error,
            'url' => null,
            'ips' => [],
        ];
    }
}
