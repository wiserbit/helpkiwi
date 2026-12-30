<?php

namespace Database\Factories;

use App\Models\Conversation;
use App\Models\Lead;
use App\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lead>
 */
class LeadFactory extends Factory
{
    public function definition(): array
    {
        return [
            'site_id' => Site::factory(),
            'conversation_id' => Conversation::factory(),
            'visitor_email' => fake()->safeEmail(),
            'visitor_name' => fake()->name(),
            'message' => fake()->sentence(12),
            'ai_summary' => '- Visitor asked about pricing.',
            'emailed_at' => null,
        ];
    }
}
