<?php

namespace Database\Factories;

use App\Models\Conversation;
use App\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Conversation>
 */
class ConversationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'site_id' => Site::factory(),
            'visitor_session_id' => (string) Str::uuid(),
            'page_url' => fake()->url(),
            'page_title' => fake()->sentence(4),
            'has_unanswered' => false,
            'has_lead' => false,
            'last_message_at' => now(),
        ];
    }
}
