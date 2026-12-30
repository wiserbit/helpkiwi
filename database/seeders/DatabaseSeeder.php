<?php

namespace Database\Seeders;

use App\Models\AccountActivity;
use App\Models\Conversation;
use App\Models\KnowledgePage;
use App\Models\KnowledgeSnippet;
use App\Models\Lead;
use App\Models\Site;
use App\Models\UsageMonthly;
use App\Models\User;
use App\Services\TokenEstimator;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $tokens = app(TokenEstimator::class);

        $demoUser = User::query()->updateOrCreate(
            ['email' => 'demo@helpkiwi.com'],
            [
                'name' => 'Demo Owner',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'plan' => 'starter',
                'is_admin' => true,
            ]
        );

        $existingSite = Site::query()
            ->where('user_id', $demoUser->id)
            ->where('primary_url', 'https://helpkiwi.com')
            ->first();

        $site = Site::query()->updateOrCreate(
            [
                'user_id' => $demoUser->id,
                'primary_url' => 'https://helpkiwi.com',
            ],
            [
                'name' => 'HelpKiwi Demo',
                'site_key' => $existingSite?->site_key ?? Site::generateSiteKey(),
                'allowed_domains' => ['localhost', '127.0.0.1', 'helpkiwi.com'],
                'status' => 'active',
                'handoff_email' => 'demo@helpkiwi.com',
                'widget_settings' => [
                    'position' => 'bottom-right',
                    'accent_color' => '#2563EB',
                    'theme' => 'light',
                    'bubble_icon' => 'chat',
                    'greeting' => 'Hi! Ask me anything about HelpKiwi setup, pricing, or security.',
                    'starter_questions' => [
                        'How fast is the 1-line install?',
                        'What are the Free, Starter, and Pro limits?',
                        'How does Allowed Domains security work?',
                    ],
                    'tone' => 'friendly',
                ],
                'last_crawled_at' => now()->subHours(2),
            ]
        );

        // 3 realistic crawled knowledge_pages
        $pagesData = [
            [
                'url' => 'https://helpkiwi.com/',
                'title' => 'HelpKiwi — 60-Second AI Support Widget',
                'markdown_content' => "# HelpKiwi\n\nTurn any website into an accurate, no-hallucination AI support widget in 60 seconds.\n\n## How it works\n1. Paste your website URL to crawl and distill pages into clean Markdown.\n2. Customize your accent color, greeting, starter questions, and tone.\n3. Add one lightweight `<script>` tag under 15 KB gzipped.",
            ],
            [
                'url' => 'https://helpkiwi.com/pricing',
                'title' => 'Pricing — HelpKiwi',
                'markdown_content' => "# Pricing\n\n- **Free ($0/mo):** 1 site, up to 15 crawled pages, 100 AI replies/month, includes Powered by HelpKiwi badge.\n- **Starter ($9/mo):** 1 site, up to 50 crawled pages, 2,000 AI replies/month, badge removed.\n- **Pro ($29/mo):** 5 sites, up to 200 crawled pages/site, 10,000 AI replies/month, badge removed, weekly auto re-crawl.",
            ],
            [
                'url' => 'https://helpkiwi.com/docs',
                'title' => 'Install Guides & JS API — HelpKiwi',
                'markdown_content' => "# Installation\n\nPaste `<script src=\"https://helpkiwi.com/widget.js\" data-site=\"hk_...\" async></script>` right before `</body>`.\n\nWorks with HTML, WordPress, Shopify, Wix, Squarespace, Laravel, Vue, and React. Uses an isolated Shadow DOM so your CSS never breaks.",
            ],
        ];

        $totalTokens = 0;

        foreach ($pagesData as $p) {
            $tCount = $tokens->estimate($p['markdown_content']);
            $totalTokens += $tCount;

            KnowledgePage::query()->updateOrCreate(
                ['site_id' => $site->id, 'url' => $p['url']],
                [
                    'title' => $p['title'],
                    'markdown_content' => $p['markdown_content'],
                    'content_hash' => hash('sha256', $p['markdown_content']),
                    'token_count' => $tCount,
                    'enabled' => true,
                    'crawled_at' => now()->subHours(2),
                ]
            );
        }

        // 3 custom Q&A snippets
        $snippetsData = [
            [
                'question' => 'Does HelpKiwi support RTL languages like Hebrew and Arabic?',
                'answer' => 'Yes! HelpKiwi automatically detects Hebrew, Arabic, Persian, and Urdu per message and aligns the chat bubbles right-to-left with zero configuration.',
                'source' => 'manual',
            ],
            [
                'question' => 'What happens if I hit my monthly AI reply limit?',
                'answer' => 'Your widget never shows an error. It gracefully switches to email handoff mode so visitors can still send their questions straight to your inbox.',
                'source' => 'manual',
            ],
            [
                'question' => 'How do I prevent other websites from copying my script tag?',
                'answer' => 'Add your exact domains to Allowed Domains in Security & Embed. Every API request checks the browser Origin header and rejects unauthorized domains with HTTP 403.',
                'source' => 'teach',
            ],
        ];

        foreach ($snippetsData as $s) {
            $tCount = $tokens->estimate($s['question']."\n".$s['answer']);
            $totalTokens += $tCount;

            KnowledgeSnippet::query()->updateOrCreate(
                ['site_id' => $site->id, 'question' => $s['question']],
                [
                    'answer' => $s['answer'],
                    'source' => $s['source'],
                    'enabled' => true,
                    'token_count' => $tCount,
                ]
            );
        }

        $site->update(['token_count' => $totalTokens]);

        // Conversation 1: Answered
        if (! $site->conversations()->where('visitor_session_id', 'demo-session-answered')->exists()) {
            $answeredConv = Conversation::query()->create([
                'site_id' => $site->id,
                'visitor_session_id' => 'demo-session-answered',
                'page_url' => 'https://helpkiwi.com/pricing',
                'page_title' => 'Pricing — HelpKiwi',
                'has_unanswered' => false,
                'has_lead' => false,
                'last_message_at' => now()->subMinutes(45),
            ]);

            $answeredConv->messages()->createMany([
                [
                    'role' => 'user',
                    'content' => 'Does the Starter plan remove the Powered by HelpKiwi badge?',
                    'unanswered' => false,
                ],
                [
                    'role' => 'assistant',
                    'content' => 'Yes! The **Starter ($9/mo)** plan removes the Powered by HelpKiwi badge and includes 1 site, up to 50 crawled pages, and 2,000 AI replies per month.',
                    'unanswered' => false,
                ],
            ]);
        }

        // Conversation 2: Unanswered + Lead with 3-bullet AI summary
        if (! $site->conversations()->where('visitor_session_id', 'demo-session-unanswered-lead')->exists()) {
            $leadConv = Conversation::query()->create([
                'site_id' => $site->id,
                'visitor_session_id' => 'demo-session-unanswered-lead',
                'page_url' => 'https://helpkiwi.com/docs',
                'page_title' => 'Install Guides & JS API — HelpKiwi',
                'has_unanswered' => true,
                'has_lead' => true,
                'last_message_at' => now()->subMinutes(15),
            ]);

            $leadConv->messages()->createMany([
                [
                    'role' => 'user',
                    'content' => 'Do you offer annual agency discounts for managing 20+ client websites?',
                    'unanswered' => false,
                ],
                [
                    'role' => 'assistant',
                    'content' => 'I don\'t have details about custom agency volume discounts in my knowledge base yet. Please leave your email below and our team will follow up directly!',
                    'unanswered' => true,
                ],
            ]);

            Lead::query()->create([
                'site_id' => $site->id,
                'conversation_id' => $leadConv->id,
                'visitor_email' => 'maya@brightstudio.io',
                'visitor_name' => 'Maya Lin',
                'message' => 'We run a Shopify agency with ~25 client stores and would love annual agency pricing.',
                'ai_summary' => "- Visitor Maya Lin represents a Shopify agency managing ~25 client stores.\n- Asked about annual volume discounts beyond the 5-site Pro plan.\n- Requested direct email follow-up with custom agency pricing options.",
                'emailed_at' => now()->subMinutes(14),
            ]);
        }

        // Current-month usage_monthly
        UsageMonthly::query()->updateOrCreate(
            [
                'site_id' => $site->id,
                'year_month' => now()->format('Y-m'),
            ],
            [
                'ai_replies' => 142,
                'prompt_tokens' => 48200,
                'completion_tokens' => 11450,
            ]
        );

        // Seed realistic account activities for demo user if none exist yet
        if (! AccountActivity::query()->where('user_id', $demoUser->id)->exists()) {
            $seedActivities = [
                [
                    'event' => 'site.created',
                    'outcome' => 'succeeded',
                    'title' => "Created site \"{$site->name}\"",
                    'summary' => "Added {$site->primary_url} with 3 allowed domain(s).",
                    'metadata' => [
                        'primary_url' => $site->primary_url,
                        'allowed_domains' => $site->allowed_domains,
                    ],
                    'created_at' => now()->subDays(2),
                ],
                [
                    'event' => 'kb.crawled',
                    'outcome' => 'succeeded',
                    'title' => "Crawled Knowledge Base for \"{$site->name}\"",
                    'summary' => "Indexed 3 page(s) ({$totalTokens} total tokens).",
                    'metadata' => [
                        'pages_crawled' => 3,
                        'token_count' => $totalTokens,
                    ],
                    'created_at' => now()->subDays(1)->subHours(4),
                ],
                [
                    'event' => 'snippet.created',
                    'outcome' => 'succeeded',
                    'title' => "Created Q&A snippet for \"{$site->name}\"",
                    'summary' => 'Does HelpKiwi support RTL languages like Hebrew and Arabic?',
                    'metadata' => [
                        'source' => 'manual',
                    ],
                    'created_at' => now()->subHours(18),
                ],
                [
                    'event' => 'site.widget_updated',
                    'outcome' => 'succeeded',
                    'title' => "Updated widget settings for \"{$site->name}\"",
                    'summary' => 'Saved widget appearance, greeting, and starter questions.',
                    'metadata' => [
                        'theme' => 'light',
                        'position' => 'bottom-right',
                        'accent_color' => '#2563EB',
                    ],
                    'created_at' => now()->subHours(5),
                ],
                [
                    'event' => 'plan.changed',
                    'outcome' => 'succeeded',
                    'title' => 'Changed plan to Starter',
                    'summary' => 'Switched account plan from free to starter.',
                    'metadata' => [
                        'from_plan' => 'free',
                        'to_plan' => 'starter',
                    ],
                    'created_at' => now()->subHours(2),
                ],
            ];

            foreach ($seedActivities as $entry) {
                AccountActivity::query()->create([
                    'user_id' => $demoUser->id,
                    'site_id' => $entry['event'] === 'plan.changed' ? null : $site->id,
                    'site_name' => $entry['event'] === 'plan.changed' ? null : $site->name,
                    'event' => $entry['event'],
                    'outcome' => $entry['outcome'],
                    'title' => $entry['title'],
                    'summary' => $entry['summary'],
                    'metadata' => $entry['metadata'],
                    'ip_address' => '127.0.0.1',
                    'created_at' => $entry['created_at'],
                ]);
            }
        }
    }
}
