<?php

namespace Database\Factories;

use App\Models\Site;
use App\Models\UsageMonthly;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UsageMonthly>
 */
class UsageMonthlyFactory extends Factory
{
    public function definition(): array
    {
        return [
            'site_id' => Site::factory(),
            'year_month' => now()->format('Y-m'),
            'ai_replies' => 0,
            'prompt_tokens' => 0,
            'completion_tokens' => 0,
        ];
    }
}
