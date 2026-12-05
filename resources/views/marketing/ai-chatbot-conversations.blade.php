@php
    $conversationSessions = $conversationSessions ?? collect();
    $selectedConversation = $selectedConversation ?? null;
    $loggingEnabled = (bool) ($aiChatbot?->conversation_logging_enabled ?? true);
@endphp

<div class="mt-7 space-y-6">
    <section class="{{ $card }} p-6 sm:p-7">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="flex items-start gap-3">
                <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300"><i class="bi bi-chat-left-text"></i></span>
                <div>
                    <h2 class="text-lg font-semibold text-slate-950 dark:text-white">Recent conversations</h2>
                    <p class="mt-1 max-w-2xl text-sm leading-6 text-slate-500 dark:text-slate-400">Review recent visitor questions for this chatbot only. Stored conversations are automatically deleted after 30 days.</p>
                </div>
            </div>
            <span class="inline-flex items-center gap-2 rounded-full {{ $loggingEnabled ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300' }} px-3 py-1.5 text-xs font-medium"><span class="h-1.5 w-1.5 rounded-full {{ $loggingEnabled ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>{{ $loggingEnabled ? 'Conversation logging enabled' : 'Conversation logging disabled' }}</span>
        </div>
    </section>

    @if (! $aiChatbot?->exists)
        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">Save your chatbot settings before viewing conversations.</div>
    @elseif (! $loggingEnabled)
        <div class="rounded-lg border border-slate-200 bg-slate-50 px-5 py-4 text-sm leading-6 text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300">Permanent conversation logging is disabled. New visitor messages are processed for responses but are not stored.</div>
    @elseif ($conversationSessions->isEmpty())
        <div class="rounded-xl border border-dashed border-slate-300 px-5 py-14 text-center dark:border-slate-700">
            <i class="bi bi-chat-square-text text-3xl text-slate-400"></i>
            <p class="mt-3 text-sm font-medium text-slate-700 dark:text-slate-200">No conversations yet</p>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Visitor conversations will appear here after your chatbot receives messages.</p>
        </div>
    @else
        <div class="grid gap-6 xl:grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)]">
            <section class="{{ $card }} overflow-hidden">
                <div class="border-b border-slate-200 px-6 py-4 dark:border-slate-800">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Latest 50 conversations</p>
                </div>
                <div class="divide-y divide-slate-200 dark:divide-slate-800">
                    @foreach ($conversationSessions as $session)
                        <a href="{{ route('marketing', ['tab' => 'ai-chatbot', 'ai_chatbot_tab' => 'conversations', 'conversation_id' => $session->id]) }}" class="block px-6 py-5 transition hover:bg-emerald-50 dark:hover:bg-emerald-500/10 {{ $selectedConversation?->id === $session->id ? 'bg-emerald-50/60 dark:bg-emerald-500/5' : '' }}">
                            <div class="flex items-start justify-between gap-4">
                                <div class="min-w-0">
                                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $session->last_activity_at?->format('M j, Y · g:i A') }}</p>
                                    <p class="mt-2 line-clamp-2 text-sm font-medium leading-5 text-slate-900 dark:text-white">{{ Str::limit($session->first_visitor_question ?: 'No visitor question recorded', 130) }}</p>
                                </div>
                                <span class="shrink-0 rounded-full bg-slate-100 px-2 py-1 text-[11px] font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300">{{ $session->messages_count }} {{ Str::plural('message', $session->messages_count) }}</span>
                            </div>
                            <p class="mt-3 truncate text-xs text-slate-500 dark:text-slate-400"><i class="bi bi-globe2 mr-1"></i>{{ $session->website_origin ?: 'Website origin unavailable' }}</p>
                        </a>
                    @endforeach
                </div>
            </section>

            <section class="{{ $card }} min-h-[420px] p-6 sm:p-7">
                @if ($selectedConversation)
                    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-5 dark:border-slate-800">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Conversation details</p>
                            <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Started {{ $selectedConversation->started_at?->format('M j, Y · g:i A') }} · {{ $selectedConversation->website_origin ?: 'Origin unavailable' }}</p>
                        </div>
                        <form method="POST" action="{{ route('marketing.ai-chatbot.conversations.destroy', $selectedConversation->id) }}" onsubmit="return confirm('Delete this conversation permanently?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex items-center gap-2 rounded-lg border border-rose-200 px-3 py-2 text-xs font-medium text-rose-600 hover:bg-rose-50 dark:border-rose-500/30 dark:text-rose-300 dark:hover:bg-rose-500/10"><i class="bi bi-trash3"></i> Delete</button>
                        </form>
                    </div>
                    <div class="mt-6 space-y-4">
                        @forelse ($selectedConversation->messages as $message)
                            <div class="flex {{ $message->role === 'user' ? 'justify-end' : 'justify-start' }}">
                                <div class="max-w-[88%] rounded-xl px-4 py-3 {{ $message->role === 'user' ? 'rounded-tr-sm bg-emerald-600 text-white' : 'rounded-tl-sm bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200' }}">
                                    <p class="mb-1 text-[10px] font-semibold uppercase tracking-wide opacity-70">{{ $message->role === 'user' ? 'Visitor' : 'Assistant' }}</p>
                                    <p class="whitespace-pre-line text-sm leading-6">{{ $message->content }}</p>
                                    <p class="mt-2 text-[10px] opacity-60">{{ $message->created_at?->format('g:i A') }}</p>
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-slate-500 dark:text-slate-400">No messages are stored for this conversation.</p>
                        @endforelse
                    </div>
                @else
                    <div class="flex h-full min-h-[360px] flex-col items-center justify-center text-center">
                        <i class="bi bi-arrow-left text-2xl text-slate-400 xl:hidden"></i>
                        <i class="bi bi-chat-square-quote hidden text-3xl text-slate-400 xl:block"></i>
                        <p class="mt-3 text-sm font-medium text-slate-700 dark:text-slate-200">Select a conversation</p>
                        <p class="mt-1 max-w-xs text-sm leading-6 text-slate-500 dark:text-slate-400">Click a conversation on the left to view its complete visitor and assistant message history.</p>
                    </div>
                @endif
            </section>
        </div>
    @endif
</div>
