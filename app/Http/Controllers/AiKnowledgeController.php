<?php

namespace App\Http\Controllers;

use App\Models\AiChatbot;
use App\Models\AiKnowledge;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class AiKnowledgeController extends Controller
{
    public const MAX_ENTRIES = 100;
    public const MAX_ENTRY_CHARACTERS = 12000;
    public const MAX_TOTAL_CHARACTERS = 50000;

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user, 401);

        $chatbot = $this->ownedChatbot($user->id);
        $validated = $this->validated($request);

        if ($chatbot->knowledge()->count() >= self::MAX_ENTRIES) {
            return $this->backWithError('knowledge', 'You have reached the knowledge base limit of '.self::MAX_ENTRIES.' entries.');
        }

        if ($this->currentCharacterCount($chatbot) + mb_strlen($validated['content']) > self::MAX_TOTAL_CHARACTERS) {
            return $this->backWithError('content', 'This entry would exceed the knowledge base limit of '.number_format(self::MAX_TOTAL_CHARACTERS).' characters.');
        }

        $chatbot->knowledge()->create([
            'user_id' => $user->id,
            'chatbot_id' => $chatbot->id,
            ...$validated,
        ]);

        return $this->backWithSuccess('Knowledge base entry added.');
    }

    public function update(Request $request, int $entry): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user, 401);

        $chatbot = $this->ownedChatbot($user->id);
        $knowledge = $this->ownedKnowledge($user->id, $chatbot->id, $entry);
        $validated = $this->validated($request);
        $remainingCharacters = $this->currentCharacterCount($chatbot) - mb_strlen((string) $knowledge->content);

        if ($remainingCharacters + mb_strlen($validated['content']) > self::MAX_TOTAL_CHARACTERS) {
            return $this->backWithError('content', 'This entry would exceed the knowledge base limit of '.number_format(self::MAX_TOTAL_CHARACTERS).' characters.');
        }

        $knowledge->update([
            'user_id' => $user->id,
            'chatbot_id' => $chatbot->id,
            ...$validated,
        ]);

        return $this->backWithSuccess('Knowledge base entry updated.');
    }

    public function destroy(int $entry): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user, 401);

        $chatbot = $this->ownedChatbot($user->id);
        $this->ownedKnowledge($user->id, $chatbot->id, $entry)->delete();

        return $this->backWithSuccess('Knowledge base entry deleted.');
    }

    public function toggle(int $entry): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user, 401);

        $chatbot = $this->ownedChatbot($user->id);
        $knowledge = $this->ownedKnowledge($user->id, $chatbot->id, $entry);
        $knowledge->update(['is_active' => ! $knowledge->is_active]);

        return $this->backWithSuccess($knowledge->is_active ? 'Knowledge base entry enabled.' : 'Knowledge base entry disabled.');
    }

    private function ownedChatbot(int $userId): AiChatbot
    {
        return AiChatbot::query()
            ->where('user_id', $userId)
            ->firstOrFail();
    }

    private function ownedKnowledge(int $userId, int $chatbotId, int $entry): AiKnowledge
    {
        return AiKnowledge::query()
            ->where('id', $entry)
            ->where('user_id', $userId)
            ->where('chatbot_id', $chatbotId)
            ->firstOrFail();
    }

    private function currentCharacterCount(AiChatbot $chatbot): int
    {
        return (int) ($chatbot->knowledge()
            ->selectRaw('COALESCE(SUM(CHAR_LENGTH(content)), 0) as total')
            ->value('total') ?: 0);
    }

    private function validated(Request $request): array
    {
        $validator = Validator::make($request->all(), [
            'category' => ['required', 'string', 'max:100'],
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:'.self::MAX_ENTRY_CHARACTERS],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if ($validator->fails()) {
            abort(redirect()->back()->withErrors($validator)->withInput());
        }

        $data = $validator->validated();

        return [
            'category' => trim($data['category']),
            'title' => trim($data['title']),
            'content' => trim($data['content']),
            'is_active' => $request->boolean('is_active'),
        ];
    }

    private function backWithSuccess(string $message): RedirectResponse
    {
        return redirect()
            ->route('marketing', ['tab' => 'ai-chatbot', 'ai_chatbot_tab' => 'knowledge'])
            ->with('marketing_success', $message);
    }

    private function backWithError(string $field, string $message): RedirectResponse
    {
        return redirect()
            ->route('marketing', ['tab' => 'ai-chatbot', 'ai_chatbot_tab' => 'knowledge'])
            ->withErrors([$field => $message]);
    }
}
