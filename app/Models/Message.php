<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    use HasFactory;

    protected $fillable = [
        'conversation_id',
        'role',
        'content',
        'unanswered',
        'page_url',
        'page_title',
        'prompt_tokens',
        'completion_tokens',
        'sources',
        'rating',
        'rated_at',
    ];

    protected function casts(): array
    {
        return [
            'unanswered' => 'boolean',
            'prompt_tokens' => 'integer',
            'completion_tokens' => 'integer',
            'sources' => 'array',
            'rating' => 'integer',
            'rated_at' => 'datetime',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }
}
