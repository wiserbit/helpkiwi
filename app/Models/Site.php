<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Site extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'primary_url',
        'site_key',
        'allowed_domains',
        'status',
        'widget_settings',
        'handoff_email',
        'token_count',
        'last_crawled_at',
        'crawl_status',
        'crawl_progress',
        'crawl_exclusions',
        'context_strategy',
        'recrawl_schedule',
        'next_recrawl_at',
        'business_hours',
    ];

    protected function casts(): array
    {
        return [
            'allowed_domains' => 'array',
            'widget_settings' => 'array',
            'token_count' => 'integer',
            'last_crawled_at' => 'datetime',
            'crawl_progress' => 'array',
            'crawl_exclusions' => 'array',
            'next_recrawl_at' => 'datetime',
            'business_hours' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Site $site): void {
            if (empty($site->site_key)) {
                $site->site_key = self::generateSiteKey();
            }

            if (empty($site->status)) {
                $site->status = 'active';
            }

            if (empty($site->context_strategy)) {
                $site->context_strategy = 'auto';
            }

            if (empty($site->recrawl_schedule)) {
                $site->recrawl_schedule = 'manual';
            }

            if (empty($site->widget_settings)) {
                $site->widget_settings = self::defaultWidgetSettings();
            }

            if (empty($site->allowed_domains) && ! empty($site->primary_url)) {
                $host = self::normalizeDomain($site->primary_url);
                $site->allowed_domains = $host ? [$host] : [];
            } elseif (is_array($site->allowed_domains)) {
                $site->allowed_domains = self::normalizeDomains($site->allowed_domains);
            }
        });
    }

    public static function generateSiteKey(): string
    {
        do {
            $key = 'hk_'.Str::lower(Str::random(24));
        } while (self::where('site_key', $key)->exists());

        return $key;
    }

    public static function defaultWidgetSettings(): array
    {
        return config('helpkiwi.widget_defaults', [
            'position' => 'bottom-right',
            'accent_color' => '#2563EB',
            'theme' => 'light',
            'greeting' => 'Hi! How can I help you today?',
            'starter_questions' => [],
            'tone' => 'friendly',
            'bubble_icon' => 'chat',
            'collect_visitor_name' => 'off',
            'collect_visitor_email' => 'off',
            'prechat_intro' => 'Before we start, tell us a bit about yourself.',
            'custom_instructions' => '',
        ]);
    }

    /**
     * @return array{
     *     enabled: bool,
     *     timezone: string,
     *     days: array<string, array{open: bool, start: string, end: string}>,
     *     online_message: string,
     *     offline_message: string
     * }
     */
    public static function defaultBusinessHours(): array
    {
        return [
            'enabled' => false,
            'timezone' => 'UTC',
            'days' => [
                'mon' => ['open' => true, 'start' => '09:00', 'end' => '17:00'],
                'tue' => ['open' => true, 'start' => '09:00', 'end' => '17:00'],
                'wed' => ['open' => true, 'start' => '09:00', 'end' => '17:00'],
                'thu' => ['open' => true, 'start' => '09:00', 'end' => '17:00'],
                'fri' => ['open' => true, 'start' => '09:00', 'end' => '17:00'],
                'sat' => ['open' => false, 'start' => '09:00', 'end' => '17:00'],
                'sun' => ['open' => false, 'start' => '09:00', 'end' => '17:00'],
            ],
            'online_message' => 'Our team is online now and typically replies within minutes.',
            'offline_message' => 'Our team is currently offline. Leave a message and we will get back to you next business day.',
        ];
    }

    public static function computeNextRecrawlAt(string $schedule, ?CarbonInterface $from = null): ?Carbon
    {
        $base = $from ? Carbon::instance($from) : now();

        return match ($schedule) {
            'daily' => $base->copy()->addDay(),
            'weekly' => $base->copy()->addWeek(),
            'monthly' => $base->copy()->addMonth(),
            default => null,
        };
    }

    public static function normalizeDomain(string $raw): ?string
    {
        $value = trim($raw);
        if ($value === '') {
            return null;
        }

        $candidate = str_contains($value, '://') ? $value : 'https://'.$value;
        $host = parse_url($candidate, PHP_URL_HOST);

        if (! is_string($host) || $host === '') {
            return null;
        }

        $host = strtolower(trim($host, '.'));

        if ($host === 'localhost' || $host === '127.0.0.1') {
            return $host;
        }

        if (! preg_match('/^([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$/', $host)) {
            return null;
        }

        return $host;
    }

    /**
     * @param  array<int, string>  $domains
     * @return list<string>
     */
    public static function normalizeDomains(array $domains): array
    {
        $normalized = [];

        foreach ($domains as $domain) {
            if (! is_string($domain)) {
                continue;
            }

            $clean = self::normalizeDomain($domain);
            if ($clean !== null) {
                $normalized[] = $clean;
            }
        }

        return array_values(array_unique($normalized));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function knowledgePages(): HasMany
    {
        return $this->hasMany(KnowledgePage::class);
    }

    public function knowledgeSnippets(): HasMany
    {
        return $this->hasMany(KnowledgeSnippet::class);
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    public function usageMonthly(): HasMany
    {
        return $this->hasMany(UsageMonthly::class);
    }

    public function accountActivities(): HasMany
    {
        return $this->hasMany(AccountActivity::class);
    }

    public function currentMonthUsage(?string $yearMonth = null): ?UsageMonthly
    {
        $ym = $yearMonth ?? now()->format('Y-m');

        return $this->usageMonthly()->where('year_month', $ym)->first();
    }
}
