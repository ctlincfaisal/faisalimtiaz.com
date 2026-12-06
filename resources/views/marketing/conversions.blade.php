@php
    $conversionVisitors = $conversionVisitors ?? collect();
    $selectedWebsite = $selectedWebsite ?? null;
    $connectedWebsites = $connectedWebsites ?? collect();
    $conversionHistory = $conversionVisitors->keyBy('key');
@endphp

<div class="flex flex-col gap-6">
    <div class="flex flex-col gap-5 md:flex-row md:items-end md:justify-between">
        <div>
            <div class="mb-2 flex items-center gap-2 text-sm text-slate-500 dark:text-slate-400"><span>Clients</span><span>/</span><span class="font-medium text-violet-500">Conversions</span></div>
            <h1 class="text-4xl font-semibold tracking-tight text-slate-950 dark:text-white">Conversions</h1>
            <p class="mt-2 text-slate-500 dark:text-slate-400">See people who arrived from your email links and follow their complete outreach history.</p>
        </div>
        @include('marketing.website-selector', ['selectorTab' => 'conversions'])
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="{{ $card }} p-5"><span class="{{ $muted }}">Converted people</span><strong class="mt-2 block text-3xl font-semibold text-emerald-700 dark:text-emerald-300">{{ number_format($conversionVisitors->count()) }}</strong><span class="mt-2 block text-xs text-slate-500 dark:text-slate-400">Unique email recipients</span></div>
        <div class="{{ $card }} p-5"><span class="{{ $muted }}">Website visits</span><strong class="mt-2 block text-3xl font-semibold text-slate-950 dark:text-white">{{ number_format($conversionVisitors->sum('visits_count')) }}</strong><span class="mt-2 block text-xs text-slate-500 dark:text-slate-400">Visits attributed to email</span></div>
        <div class="{{ $card }} p-5"><span class="{{ $muted }}">Emails sent</span><strong class="mt-2 block text-3xl font-semibold text-slate-950 dark:text-white">{{ number_format($conversionVisitors->sum('emails_count')) }}</strong><span class="mt-2 block text-xs text-slate-500 dark:text-slate-400">Tracked messages</span></div>
        <div class="{{ $card }} p-5"><span class="{{ $muted }}">Emails opened</span><strong class="mt-2 block text-3xl font-semibold text-slate-950 dark:text-white">{{ number_format($conversionVisitors->sum('opened_count')) }}</strong><span class="mt-2 block text-xs text-slate-500 dark:text-slate-400">Recipients with an open</span></div>
    </div>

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
                        <tr data-conversion-person="{{ $person['key'] }}" tabindex="0" role="button" aria-label="View conversion history for {{ $person['email'] }}" class="cursor-pointer transition hover:bg-emerald-50/50 focus:bg-emerald-50/70 focus:outline-none dark:hover:bg-emerald-500/5 dark:focus:bg-emerald-500/10">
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
        <div role="dialog" aria-modal="true" aria-labelledby="conversionHistoryTitle" class="relative my-auto w-full max-w-4xl overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-700 dark:bg-slate-900">
            <div class="flex items-start justify-between gap-4 border-b border-slate-200 px-5 py-5 md:px-7 dark:border-slate-700"><div><div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-emerald-700 dark:text-emerald-300"><span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300"><i class="bi bi-signpost-2"></i></span>Conversion journey</div><h2 id="conversionHistoryTitle" class="mt-3 text-2xl font-semibold tracking-tight text-slate-900 dark:text-white">Visitor history</h2><p id="conversionHistorySubtitle" class="mt-1 text-sm text-slate-500 dark:text-slate-400"></p></div><button type="button" data-conversion-modal-close class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 transition hover:bg-emerald-50 hover:text-emerald-700 dark:text-slate-400 dark:hover:bg-emerald-500/10 dark:hover:text-emerald-300" aria-label="Close conversion history"><i class="bi bi-x-lg"></i></button></div>
            <div class="max-h-[calc(100vh-10rem)] overflow-y-auto bg-slate-50/70 p-5 md:p-7 dark:bg-slate-950/30">
                <div id="conversionJourneyCallout" class="rounded-2xl border border-emerald-200 bg-gradient-to-r from-emerald-50 to-white p-4 shadow-sm dark:border-emerald-500/30 dark:from-emerald-500/10 dark:to-slate-900">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"><div class="flex items-start gap-3"><span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-500 text-xl text-white shadow-lg shadow-emerald-500/20"><i class="bi bi-check2-circle"></i></span><div><span class="text-xs font-semibold uppercase tracking-wide text-emerald-700 dark:text-emerald-300">Conversion recorded</span><h3 class="mt-1 text-lg font-semibold text-slate-900 dark:text-white">Website visit from email</h3><p id="conversionJourneyCalloutDetail" class="mt-1 text-sm text-slate-600 dark:text-slate-300">The conversion is counted when the tracked email link opens your website.</p></div></div><div class="shrink-0 rounded-xl border border-emerald-200 bg-white px-4 py-3 text-center dark:border-emerald-500/30 dark:bg-slate-900"><span class="block text-[10px] font-bold uppercase tracking-[0.18em] text-emerald-600 dark:text-emerald-300">Converted</span><strong class="mt-1 block text-xl font-bold text-emerald-700 dark:text-emerald-300">YES</strong><span id="conversionJourneyCalloutTime" class="mt-1 block text-xs text-slate-500 dark:text-slate-400"></span></div></div>
                </div>
                <div id="conversionJourneyStages" class="mt-6 grid gap-2 sm:grid-cols-3"></div>
                <div class="mt-7 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-900"><div class="mb-4 flex items-center justify-between gap-3"><div><h3 class="text-base font-semibold text-slate-900 dark:text-white">What happened</h3><p class="mt-1 text-xs text-slate-500 dark:text-slate-400">The journey is ordered from the first email touch to the conversion.</p></div><span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300"><i class="bi bi-arrow-down"></i> Conversion flow</span></div><div id="conversionHistoryTimeline" class="relative"></div></div>
            </div>
        </div>
    </div>
</div>

<style>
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
    const stages = modal.querySelector('#conversionJourneyStages');
    const calloutDetail = modal.querySelector('#conversionJourneyCalloutDetail');
    const calloutTime = modal.querySelector('#conversionJourneyCalloutTime');
    const timeline = modal.querySelector('#conversionHistoryTimeline');
    const close = () => { modal.classList.add('hidden'); modal.setAttribute('aria-hidden', 'true'); };
    const iconByType = { 'email-sent': 'bi-send', 'email-opened': 'bi-envelope-open', 'website-visit': 'bi-globe2' };
    const colorByType = { 'email-sent': 'bg-violet-100 text-violet-700 dark:bg-violet-500/15 dark:text-violet-300', 'email-opened': 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300', 'website-visit': 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' };
    const stageMeta = [{ type: 'email-sent', label: 'Email sent', icon: 'bi-send' }, { type: 'email-opened', label: 'Email opened', icon: 'bi-envelope-open' }, { type: 'website-visit', label: 'Website visited', icon: 'bi-globe2' }];

    const open = key => {
        const person = historyByPerson[key];
        if (!person) return;
        title.textContent = person.email;
        subtitle.textContent = `${person.visits_count} website visit${person.visits_count === 1 ? '' : 's'} · ${person.emails_count} email${person.emails_count === 1 ? '' : 's'} sent · ${person.opened_count} opened`;
        const conversionEvent = person.history.find(event => event.type === 'website-visit');
        calloutTime.textContent = conversionEvent?.time || 'Time not recorded';
        calloutDetail.textContent = conversionEvent ? `This is the conversion point: the visitor reached ${conversionEvent.detail}.` : 'The conversion is counted when the tracked email link opens your website.';
        stages.innerHTML = '';
        stageMeta.forEach((stage, index) => {
            const completed = person.history.some(event => event.type === stage.type);
            const wrapper = document.createElement('div');
            wrapper.className = 'flex items-center gap-2';
            const card = document.createElement('div');
            card.className = `flex min-w-0 flex-1 items-center gap-2 rounded-xl border px-3 py-2.5 ${completed ? 'border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-900' : 'border-dashed border-slate-300 bg-slate-100/60 opacity-60 dark:border-slate-700 dark:bg-slate-900/50'}`;
            const icon = document.createElement('span');
            icon.className = `inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg ${completed ? colorByType[stage.type] : 'bg-slate-200 text-slate-500 dark:bg-slate-800 dark:text-slate-500'}`;
            icon.innerHTML = `<i class="bi ${stage.icon}"></i>`;
            const label = document.createElement('span');
            label.className = `truncate text-xs font-semibold ${completed ? 'text-slate-700 dark:text-slate-200' : 'text-slate-500 dark:text-slate-400'}`;
            label.textContent = stage.label;
            card.append(icon, label);
            wrapper.appendChild(card);
            if (index < stageMeta.length - 1) {
                const arrow = document.createElement('i');
                arrow.className = 'bi bi-chevron-right shrink-0 text-slate-300 dark:text-slate-600';
                wrapper.appendChild(arrow);
            }
            stages.appendChild(wrapper);
        });
        timeline.innerHTML = '';
        person.history.forEach((event, index) => {
            const item = document.createElement('div');
            item.dataset.conversionTimelineItem = '';
            item.className = 'relative grid grid-cols-[2.25rem_minmax(0,1fr)] gap-4 pb-5 last:pb-0';
            const icon = document.createElement('span');
            icon.className = `relative z-10 inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full ring-4 ring-white ${colorByType[event.type] || 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300'} dark:ring-slate-900`;
            icon.innerHTML = `<i class="bi ${iconByType[event.type] || 'bi-clock-history'}"></i>`;
            const card = document.createElement('div');
            card.className = event.type === 'website-visit' ? 'rounded-xl border-2 border-emerald-300 bg-emerald-50/70 p-4 shadow-sm dark:border-emerald-500/50 dark:bg-emerald-500/10' : 'rounded-xl border border-slate-200 bg-slate-50/80 p-4 dark:border-slate-700 dark:bg-slate-800/40';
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
                const explanation = document.createElement('p');
                explanation.className = 'mt-3 flex items-center gap-1.5 text-xs font-medium text-emerald-700 dark:text-emerald-300';
                explanation.innerHTML = '<i class="bi bi-check2-circle"></i><span>Counted as a conversion because this visit came through a tracked email link.</span>';
                card.appendChild(explanation);
            }
            item.append(icon, card);
            timeline.appendChild(item);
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
