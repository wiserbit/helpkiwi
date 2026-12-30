<?php

namespace App\Http\Controllers;

use App\Models\Site;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class PublicSiteController extends Controller
{
    public function home(): View
    {
        return view('public.home', [
            'plans' => config('helpkiwi.plans', []),
            'liveSiteKey' => $this->resolvePublicWidgetSiteKey(),
        ]);
    }

    public function pricing(): View
    {
        return view('public.pricing', [
            'plans' => config('helpkiwi.plans', []),
            'liveSiteKey' => $this->resolvePublicWidgetSiteKey(),
        ]);
    }

    public function chatWidget(): View
    {
        return view('public.chat-widget', [
            'plans' => config('helpkiwi.plans', []),
            'liveSiteKey' => $this->resolvePublicWidgetSiteKey(),
        ]);
    }

    public function wordpress(): View
    {
        return view('public.platforms.wordpress', [
            'liveSiteKey' => $this->resolvePublicWidgetSiteKey(),
        ]);
    }

    public function shopify(): View
    {
        return view('public.platforms.shopify', [
            'liveSiteKey' => $this->resolvePublicWidgetSiteKey(),
        ]);
    }

    public function html(): View
    {
        return view('public.platforms.html', [
            'liveSiteKey' => $this->resolvePublicWidgetSiteKey(),
        ]);
    }

    public function docs(): View
    {
        return view('public.docs', [
            'liveSiteKey' => $this->resolvePublicWidgetSiteKey(),
        ]);
    }

    public function terms(): View
    {
        return view('public.terms', [
            'liveSiteKey' => $this->resolvePublicWidgetSiteKey(),
        ]);
    }

    public function privacy(): View
    {
        return view('public.privacy', [
            'liveSiteKey' => $this->resolvePublicWidgetSiteKey(),
        ]);
    }

    public function contact(): View
    {
        $supportEmail = (string) env('SUPPORT_EMAIL', 'support@helpkiwi.com');
        if (! str_contains($supportEmail, '@')) {
            $supportEmail = 'support@helpkiwi.com';
        }

        [$user, $domain] = explode('@', $supportEmail, 2);

        return view('public.contact', [
            'obfuscatedUser' => base64_encode($user),
            'obfuscatedDomain' => base64_encode($domain),
            'liveSiteKey' => $this->resolvePublicWidgetSiteKey(),
        ]);
    }

    public function sitemap(): Response
    {
        $base = rtrim((string) config('app.url'), '/');
        $today = now()->toDateString();

        $urls = [
            ['loc' => $base.'/', 'priority' => '1.0', 'changefreq' => 'weekly'],
            ['loc' => $base.'/chat-widget', 'priority' => '0.9', 'changefreq' => 'weekly'],
            ['loc' => $base.'/wordpress', 'priority' => '0.9', 'changefreq' => 'weekly'],
            ['loc' => $base.'/shopify', 'priority' => '0.9', 'changefreq' => 'weekly'],
            ['loc' => $base.'/html', 'priority' => '0.9', 'changefreq' => 'weekly'],
            ['loc' => $base.'/pricing', 'priority' => '0.9', 'changefreq' => 'weekly'],
            ['loc' => $base.'/docs', 'priority' => '0.9', 'changefreq' => 'weekly'],
            ['loc' => $base.'/help', 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => $base.'/contact', 'priority' => '0.5', 'changefreq' => 'monthly'],
            ['loc' => $base.'/terms', 'priority' => '0.3', 'changefreq' => 'yearly'],
            ['loc' => $base.'/privacy', 'priority' => '0.3', 'changefreq' => 'yearly'],
        ];

        foreach (HelpController::articles() as $article) {
            $urls[] = [
                'loc' => $base.'/help/'.$article['slug'],
                'priority' => '0.7',
                'changefreq' => 'monthly',
            ];
        }

        $xml = view('public.sitemap', [
            'urls' => $urls,
            'lastmod' => $today,
        ])->render();

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    public function robots(): Response
    {
        $base = rtrim((string) config('app.url'), '/');

        $content = implode("\n", [
            'User-agent: *',
            'Allow: /',
            'Disallow: /author/',
            'Disallow: /admin/',
            'Disallow: /dashboard',
            'Disallow: /login',
            'Disallow: /register',
            'Disallow: /api/',
            '',
            'Sitemap: '.$base.'/sitemap.xml',
            '',
        ]);

        return response($content, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    public static function resolvePublicWidgetSiteKey(): ?string
    {
        try {
            $fromAdmin = app(\App\Services\AiSettingsService::class)->resolved()['public_widget_site_key'] ?? null;
            if (is_string($fromAdmin) && trim($fromAdmin) !== '') {
                return trim($fromAdmin);
            }
        } catch (\Throwable) {
            // Fall through to config / site lookup
        }

        $configured = config('helpkiwi.public_widget_site_key');
        if (is_string($configured) && $configured !== '') {
            return $configured;
        }

        try {
            if (! Schema::hasTable('sites')) {
                return null;
            }

            $site = Site::query()
                ->where('status', 'active')
                ->where(function ($q) {
                    $q->where('primary_url', 'like', '%helpkiwi.com%')
                        ->orWhere('name', 'like', '%HelpKiwi%');
                })
                ->first();

            return $site?->site_key;
        } catch (\Throwable) {
            return null;
        }
    }
}
