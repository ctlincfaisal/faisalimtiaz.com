@php
    $suggestedCategories = [
        'About Us',
        'Services',
        'Products',
        'Pricing',
        'Portfolio',
        'Frequently Asked Questions',
        'Business Hours',
        'Contact Information',
        'Other',
    ];
    $editingKnowledge = $editingKnowledge ?? null;
    $knowledgeEntries = $knowledgeEntries ?? collect();
    $knowledgeCategories = $knowledgeCategories ?? collect();
    $knowledgeCharacterCount = $knowledgeCharacterCount ?? 0;
    $knowledgeLimit = $knowledgeLimit ?? ['entries' => 100, 'characters' => 100000, 'entry_characters' => 12000];
    $knowledgeFormAction = $editingKnowledge
        ? route('marketing.ai-chatbot.knowledge.update', $editingKnowledge->id)
        : route('marketing.ai-chatbot.knowledge.store');
@endphp

<div class="mt-7 space-y-6">
    <section class="{{ $card }} p-6 sm:p-7">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="flex items-center gap-3">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300"><i class="bi bi-journal-text"></i></span>
                    <h2 class="text-lg font-semibold text-slate-950 dark:text-white">Knowledge base</h2>
                </div>
                <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-500 dark:text-slate-400">The AI will use active information below when answering questions from your website visitors. Add only accurate, public information about your business.</p>
            </div>
            <div class="text-right text-xs text-slate-500 dark:text-slate-400">
                <div><span class="font-medium text-slate-700 dark:text-slate-200">{{ $knowledgeEntries->count() }}</span> shown / {{ $knowledgeLimit['entries'] }} entries</div>
                <div class="mt-1"><span class="font-medium text-slate-700 dark:text-slate-200">{{ number_format($knowledgeCharacterCount) }}</span> / {{ number_format($knowledgeLimit['characters']) }} characters</div>
            </div>
        </div>
    </section>

    @if (! $aiChatbot?->exists)
        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
            Save your chatbot settings before adding knowledge base entries.
        </div>
    @else
        <div class="grid gap-6 xl:grid-cols-[minmax(0,0.78fr)_minmax(0,1.22fr)]">
            <section class="{{ $card }} p-6">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-950 dark:text-white">{{ $editingKnowledge ? 'Edit entry' : 'Add entry' }}</h2>
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Custom categories are supported.</p>
                    </div>
                    @if ($editingKnowledge)
                        <a href="{{ route('marketing', ['tab' => 'ai-chatbot', 'ai_chatbot_tab' => 'knowledge']) }}" class="text-xs font-medium text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200">Cancel</a>
                    @endif
                </div>

                <form class="mt-6 space-y-5" action="{{ $knowledgeFormAction }}" method="POST">
                    @csrf
                    @if ($editingKnowledge)
                        @method('PATCH')
                    @endif

                    <div>
                        <label class="{{ $label }}" for="knowledgeCategory">Category</label>
                        <input id="knowledgeCategory" name="category" type="text" list="knowledgeCategoryOptions" class="{{ $input }}" value="{{ old('category', $editingKnowledge?->category) }}" placeholder="e.g. Services" maxlength="100" required>
                        <datalist id="knowledgeCategoryOptions">
                            @foreach (collect($suggestedCategories)->merge($knowledgeCategories)->unique() as $category)
                                <option value="{{ $category }}">
                            @endforeach
                        </datalist>
                    </div>

                    <div>
                        <label class="{{ $label }}" for="knowledgeTitle">Title</label>
                        <input id="knowledgeTitle" name="title" type="text" class="{{ $input }}" value="{{ old('title', $editingKnowledge?->title) }}" placeholder="What services do you offer?" maxlength="255" required>
                    </div>

                    <div>
                        <label class="{{ $label }}" for="knowledgeContent">Content</label>
                        <textarea id="knowledgeContent" name="content" rows="8" maxlength="{{ $knowledgeLimit['entry_characters'] }}" class="{{ $input }} resize-y" placeholder="Write the concise answer the AI should use..." required>{{ old('content', $editingKnowledge?->content) }}</textarea>
                        <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">Maximum {{ number_format($knowledgeLimit['entry_characters']) }} characters for one entry.</p>
                    </div>

                    <label class="flex items-start gap-3 rounded-lg border border-slate-200 p-4 dark:border-slate-800">
                        <input name="is_active" type="checkbox" value="1" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 dark:border-slate-600 dark:bg-slate-950" @checked(old('is_active', $editingKnowledge?->exists ? $editingKnowledge->is_active : true))>
                        <span>
                            <span class="block text-sm font-medium text-slate-800 dark:text-slate-200">Use this entry in answers</span>
                            <span class="mt-1 block text-xs leading-5 text-slate-500 dark:text-slate-400">Disabled entries stay saved but are not sent as chatbot context.</span>
                        </span>
                    </label>

                    <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-medium text-white transition hover:bg-emerald-700"><i class="bi bi-check2"></i> {{ $editingKnowledge ? 'Update entry' : 'Add knowledge entry' }}</button>
                </form>
            </section>

            <section class="{{ $card }} p-6">
                <form class="flex flex-col gap-3 sm:flex-row sm:items-end" method="GET" action="{{ route('marketing') }}">
                    <input type="hidden" name="tab" value="ai-chatbot">
                    <input type="hidden" name="ai_chatbot_tab" value="knowledge">
                    <div class="min-w-0 flex-1">
                        <label class="{{ $label }}" for="knowledgeSearch">Search entries</label>
                        <input id="knowledgeSearch" name="knowledge_search" type="search" class="{{ $input }}" value="{{ $knowledgeSearch }}" placeholder="Search title, content or category">
                    </div>
                    <div class="sm:w-56">
                        <label class="{{ $label }}" for="knowledgeFilterCategory">Category</label>
                        <select id="knowledgeFilterCategory" name="knowledge_category" class="{{ $input }}">
                            <option value="">All categories</option>
                            @foreach ($knowledgeCategories as $category)
                                <option value="{{ $category }}" @selected($knowledgeCategory === $category)>{{ $category }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"><i class="bi bi-search"></i> Search</button>
                </form>

                <div class="mt-6 space-y-3">
                    @forelse ($knowledgeEntries as $entry)
                        <article class="rounded-lg border {{ $entry->is_active ? 'border-slate-200 dark:border-slate-800' : 'border-dashed border-slate-300 opacity-70 dark:border-slate-700' }} p-4">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded-full bg-slate-100 px-2 py-1 text-[11px] font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300">{{ $entry->category }}</span>
                                        <span class="text-[11px] font-medium {{ $entry->is_active ? 'text-emerald-600 dark:text-emerald-300' : 'text-slate-500 dark:text-slate-400' }}">{{ $entry->is_active ? 'Active' : 'Disabled' }}</span>
                                    </div>
                                    <h3 class="mt-2 font-semibold text-slate-900 dark:text-white">{{ $entry->title }}</h3>
                                </div>
                                <div class="flex shrink-0 items-center gap-2">
                                    <a href="{{ route('marketing', ['tab' => 'ai-chatbot', 'ai_chatbot_tab' => 'knowledge', 'edit_knowledge' => $entry->id]) }}" class="rounded-md px-2 py-1 text-xs font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">Edit</a>
                                    <form method="POST" action="{{ route('marketing.ai-chatbot.knowledge.toggle', $entry->id) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="rounded-md px-2 py-1 text-xs font-medium text-emerald-700 hover:bg-emerald-50 dark:text-emerald-300 dark:hover:bg-emerald-500/10">{{ $entry->is_active ? 'Disable' : 'Enable' }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('marketing.ai-chatbot.knowledge.destroy', $entry->id) }}" onsubmit="return confirm('Delete this knowledge base entry?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-md px-2 py-1 text-xs font-medium text-rose-600 hover:bg-rose-50 dark:text-rose-300 dark:hover:bg-rose-500/10">Delete</button>
                                    </form>
                                </div>
                            </div>
                            <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-600 dark:text-slate-300">{{ Str::limit($entry->content, 360) }}</p>
                        </article>
                    @empty
                        <div class="rounded-lg border border-dashed border-slate-300 px-5 py-10 text-center dark:border-slate-700">
                            <i class="bi bi-journal-x text-2xl text-slate-400"></i>
                            <p class="mt-3 text-sm font-medium text-slate-700 dark:text-slate-200">No knowledge entries found</p>
                            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Add an entry or adjust your search filters.</p>
                        </div>
                    @endforelse
                </div>
            </section>
        </div>
    @endif
</div>
