<?php

namespace Database\Seeders;

use App\Models\Site;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DemoHeavyLoadSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::where('email', 'demo@helpkiwi.com')->firstOrFail();

        $extraSitesSpec = [
            ['name' => 'ShopNova Storefront (Heavy Load)', 'url' => 'https://shopnova.example.com', 'status' => 'active', 'convs' => 1600, 'pages' => 48, 'snippets' => 24, 'accent' => '#2563EB', 'theme' => 'auto'],
            ['name' => 'CloudPulse SaaS Docs', 'url' => 'https://docs.cloudpulse.example.io', 'status' => 'active', 'convs' => 380, 'pages' => 32, 'snippets' => 14, 'accent' => '#4F46E5', 'theme' => 'dark'],
            ['name' => 'GreenLeaf Organic Market', 'url' => 'https://greenleaf.example.shop', 'status' => 'active', 'convs' => 210, 'pages' => 18, 'snippets' => 10, 'accent' => '#059669', 'theme' => 'light'],
            ['name' => 'FinTrack Billing Portal', 'url' => 'https://fintrack.example.com', 'status' => 'active', 'convs' => 145, 'pages' => 22, 'snippets' => 12, 'accent' => '#0D9488', 'theme' => 'auto'],
            ['name' => 'StudioPixel Creative Agency', 'url' => 'https://studiopixel.example.design', 'status' => 'active', 'convs' => 92, 'pages' => 12, 'snippets' => 6, 'accent' => '#EA580C', 'theme' => 'dark'],
            ['name' => 'MedCare Clinic Help', 'url' => 'https://medcare.example.org', 'status' => 'active', 'convs' => 120, 'pages' => 16, 'snippets' => 8, 'accent' => '#0D9488', 'theme' => 'light'],
            ['name' => 'QuickShip Logistics', 'url' => 'https://quickship.example.net', 'status' => 'active', 'convs' => 88, 'pages' => 15, 'snippets' => 7, 'accent' => '#2563EB', 'theme' => 'auto'],
            ['name' => 'EduSpark Online Courses', 'url' => 'https://eduspark.example.edu', 'status' => 'active', 'convs' => 75, 'pages' => 19, 'snippets' => 9, 'accent' => '#4F46E5', 'theme' => 'light'],
            ['name' => 'NomadStay Rentals', 'url' => 'https://nomadstay.example.co', 'status' => 'paused', 'convs' => 45, 'pages' => 10, 'snippets' => 5, 'accent' => '#E11D48', 'theme' => 'auto'],
            ['name' => 'DevKit CLI Reference', 'url' => 'https://devkit.example.dev', 'status' => 'active', 'convs' => 64, 'pages' => 25, 'snippets' => 11, 'accent' => '#111827', 'theme' => 'dark'],
            ['name' => 'FitForge Coaching', 'url' => 'https://fitforge.example.fit', 'status' => 'paused', 'convs' => 30, 'pages' => 8, 'snippets' => 4, 'accent' => '#EA580C', 'theme' => 'light'],
            ['name' => 'BrightTax Advisory', 'url' => 'https://brighttax.example.com', 'status' => 'active', 'convs' => 54, 'pages' => 14, 'snippets' => 6, 'accent' => '#059669', 'theme' => 'auto'],
        ];

        $sampleQuestions = [
            'How do I track my order status?',
            'What is your refund and return policy?',
            'Do you offer annual billing discounts?',
            'Can I connect a custom domain on the Starter plan?',
            'How fast is international shipping to Europe?',
            'Where can I download my VAT invoice?',
            'Does the widget support Hebrew and Arabic RTL?',
            'How do I reset my team member password?',
            'What are your customer support hours?',
            'Can I export all analytics data to CSV?',
            'Is there an enterprise SLA or dedicated account manager?',
            'Why did my webhook return a 401 error?',
        ];

        $sampleAnswers = [
            'You can track your order anytime from your Account → Orders page using your confirmation number.',
            'We offer a full 30-day no-questions-asked refund on all plans and unopened physical items.',
            'Yes! Switching to yearly billing saves 20% automatically across all paid tiers.',
            'Custom domains are supported on all paid plans with automatic HTTPS SSL certificates.',
            'Standard international delivery takes 4–7 business days; express shipping arrives in 2–3 days.',
            'Invoices with VAT/tax IDs are generated automatically under Settings → Billing History.',
            'Yes, RTL languages including Hebrew and Arabic are detected automatically per message.',
            'Open Settings → Team, click the menu next to the member, and choose Send Password Reset.',
        ];

        $unansweredReply = "I couldn't find a confirmed answer to that specific policy in our current documentation. Would you like to email our team so a specialist can help you directly?";

        $samplePaths = [
            ['/', 'Home'],
            ['/pricing', 'Pricing & Plans'],
            ['/docs/getting-started', 'Getting Started Guide'],
            ['/docs/api', 'API Reference'],
            ['/help/shipping', 'Shipping & Delivery'],
            ['/help/refunds', 'Refund Policy'],
            ['/features', 'Product Features'],
            ['/faq', 'Frequently Asked Questions'],
        ];

        $visitorNames = ['Alex Rivera', 'Sarah Cohen', 'Daniel Kim', 'Maya Patel', 'Liam O\'Connor', 'Noa Levy', 'Omar Hassan', 'Emma Weber', 'Lucas Silva', 'Chloe Martin'];

        $telemetryProfiles = [
            ['country_code' => 'US', 'device_type' => 'desktop', 'os_name' => 'macOS', 'browser_name' => 'Chrome', 'language' => 'en-US'],
            ['country_code' => 'IL', 'device_type' => 'mobile', 'os_name' => 'iOS', 'browser_name' => 'Safari', 'language' => 'he-IL'],
            ['country_code' => 'GB', 'device_type' => 'desktop', 'os_name' => 'Windows', 'browser_name' => 'Edge', 'language' => 'en-GB'],
            ['country_code' => 'DE', 'device_type' => 'desktop', 'os_name' => 'Linux', 'browser_name' => 'Firefox', 'language' => 'de-DE'],
            ['country_code' => 'FR', 'device_type' => 'tablet', 'os_name' => 'iOS', 'browser_name' => 'Safari', 'language' => 'fr-FR'],
            ['country_code' => 'CA', 'device_type' => 'desktop', 'os_name' => 'macOS', 'browser_name' => 'Safari', 'language' => 'en-CA'],
            ['country_code' => 'BR', 'device_type' => 'mobile', 'os_name' => 'Android', 'browser_name' => 'Chrome', 'language' => 'pt-BR'],
            ['country_code' => 'JP', 'device_type' => 'mobile', 'os_name' => 'iOS', 'browser_name' => 'Safari', 'language' => 'ja-JP'],
            ['country_code' => 'AU', 'device_type' => 'desktop', 'os_name' => 'Windows', 'browser_name' => 'Chrome', 'language' => 'en-AU'],
            ['country_code' => 'ES', 'device_type' => 'tablet', 'os_name' => 'Android', 'browser_name' => 'Chrome', 'language' => 'es-ES'],
        ];

        $sampleReferrers = [
            'https://www.google.com/search?q=helpkiwi+support',
            'https://www.linkedin.com/feed/',
            'https://github.com/trending',
            'https://x.com/home',
            null,
        ];

        $createdSites = [];
        $now = now();

        DB::transaction(function () use (
            $user,
            $extraSitesSpec,
            $sampleQuestions,
            $sampleAnswers,
            $unansweredReply,
            $samplePaths,
            $visitorNames,
            $telemetryProfiles,
            $sampleReferrers,
            &$createdSites,
            $now
        ) {
            foreach ($extraSitesSpec as $idx => $spec) {
                $host = parse_url($spec['url'], PHP_URL_HOST) ?: 'example.com';

                $site = Site::create([
                    'user_id' => $user->id,
                    'name' => $spec['name'],
                    'primary_url' => $spec['url'],
                    'site_key' => Site::generateSiteKey(),
                    'allowed_domains' => [$host, 'localhost'],
                    'status' => $spec['status'],
                    'handoff_email' => 'demo@helpkiwi.com',
                    'widget_settings' => [
                        'position' => $idx % 3 === 0 ? 'bottom-left' : 'bottom-right',
                        'accent_color' => $spec['accent'],
                        'theme' => $spec['theme'],
                        'greeting' => "Hi! Ask me anything about {$spec['name']}.",
                        'starter_questions' => [
                            'What plans and pricing do you offer?',
                            'How do I get started?',
                            'What is your refund policy?',
                        ],
                        'tone' => ['friendly', 'professional', 'concise'][$idx % 3],
                        'bubble_icon' => ['chat', 'spark', 'help', 'support'][$idx % 4],
                    ],
                    'token_count' => 0,
                    'last_crawled_at' => $now->copy()->subHours(rand(1, 72)),
                    'created_at' => $now->copy()->subDays(rand(2, 60)),
                    'updated_at' => $now->copy()->subHours(rand(1, 48)),
                ]);

                // Seed Knowledge Pages (mix of crawl, url, upload)
                $pageRows = [];
                $siteTokens = 0;
                $sources = ['crawl', 'crawl', 'crawl', 'url', 'upload'];
                for ($p = 1; $p <= $spec['pages']; $p++) {
                    $src = $sources[$p % count($sources)];
                    $tokens = rand(280, 1450);
                    $enabled = $p % 9 !== 0;
                    if ($enabled) {
                        $siteTokens += $tokens;
                    }
                    $slug = Str::slug("guide-topic-{$p}");
                    $url = $src === 'upload'
                        ? "upload://{$slug}-{$p}.md"
                        : ($src === 'url' ? "https://docs.external-kb.example/{$slug}" : rtrim($spec['url'], '/')."/{$slug}");
                    $md = "# {$spec['name']} — Topic {$p}\n\nDetailed documentation covering billing, setup, troubleshooting, and best practices for topic #{$p}.\n\n- Key policy detail A\n- Step-by-step configuration B\n- Contact support for custom requests.";
                    $pageRows[] = [
                        'site_id' => $site->id,
                        'url' => $url,
                        'title' => "{$spec['name']} Guide #{$p}",
                        'markdown_content' => $md,
                        'token_count' => $tokens,
                        'enabled' => $enabled,
                        'source' => $src,
                        'content_hash' => hash('sha256', $md),
                        'crawled_at' => $now->copy()->subHours(rand(1, 96)),
                        'created_at' => $now->copy()->subDays(rand(1, 30)),
                        'updated_at' => $now->copy()->subHours(rand(1, 48)),
                    ];
                }
                foreach (array_chunk($pageRows, 100) as $chunk) {
                    DB::table('knowledge_pages')->insert($chunk);
                }

                // Seed Q&A Snippets
                $snippetRows = [];
                for ($s = 1; $s <= $spec['snippets']; $s++) {
                    $q = $sampleQuestions[$s % count($sampleQuestions)];
                    $a = $sampleAnswers[$s % count($sampleAnswers)];
                    $tokens = (int) ceil(mb_strlen($q.$a) / 4);
                    $siteTokens += $tokens;
                    $snippetRows[] = [
                        'site_id' => $site->id,
                        'question' => "{$q} (#{$s})",
                        'answer' => $a,
                        'source' => $s % 3 === 0 ? 'teach' : 'manual',
                        'enabled' => true,
                        'token_count' => $tokens,
                        'created_at' => $now->copy()->subDays(rand(1, 25)),
                        'updated_at' => $now->copy()->subHours(rand(1, 24)),
                    ];
                }
                DB::table('knowledge_snippets')->insert($snippetRows);

                $site->update(['token_count' => $siteTokens]);
                $createdSites[] = ['site' => $site, 'convs' => $spec['convs']];
            }

            // Also add heavy traffic to existing HTMLSpace Local (8093) if present
            $htmlSpace = Site::where('user_id', $user->id)
                ->where('primary_url', 'like', '%localhost:8093%')
                ->first();
            if ($htmlSpace) {
                $createdSites[] = ['site' => $htmlSpace, 'convs' => 450];
            }

            // Seed Conversations, Messages, Leads, and Monthly Usage in bulk
            $yearMonth = $now->format('Y-m');
            foreach ($createdSites as $entry) {
                /** @var Site $site */
                $site = $entry['site'];
                $convCount = $entry['convs'];
                $baseUrl = rtrim($site->primary_url, '/');

                $convRows = [];
                for ($c = 1; $c <= $convCount; $c++) {
                    $pathInfo = $samplePaths[$c % count($samplePaths)];
                    $profile = $telemetryProfiles[($c + $site->id) % count($telemetryProfiles)];
                    $referrer = $sampleReferrers[($c + $site->id) % count($sampleReferrers)];
                    $hasUnanswered = ($c % 6 === 0);
                    $hasLead = ($c % 8 === 0);
                    $ts = $now->copy()->subMinutes($c * 11 + rand(1, 9));
                    $convRows[] = [
                        'site_id' => $site->id,
                        'visitor_session_id' => 'sess_'.Str::lower(Str::random(14)),
                        'page_url' => $baseUrl.$pathInfo[0],
                        'page_title' => $pathInfo[1],
                        'has_unanswered' => $hasUnanswered,
                        'has_lead' => $hasLead,
                        'last_message_at' => $ts,
                        'country_code' => $profile['country_code'],
                        'device_type' => $profile['device_type'],
                        'os_name' => $profile['os_name'],
                        'browser_name' => $profile['browser_name'],
                        'language' => $profile['language'],
                        'referrer_url' => $referrer,
                        'visitor_ip_hash' => hash('sha256', "demo-seed|{$site->id}|{$c}"),
                        'created_at' => $ts->copy()->subMinutes(2),
                        'updated_at' => $ts,
                    ];
                }

                foreach (array_chunk($convRows, 250) as $chunk) {
                    DB::table('conversations')->insert($chunk);
                }

                // Fetch inserted conversations for this site (recent batch)
                $insertedConvs = DB::table('conversations')
                    ->where('site_id', $site->id)
                    ->orderByDesc('id')
                    ->limit($convCount)
                    ->get(['id', 'page_url', 'page_title', 'has_unanswered', 'has_lead', 'last_message_at']);

                $msgRows = [];
                $leadRows = [];
                foreach ($insertedConvs as $i => $conv) {
                    $q1 = $sampleQuestions[$i % count($sampleQuestions)];
                    $a1 = $conv->has_unanswered
                        ? $unansweredReply
                        : $sampleAnswers[$i % count($sampleAnswers)];

                    $msgRows[] = [
                        'conversation_id' => $conv->id,
                        'role' => 'user',
                        'content' => $q1,
                        'unanswered' => false,
                        'page_url' => $conv->page_url,
                        'page_title' => $conv->page_title,
                        'prompt_tokens' => 0,
                        'completion_tokens' => 0,
                        'created_at' => $conv->last_message_at,
                        'updated_at' => $conv->last_message_at,
                    ];

                    $msgRows[] = [
                        'conversation_id' => $conv->id,
                        'role' => 'assistant',
                        'content' => $a1,
                        'unanswered' => (bool) $conv->has_unanswered,
                        'page_url' => $conv->page_url,
                        'page_title' => $conv->page_title,
                        'prompt_tokens' => rand(600, 2400),
                        'completion_tokens' => rand(45, 190),
                        'created_at' => $conv->last_message_at,
                        'updated_at' => $conv->last_message_at,
                    ];

                    // Add a follow-up turn on every 3rd conversation for realistic multi-turn threads
                    if ($i % 3 === 0) {
                        $msgRows[] = [
                            'conversation_id' => $conv->id,
                            'role' => 'user',
                            'content' => 'Thanks! Does that also apply to team accounts?',
                            'unanswered' => false,
                            'page_url' => $conv->page_url,
                            'page_title' => $conv->page_title,
                            'prompt_tokens' => 0,
                            'completion_tokens' => 0,
                            'created_at' => $conv->last_message_at,
                            'updated_at' => $conv->last_message_at,
                        ];
                        $msgRows[] = [
                            'conversation_id' => $conv->id,
                            'role' => 'assistant',
                            'content' => 'Yes — team accounts inherit the same policy and shared monthly quota automatically.',
                            'unanswered' => false,
                            'page_url' => $conv->page_url,
                            'page_title' => $conv->page_title,
                            'prompt_tokens' => rand(750, 2600),
                            'completion_tokens' => rand(35, 120),
                            'created_at' => $conv->last_message_at,
                            'updated_at' => $conv->last_message_at,
                        ];
                    }

                    if ($conv->has_lead) {
                        $vName = $visitorNames[$i % count($visitorNames)];
                        $vEmail = Str::slug($vName, '.').".{$conv->id}@visitor.example.com";
                        $leadRows[] = [
                            'site_id' => $site->id,
                            'conversation_id' => $conv->id,
                            'visitor_email' => $vEmail,
                            'visitor_name' => $vName,
                            'message' => "Hi team, please follow up regarding: {$q1}",
                            'ai_summary' => "• Visitor browsed {$conv->page_title} ({$conv->page_url}).\n• Asked: \"{$q1}\".\n• Requested direct human follow-up at {$vEmail}.",
                            'emailed_at' => $conv->last_message_at,
                            'created_at' => $conv->last_message_at,
                            'updated_at' => $conv->last_message_at,
                        ];
                    }
                }

                foreach (array_chunk($msgRows, 500) as $chunk) {
                    DB::table('messages')->insert($chunk);
                }
                foreach (array_chunk($leadRows, 250) as $chunk) {
                    DB::table('leads')->insert($chunk);
                }

                // Upsert realistic monthly usage
                DB::table('usage_monthly')->updateOrInsert(
                    ['site_id' => $site->id, 'year_month' => $yearMonth],
                    [
                        'ai_replies' => $convCount,
                        'prompt_tokens' => $convCount * 1450,
                        'completion_tokens' => $convCount * 110,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]
                );
            }

            // Seed 300 realistic Activity Log entries across all event types and outcomes
            $allUserSites = Site::where('user_id', $user->id)->get(['id', 'name']);
            $activityTemplates = [
                ['event' => 'kb.crawled', 'title' => 'Crawled website knowledge base', 'outcome' => 'succeeded', 'summary' => 'Discovered and distilled pages into clean Markdown.'],
                ['event' => 'kb.url_added', 'title' => 'Indexed specific URL', 'outcome' => 'succeeded', 'summary' => 'Fetched external documentation page into Knowledge Base.'],
                ['event' => 'kb.file_uploaded', 'title' => 'Uploaded Markdown document', 'outcome' => 'succeeded', 'summary' => 'Added internal FAQ file (faq-2026.md) to Knowledge Base.'],
                ['event' => 'snippet.created', 'title' => 'Added custom Q&A snippet', 'outcome' => 'succeeded', 'summary' => 'Saved verified support policy snippet.'],
                ['event' => 'conversation.taught', 'title' => 'Taught widget from unanswered question', 'outcome' => 'succeeded', 'summary' => 'Resolved unanswered visitor thread with 1-Click Teach.'],
                ['event' => 'site.widget_updated', 'title' => 'Updated widget design', 'outcome' => 'succeeded', 'summary' => 'Saved accent color, greeting, and starter questions.'],
                ['event' => 'site.domains_updated', 'title' => 'Updated Allowed Domains whitelist', 'outcome' => 'succeeded', 'summary' => 'Added production and staging hostnames.'],
                ['event' => 'kb.crawled', 'title' => 'Crawl encountered unreachable URL', 'outcome' => 'failed', 'summary' => 'Target URL timed out after 15 seconds; skipped cleanly.'],
                ['event' => 'site.key_regenerated', 'title' => 'Regenerated public site key', 'outcome' => 'info', 'summary' => 'Rotated hk_ key for security compliance.'],
                ['event' => 'plan.changed', 'title' => 'Updated subscription plan', 'outcome' => 'succeeded', 'summary' => 'Switched account to Pro plan (10,000 replies/mo).'],
            ];

            $activityRows = [];
            for ($a = 1; $a <= 300; $a++) {
                $tpl = $activityTemplates[$a % count($activityTemplates)];
                $s = $allUserSites[$a % $allUserSites->count()];
                $ts = $now->copy()->subMinutes($a * 43 + rand(1, 20));
                $activityRows[] = [
                    'user_id' => $user->id,
                    'site_id' => $s->id,
                    'site_name' => $s->name,
                    'event' => $tpl['event'],
                    'outcome' => $tpl['outcome'],
                    'title' => $tpl['title'],
                    'summary' => $tpl['summary'],
                    'metadata' => json_encode([
                        'site_id' => $s->id,
                        'batch' => 'heavy-load-demo',
                        'pages_affected' => rand(1, 25),
                    ]),
                    'ip_address' => '127.0.0.1',
                    'created_at' => $ts,
                ];
            }

            foreach (array_chunk($activityRows, 150) as $chunk) {
                DB::table('account_activities')->insert($chunk);
            }
        });
    }
}
