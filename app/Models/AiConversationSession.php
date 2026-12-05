<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiConversationSession extends Model
{
    use HasFactory;

    protected $table = 'ai_conversation_sessions';

    protected $fillable = [
        'user_id',
        'chatbot_id',
        'visitor_session_id',
        'website_origin',
        'started_at',
        'last_activity_at',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'last_activity_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function chatbot(): BelongsTo
    {
        return $this->belongsTo(AiChatbot::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(AiConversationMessage::class, 'conversation_session_id');
    }

    public function scopeForTenant(Builder $query, User|int $user, AiChatbot|int $chatbot): Builder
    {
        $userId = $user instanceof User ? $user->getKey() : $user;
        $chatbotId = $chatbot instanceof AiChatbot ? $chatbot->getKey() : $chatbot;

        return $query
            ->where('user_id', $userId)
            ->where('chatbot_id', $chatbotId);
    }
}
