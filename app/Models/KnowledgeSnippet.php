<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KnowledgeSnippet extends Model
{
    use HasFactory;

    protected $fillable = [
        'site_id',
        'question',
        'answer',
        'source',
        'enabled',
        'token_count',
    ];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'token_count' => 'integer',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }
}
