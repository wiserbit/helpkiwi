<?php

namespace App\Services;

use App\Models\AccountActivity;
use App\Models\Site;
use App\Models\User;

class ActivityLogService
{
    /**
     * Record an account activity event for a user.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function record(
        User $user,
        string $event,
        string $title,
        ?Site $site = null,
        ?string $summary = null,
        array $metadata = [],
        string $outcome = 'succeeded',
        ?string $ipAddress = null,
    ): AccountActivity {
        $normalizedOutcome = in_array($outcome, ['succeeded', 'failed', 'info'], true)
            ? $outcome
            : 'succeeded';

        $resolvedIp = $ipAddress;
        if ($resolvedIp === null && app()->bound('request')) {
            $resolvedIp = request()->ip();
        }

        $siteName = $site?->name;
        if ($siteName === null && isset($metadata['site_name']) && is_string($metadata['site_name'])) {
            $siteName = $metadata['site_name'];
        }

        return AccountActivity::query()->create([
            'user_id' => $user->id,
            'site_id' => $site?->exists ? $site->id : null,
            'site_name' => $siteName,
            'event' => $event,
            'outcome' => $normalizedOutcome,
            'title' => $title,
            'summary' => $summary,
            'metadata' => empty($metadata) ? null : $metadata,
            'ip_address' => $resolvedIp,
            'created_at' => now(),
        ]);
    }

    /**
     * Canonical catalog of account activity events mapped to human-readable labels.
     *
     * @return array<string, string>
     */
    public function eventCatalog(): array
    {
        return [
            'site.created' => 'Site Created',
            'site.updated' => 'Site Updated',
            'site.deleted' => 'Site Deleted',
            'site.key_regenerated' => 'Site Key Regenerated',
            'site.widget_updated' => 'Widget Settings Updated',
            'site.domains_updated' => 'Allowed Domains Updated',
            'site.business_hours_updated' => 'Business Hours Updated',
            'kb.crawled' => 'Knowledge Base Crawled',
            'kb.schedule_updated' => 'Re-Crawl Schedule Updated',
            'kb.exclusions_updated' => 'Crawler Exclusions Updated',
            'kb.url_added' => 'URL Added to Knowledge Base',
            'kb.file_uploaded' => 'File Uploaded to Knowledge Base',
            'kb.page_toggled' => 'Knowledge Page Toggled',
            'kb.page_deleted' => 'Knowledge Page Deleted',
            'snippet.created' => 'Q&A Snippet Created',
            'snippet.updated' => 'Q&A Snippet Updated',
            'snippet.deleted' => 'Q&A Snippet Deleted',
            'conversation.taught' => 'Conversation Taught',
            'conversation.resolved' => 'Conversation Resolved',
            'conversation.deleted' => 'Conversation Deleted',
            'plan.changed' => 'Plan Changed',
            'plan.checkout_started' => 'Plan Checkout Started',
            'profile.updated' => 'Profile Updated',
            'password.updated' => 'Password Updated',
        ];
    }

    public function labelFor(string $event): string
    {
        $catalog = $this->eventCatalog();

        if (isset($catalog[$event])) {
            return $catalog[$event];
        }

        return ucwords(str_replace(['.', '_'], ' ', $event));
    }
}
