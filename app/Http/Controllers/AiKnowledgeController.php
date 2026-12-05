<?php

namespace App\Http\Controllers;

use App\Models\AiChatbot;
use App\Models\AiKnowledge;
use App\Services\SitemapKnowledgeImporter;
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

    public function previewSitemap(Request $request, SitemapKnowledgeImporter $importer): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user, 401);

        $chatbot = $this->ownedChatbot($user->id);
        $request->session()->forget('ai_chatbot_sitemap_preview');
        $validator = Validator::make($request->all(), [
            'sitemap_url' => ['required', 'url', 'max:2048'],
        ]);

        if ($validator->fails()) {
            return redirect()
                ->route('marketing', ['tab' => 'ai-chatbot', 'ai_chatbot_tab' => 'knowledge'])
                ->withErrors($validator)
                ->withInput();
        }

        try {
            $preview = $importer->preview($validator->validated()['sitemap_url'], (string) $chatbot->website_domain);
        } catch (\InvalidArgumentException $exception) {
            return $this->backWithError('sitemap_url', $exception->getMessage() ?: 'The sitemap URL is not allowed.');
        } catch (\Throwable $exception) {
            return $this->backWithError('sitemap_url', 'The sitemap could not be read. Check the URL and try again.');
        }

        if ($preview['entries'] === []) {
            return $this->backWithError('sitemap_url', 'No readable content was found in the sitemap pages.');
        }

        $preview['chatbot_id'] = $chatbot->id;
        $preview['website_domain'] = (string) $chatbot->website_domain;
        $request->session()->put('ai_chatbot_sitemap_preview', $preview);

        return redirect()
            ->route('marketing', ['tab' => 'ai-chatbot', 'ai_chatbot_tab' => 'knowledge'])
            ->with('marketing_success', 'Sitemap read successfully. Review the drafts and import the entries you want to use.');
    }

    public function importSitemap(Request $request): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user, 401);

        $chatbot = $this->ownedChatbot($user->id);
        $preview = $request->session()->get('ai_chatbot_sitemap_preview');
        if (! is_array($preview)
            || (int) ($preview['chatbot_id'] ?? 0) !== (int) $chatbot->id
            || (string) ($preview['website_domain'] ?? '') !== (string) $chatbot->website_domain) {
            return $this->backWithError('selected', 'This sitemap preview has expired. Read the sitemap again before importing.');
        }

        $entries = is_array($preview['entries'] ?? null) ? $preview['entries'] : [];
        $selected = collect($request->input('selected', []))
            ->filter(fn ($index) => filter_var($index, FILTER_VALIDATE_INT) !== false)
            ->map(fn ($index) => (int) $index)
            ->unique()
            ->values();

        if ($entries === [] || $selected->isEmpty()) {
            return $this->backWithError('selected', 'Select at least one sitemap entry to import.');
        }

        $currentCount = $chatbot->knowledge()->count();
        $currentCharacters = $this->currentCharacterCount($chatbot);
        $existing = $chatbot->knowledge()
            ->get(['category', 'title', 'content'])
            ->mapWithKeys(fn (AiKnowledge $entry) => [$this->entryFingerprint($entry->category, $entry->title, $entry->content) => true]);
        $imported = 0;
        $skipped = 0;

        foreach ($selected as $index) {
            $draft = $entries[$index] ?? null;
            if (! is_array($draft)) {
                $skipped++;
                continue;
            }

            $category = trim((string) ($draft['category'] ?? 'Other'));
            $title = trim((string) ($draft['title'] ?? 'Website information'));
            $content = trim((string) ($draft['content'] ?? ''));
            if ($category === '' || $title === '' || $content === '' || mb_strlen($content) > self::MAX_ENTRY_CHARACTERS) {
                $skipped++;
                continue;
            }

            $fingerprint = $this->entryFingerprint($category, $title, $content);
            if ($existing->has($fingerprint)) {
                $skipped++;
                continue;
            }
            if ($currentCount >= self::MAX_ENTRIES || $currentCharacters + mb_strlen($content) > self::MAX_TOTAL_CHARACTERS) {
                $skipped++;
                continue;
            }

            $chatbot->knowledge()->create([
                'user_id' => $user->id,
                'chatbot_id' => $chatbot->id,
                'category' => mb_substr($category, 0, 100),
                'title' => mb_substr($title, 0, 255),
                'content' => $content,
                'is_active' => true,
            ]);

            $existing->put($fingerprint, true);
            $currentCount++;
            $currentCharacters += mb_strlen($content);
            $imported++;
        }

        $request->session()->forget('ai_chatbot_sitemap_preview');

        if ($imported === 0) {
            return $this->backWithError('selected', 'No entries were imported. They may already exist or exceed your knowledge base limit.');
        }

        $message = $imported.' sitemap '.($imported === 1 ? 'entry' : 'entries').' imported.';
        if ($skipped > 0) {
            $message .= ' '.$skipped.' skipped.';
        }

        return $this->backWithSuccess($message);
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

    private function entryFingerprint(string $category, string $title, string $content): string
    {
        return hash('sha256', mb_strtolower(trim($category).'\n'.trim($title).'\n'.trim($content)));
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
