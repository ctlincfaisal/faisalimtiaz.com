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

    public const MAX_SUGGESTED_QUESTIONS = 6;
    public const MAX_SUGGESTED_QUESTION_CHARACTERS = 120;
    public const DEFAULT_SUGGESTED_QUESTIONS = [
        'What services do you offer?',
        'How can you help me?',
        'What is your process?',
        'Show me your portfolio or past projects.',
        'How can I contact you?',
    ];

    protected $fillable = [
        'user_id',
        'public_id',
        'name',
        'chatbot_name',
        'website_domain',
        'gemini_api_key',
        'gemini_model',
        'welcome_message',
        'suggested_questions',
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
            'suggested_questions' => 'array',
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

    public function suggestedQuestions(): array
    {
        return collect($this->suggested_questions ?? self::DEFAULT_SUGGESTED_QUESTIONS)
            ->filter(fn ($question) => is_string($question) && trim($question) !== '')
            ->map(fn (string $question) => mb_substr(trim($question), 0, self::MAX_SUGGESTED_QUESTION_CHARACTERS))
            ->unique()
            ->take(self::MAX_SUGGESTED_QUESTIONS)
            ->values()
            ->all();
    }

    public function maskedGeminiApiKey(): ?string
    {
        if (! $this->hasGeminiApiKey()) {
            return null;
        }

        return '••••••••••••'.substr($this->gemini_api_key, -4);
    }
}
