<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conversation extends Model
{
    use HasFactory;

    protected $fillable = [
        'site_id',
        'visitor_session_id',
        'visitor_name',
        'visitor_email',
        'page_url',
        'page_title',
        'has_unanswered',
        'has_lead',
        'handoff_clicks_count',
        'last_handoff_click_at',
        'csat_rating',
        'csat_comment',
        'csat_rated_at',
        'last_message_at',
        'country_code',
        'device_type',
        'os_name',
        'browser_name',
        'language',
        'referrer_url',
        'visitor_ip_hash',
    ];

    protected function casts(): array
    {
        return [
            'has_unanswered' => 'boolean',
            'has_lead' => 'boolean',
            'handoff_clicks_count' => 'integer',
            'last_handoff_click_at' => 'datetime',
            'csat_rating' => 'integer',
            'csat_rated_at' => 'datetime',
            'last_message_at' => 'datetime',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(ConversationNote::class);
    }
}
