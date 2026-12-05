@php
    $chatbotPublicId = config('services.gemini.public_id');

    if (! $chatbotPublicId) {
        try {
            $host = request()->getHost();
            $chatbotPublicId = \App\Models\AiChatbot::query()
                ->where(function ($query) use ($host) {
                    // Support legacy records that saved the scheme while
                    // keeping hostname matching exact (www is not equivalent).
                    $query->where('website_domain', $host)
                        ->orWhere('website_domain', 'https://'.$host)
                        ->orWhere('website_domain', 'http://'.$host);
                })
                ->where('is_active', true)
                ->value('public_id');
        } catch (\Throwable) {
            $chatbotPublicId = null;
        }
    }
@endphp

@if ($chatbotPublicId)
    <script src="{{ route('widgets.chatbot.script') }}" data-chatbot-id="{{ $chatbotPublicId }}" defer></script>
@endif
