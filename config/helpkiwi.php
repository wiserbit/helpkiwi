<?php

return [

    'plans' => [
        'free' => [
            'name' => 'Free',
            'price_monthly' => 0,
            'max_sites' => 1,
            'max_pages_per_site' => 15,
            'max_replies_per_month' => 100,
            'show_badge' => true,
            'auto_recrawl' => false,
        ],
        'starter' => [
            'name' => 'Starter',
            'price_monthly' => 9,
            'max_sites' => 1,
            'max_pages_per_site' => 50,
            'max_replies_per_month' => 2000,
            'show_badge' => false,
            'auto_recrawl' => false,
        ],
        'pro' => [
            'name' => 'Pro',
            'price_monthly' => 29,
            'max_sites' => 5,
            'max_pages_per_site' => 200,
            'max_replies_per_month' => 10000,
            'show_badge' => false,
            'auto_recrawl' => true,
        ],
    ],

    'llm' => [
        'base_url' => env('LLM_BASE_URL', 'https://api.openai.com/v1'),
        'api_key' => env('LLM_API_KEY', ''),
        'model' => env('LLM_MODEL', 'gpt-6-luna'),
        'api_mode' => env('LLM_API_MODE', 'responses'),
        'timeout' => (int) env('LLM_TIMEOUT', 30),
        'prompt_caching' => filter_var(env('LLM_PROMPT_CACHING', true), FILTER_VALIDATE_BOOLEAN),
        'max_output_tokens' => (int) env('LLM_MAX_OUTPUT_TOKENS', 800),
        'temperature' => (float) env('LLM_TEMPERATURE', 0.2),
        'input_cost_per_1m' => (float) env('LLM_INPUT_COST_PER_1M', 0.25),
        'output_cost_per_1m' => (float) env('LLM_OUTPUT_COST_PER_1M', 0.75),
        'moderation_enabled' => filter_var(env('LLM_MODERATION_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'moderation_model' => env('LLM_MODERATION_MODEL', 'omni-moderation-latest'),
        'markdown_responses' => filter_var(env('LLM_MARKDOWN_RESPONSES', true), FILTER_VALIDATE_BOOLEAN),
        'blocklist_enabled' => filter_var(env('LLM_BLOCKLIST_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'blocklist_words' => env('LLM_BLOCKLIST_WORDS', "porn\nsex\nxxx\ncasino\ngambling\nbetting\nescort\nviagra"),
    ],

    'crawler' => [
        'user_agent' => env('CRAWLER_USER_AGENT', 'HelpKiwiBot/1.0 (+https://helpkiwi.com/bot)'),
        'timeout' => (int) env('CRAWLER_TIMEOUT', 15),
        'max_redirects' => (int) env('CRAWLER_MAX_REDIRECTS', 3),
        'max_response_bytes' => (int) env('CRAWLER_MAX_RESPONSE_BYTES', 2 * 1024 * 1024),
        'max_page_tokens' => (int) env('CRAWLER_MAX_PAGE_TOKENS', 8000),
        'max_site_tokens' => (int) env('CRAWLER_MAX_SITE_TOKENS', 250000),
        'allow_local_crawl' => filter_var(env('CRAWLER_ALLOW_LOCAL', false), FILTER_VALIDATE_BOOLEAN),
    ],

    'widget_defaults' => [
        'position' => 'bottom-right',
        'accent_color' => '#6DBB1A',
        'accent_text_color' => '#FFFFFF',
        'theme' => 'auto',
        'greeting' => 'Hi! How can I help you today?',
        'starter_questions' => [],
        'tone' => 'friendly',
        'bubble_icon' => 'chat',
        'collect_visitor_name' => 'off',
        'collect_visitor_email' => 'off',
        'prechat_intro' => 'Before we start, tell us a bit about yourself.',
        'custom_instructions' => '',
        'handoff_enabled' => true,
    ],

    'app_mode' => env('APP_MODE', 'web'),

    'cdn' => [
        'widget_config_cache_seconds' => (int) env('WIDGET_CONFIG_CACHE_SECONDS', 60),
    ],

    'analytics' => [
        'driver' => env('ANALYTICS_DRIVER', 'null'),
        'ga_measurement_id' => env('GA_MEASUREMENT_ID', ''),
    ],

];
