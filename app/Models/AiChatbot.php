<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class AiChatbot extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'public_id',
        'name',
        'chatbot_name',
        'website_domain',
        'gemini_api_key',
        'gemini_model',
        'welcome_message',
        'primary_color',
        'contact_url',
        'is_active',
        'conversation_logging_enabled',
        'daily_request_limit',
    ];

    protected $hidden = [
        'gemini_api_key',
    ];

    protected function casts(): array
    {
        return [
            'gemini_api_key' => 'encrypted',
            'is_active' => 'boolean',
            'conversation_logging_enabled' => 'boolean',
            'daily_request_limit' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (AiChatbot $chatbot) {
            if (filled($chatbot->public_id)) {
                return;
            }

            do {
                $publicId = bin2hex(random_bytes(16));
            } while (static::query()->where('public_id', $publicId)->exists());

            $chatbot->public_id = $publicId;
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function knowledge(): HasMany
    {
        return $this->hasMany(AiKnowledge::class, 'chatbot_id');
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(AiConversationSession::class, 'chatbot_id');
    }

    public function hasGeminiApiKey(): bool
    {
        return filled($this->gemini_api_key);
    }

    public function maskedGeminiApiKey(): ?string
    {
        if (! $this->hasGeminiApiKey()) {
            return null;
        }

        return '••••••••••••'.substr($this->gemini_api_key, -4);
    }
}
