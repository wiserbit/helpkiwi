<?php

namespace Database\Factories;

use App\Models\Site;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Site>
 */
class SiteFactory extends Factory
{
    public function definition(): array
    {
        $domain = fake()->unique()->domainName();

        return [
            'user_id' => User::factory(),
            'name' => fake()->company(),
            'primary_url' => 'https://'.$domain,
            'site_key' => Site::generateSiteKey(),
            'allowed_domains' => [$domain],
            'status' => 'active',
            'widget_settings' => Site::defaultWidgetSettings(),
            'handoff_email' => fake()->safeEmail(),
            'token_count' => 0,
            'last_crawled_at' => null,
        ];
    }
}
