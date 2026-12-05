<?php

namespace App\Services;

use App\Models\AiChatbot;
use Illuminate\Support\Facades\DB;

class AiChatbotUsageService
{
    public function reserveDailyRequest(AiChatbot $chatbot): bool
    {
        $limit = max(1, (int) ($chatbot->daily_request_limit ?: config('services.gemini.daily_request_limit', 100)));
        $date = now()->toDateString();

        return DB::transaction(function () use ($chatbot, $limit, $date): bool {
            DB::table('ai_chatbot_daily_usage')->insertOrIgnore([
                'chatbot_id' => $chatbot->id,
                'usage_date' => $date,
                'request_count' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $usage = DB::table('ai_chatbot_daily_usage')
                ->where('chatbot_id', $chatbot->id)
                ->where('usage_date', $date)
                ->lockForUpdate()
                ->first();

            if (! $usage || (int) $usage->request_count >= $limit) {
                return false;
            }

            DB::table('ai_chatbot_daily_usage')
                ->where('id', $usage->id)
                ->update([
                    'request_count' => (int) $usage->request_count + 1,
                    'updated_at' => now(),
                ]);

            return true;
        });
    }
}
