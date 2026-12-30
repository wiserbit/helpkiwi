<?php

namespace Database\Factories;

use App\Models\KnowledgePage;
use App\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KnowledgePage>
 */
class KnowledgePageFactory extends Factory
{
    public function definition(): array
    {
        $content = '# '.fake()->sentence(4)."\n\n".fake()->paragraphs(2, true);

        return [
            'site_id' => Site::factory(),
            'url' => fake()->unique()->url(),
            'title' => fake()->sentence(4),
            'markdown_content' => $content,
            'token_count' => (int) ceil(strlen($content) / 4),
            'enabled' => true,
            'content_hash' => hash('sha256', $content),
            'crawled_at' => now(),
        ];
    }
}
