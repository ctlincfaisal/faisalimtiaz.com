@php
    $conversionVisitors = $conversionVisitors ?? collect();
    $selectedWebsite = $selectedWebsite ?? null;
    $connectedWebsites = $connectedWebsites ?? collect();
    $conversionSearch = $conversionSearch ?? '';
    $conversionFrom = $conversionFrom ?? '';
    $conversionTo = $conversionTo ?? '';
    $conversionDateErrors = $conversionDateErrors ?? [];
    $conversionHistory = $conversionVisitors->keyBy('key');
@endphp

<div class="flex flex-col gap-6">
    <div>
        <div>
            <div class="mb-2 flex items-center gap-2 text-sm text-slate-500 dark:text-slate-400"><span>Clients</span><span>/</span><span class="font-medium text-violet-500">Conversions</span></div>
            <h1 class="text-4xl font-semibold tracking-tight text-slate-950 dark:text-white">Conversions</h1>
            <p class="mt-2 text-slate-500 dark:text-slate-400">See people who arrived from your email links and follow their complete outreach history.</p>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="{{ $card }} p-5"><span class="{{ $muted }}">Converted people</span><strong class="mt-2 block text-3xl font-semibold text-emerald-700 dark:text-emerald-300">{{ number_format($conversionVisitors->count()) }}</strong><span class="mt-2 block text-xs text-slate-500 dark:text-slate-400">Unique email recipients</span></div>
        <div class="{{ $card }} p-5"><span class="{{ $muted }}">Website visits</span><strong class="mt-2 block text-3xl font-semibold text-slate-950 dark:text-white">{{ number_format($conversionVisitors->sum('visits_count')) }}</strong><span class="mt-2 block text-xs text-slate-500 dark:text-slate-400">Visits attributed to email</span></div>
        <div class="{{ $card }} p-5"><span class="{{ $muted }}">Emails sent</span><strong class="mt-2 block text-3xl font-semibold text-slate-950 dark:text-white">{{ number_format($conversionVisitors->sum('emails_count')) }}</strong><span class="mt-2 block text-xs text-slate-500 dark:text-slate-400">Tracked messages</span></div>
        <div class="{{ $card }} p-5"><span class="{{ $muted }}">Emails opened</span><strong class="mt-2 block text-3xl font-semibold text-slate-950 dark:text-white">{{ number_format($conversionVisitors->sum('opened_count')) }}</strong><span class="mt-2 block text-xs text-slate-500 dark:text-slate-400">Recipients with an open</span></div>
    </div>

    <form action="{{ route('marketing') }}" method="GET" class="rounded-xl border border-slate-200 bg-transparent p-4 dark:border-slate-700 dark:bg-transparent">
        <input type="hidden" name="tab" value="conversions">
        <div class="grid items-end gap-4 md:grid-cols-2 xl:grid-cols-[minmax(220px,1.2fr)_minmax(150px,.8fr)_minmax(150px,.8fr)_minmax(220px,1.2fr)_auto]">
            <div>
                <label for="conversionWebsite" class="mb-2 block text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Website</label>
                <select id="conversionWebsite" name="website_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100" @disabled($connectedWebsites->isEmpty())>
                    @if ($connectedWebsites->isEmpty())
                        <option value="">No websites connected yet</option>
                    @else
                        <option value="all" @selected(request()->query('website_id') === 'all')>All connected websites</option>
                        @foreach ($connectedWebsites as $website)
                            <option value="{{ $website->id }}" @selected($selectedWebsite?->id === $website->id)>{{ $website->name }} · {{ $website->domain }}</option>
                        @endforeach
                    @endif
                </select>
            </div>
            <div>
                <label for="conversionFrom" class="mb-2 block text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">From date</label>
                <input id="conversionFrom" name="conversion_from" type="date" value="{{ $conversionFrom }}" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
            </div>
            <div>
                <label for="conversionTo" class="mb-2 block text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">To date</label>
                <input id="conversionTo" name="conversion_to" type="date" value="{{ $conversionTo }}" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
            </div>
            <div>
                <label for="conversionSearch" class="mb-2 block text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Search keywords</label>
                <input id="conversionSearch" name="conversion_search" type="search" value="{{ $conversionSearch }}" placeholder="Email, campaign, page or interaction" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
            </div>
            <div class="flex items-center gap-3">
                <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700"><i class="bi bi-search"></i> Search</button>
                @if ($conversionSearch !== '' || $conversionFrom !== '' || $conversionTo !== '' || request()->has('website_id'))
                    <a href="{{ route('marketing', ['tab' => 'conversions']) }}" class="whitespace-nowrap text-sm font-medium text-slate-500 hover:text-emerald-700 dark:text-slate-400 dark:hover:text-emerald-300">Clear</a>
                @endif
            </div>
        </div>
        @if ($conversionDateErrors)
            <div class="mt-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-200" role="alert">
                @foreach ($conversionDateErrors as $message)<p>{{ $message }}</p>@endforeach
            </div>
        @endif
    </form>

    <section class="{{ $card }} overflow-hidden">
        <div class="flex flex-col gap-2 border-b border-slate-200 px-6 py-5 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between">
            <div><h2 class="text-lg font-semibold text-slate-950 dark:text-white">People from email</h2><p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Click a person to see when emails were sent, opened, and followed by a website visit.</p></div>
            <span class="text-sm font-medium text-slate-500 dark:text-slate-400">{{ $selectedWebsite?->domain ?: 'All connected websites' }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-400">
                    <tr><th class="px-6 py-3">Person</th><th class="px-4 py-3">Last website visit</th><th class="px-4 py-3">Visits</th><th class="px-4 py-3">Emails sent</th><th class="px-4 py-3">Emails opened</th><th class="px-6 py-3 text-right">History</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                    @forelse ($conversionVisitors as $person)
                        <tr data-conversion-person="{{ $person['key'] }}" tabindex="0" role="button" aria-label="View conversion history for {{ $person['email'] }}" class="conversion-person-row cursor-pointer transition focus:outline-none">
                            <td class="px-6 py-4"><span class="font-medium text-slate-900 dark:text-slate-100">{{ $person['email'] }}</span><span class="mt-1 block text-xs text-emerald-700 dark:text-emerald-300">Converted</span></td>
                            <td class="whitespace-nowrap px-4 py-4 text-slate-600 dark:text-slate-300">{{ $person['last_visited_at'] }}</td>
                            <td class="px-4 py-4 font-medium text-slate-900 dark:text-white">{{ number_format($person['visits_count']) }}</td>
                            <td class="px-4 py-4 text-slate-600 dark:text-slate-300">{{ number_format($person['emails_count']) }}</td>
                            <td class="px-4 py-4 text-slate-600 dark:text-slate-300">{{ number_format($person['opened_count']) }}</td>
                            <td class="px-6 py-4 text-right"><button type="button" data-conversion-open class="inline-flex items-center gap-2 rounded-lg border border-emerald-200 px-3 py-2 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-50 dark:border-emerald-500/30 dark:text-emerald-300 dark:hover:bg-emerald-500/10">View history <i class="bi bi-arrow-right"></i></button></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-6 py-14 text-center"><i class="bi bi-funnel text-3xl text-slate-300 dark:text-slate-600"></i><p class="mt-3 text-sm text-slate-500 dark:text-slate-400">No email-attributed website visits found for this website yet.</p><p class="mt-1 text-xs text-slate-400 dark:text-slate-500">Visitors will appear after they click a tracked link in one of your emails.</p></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

<div id="conversionHistoryModal" class="fixed inset-0 z-[80] hidden" aria-hidden="true">
    <button type="button" data-conversion-modal-backdrop class="absolute inset-0 bg-slate-950/45 backdrop-blur-[2px]" aria-label="Close conversion history"></button>
    <div class="relative flex h-full items-center justify-center overflow-y-auto p-4 md:p-8">
        <div role="dialog" aria-modal="true" aria-label="Conversion history" class="relative my-auto w-full max-w-4xl overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-700 dark:bg-slate-900">
            <div class="flex items-start justify-between gap-4 border-b border-slate-200 px-5 py-4 md:px-7 dark:border-slate-700"><div class="min-w-0 pr-4"><span class="text-xs font-semibold uppercase tracking-wide text-emerald-700 dark:text-emerald-300">Conversion history</span><h2 id="conversionHistoryTitle" class="mt-1 truncate text-xl font-semibold text-slate-900 dark:text-white">Visitor journey</h2><p id="conversionHistorySubtitle" class="mt-1 text-sm text-slate-500 dark:text-slate-400"></p></div><button type="button" data-conversion-modal-close class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 transition hover:bg-emerald-50 hover:text-emerald-700 dark:text-slate-400 dark:hover:bg-emerald-500/10 dark:hover:text-emerald-300" aria-label="Close conversion history"><i class="bi bi-x-lg"></i></button></div>
            <div class="max-h-[calc(100vh-10rem)] overflow-y-auto p-5 md:p-8"><div id="conversionHistoryTimeline" class="relative"></div></div>
        </div>
    </div>
</div>

<style>
    .marketing-dashboard .conversion-person-row:hover,
    .marketing-dashboard .conversion-person-row:focus-visible { background-color: #ecfdf5 !important; }
    .dark .marketing-dashboard .conversion-person-row:hover,
    .dark .marketing-dashboard .conversion-person-row:focus-visible { background-color: rgba(16, 185, 129, .10) !important; }
    #conversionHistoryModal [data-conversion-timeline-item]:not(:last-child)::after { content: ''; position: absolute; left: 1.1rem; top: 2.7rem; bottom: -.35rem; width: 2px; background: linear-gradient(to bottom, rgb(167 243 208), rgb(226 232 240)); }
    .dark #conversionHistoryModal [data-conversion-timeline-item]:not(:last-child)::after { background: linear-gradient(to bottom, rgb(6 95 70), rgb(51 65 85)); }
</style>

<script>
(() => {
    const modal = document.getElementById('conversionHistoryModal');
    if (!modal) return;

    const historyByPerson = @json($conversionHistory);
    const title = modal.querySelector('#conversionHistoryTitle');
    const subtitle = modal.querySelector('#conversionHistorySubtitle');
    const timeline = modal.querySelector('#conversionHistoryTimeline');
    const close = () => { modal.classList.add('hidden'); modal.setAttribute('aria-hidden', 'true'); };
    const iconByType = { 'email-sent': 'bi-send', 'email-opened': 'bi-envelope-open', 'website-visit': 'bi-globe2' };
    const colorByType = { 'email-sent': 'bg-violet-100 text-violet-700 dark:bg-violet-500/15 dark:text-violet-300', 'email-opened': 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300', 'website-visit': 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' };

    const open = key => {
        const person = historyByPerson[key];
        if (!person) return;
        title.textContent = person.email;
        subtitle.textContent = `${person.visits_count} website visit${person.visits_count === 1 ? '' : 's'} · ${person.emails_count} email${person.emails_count === 1 ? '' : 's'} sent · ${person.opened_count} opened`;
        timeline.innerHTML = '';
        const groups = new Map();
        person.history.forEach((event, index) => {
            const groupKey = event.group_key || `event-${index}`;
            if (!groups.has(groupKey)) groups.set(groupKey, []);
            groups.get(groupKey).push(event);
        });

        groups.forEach((events, groupIndex) => {
            const group = document.createElement('section');
            group.className = 'relative mb-6 rounded-2xl border border-slate-200 p-4 last:mb-0 dark:border-slate-700';
            const groupHeading = document.createElement('div');
            groupHeading.className = 'mb-3 text-xs font-semibold uppercase tracking-wide text-slate-400 dark:text-slate-500';
            groupHeading.textContent = `Email touchpoint ${groupIndex + 1}`;
            const groupTimeline = document.createElement('div');
            groupTimeline.className = 'relative';
            group.append(groupHeading, groupTimeline);

            events.forEach(event => {
                const item = document.createElement('div');
                item.dataset.conversionTimelineItem = '';
                item.className = 'relative grid grid-cols-[2.25rem_minmax(0,1fr)] gap-4 pb-5 last:pb-0';
            const icon = document.createElement('span');
            icon.className = `relative z-10 inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full ${colorByType[event.type] || 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300'}`;
            icon.innerHTML = `<i class="bi ${iconByType[event.type] || 'bi-clock-history'}"></i>`;
            const card = document.createElement('div');
            card.className = 'p-1';
            const heading = document.createElement('div');
            heading.className = 'flex flex-wrap items-center justify-between gap-2';
            const labelWrap = document.createElement('div');
            labelWrap.className = 'flex flex-wrap items-center gap-2';
            const label = document.createElement('strong');
            label.className = 'text-sm font-semibold text-slate-900 dark:text-white';
            label.textContent = event.label;
            labelWrap.appendChild(label);
            if (event.type === 'website-visit') {
                const badge = document.createElement('span');
                badge.className = 'rounded-full bg-emerald-500 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-white';
                badge.textContent = 'Conversion point';
                labelWrap.appendChild(badge);
            }
            const time = document.createElement('time');
            time.className = 'text-xs text-slate-500 dark:text-slate-400';
            time.textContent = event.time || 'Not recorded';
            heading.append(labelWrap, time);
            const detail = document.createElement('p');
            detail.className = 'mt-1 text-sm text-slate-600 dark:text-slate-300';
            detail.textContent = event.detail || '';
            card.append(heading, detail);
            if (event.type === 'website-visit') {
                const visitDetails = document.createElement('div');
                visitDetails.className = 'mt-3 space-y-2 text-xs text-slate-500 dark:text-slate-400';
                if (event.interactions?.length) {
                    const interactionLabel = document.createElement('div');
                    interactionLabel.className = 'flex items-start gap-2';
                    interactionLabel.innerHTML = '<i class="bi bi-cursor mt-0.5 text-emerald-600 dark:text-emerald-300"></i>';
                    const interactionText = document.createElement('span');
                    interactionText.textContent = `Interacted ${event.interactions.length} time${event.interactions.length === 1 ? '' : 's'}`;
                    interactionLabel.appendChild(interactionText);
                    visitDetails.appendChild(interactionLabel);
                    event.interactions.forEach(interaction => {
                        const interactionItem = document.createElement('div');
                        interactionItem.className = 'ml-5 flex items-start gap-2 text-slate-600 dark:text-slate-300';
                        interactionItem.innerHTML = '<i class="bi bi-arrow-return-right mt-0.5 text-slate-400"></i>';
                        const interactionText = document.createElement('span');
                        interactionText.textContent = `${interaction.label} · ${interaction.path}${interaction.time ? ` · ${interaction.time}` : ''}`;
                        interactionItem.appendChild(interactionText);
                        visitDetails.appendChild(interactionItem);
                    });
                }
                card.appendChild(visitDetails);
                const explanation = document.createElement('p');
                explanation.className = 'mt-3 flex items-center gap-1.5 text-xs font-medium text-emerald-700 dark:text-emerald-300';
                explanation.innerHTML = '<i class="bi bi-check2-circle"></i><span>Counted as a conversion because this visit came through a tracked email link.</span>';
                card.appendChild(explanation);
            }
            item.append(icon, card);
                groupTimeline.appendChild(item);
            });
            timeline.appendChild(group);
        });
        modal.classList.remove('hidden');
        modal.setAttribute('aria-hidden', 'false');
    };

    document.querySelectorAll('[data-conversion-person]').forEach(row => {
        row.addEventListener('click', event => { if (!event.target.closest('button')) open(row.dataset.conversionPerson); });
        row.addEventListener('keydown', event => { if ((event.key === 'Enter' || event.key === ' ') && !event.target.closest('button')) { event.preventDefault(); open(row.dataset.conversionPerson); } });
        row.querySelector('[data-conversion-open]')?.addEventListener('click', () => open(row.dataset.conversionPerson));
    });
    modal.querySelector('[data-conversion-modal-backdrop]')?.addEventListener('click', close);
    modal.querySelector('[data-conversion-modal-close]')?.addEventListener('click', close);
    document.addEventListener('keydown', event => { if (event.key === 'Escape' && !modal.classList.contains('hidden')) close(); });
})();
</script>
