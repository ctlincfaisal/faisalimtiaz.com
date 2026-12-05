<?php

namespace App\Http\Controllers;

use App\Models\AiChatbot;
use App\Models\AiKnowledge;
use App\Services\GeminiApiService;
use App\Services\AiChatbotService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AiChatbotController extends Controller
{
    public function __construct(private readonly GeminiApiService $geminiApi)
    {
    }

    public function update(Request $request): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user, 401);

        $chatbot = AiChatbot::query()->where('user_id', $user->id)->first();
        $validator = Validator::make($request->all(), $this->rules($chatbot));

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput($request->except('gemini_api_key'));
        }

        $validated = $validator->validated();
        $chatbot ??= new AiChatbot(['user_id' => $user->id]);
        $chatbot->fill([
            'name' => trim($validated['name']),
            'chatbot_name' => trim($validated['chatbot_name']),
            'website_domain' => $this->normalizeWebsiteDomain($validated['website_domain']),
            'welcome_message' => trim($validated['welcome_message']),
            'primary_color' => strtolower($validated['primary_color']),
            'contact_url' => filled($validated['contact_url'] ?? null) ? trim($validated['contact_url']) : null,
            'is_active' => $request->boolean('is_active'),
            'conversation_logging_enabled' => $request->boolean('conversation_logging_enabled'),
            'daily_request_limit' => (int) $validated['daily_request_limit'],
            'gemini_model' => $validated['gemini_model'],
        ]);

        if (filled($validated['gemini_api_key'] ?? null)) {
            $chatbot->gemini_api_key = trim($validated['gemini_api_key']);
        }

        if (array_key_exists('suggested_questions', $validated)) {
            $chatbot->suggested_questions = $this->parseSuggestedQuestions((string) $validated['suggested_questions']);
        }

        $chatbot->save();

        // Attach legacy personal-site records once their legitimate tenant chatbot
        // exists. The domain check prevents unrelated tenant data from being claimed.
        $normalizedDomain = strtolower(trim((string) $chatbot->website_domain));
        $normalizedDomain = preg_replace('#^https?://#', '', $normalizedDomain);
        $normalizedDomain = rtrim($normalizedDomain, '/');
        if ($user->isSuperAdmin() && ($normalizedDomain === 'faisalimtiaz.com' || $normalizedDomain === 'www.faisalimtiaz.com')) {
            AiKnowledge::query()
                ->whereNull('chatbot_id')
                ->where(function ($query) use ($user) {
                    $query->whereNull('user_id')->orWhere('user_id', $user->id);
                })
                ->update([
                    'user_id' => $user->id,
                    'chatbot_id' => $chatbot->id,
                ]);
        } else {
            AiKnowledge::query()
                ->where('user_id', $user->id)
                ->whereNull('chatbot_id')
                ->update(['chatbot_id' => $chatbot->id]);
        }

        return redirect()
            ->route('marketing', ['tab' => 'ai-chatbot'])
            ->with('marketing_success', 'AI Chatbot settings saved.');
    }

    public function testApiKey(Request $request, AiChatbotService $chatbotService): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user, 401);
        $chatbot = AiChatbot::query()->where('user_id', $user->id)->first();
        $validator = Validator::make($request->all(), [
            'gemini_api_key' => ['nullable', 'string', 'max:500'],
            'gemini_model' => ['required', 'string', Rule::in(array_keys(config('services.gemini.models', [])))],
        ]);

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput($request->except('gemini_api_key'));
        }

        try {
            $apiKey = trim((string) ($validator->validated()['gemini_api_key'] ?? ''));
            if ($apiKey === '') {
                $apiKey = (string) $chatbot?->gemini_api_key;
            }
        } catch (\Throwable) {
            $apiKey = '';
        }

        if ($apiKey === '') {
            return back()->with('marketing_error', 'Enter a Gemini API key to test. If the saved key cannot be read, enter it again and save settings.')
                ->withInput($request->except('gemini_api_key'));
        }

        $chatbot ??= new AiChatbot(['user_id' => $user->id]);
        // Use only this owner's stored knowledge and the identity shown in the form.
        $chatbot->name = mb_substr((string) $request->input('name', $chatbot->name ?: 'Your business'), 0, 120);
        $chatbot->chatbot_name = mb_substr((string) $request->input('chatbot_name', $chatbot->chatbot_name ?: 'AI Assistant'), 0, 120);

        try {
            $payload = $chatbotService->buildPayload($chatbot, 'How can I contact you?');
        } catch (\Throwable) {
            return back()->with('marketing_error', 'The chatbot knowledge base could not be loaded. Check that the database migrations have been applied.')
                ->withInput($request->except('gemini_api_key'));
        }

        $result = $this->geminiApi->testApiKey($apiKey, $validator->validated()['gemini_model'], $payload);
        $flashKey = $result['ok'] ? 'marketing_success' : 'marketing_error';

        return back()
            ->with($flashKey, $result['message'])
            ->withInput($request->except('gemini_api_key'));
    }

    private function rules(?AiChatbot $chatbot): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'chatbot_name' => ['required', 'string', 'max:120'],
            'website_domain' => [
                'required',
                'string',
                'max:255',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $raw = trim((string) $value);
                    $parts = parse_url(preg_match('#^https?://#i', $raw) ? $raw : 'https://'.$raw);
                    $host = strtolower((string) ($parts['host'] ?? ''));
                    $validHost = $host === 'localhost'
                        || filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
                        || (bool) preg_match('/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\\.)+[a-z]{2,}$/i', $host);

                    if (! is_array($parts)
                        || $host === ''
                        || ! $validHost
                        || isset($parts['user'], $parts['pass'], $parts['query'], $parts['fragment'])
                        || (isset($parts['path']) && ! in_array($parts['path'], ['', '/'], true))
                        || (isset($parts['port']) && ((int) $parts['port'] < 1 || (int) $parts['port'] > 65535))) {
                        $fail('Enter a valid website hostname, such as example.com or localhost:8000.');
                    }
                },
            ],
            'gemini_api_key' => [
                $chatbot?->hasGeminiApiKey() ? 'nullable' : 'required',
                'string',
                'max:500',
            ],
            'gemini_model' => [
                'required',
                'string',
                Rule::in(array_keys(config('services.gemini.models', []))),
            ],
            'welcome_message' => ['required', 'string', 'max:2000'],
            'suggested_questions' => [
                'nullable',
                'string',
                'max:2000',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! is_string($value)) return;
                    $questions = $this->parseSuggestedQuestions($value);
                    if (count($questions) > AiChatbot::MAX_SUGGESTED_QUESTIONS) {
                        $fail('Add no more than '.AiChatbot::MAX_SUGGESTED_QUESTIONS.' suggested questions.');
                    }
                    foreach ($questions as $question) {
                        if (mb_strlen($question) > AiChatbot::MAX_SUGGESTED_QUESTION_CHARACTERS) {
                            $fail('Each suggested question must be '.AiChatbot::MAX_SUGGESTED_QUESTION_CHARACTERS.' characters or fewer.');
                            break;
                        }
                    }
                },
            ],
            'primary_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'contact_url' => ['nullable', 'url', 'max:2048'],
            'is_active' => ['nullable', 'boolean'],
            'conversation_logging_enabled' => ['nullable', 'boolean'],
            'daily_request_limit' => ['required', 'integer', 'min:1', 'max:100000'],
        ];
    }

    private function normalizeWebsiteDomain(string $value): string
    {
        $raw = trim($value);
        $parts = parse_url(preg_match('#^https?://#i', $raw) ? $raw : 'https://'.$raw);
        $host = strtolower(rtrim((string) ($parts['host'] ?? ''), '.'));

        if ($host === '') {
            return strtolower($raw);
        }

        return $host.(isset($parts['port']) ? ':'.(int) $parts['port'] : '');
    }

    private function parseSuggestedQuestions(string $value): array
    {
        return array_values(array_unique(array_filter(
            array_map('trim', preg_split('/\R/u', $value) ?: []),
            fn (string $question) => $question !== '',
        )));
    }
}
