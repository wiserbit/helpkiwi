<?php

namespace Database\Factories;

use App\Models\KnowledgeSnippet;
use App\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KnowledgeSnippet>
 */
class KnowledgeSnippetFactory extends Factory
{
    public function definition(): array
    {
        $question = fake()->sentence(6).'?';
        $answer = fake()->paragraph();

        return [
            'site_id' => Site::factory(),
            'question' => $question,
            'answer' => $answer,
            'source' => 'manual',
            'enabled' => true,
            'token_count' => (int) ceil((strlen($question) + strlen($answer)) / 4),
        ];
    }
}
