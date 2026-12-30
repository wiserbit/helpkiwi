<?php

namespace Tests\Unit;

use App\Services\SsrfUrlValidator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SsrfUrlValidatorTest extends TestCase
{
    #[DataProvider('blockedUrlProvider')]
    public function test_it_blocks_unsafe_urls_and_ip_literals(string $url): void
    {
        $validator = new SsrfUrlValidator(fn (string $host): array => ['93.184.216.34']);

        $this->assertFalse($validator->isSafe($url), "Expected URL to be blocked: {$url}");

        $this->expectException(InvalidArgumentException::class);
        $validator->assertSafe($url);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function blockedUrlProvider(): array
    {
        return [
            'file scheme' => ['file:///etc/passwd'],
            'ftp scheme' => ['ftp://example.com/file.txt'],
            'gopher scheme' => ['gopher://example.com/1'],
            'javascript scheme' => ['javascript:alert(1)'],
            'empty url' => [''],
            'embedded credentials' => ['https://user:pass@example.com'],
            'localhost' => ['http://localhost/admin'],
            'subdomain localhost' => ['http://api.localhost/v1'],
            'dot local' => ['http://printer.local/'],
            'dot internal' => ['http://metadata.google.internal/'],
            'loopback ipv4' => ['http://127.0.0.1/'],
            'loopback ipv4 alt' => ['http://127.0.1.5:8080/'],
            'private 10.x' => ['http://10.0.0.1/'],
            'private 172.16.x' => ['http://172.16.5.4/'],
            'private 172.31.x' => ['http://172.31.255.254/'],
            'private 192.168.x' => ['http://192.168.1.10/'],
            'cloud metadata link-local' => ['http://169.254.169.254/latest/meta-data/'],
            'zero network' => ['http://0.0.0.0/'],
            'multicast ipv4' => ['http://224.0.0.1/'],
            'broadcast ipv4' => ['http://255.255.255.255/'],
            'ipv6 loopback' => ['http://[::1]/'],
            'ipv6 ula fc00' => ['http://[fc00::1]/'],
            'ipv6 ula fd00' => ['http://[fd12:3456:789a::1]/'],
            'ipv6 link-local' => ['http://[fe80::1]/'],
            'ipv4-mapped ipv6 loopback' => ['http://[::ffff:127.0.0.1]/'],
            'ipv4-mapped ipv6 metadata' => ['http://[::ffff:169.254.169.254]/'],
        ];
    }

    public function test_it_blocks_hostnames_resolving_to_private_or_mixed_ips(): void
    {
        $privateResolver = new SsrfUrlValidator(fn (string $host): array => ['10.20.30.40']);
        $this->assertFalse($privateResolver->isSafe('https://evil.example.com'));

        $mixedResolver = new SsrfUrlValidator(fn (string $host): array => ['93.184.216.34', '169.254.169.254']);
        $this->assertFalse($mixedResolver->isSafe('https://rebind.example.com'));

        $unresolvable = new SsrfUrlValidator(fn (string $host): array => []);
        $this->assertFalse($unresolvable->isSafe('https://nonexistent.example.com'));
    }

    public function test_it_allows_public_http_and_https_urls(): void
    {
        $validator = new SsrfUrlValidator(fn (string $host): array => ['93.184.216.34', '2606:2800:220:1:248:1893:25c8:1946']);

        $result = $validator->validate('https://example.com/pricing');

        $this->assertTrue($result['valid']);
        $this->assertNull($result['error']);
        $this->assertSame('https://example.com/pricing', $result['url']);
        $this->assertSame(['93.184.216.34', '2606:2800:220:1:248:1893:25c8:1946'], $result['ips']);

        $this->assertTrue($validator->isSafe('http://93.184.216.34/docs'));
        $this->assertTrue($validator->isSafe('https://[2606:2800:220:1:248:1893:25c8:1946]/docs'));
    }
}
