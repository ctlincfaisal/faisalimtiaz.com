<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>AI chatbot</title>
    <style>
        :root {
            color-scheme: light;
            --chatbot-primary: #10b981;
            --chatbot-ink: #111827;
            --chatbot-muted: #64748b;
            --chatbot-line: #e2e8f0;
            --chatbot-surface: #ffffff;
            --chatbot-panel: #f8fafc;
        }

        * { box-sizing: border-box; }

        html, body {
            width: 100%;
            height: 100%;
            margin: 0;
            overflow: hidden;
            background: transparent;
            color: var(--chatbot-ink);
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }

        button, input { font: inherit; }
        button { cursor: pointer; }
        [hidden] { display: none !important; }

        .chatbot-shell {
            position: fixed;
            inset: 0;
            pointer-events: none;
        }

        .chatbot-launcher,
        .chatbot-panel {
            pointer-events: auto;
        }

        .chatbot-launcher {
            position: absolute;
            right: 24px;
            bottom: 24px;
            display: inline-flex;
            width: 56px;
            height: 56px;
            align-items: center;
            justify-content: center;
            border: 0;
            border-radius: 50%;
            background: var(--chatbot-primary);
            color: #ffffff;
            box-shadow: 0 12px 30px rgba(15, 23, 42, .24);
            transition: transform .18s ease, box-shadow .18s ease, filter .18s ease;
        }

        .chatbot-launcher:hover,
        .chatbot-launcher:focus-visible {
            filter: brightness(.94);
            transform: translateY(-2px);
            box-shadow: 0 16px 34px rgba(15, 23, 42, .28);
            outline: none;
        }

        .chatbot-launcher svg { width: 24px; height: 24px; }
        .chatbot-shell[data-open="true"] .chatbot-launcher-open { display: none; }
        .chatbot-shell[data-open="false"] .chatbot-launcher-close { display: none; }

        .chatbot-panel {
            position: absolute;
            right: 24px;
            bottom: 94px;
            display: flex;
            width: min(390px, calc(100vw - 32px));
            height: min(500px, calc(100vh - 112px));
            min-height: 0;
            flex-direction: column;
            overflow: hidden;
            border: 1px solid rgba(15, 23, 42, .12);
            border-radius: 20px;
            background: var(--chatbot-panel);
            box-shadow: 0 24px 70px rgba(15, 23, 42, .24), 0 4px 18px rgba(15, 23, 42, .08);
            opacity: 0;
            pointer-events: none;
            transform: translateY(12px) scale(.97);
            transform-origin: bottom right;
            visibility: hidden;
            transition: opacity .22s ease, transform .22s ease, visibility .22s ease;
        }

        .chatbot-shell[data-open="true"] .chatbot-panel {
            opacity: 1;
            pointer-events: auto;
            transform: translateY(0) scale(1);
            visibility: visible;
        }

        /* Fit portal previews to their iframe, including short mobile screens. */
        .chatbot-shell[data-preview="true"] .chatbot-panel {
            inset: 16px 16px 84px;
            width: auto;
            height: auto;
            min-height: 0;
        }
        .chatbot-shell[data-preview="true"] .chatbot-launcher { right: 16px; bottom: 16px; }

        .chatbot-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 16px 17px 14px;
            background: var(--chatbot-ink);
            color: #ffffff;
        }

        .chatbot-identity { display: flex; align-items: center; gap: 10px; min-width: 0; }

        .chatbot-avatar {
            display: inline-flex;
            width: 34px;
            height: 34px;
            flex: 0 0 34px;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: var(--chatbot-primary);
            color: #ffffff;
            font-size: 14px;
            font-weight: 800;
        }

        .chatbot-title, .chatbot-subtitle, .chatbot-disclosure { margin: 0; }
        .chatbot-title { overflow: hidden; font-size: 14px; font-weight: 750; line-height: 1.2; text-overflow: ellipsis; white-space: nowrap; }
        .chatbot-subtitle { margin-top: 3px; color: #cbd5e1; font-size: 11px; }

        .chatbot-header-actions { display: flex; align-items: center; gap: 4px; }

        .chatbot-icon-button {
            display: inline-flex;
            width: 30px;
            height: 30px;
            align-items: center;
            justify-content: center;
            border: 0;
            border-radius: 50%;
            background: transparent;
            color: #cbd5e1;
        }

        .chatbot-icon-button:hover,
        .chatbot-icon-button:focus-visible { background: rgba(255, 255, 255, .12); color: #ffffff; outline: none; }
        .chatbot-icon-button svg { width: 16px; height: 16px; }

        .chatbot-messages {
            display: flex;
            flex: 1;
            min-height: 0;
            flex-direction: column;
            gap: 11px;
            overflow-y: auto;
            padding: 17px;
            scroll-behavior: smooth;
            scrollbar-width: thin;
        }

        .chatbot-message {
            max-width: 88%;
            padding: 10px 12px;
            border-radius: 14px;
            font-size: 12px;
            line-height: 1.55;
            overflow-wrap: anywhere;
        }

        .chatbot-message p { margin: 0; white-space: pre-wrap; }
        .chatbot-message--assistant { align-self: flex-start; border-top-left-radius: 5px; background: var(--chatbot-surface); color: var(--chatbot-ink); }
        .chatbot-message--user { align-self: flex-end; border-top-right-radius: 5px; background: var(--chatbot-primary); color: #ffffff; }

        .chatbot-suggestions { display: flex; flex-direction: column; align-items: flex-start; gap: 7px; }
        .chatbot-suggestions-label { margin: 2px 0 0; color: var(--chatbot-muted); font-size: 10px; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; }
        .chatbot-suggestions button {
            max-width: 100%;
            padding: 7px 10px;
            border: 1px solid var(--chatbot-line);
            border-radius: 999px;
            background: transparent;
            color: var(--chatbot-ink);
            font-size: 11px;
            line-height: 1.25;
            text-align: left;
        }

        .chatbot-suggestions button:hover,
        .chatbot-suggestions button:focus-visible { border-color: var(--chatbot-primary); outline: none; }

        .chatbot-typing {
            display: flex;
            width: fit-content;
            align-items: center;
            gap: 4px;
            padding: 11px 12px;
            border-radius: 14px;
            border-top-left-radius: 5px;
            background: var(--chatbot-surface);
        }

        .chatbot-typing span { width: 5px; height: 5px; border-radius: 50%; background: var(--chatbot-muted); animation: chatbot-bounce 1.1s infinite ease-in-out; }
        .chatbot-typing span:nth-child(2) { animation-delay: .12s; }
        .chatbot-typing span:nth-child(3) { animation-delay: .24s; }

        .chatbot-composer { display: flex; align-items: center; gap: 8px; margin: 0 14px; padding: 7px 7px 7px 12px; border: 1px solid var(--chatbot-line); border-radius: 14px; background: var(--chatbot-surface); }
        .chatbot-input { width: 100%; min-width: 0; border: 0; outline: 0; background: transparent; color: var(--chatbot-ink); font-size: 12px; }
        .chatbot-input::placeholder { color: var(--chatbot-muted); }
        .chatbot-input:disabled { opacity: .6; }
        .chatbot-send { display: inline-flex; width: 32px; height: 32px; flex: 0 0 32px; align-items: center; justify-content: center; border: 0; border-radius: 10px; background: var(--chatbot-primary); color: #ffffff; }
        .chatbot-send:disabled { cursor: wait; opacity: .55; }
        .chatbot-send svg { width: 15px; height: 15px; }
        .chatbot-contact { padding: 8px 17px 0; color: var(--chatbot-primary); font-size: 11px; text-align: center; }
        .chatbot-contact a { color: inherit; font-weight: 650; text-decoration: none; }
        .chatbot-contact a:hover { text-decoration: underline; }
        .chatbot-disclosure { padding: 8px 17px 13px; color: var(--chatbot-muted); font-size: 9px; text-align: center; }

        @keyframes chatbot-bounce {
            0%, 60%, 100% { opacity: .55; transform: translateY(0); }
            30% { opacity: 1; transform: translateY(-3px); }
        }

        @media (max-width: 480px) {
            .chatbot-launcher { right: 16px; bottom: 16px; width: 52px; height: 52px; }
            .chatbot-panel { right: 16px; bottom: 84px; width: calc(100vw - 32px); height: min(500px, calc(100vh - 100px)); }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration: .01ms !important; transition-duration: .01ms !important; scroll-behavior: auto !important; }
        }
    </style>
</head>
<body>
<main class="chatbot-shell" data-chatbot-shell data-open="false" hidden>
    <section class="chatbot-panel" data-chatbot-panel role="dialog" aria-modal="false" aria-labelledby="chatbot-title" aria-describedby="chatbot-subtitle">
        <header class="chatbot-header">
            <div class="chatbot-identity">
                <span class="chatbot-avatar" data-chatbot-avatar aria-hidden="true">A</span>
                <div>
                    <h1 class="chatbot-title" id="chatbot-title" data-chatbot-title>AI Assistant</h1>
                    <p class="chatbot-subtitle" id="chatbot-subtitle">AI Assistant</p>
                </div>
            </div>
            <div class="chatbot-header-actions">
                <button type="button" class="chatbot-icon-button" data-chatbot-new aria-label="Start a new conversation" title="New conversation">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7"></path><path d="M3 4v6h6"></path></svg>
                </button>
                <button type="button" class="chatbot-icon-button" data-chatbot-close aria-label="Close chat">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"></path></svg>
                </button>
            </div>
        </header>

        <div class="chatbot-messages" data-chatbot-messages aria-live="polite" aria-relevant="additions">
            <div class="chatbot-message chatbot-message--assistant" data-chatbot-welcome><p></p></div>
            <div class="chatbot-suggestions" data-chatbot-suggestions hidden>
                <p class="chatbot-suggestions-label">Try asking</p>
            </div>
            <div class="chatbot-typing" data-chatbot-typing aria-label="Assistant is typing" hidden><span></span><span></span><span></span></div>
        </div>

        <p class="chatbot-contact" data-chatbot-contact hidden><a data-chatbot-contact-link target="_blank" rel="noopener noreferrer">Contact us</a></p>
        <form class="chatbot-composer" data-chatbot-form>
            <label for="chatbot-input" style="position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0">Message AI Assistant</label>
            <input id="chatbot-input" class="chatbot-input" data-chatbot-input type="text" maxlength="500" autocomplete="off" placeholder="Ask a question...">
            <button type="submit" class="chatbot-send" data-chatbot-send aria-label="Send message">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 2 11 13"></path><path d="m22 2-7 20-9-4Z"></path></svg>
            </button>
        </form>
        <p class="chatbot-disclosure" data-chatbot-disclosure>AI-generated responses may be imperfect. Messages may be stored and processed by an AI provider.</p>
    </section>

    <button type="button" class="chatbot-launcher" data-chatbot-open aria-expanded="false" aria-controls="chatbot-title" aria-label="Open AI chat">
        <svg class="chatbot-launcher-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 11.5a8.4 8.4 0 0 1-9 8.5 8.5 8.5 0 0 1-4.3-1.2L3 20l1.2-3.7A8.3 8.3 0 0 1 3.5 12 8.5 8.5 0 0 1 12 3.5a8.5 8.5 0 0 1 8 8Z"></path><path d="M8 12h.01M12 12h.01M16 12h.01"></path></svg>
        <svg class="chatbot-launcher-close" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"></path></svg>
    </button>
</main>

<script>
(function () {
    'use strict';

    var shell = document.querySelector('[data-chatbot-shell]');
    var parentOrigin = '*';
    var config = null;
    var history = [];
    var busy = false;
    var visitorSessionId = createVisitorSessionId();
    var previewChatbotId = @json($previewChatbotId ?? null);
    shell.dataset.preview = String(Boolean(previewChatbotId));

    try {
        if (document.referrer) {
            parentOrigin = new URL(document.referrer).origin;
        }
    } catch (error) {}

    function postToParent(data) {
        window.parent.postMessage(data, parentOrigin);
    }

    function createVisitorSessionId() {
        if (window.crypto && typeof window.crypto.randomUUID === 'function') {
            return window.crypto.randomUUID();
        }

        if (window.crypto && typeof window.crypto.getRandomValues === 'function') {
            var bytes = new Uint8Array(16);
            window.crypto.getRandomValues(bytes);
            return Array.prototype.map.call(bytes, function (byte) {
                return byte.toString(16).padStart(2, '0');
            }).join('');
        }

        return 'v-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2) + Math.random().toString(36).slice(2);
    }

    function scrollLatest() {
        window.requestAnimationFrame(function () {
            var messages = shell.querySelector('[data-chatbot-messages]');
            messages.scrollTop = messages.scrollHeight;
        });
    }

    function setOpen(open) {
        shell.dataset.open = String(open);
        var launcher = shell.querySelector('[data-chatbot-open]');
        launcher.setAttribute('aria-expanded', String(open));
        launcher.setAttribute('aria-label', open ? 'Close AI chat' : 'Open AI chat');
        shell.querySelector('[data-chatbot-panel]').setAttribute('aria-modal', open ? 'true' : 'false');
        postToParent({ type: 'ai-chatbot-resize', open: open });
        if (open) {
            window.setTimeout(function () { shell.querySelector('[data-chatbot-input]').focus(); }, 180);
            scrollLatest();
        }
    }

    function addMessage(text, type) {
        var message = document.createElement('div');
        message.className = 'chatbot-message chatbot-message--' + type;
        var paragraph = document.createElement('p');
        paragraph.textContent = text;
        message.appendChild(paragraph);
        var typing = shell.querySelector('[data-chatbot-typing]');
        typing.parentNode.insertBefore(message, typing);
        scrollLatest();
    }

    function setBusy(isBusy) {
        busy = isBusy;
        shell.querySelector('[data-chatbot-typing]').hidden = !isBusy;
        shell.querySelector('[data-chatbot-input]').disabled = isBusy;
        shell.querySelector('[data-chatbot-send]').disabled = isBusy;
        scrollLatest();
    }

    function sendMessage(text) {
        var question = text.trim();
        if (!question || busy || !config) return;

        addMessage(question, 'user');
        shell.querySelector('[data-chatbot-input]').value = '';
        history.push({ role: 'user', content: question });
        shell.querySelector('[data-chatbot-suggestions]').hidden = true;
        setBusy(true);

        fetch(config.message_url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            credentials: 'omit',
            body: JSON.stringify({
                message: question,
                history: history.slice(-7, -1),
                visitor_session_id: visitorSessionId,
                website_origin: parentOrigin === '*' ? null : parentOrigin,
            }),
        })
            .then(function (response) {
                return response.json().catch(function () { return {}; }).then(function (data) {
                    if (!response.ok) throw new Error(data.message || 'The chatbot is temporarily unavailable.');
                    return data;
                });
            })
            .then(function (data) {
                var answer = typeof data.message === 'string' && data.message.trim() ? data.message.trim() : 'The chatbot could not produce a response right now.';
                history.push({ role: 'model', content: answer });
                addMessage(answer, 'assistant');
            })
            .catch(function (error) {
                addMessage(error.message || 'The chatbot is temporarily unavailable. Please try again later.', 'assistant');
            })
            .finally(function () {
                setBusy(false);
                shell.querySelector('[data-chatbot-input]').focus();
            });
    }

    function startNewConversation() {
        if (busy || !config) return;
        history = [];
        visitorSessionId = createVisitorSessionId();
        shell.querySelectorAll('.chatbot-message--user, .chatbot-message--assistant:not([data-chatbot-welcome])').forEach(function (message) { message.remove(); });
        shell.querySelector('[data-chatbot-welcome] p').textContent = config.welcome_message;
        shell.querySelector('[data-chatbot-suggestions]').hidden = !shell.querySelector('[data-chatbot-suggestion]');
        scrollLatest();
    }

    function renderSuggestions(questions) {
        var container = shell.querySelector('[data-chatbot-suggestions]');
        container.querySelectorAll('button').forEach(function (button) { button.remove(); });
        var visibleQuestions = questions.filter(function (question) {
            return typeof question === 'string' && question.trim() !== '';
        }).slice(0, @json(\App\Models\AiChatbot::MAX_SUGGESTED_QUESTIONS));
        visibleQuestions.forEach(function (question) {
            var button = document.createElement('button');
            button.type = 'button';
            button.textContent = question;
            button.setAttribute('data-chatbot-suggestion', question);
            button.addEventListener('click', function () { sendMessage(question); });
            container.appendChild(button);
        });
        container.hidden = visibleQuestions.length === 0 || history.length > 0;
    }

    function applyConfig(nextConfig) {
        if (!nextConfig || typeof nextConfig !== 'object') return;

        config = nextConfig;
        renderSuggestions(Array.isArray(config.suggested_questions)
            ? config.suggested_questions
            : @json(\App\Models\AiChatbot::DEFAULT_SUGGESTED_QUESTIONS));
        var primary = /^#[0-9a-fA-F]{6}$/.test(config.primary_color) ? config.primary_color : '#10b981';
        shell.style.setProperty('--chatbot-primary', primary);
        shell.querySelector('[data-chatbot-title]').textContent = config.chatbot_name;
        shell.querySelector('[data-chatbot-avatar]').textContent = config.chatbot_name.trim().charAt(0).toUpperCase() || 'A';
        shell.querySelector('[data-chatbot-welcome] p').textContent = config.welcome_message || 'How can I help you?';
        shell.querySelector('[data-chatbot-disclosure]').textContent = config.privacy_notice || 'AI-generated responses may be imperfect. Messages may be stored and processed by an AI provider.';

        var contact = shell.querySelector('[data-chatbot-contact]');
        var contactLink = shell.querySelector('[data-chatbot-contact-link]');
        if (typeof config.contact_url === 'string' && /^https?:\/\//i.test(config.contact_url)) {
            contactLink.href = config.contact_url;
            contact.hidden = false;
        }

        shell.hidden = false;
        setOpen(Boolean(previewChatbotId));
        postToParent({ type: 'ai-chatbot-configured' });
    }

    window.addEventListener('message', function (event) {
        if (event.source !== window.parent || (parentOrigin !== '*' && event.origin !== parentOrigin)) return;
        if (!event.data || event.data.type !== 'ai-chatbot-config' || !event.data.config) return;

        applyConfig(event.data.config);
    });

    shell.querySelector('[data-chatbot-open]').addEventListener('click', function () { setOpen(shell.dataset.open !== 'true'); });
    shell.querySelector('[data-chatbot-close]').addEventListener('click', function () { setOpen(false); });
    shell.querySelector('[data-chatbot-new]').addEventListener('click', startNewConversation);
    shell.querySelector('[data-chatbot-form]').addEventListener('submit', function (event) {
        event.preventDefault();
        sendMessage(shell.querySelector('[data-chatbot-input]').value);
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && shell.dataset.open === 'true') setOpen(false);
    });

    if (previewChatbotId) {
        fetch('/api/chatbot/' + encodeURIComponent(previewChatbotId) + '/config', {
            method: 'GET',
            headers: { 'Accept': 'application/json' },
            credentials: 'omit',
        })
            .then(function (response) {
                if (!response.ok) throw new Error('Preview configuration unavailable');
                return response.json();
            })
            .then(applyConfig)
            .catch(function () {});
    }

    postToParent({ type: 'ai-chatbot-ready' });
}());
</script>
</body>
</html>
