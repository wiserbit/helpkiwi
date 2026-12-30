<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_homepage_renders_live_demo_and_core_sections(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('10-Second Live URL Demo')
            ->assertSee('Build My Widget')
            ->assertSee('Paste URL')
            ->assertSee('Simple, transparent pricing')
            ->assertSee('data-appearance-menu', false)
            ->assertSee('data-appearance-option="system"', false)
            ->assertSee('data-appearance-option="light"', false)
            ->assertSee('data-appearance-option="dark"', false)
            ->assertSee('System')
            ->assertSee('Light')
            ->assertSee('Dark')
            ->assertSee('theme-success', false);
    }

    public function test_pricing_page_and_plans_permanent_redirect_work(): void
    {
        $this->get('/pricing')
            ->assertOk()
            ->assertSee('$0')
            ->assertSee('$9')
            ->assertSee('$29')
            ->assertSee('Full Feature Comparison');

        $this->get('/plans')
            ->assertStatus(301)
            ->assertRedirect('/pricing');
    }

    public function test_docs_and_legal_pages_render(): void
    {
        $this->get('/docs')
            ->assertOk()
            ->assertSee('window.HelpKiwi')
            ->assertSee('WordPress')
            ->assertSee('Shopify');

        $this->get('/terms')
            ->assertOk()
            ->assertSee('Terms of Service');

        $this->get('/privacy')
            ->assertOk()
            ->assertSee('Privacy Policy');
    }

    public function test_help_center_index_search_and_article_pages_work(): void
    {
        $this->get('/help')
            ->assertOk()
            ->assertSee('Help Center')
            ->assertSee('Install HelpKiwi on any website in 60 seconds');

        $this->get('/help?q=allowed+domains')
            ->assertOk()
            ->assertSee('Protecting your widget with Allowed Domains');

        $this->get('/help/no-hallucination-and-one-click-teach')
            ->assertOk()
            ->assertSee('1-Click Teach');

        $this->get('/help/non-existent-article-slug')
            ->assertNotFound();
    }

    public function test_contact_page_uses_anti_scraper_reveal_with_no_raw_mailto(): void
    {
        $response = $this->get('/contact');

        $response->assertOk()
            ->assertSee('Reveal Support Email')
            ->assertSee('data-reveal-email', false)
            ->assertDontSee('mailto:', false);
    }

    public function test_sitemap_xml_and_robots_txt_are_valid(): void
    {
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<urlset', false)
            ->assertSee('/pricing', false)
            ->assertSee('/help/getting-started-install-widget', false);

        $this->get('/robots.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('Disallow: /author/')
            ->assertSee('Sitemap:');
    }
}
