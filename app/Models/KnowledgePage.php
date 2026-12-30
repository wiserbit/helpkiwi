<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KnowledgePage extends Model
{
    use HasFactory;

    protected $fillable = [
        'site_id',
        'url',
        'source',
        'title',
        'markdown_content',
        'token_count',
        'enabled',
        'content_hash',
        'crawled_at',
    ];

    protected function casts(): array
    {
        return [
            'token_count' => 'integer',
            'enabled' => 'boolean',
            'crawled_at' => 'datetime',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }
}
