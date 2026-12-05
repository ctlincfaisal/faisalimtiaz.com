<div>
    @php
        $aiChatbot = $aiChatbot ?? null;
        $aiChatbotReady = $aiChatbotReady ?? true;
        $aiChatbotAvailable = $aiChatbotAvailable ?? false;
        $defaultWelcomeMessage = "Hi! 👋 I'm your AI assistant. Ask me anything about our business, services, or how we can help.";
        $defaultPrimaryColor = '#10b981';
    @endphp

    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300"><i class="bi bi-chat-dots"></i></span>
                <div>
                    <h1 class="text-3xl font-semibold tracking-tight text-slate-950 dark:text-white">AI Chatbot</h1>
                    <p class="mt-1 text-slate-500 dark:text-slate-400">Set up the AI assistant for your website.</p>
                </div>
            </div>
        </div>
        @if ($aiChatbot?->exists)
            <span class="inline-flex items-center gap-2 rounded-full {{ $aiChatbot->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300' }} px-3 py-1.5 text-xs font-medium">
                <span class="h-1.5 w-1.5 rounded-full {{ $aiChatbot->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                {{ $aiChatbot->is_active ? 'Enabled' : 'Disabled' }}
            </span>
        @endif
    </div>

    @if (! $aiChatbotAvailable)
        <section class="{{ $card }} mt-7 p-6 sm:p-8">
            <div class="flex flex-col items-start gap-5 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-start gap-4">
                    <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300"><i class="bi bi-lock-fill"></i></span>
                    <div>
                        <h2 class="text-xl font-semibold text-slate-950 dark:text-white">Unlock AI Chatbot</h2>
                        <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500 dark:text-slate-400">AI Chatbot is available on paid plans. Subscribe to Growth or Scale to configure your assistant and connect it to your website.</p>
                    </div>
                </div>
                <a href="{{ route('marketing', ['tab' => 'settings', 'settings_tab' => 'billing']) }}" class="inline-flex shrink-0 items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-emerald-700"><i class="bi bi-stars"></i> View paid plans</a>
            </div>
        </section>
    @else
    <nav class="mt-7 flex flex-wrap gap-2 border-b border-slate-200 dark:border-slate-800" aria-label="AI Chatbot sections">
        @foreach (['settings' => 'Settings', 'knowledge' => 'Knowledge Base', 'conversations' => 'Conversations', 'installation' => 'Installation'] as $tabKey => $tabLabel)
            <a href="{{ route('marketing', ['tab' => 'ai-chatbot', 'ai_chatbot_tab' => $tabKey]) }}" class="border-b-2 px-3 py-3 text-sm font-medium transition {{ $aiChatbotTab === $tabKey ? 'border-emerald-600 text-emerald-700 dark:border-emerald-400 dark:text-emerald-300' : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-700 dark:text-slate-400 dark:hover:border-slate-600 dark:hover:text-slate-200' }}" @if ($aiChatbotTab === $tabKey) aria-current="page" @endif>
                {{ $tabLabel }}
            </a>
        @endforeach
    </nav>

    @if ($aiChatbotTab === 'settings')
        @unless ($aiChatbotReady)
        <div class="mt-7 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200" role="alert">
            AI Chatbot storage is not ready yet. Run the latest database migrations, then reload this page.
        </div>
        @else
        <div class="mt-7 grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(280px,0.38fr)]">
            <section class="{{ $card }} p-6 sm:p-7">
                <div class="flex items-start gap-3">
                    <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300"><i class="bi bi-sliders"></i></span>
                    <div>
                        <h2 class="text-lg font-semibold text-slate-950 dark:text-white">Chatbot settings</h2>
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">These details shape how the assistant represents your website.</p>
                    </div>
                </div>

                <form class="mt-6 grid gap-5" action="{{ route('marketing.ai-chatbot.update') }}" method="POST">
                    @csrf

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label class="{{ $label }}" for="aiChatbotName">Person or business name</label>
                            <input id="aiChatbotName" name="name" type="text" class="{{ $input }}" value="{{ old('name', $aiChatbot?->name) }}" placeholder="Faisal Imtiaz" required>
                        </div>
                        <div>
                            <label class="{{ $label }}" for="aiChatbotDisplayName">Chatbot display name</label>
                            <input id="aiChatbotDisplayName" name="chatbot_name" type="text" class="{{ $input }}" value="{{ old('chatbot_name', $aiChatbot?->chatbot_name) }}" placeholder="Ask Faisal" required>
                        </div>
                    </div>

                    <div>
                        <label class="{{ $label }}" for="aiChatbotDomain">Website domain</label>
                        <input id="aiChatbotDomain" name="website_domain" type="text" class="{{ $input }}" value="{{ old('website_domain', $aiChatbot?->website_domain) }}" placeholder="example.com" required>
                        <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">Enter the exact hostname that will embed the widget. https:// is optional; www and non-www hosts are treated as different websites.</p>
                    </div>

                    <div>
                        <div class="flex flex-wrap items-end justify-between gap-2">
                            <label class="{{ $label }} mb-0" for="aiChatbotGeminiKey">Gemini API key</label>
                            <a href="https://aistudio.google.com/app/apikey" target="_blank" rel="noopener" class="text-xs font-medium text-emerald-700 hover:underline dark:text-emerald-300">Get a free key in Google AI Studio <i class="bi bi-box-arrow-up-right"></i></a>
                        </div>
                        <input id="aiChatbotGeminiKey" name="gemini_api_key" type="password" class="{{ $input }} mt-2" autocomplete="new-password" placeholder="Paste your Gemini API key">
                        @if ($aiChatbot?->hasGeminiApiKey())
                            <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">Saved key: <code class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-slate-700 dark:bg-slate-800 dark:text-slate-200">{{ $aiChatbot->maskedGeminiApiKey() }}</code>. Leave blank to keep it.</p>
                        @else
                            <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">The key is encrypted before it is stored and is never shown after saving.</p>
                        @endif
                        <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">Use a key created in Google AI Studio with Gemini API access. This key is used by the server, so browser-only HTTP referrer restrictions may block verification.</p>
                    </div>

                    <div>
                        <label class="{{ $label }}" for="aiChatbotGeminiModel">Gemini model</label>
                        <select id="aiChatbotGeminiModel" name="gemini_model" class="{{ $input }}" required>
                            @foreach (config('services.gemini.models', []) as $modelId => $modelLabel)
                                <option value="{{ $modelId }}" @selected(old('gemini_model', $aiChatbot?->gemini_model ?: config('services.gemini.model', 'gemini-3.5-flash-lite')) === $modelId)>{{ $modelLabel }}</option>
                            @endforeach
                        </select>
                        <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">The API key is tested against this model and the selected model is used for visitor responses.</p>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <button type="submit" formaction="{{ route('marketing.ai-chatbot.test-key') }}" formnovalidate class="inline-flex items-center justify-center gap-2 rounded-lg border border-emerald-200 px-4 py-2.5 text-sm font-medium text-emerald-700 transition hover:bg-emerald-50 dark:border-emerald-500/30 dark:text-emerald-300 dark:hover:bg-emerald-500/10">
                            <i class="bi bi-shield-check"></i>
                            Test API key
                        </button>
                        <span class="text-xs text-slate-500 dark:text-slate-400">Tests the selected model with your chatbot’s knowledge. Leave the key blank to test the saved key. Testing does not save changes.</span>
                    </div>

                    <div>
                        <label class="{{ $label }}" for="aiChatbotWelcome">Welcome message</label>
                        <textarea id="aiChatbotWelcome" name="welcome_message" rows="4" maxlength="2000" class="{{ $input }} resize-y" required>{{ old('welcome_message', $aiChatbot?->welcome_message ?: $defaultWelcomeMessage) }}</textarea>
                    </div>

                    <div>
                        <label class="{{ $label }}" for="aiChatbotSuggestions">Suggested questions</label>
                        <textarea id="aiChatbotSuggestions" name="suggested_questions" rows="6" maxlength="2000" class="{{ $input }} resize-y" aria-describedby="aiChatbotSuggestionsHelp">{{ old('suggested_questions', implode("\n", $aiChatbot?->suggestedQuestions() ?? \App\Models\AiChatbot::DEFAULT_SUGGESTED_QUESTIONS)) }}</textarea>
                        <p id="aiChatbotSuggestionsHelp" class="mt-2 text-xs text-slate-500 dark:text-slate-400">Add one question per line, up to {{ \App\Models\AiChatbot::MAX_SUGGESTED_QUESTIONS }} questions with {{ \App\Models\AiChatbot::MAX_SUGGESTED_QUESTION_CHARACTERS }} characters each. Visitors can click these to start a conversation. Leave empty to hide suggestions. Make sure your knowledge base contains the answers.</p>
                        @error('suggested_questions')
                            <p class="mt-2 text-xs text-red-600" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label class="{{ $label }}" for="aiChatbotColor">Primary chatbot color</label>
                            <div class="flex items-center gap-3">
                                <input id="aiChatbotColor" name="primary_color" type="color" class="h-10 w-14 cursor-pointer rounded-lg border border-slate-300 bg-white p-1 dark:border-slate-700 dark:bg-slate-950" value="{{ old('primary_color', $aiChatbot?->primary_color ?: $defaultPrimaryColor) }}" required>
                                <span class="text-xs text-slate-500 dark:text-slate-400">Used for the launcher and highlights.</span>
                            </div>
                        </div>
                        <div>
                            <label class="{{ $label }}" for="aiChatbotContactUrl">Contact page URL <span class="font-normal text-slate-400">(optional)</span></label>
                            <input id="aiChatbotContactUrl" name="contact_url" type="url" class="{{ $input }}" value="{{ old('contact_url', $aiChatbot?->contact_url) }}" placeholder="https://example.com/contact">
                        </div>
                    </div>

                    <label class="flex items-start gap-3 rounded-lg border border-slate-200 p-4 dark:border-slate-800">
                        <input name="is_active" type="checkbox" value="1" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 dark:border-slate-600 dark:bg-slate-950" @checked(old('is_active', $aiChatbot?->exists ? $aiChatbot->is_active : true))>
                        <span>
                            <span class="block text-sm font-medium text-slate-800 dark:text-slate-200">Enable chatbot</span>
                            <span class="mt-1 block text-xs leading-5 text-slate-500 dark:text-slate-400">Keep this off while you are preparing the chatbot or website embed.</span>
                        </span>
                    </label>

                    <label class="flex items-start gap-3 rounded-lg border border-slate-200 p-4 dark:border-slate-800">
                        <input name="conversation_logging_enabled" type="checkbox" value="1" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 dark:border-slate-600 dark:bg-slate-950" @checked(old('conversation_logging_enabled', $aiChatbot?->exists ? $aiChatbot->conversation_logging_enabled : true))>
                        <span>
                            <span class="block text-sm font-medium text-slate-800 dark:text-slate-200">Store conversation history</span>
                            <span class="mt-1 block text-xs leading-5 text-slate-500 dark:text-slate-400">When enabled, recent anonymous visitor conversations are available in the Conversations tab and deleted automatically after 30 days.</span>
                        </span>
                    </label>

                    <div>
                        <label class="{{ $label }}" for="aiChatbotDailyLimit">Daily request limit</label>
                        <input id="aiChatbotDailyLimit" name="daily_request_limit" type="number" min="1" max="100000" class="{{ $input }}" value="{{ old('daily_request_limit', $aiChatbot?->daily_request_limit ?: config('services.gemini.daily_request_limit', 100)) }}" required>
                        <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">Maximum visitor requests this chatbot can send to Gemini per day. This limit is isolated to this chatbot.</p>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 pt-5 dark:border-slate-800">
                        <p class="text-xs text-slate-500 dark:text-slate-400">Gemini model: <span class="font-medium text-slate-700 dark:text-slate-200">{{ $aiChatbot?->gemini_model ?: config('services.gemini.model', 'gemini-3.5-flash-lite') }}</span></p>
                        <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-medium text-white transition hover:bg-emerald-700"><i class="bi bi-check2"></i> Save chatbot settings</button>
                    </div>
                </form>
            </section>

            <aside class="space-y-6">
                <section class="{{ $card }} p-6">
                    <div class="flex items-start gap-3">
                        <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300"><i class="bi bi-lightbulb"></i></span>
                        <div>
                            <h2 class="text-lg font-semibold text-slate-950 dark:text-white">How it works</h2>
                            <p class="mt-1 text-sm leading-6 text-slate-500 dark:text-slate-400">Your chatbot will use this identity and Gemini API key when the website integration is connected.</p>
                        </div>
                    </div>
                    <ul class="mt-5 space-y-3 text-sm leading-6 text-slate-600 dark:text-slate-300">
                        <li class="flex gap-2"><i class="bi bi-check2 text-emerald-600 dark:text-emerald-300"></i><span>One chatbot is supported per user for now.</span></li>
                        <li class="flex gap-2"><i class="bi bi-check2 text-emerald-600 dark:text-emerald-300"></i><span>Your API key is encrypted at rest.</span></li>
                        <li class="flex gap-2"><i class="bi bi-check2 text-emerald-600 dark:text-emerald-300"></i><span>Saved keys are only shown as a masked value.</span></li>
                    </ul>
                </section>

                <section class="rounded-xl border border-slate-200 bg-slate-50 p-6 dark:border-slate-800 dark:bg-slate-950">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Next step</p>
                    <h2 class="mt-2 text-lg font-semibold text-slate-950 dark:text-white">Connect it to your website</h2>
                    <p class="mt-2 text-sm leading-6 text-slate-500 dark:text-slate-400">The public embed and live Gemini conversation flow will be connected after these settings are ready.</p>
                </section>
            </aside>
        </div>
        @endunless
    @elseif ($aiChatbotTab === 'knowledge')
        @include('marketing.ai-chatbot-knowledge')
    @elseif ($aiChatbotTab === 'conversations')
        @include('marketing.ai-chatbot-conversations')
    @elseif ($aiChatbotTab === 'installation')
        @include('marketing.ai-chatbot-installation')
    @endif
    @endif
</div>
