@php
    $aiChatbot = $aiChatbot ?? null;
    $knowledgeTotalCount = $knowledgeTotalCount ?? 0;
    $knowledgeActiveCount = $knowledgeActiveCount ?? 0;
    $apiKeyConfigured = (bool) $aiChatbot?->hasGeminiApiKey();
    $domainConfigured = filled($aiChatbot?->website_domain);
    $knowledgeAvailable = $knowledgeActiveCount > 0;
    $chatbotEnabled = (bool) ($aiChatbot?->is_active ?? false);
    $installationReady = $aiChatbot?->exists && $apiKeyConfigured && $domainConfigured && $knowledgeAvailable && $chatbotEnabled;
    $installationCode = $aiChatbot?->exists
        ? '<script src="'.route('widgets.chatbot.script').'" data-chatbot-id="'.$aiChatbot->public_id.'" defer></script>'
        : null;
    $previewConfig = $aiChatbot?->exists ? [
        'chatbot_name' => $aiChatbot->chatbot_name,
        'primary_color' => $aiChatbot->primary_color,
        'welcome_message' => $aiChatbot->welcome_message,
        'suggested_questions' => $aiChatbot->suggestedQuestions(),
        'contact_url' => $aiChatbot->contact_url,
        'privacy_notice' => $aiChatbot->conversation_logging_enabled
            ? 'Messages may be stored for up to 30 days and processed by an AI provider.'
            : 'Messages are processed by an AI provider and are not permanently stored by this chatbot.',
        'message_url' => route('api.chatbot.message', ['publicId' => $aiChatbot->public_id]),
    ] : null;
    $statusItems = [
        ['label' => 'Gemini API key configured', 'ok' => $apiKeyConfigured],
        ['label' => 'Website domain configured', 'ok' => $domainConfigured],
        ['label' => 'Knowledge base entries available', 'ok' => $knowledgeAvailable],
        ['label' => 'Chatbot enabled', 'ok' => $chatbotEnabled],
    ];
@endphp

<div class="mt-7 space-y-6">
    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(300px,0.52fr)]">
        <section class="{{ $card }} p-6 sm:p-7">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="flex items-start gap-3">
                    <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300"><i class="bi bi-code-slash"></i></span>
                    <div>
                        <h2 class="text-lg font-semibold text-slate-950 dark:text-white">Install your chatbot</h2>
                        <p class="mt-1 max-w-2xl text-sm leading-6 text-slate-500 dark:text-slate-400">Paste one script tag into your website’s global layout or footer. Settings and knowledge updates will take effect automatically.</p>
                    </div>
                </div>
                <span class="rounded-full {{ $installationReady ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300' }} px-3 py-1.5 text-xs font-medium">{{ $installationReady ? 'Ready to install' : 'Configuration incomplete' }}</span>
            </div>

            @if ($installationCode)
                <div class="mt-6">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Installation code</p>
                        <button type="button" data-copy-chatbot-code @disabled(! $installationReady) class="inline-flex items-center gap-2 rounded-lg border border-emerald-200 px-3.5 py-2 text-xs font-medium text-emerald-700 transition hover:bg-emerald-50 disabled:cursor-not-allowed disabled:opacity-45 dark:border-emerald-500/30 dark:text-emerald-300 dark:hover:bg-emerald-500/10"><i class="bi bi-copy"></i> <span data-copy-label>Copy Code</span></button>
                    </div>
                    <pre class="mt-3 overflow-x-auto rounded-xl bg-slate-950 p-5 text-xs leading-6 text-slate-200 shadow-sm"><code id="chatbotInstallationCode">{{ $installationCode }}</code></pre>
                    <p class="mt-2 text-xs leading-5 text-slate-500 dark:text-slate-400" data-copy-status aria-live="polite">Only the public chatbot identifier is included. API keys, user IDs and knowledge content stay on the backend.</p>
                    @unless ($installationReady)
                        <p class="mt-2 text-xs leading-5 text-amber-700 dark:text-amber-300">Complete all required configuration statuses before copying the installation code.</p>
                    @endunless
                </div>
            @else
                <div class="mt-6 rounded-lg border border-dashed border-slate-300 px-5 py-8 text-center dark:border-slate-700">
                    <i class="bi bi-code-slash text-2xl text-slate-400"></i>
                    <p class="mt-3 text-sm font-medium text-slate-700 dark:text-slate-200">Save your chatbot settings first</p>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">A unique installation script will be generated automatically.</p>
                </div>
            @endif

            <div class="mt-7 border-t border-slate-200 pt-6 dark:border-slate-800">
                <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Installation instructions</h3>
                <ol class="mt-4 space-y-3 text-sm leading-6 text-slate-600 dark:text-slate-300">
                    <li class="flex gap-3"><span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">1</span><span>Copy your chatbot installation code.</span></li>
                    <li class="flex gap-3"><span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">2</span><span>Open your website’s global layout or footer file.</span></li>
                    <li class="flex gap-3"><span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">3</span><span>Paste the code before the closing <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs dark:bg-slate-800">&lt;/body&gt;</code> tag.</span></li>
                    <li class="flex gap-3"><span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">4</span><span>Save your changes and refresh your website.</span></li>
                </ol>
                <p class="mt-5 rounded-lg bg-slate-50 px-4 py-3 text-xs leading-5 text-slate-500 dark:bg-slate-950 dark:text-slate-400"><span class="font-semibold text-slate-700 dark:text-slate-200">WordPress and website builders:</span> add the script through the global custom code, footer scripts, theme settings or equivalent site-wide code section if supported.</p>
            </div>
        </section>

        <aside class="space-y-6">
            <section class="{{ $card }} p-6">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-950 dark:text-white">Configuration status</h2>
                        <p class="mt-1 text-sm leading-6 text-slate-500 dark:text-slate-400">Your widget stays connected to these live settings after installation.</p>
                    </div>
                    <i class="bi bi-shield-check text-xl text-emerald-600 dark:text-emerald-300"></i>
                </div>
                <ul class="mt-5 space-y-3">
                    @foreach ($statusItems as $status)
                        <li class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 px-3.5 py-3 dark:border-slate-800">
                            <span class="text-sm text-slate-700 dark:text-slate-200">{{ $status['label'] }}</span>
                            <span class="inline-flex items-center gap-1.5 text-xs font-medium {{ $status['ok'] ? 'text-emerald-600 dark:text-emerald-300' : 'text-amber-600 dark:text-amber-300' }}"><i class="bi {{ $status['ok'] ? 'bi-check-circle-fill' : 'bi-exclamation-circle' }}"></i> {{ $status['ok'] ? 'Ready' : 'Needs setup' }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section class="rounded-xl border border-slate-200 bg-slate-50 p-6 dark:border-slate-800 dark:bg-slate-950">
                <h2 class="text-lg font-semibold text-slate-950 dark:text-white">Test before installing</h2>
                <p class="mt-2 text-sm leading-6 text-slate-500 dark:text-slate-400">Open the same isolated chatbot interface your website visitors will see.</p>
                <button type="button" data-preview-chatbot @disabled(! $installationReady) class="mt-5 inline-flex w-full items-center justify-center gap-2 rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-45"><i class="bi bi-eye"></i> Preview Chatbot</button>
                @unless ($installationReady)
                    <p class="mt-3 text-xs leading-5 text-amber-700 dark:text-amber-300">Finish the required setup above to preview a live conversation.</p>
                @endunless
            </section>
        </aside>
    </div>
</div>

<style>
    /* Keep the initial and closed states hidden even with display utilities. */
    [data-chatbot-preview-modal][hidden] { display: none !important; }
    [data-chatbot-preview-modal]:not([hidden]) { display: flex; }
    [data-chatbot-preview-content] {
        position: relative;
        height: min(730px, calc(100vh - 7rem));
        height: min(730px, calc(100dvh - 7rem));
    }
    [data-chatbot-preview-frame] { display: block; width: 100%; height: 100%; border: 0; }
    [data-chatbot-preview-status] {
        position: absolute;
        inset: 0;
        display: grid;
        place-items: center;
        padding: 24px;
        background: inherit;
        text-align: center;
    }
    [data-chatbot-preview-status][hidden] { display: none !important; }
</style>
<div class="fixed inset-0 z-[100] items-center justify-center bg-slate-950/60 p-4" data-chatbot-preview-modal hidden aria-hidden="true">
    <div class="relative flex max-h-[calc(100vh-2rem)] w-full max-w-[470px] flex-col rounded-2xl bg-white p-3 shadow-2xl dark:bg-slate-900" role="dialog" aria-modal="true" aria-labelledby="chatbotPreviewTitle">
        <div class="flex items-center justify-between gap-3 px-2 pb-2">
            <div>
                <p id="chatbotPreviewTitle" class="text-sm font-semibold text-slate-900 dark:text-white">Chatbot preview</p>
                <p class="text-xs text-slate-500 dark:text-slate-400">This preview uses the current saved configuration.</p>
            </div>
            <button type="button" data-close-chatbot-preview class="inline-flex h-8 w-8 items-center justify-center rounded-full text-slate-500 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white" aria-label="Close chatbot preview"><i class="bi bi-x-lg"></i></button>
        </div>
        <div data-chatbot-preview-content class="min-h-0 overflow-hidden rounded-xl bg-slate-100 dark:bg-slate-950">
            <iframe data-chatbot-preview-frame title="Chatbot preview" allow="clipboard-write"></iframe>
            <p data-chatbot-preview-status class="text-sm text-slate-500 dark:text-slate-400" role="status" hidden>Loading chatbot preview…</p>
        </div>
    </div>
</div>

<script>
(function () {
    var previewConfig = @json($previewConfig);
    var previewUrl = @json(route('widgets.chatbot.frame', ['chatbot_id' => $aiChatbot?->public_id]));
    var previewOrigin = new URL(previewUrl, window.location.href).origin;
    var modal = document.querySelector('[data-chatbot-preview-modal]');
    var frame = modal ? modal.querySelector('[data-chatbot-preview-frame]') : null;
    var previewStatus = modal ? modal.querySelector('[data-chatbot-preview-status]') : null;
    var previewTimeout = null;
    var copyButton = document.querySelector('[data-copy-chatbot-code]');
    var code = document.getElementById('chatbotInstallationCode');

    if (copyButton && code) {
        copyButton.addEventListener('click', function () {
            if (copyButton.disabled) return;
            var value = code.textContent || '';
            var done = function () {
                var label = copyButton.querySelector('[data-copy-label]');
                var status = document.querySelector('[data-copy-status]');
                if (label) label.textContent = 'Copied';
                if (status) status.textContent = 'Installation code copied to your clipboard.';
                window.setTimeout(function () { if (label) label.textContent = 'Copy Code'; }, 1800);
            };

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(value).then(done);
                return;
            }

            var temporary = document.createElement('textarea');
            temporary.value = value;
            temporary.style.position = 'fixed';
            temporary.style.opacity = '0';
            document.body.appendChild(temporary);
            temporary.select();
            document.execCommand('copy');
            temporary.remove();
            done();
        });
    }

    if (!modal) return;

    var openButton = document.querySelector('[data-preview-chatbot]');

    function closePreview() {
        window.clearTimeout(previewTimeout);
        modal.hidden = true;
        modal.setAttribute('aria-hidden', 'true');
        if (frame) frame.src = 'about:blank';
        document.body.classList.remove('overflow-hidden');
    }

    // Always start closed when the Installation tab is rendered. The preview
    // opens only after the user explicitly clicks the preview button.
    closePreview();

    modal.addEventListener('click', function (event) {
        if (event.target === modal || event.target.closest('[data-close-chatbot-preview]')) {
            closePreview();
        }
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !modal.hidden) closePreview();
    });

    // Keep closing independent from iframe loading or preview configuration.
    if (!frame) return;
    if (!previewConfig) return;

    function sendPreviewConfig() {
        if (frame.contentWindow) {
            frame.contentWindow.postMessage({ type: 'ai-chatbot-config', config: previewConfig }, previewOrigin);
        }
    }

    window.addEventListener('message', function (event) {
        if (event.source !== frame.contentWindow || event.origin !== previewOrigin) return;
        if (event.data && event.data.type === 'ai-chatbot-ready') {
            sendPreviewConfig();
        }
        if (event.data && event.data.type === 'ai-chatbot-configured') {
            window.clearTimeout(previewTimeout);
            if (previewStatus) previewStatus.hidden = true;
        }
    });

    frame.addEventListener('load', function () {
        if (! modal.hidden) {
            window.setTimeout(sendPreviewConfig, 0);
        }
    });

    openButton?.addEventListener('click', function () {
        if (openButton.disabled) return;
        modal.hidden = false;
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('overflow-hidden');
        if (previewStatus) {
            previewStatus.textContent = 'Loading chatbot preview…';
            previewStatus.hidden = false;
        }
        window.clearTimeout(previewTimeout);
        previewTimeout = window.setTimeout(function () {
            if (previewStatus) previewStatus.textContent = 'The preview could not load. Close it and try again.';
        }, 12000);
        frame.src = previewUrl;
    });
}());
</script>
