<?php

namespace App\Services;

use App\Models\AiKnowledge;
use App\Models\AiChatbot;
use App\Models\User;
use Illuminate\Support\Collection;

class AiKnowledgeService
{
    public const MAX_CONTEXT_CHARACTERS = 50000;

    /**
     * Return all active knowledge records in a stable order for retrieval.
     */
    public function activeRecords(User|int $user, AiChatbot|int $chatbot): Collection
    {
        return AiKnowledge::query()
            ->forTenant($user, $chatbot)
            ->active()
            ->orderBy('category')
            ->orderBy('title')
            ->get(['id', 'category', 'title', 'content']);
    }

    /**
     * Return active records that are intentionally not owned by a tenant.
     * These are useful for the current public Faisal website only.
     */
    public function activeGlobalRecords(): Collection
    {
        return AiKnowledge::query()
            ->global()
            ->active()
            ->orderBy('category')
            ->orderBy('title')
            ->get(['id', 'category', 'title', 'content']);
    }

    /**
     * Format active knowledge as concise, categorized context for Gemini.
     */
    public function contextForGemini(User|int $user, AiChatbot|int $chatbot): string
    {
        return $this->formatContext($this->activeRecords($user, $chatbot));
    }

    /**
     * Format the current public site's unowned knowledge for its own chatbot.
     */
    public function globalContextForGemini(): string
    {
        return $this->formatContext($this->activeGlobalRecords());
    }

    private function formatContext(Collection $records): string
    {

        if ($records->isEmpty()) {
            return '';
        }

        $sections = $records
            ->groupBy('category')
            ->map(function (Collection $items, string $category): string {
                $lines = ["## {$category}"];

                foreach ($items as $item) {
                    $content = preg_replace('/\s+/', ' ', trim($item->content));
                    $lines[] = "- {$item->title}: {$content}";
                }

                return implode("\n", $lines);
            });

        $context = "Verified website knowledge for answering visitor questions. Use only this context and do not infer facts that are not stated here.\n\n"
            . $sections->implode("\n\n");

        return mb_substr($context, 0, self::MAX_CONTEXT_CHARACTERS);
    }
}
