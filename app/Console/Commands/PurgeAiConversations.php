<?php

namespace App\Console\Commands;

use App\Models\AiConversationSession;
use Illuminate\Console\Command;

class PurgeAiConversations extends Command
{
    protected $signature = 'ai-chatbot:purge-conversations {--days=30 : Delete conversations inactive for this many days}';

    protected $description = 'Delete old AI chatbot conversation sessions and their messages';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $cutoff = now()->subDays($days);
        $deleted = 0;

        AiConversationSession::query()
            ->where('last_activity_at', '<', $cutoff)
            ->chunkById(200, function ($sessions) use (&$deleted) {
                foreach ($sessions as $session) {
                    $session->delete();
                    $deleted++;
                }
            });

        $this->info("Deleted {$deleted} AI chatbot conversation(s) older than {$days} days.");

        return self::SUCCESS;
    }
}
