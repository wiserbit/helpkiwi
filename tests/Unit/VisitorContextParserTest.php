<?php

namespace Tests\Unit;

use App\Services\VisitorContextParser;
use Illuminate\Http\Request;
use Tests\TestCase;

class VisitorContextParserTest extends TestCase
{
    public function test_parses_desktop_chrome_macos_with_cloudflare_country_and_payload_fields(): void
    {
        $parser = new VisitorContextParser;

        $request = Request::create('/api/widget/hb_test/chat', 'POST', [], [], [], [
            'REMOTE_ADDR' => '203.0.113.42',
            'HTTP_USER_AGENT' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
            'HTTP_CF_IPCOUNTRY' => 'us',
            'HTTP_ACCEPT_LANGUAGE' => 'fr-FR,fr;q=0.9',
        ]);

        $result = $parser->parse(
            $request,
            payloadLanguage: 'en-US',
            payloadReferrer: 'https://www.google.com/search?q=helpkiwi',
        );

        $this->assertSame('US', $result['country_code']);
        $this->assertSame('desktop', $result['device_type']);
        $this->assertSame('macOS', $result['os_name']);
        $this->assertSame('Chrome', $result['browser_name']);
        $this->assertSame('en-US', $result['language']);
        $this->assertSame('https://www.google.com/search?q=helpkiwi', $result['referrer_url']);
        $this->assertIsString($result['visitor_ip_hash']);
        $this->assertSame(64, strlen($result['visitor_ip_hash']));
        $this->assertNotSame('203.0.113.42', $result['visitor_ip_hash']);
    }

    public function test_parses_mobile_ios_safari_and_accept_language_fallback(): void
    {
        $parser = new VisitorContextParser;

        $request = Request::create('/api/widget/hb_test/chat', 'POST', [], [], [], [
            'REMOTE_ADDR' => '198.51.100.7',
            'HTTP_USER_AGENT' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_4 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.4 Mobile/15E148 Safari/604.1',
            'HTTP_X_COUNTRY_CODE' => 'IL',
            'HTTP_ACCEPT_LANGUAGE' => 'he-IL,he;q=0.9,en-US;q=0.8',
        ]);

        $result = $parser->parse($request);

        $this->assertSame('IL', $result['country_code']);
        $this->assertSame('mobile', $result['device_type']);
        $this->assertSame('iOS', $result['os_name']);
        $this->assertSame('Safari', $result['browser_name']);
        $this->assertSame('he-IL', $result['language']);
        $this->assertNull($result['referrer_url']);
    }

    public function test_parses_tablet_edge_firefox_bot_and_unknown_agents(): void
    {
        $parser = new VisitorContextParser;

        $ipadUa = 'Mozilla/5.0 (iPad; CPU OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1';
        $this->assertSame('tablet', $parser->parseDeviceType($ipadUa));
        $this->assertSame('iOS', $parser->parseOsName($ipadUa));
        $this->assertSame('Safari', $parser->parseBrowserName($ipadUa));

        $androidTabletUa = 'Mozilla/5.0 (Linux; Android 13; SM-X700) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36';
        $this->assertSame('tablet', $parser->parseDeviceType($androidTabletUa));
        $this->assertSame('Android', $parser->parseOsName($androidTabletUa));
        $this->assertSame('Chrome', $parser->parseBrowserName($androidTabletUa));

        $edgeUa = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36 Edg/126.0.0.0';
        $this->assertSame('desktop', $parser->parseDeviceType($edgeUa));
        $this->assertSame('Windows', $parser->parseOsName($edgeUa));
        $this->assertSame('Edge', $parser->parseBrowserName($edgeUa));

        $firefoxUa = 'Mozilla/5.0 (X11; Ubuntu; Linux x86_64; rv:127.0) Gecko/20100101 Firefox/127.0';
        $this->assertSame('desktop', $parser->parseDeviceType($firefoxUa));
        $this->assertSame('Linux', $parser->parseOsName($firefoxUa));
        $this->assertSame('Firefox', $parser->parseBrowserName($firefoxUa));

        $botUa = 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)';
        $this->assertSame('bot', $parser->parseDeviceType($botUa));

        $this->assertSame('unknown', $parser->parseDeviceType(''));
        $this->assertNull($parser->parseOsName(''));
        $this->assertNull($parser->parseBrowserName(''));
    }

    public function test_ignores_invalid_country_codes_and_sanitizes_referrer_and_language(): void
    {
        $parser = new VisitorContextParser;

        $request = Request::create('/api/widget/hb_test/chat', 'POST', [], [], [], [
            'HTTP_CF_IPCOUNTRY' => 'XX',
            'HTTP_X_APPENGINE_COUNTRY' => 'T1',
            'HTTP_X_COUNTRY_CODE' => 'GB',
        ]);

        $this->assertSame('GB', $parser->parseCountryCode($request));

        $invalidCountryRequest = Request::create('/api/widget/hb_test/chat', 'POST', [], [], [], [
            'HTTP_CF_IPCOUNTRY' => 'XX',
            'HTTP_X_APPENGINE_COUNTRY' => 'INVALID',
        ]);
        $this->assertNull($parser->parseCountryCode($invalidCountryRequest));

        $this->assertNull($parser->sanitizeReferrer('javascript:alert(1)'));
        $this->assertNull($parser->sanitizeReferrer('data:text/html,<h1>x</h1>'));
        $this->assertNull($parser->sanitizeReferrer('not-a-url'));

        $longUrl = 'https://example.com/'.str_repeat('a', 600);
        $this->assertSame(500, mb_strlen((string) $parser->sanitizeReferrer($longUrl)));

        $this->assertSame('en-US-x-123456789012', $parser->parseLanguage('en-US-x-12345678901234567890!!', null));
    }
}
