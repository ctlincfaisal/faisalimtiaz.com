(function () {
    'use strict';

    if (window.__faisalAiChatbotWidgetLoaded) {
        return;
    }

    var script = document.currentScript;
    if (!script) {
        var scripts = document.querySelectorAll('script[data-chatbot-id]');
        script = scripts[scripts.length - 1];
    }

    var publicId = script && script.getAttribute('data-chatbot-id');
    if (!publicId || !script) {
        return;
    }

    window.__faisalAiChatbotWidgetLoaded = true;

    var widgetUrl = new URL(script.src, document.baseURI);
    var widgetOrigin = widgetUrl.origin;
    var configUrl = widgetOrigin + '/api/chatbot/' + encodeURIComponent(publicId) + '/config';
    var frameUrl = widgetOrigin + '/widgets/chatbot-frame';
    var iframe = null;
    var isOpen = false;
    var config = null;

    function resizeFrame(open) {
        if (!iframe) {
            return;
        }

        isOpen = open === true;
        var mobile = window.innerWidth <= 480;
        var viewportHeight = window.visualViewport ? window.visualViewport.height : window.innerHeight;
        iframe.style.width = isOpen ? (mobile ? '100vw' : '430px') : '96px';
        iframe.style.height = isOpen ? Math.min(630, viewportHeight) + 'px' : '96px';
    }

    function mountFrame(config) {
        iframe = document.createElement('iframe');
        iframe.id = 'faisal-ai-chatbot-frame';
        iframe.title = config.chatbot_name || 'AI chatbot';
        iframe.setAttribute('aria-label', config.chatbot_name || 'AI chatbot');
        iframe.setAttribute('loading', 'eager');
        iframe.setAttribute('allow', 'clipboard-write');
        iframe.setAttribute('allowtransparency', 'true');
        iframe.src = frameUrl;
        iframe.style.position = 'fixed';
        iframe.style.right = '0';
        iframe.style.bottom = '0';
        iframe.style.zIndex = '2147483000';
        iframe.style.width = '96px';
        iframe.style.height = '96px';
        iframe.style.border = '0';
        iframe.style.background = 'transparent';
        // Match the frame document's explicit scheme so its transparent canvas
        // is not replaced by an opaque browser background.
        iframe.style.colorScheme = 'light';
        iframe.style.transition = 'width .22s ease, height .22s ease';
        document.body.appendChild(iframe);
    }

    window.addEventListener('message', function (event) {
        if (!iframe || event.source !== iframe.contentWindow || event.origin !== widgetOrigin) {
            return;
        }

        var data = event.data || {};
        if (data.type === 'ai-chatbot-ready') {
            iframe.contentWindow.postMessage({ type: 'ai-chatbot-config', config: config }, widgetOrigin);
        }

        if (data.type === 'ai-chatbot-resize') {
            resizeFrame(data.open === true);
        }
    });

    window.addEventListener('resize', function () {
        if (isOpen) {
            resizeFrame(true);
        }
    });

    if (window.visualViewport) {
        window.visualViewport.addEventListener('resize', function () {
            if (isOpen) resizeFrame(true);
        });
    }

    fetch(configUrl, {
        method: 'GET',
        headers: { 'Accept': 'application/json' },
        credentials: 'omit',
    })
        .then(function (response) {
            if (!response.ok) {
                throw new Error('Chatbot configuration unavailable');
            }
            return response.json();
        })
        .then(function (publicConfig) {
            if (!publicConfig || !publicConfig.message_url || !publicConfig.chatbot_name) {
                throw new Error('Invalid chatbot configuration');
            }

            config = publicConfig;
            mountFrame(config);
        })
        .catch(function () {
            // Disabled or unauthorized chatbots stay invisible and silent.
        });
}());
