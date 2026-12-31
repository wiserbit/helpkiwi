<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiSetting extends Model
{
    protected $fillable = [
        'model',
        'api_mode',
        'base_url',
        'prompt_caching',
        'max_output_tokens',
        'temperature',
        'input_cost_per_1m',
        'output_cost_per_1m',
        'moderation_enabled',
        'moderation_model',
        'markdown_responses',
        'blocklist_enabled',
        'blocklist_words',
        'public_widget_site_key',
        'csat_enabled',
        'updated_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'prompt_caching' => 'boolean',
            'max_output_tokens' => 'integer',
            'temperature' => 'float',
            'input_cost_per_1m' => 'float',
            'output_cost_per_1m' => 'float',
            'moderation_enabled' => 'boolean',
            'markdown_responses' => 'boolean',
            'blocklist_enabled' => 'boolean',
            'csat_enabled' => 'boolean',
        ];
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_user_id');
    }
}
