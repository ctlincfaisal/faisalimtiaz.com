<?php

namespace App\Services;

use App\Models\MarketingEmail;
use App\Models\WebsiteVisit;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class MarketingPortalQueries
{
    public function analytics(?int $websiteId, int $days): array
    {
        $start = now()->startOfDay()->subDays($days - 1);
        $visits = WebsiteVisit::query()->exceptOwnTraffic()
            ->when($websiteId, fn ($query) => $query->where('connected_website_id', $websiteId))
            ->where('visited_at', '>=', $start);
        $daily = (clone $visits)->selectRaw("DATE(visited_at) as day, COUNT(*) as pageviews, COUNT(DISTINCT NULLIF(session_id, '')) as visitors")
            ->groupByRaw('DATE(visited_at)')->get()->keyBy('day');
        $sourceExpression = "CASE
            WHEN LOWER(url) LIKE '%utm_source=email%' OR LOWER(url) LIKE '%utm_medium=email%' THEN 'Email campaigns'
            WHEN COALESCE(referrer, '') = '' THEN 'Direct'
            WHEN LOWER(referrer) LIKE '%google.%' OR LOWER(referrer) LIKE '%bing.%' OR LOWER(referrer) LIKE '%yahoo.%' OR LOWER(referrer) LIKE '%duckduckgo.%' THEN 'Organic search'
            WHEN LOWER(referrer) LIKE '%mail.google.%' OR LOWER(referrer) LIKE '%mail.yahoo.%' OR LOWER(referrer) LIKE '%outlook.%' THEN 'Email campaigns'
            WHEN LOWER(referrer) LIKE '%facebook.%' OR LOWER(referrer) LIKE '%instagram.%' OR LOWER(referrer) LIKE '%linkedin.%' OR LOWER(referrer) LIKE '%twitter.%' OR LOWER(referrer) LIKE '%x.com%' OR LOWER(referrer) LIKE '%tiktok.%' THEN 'Social'
            ELSE 'Referrals' END";
        $sourceCounts = (clone $visits)->selectRaw($sourceExpression.' as source, COUNT(*) as total')
            ->groupByRaw($sourceExpression)->pluck('total', 'source');
        $sourceTotal = max(1, (int) $sourceCounts->sum());
        $devices = (clone $visits)->selectRaw("COALESCE(NULLIF(LOWER(device_type), ''), 'unknown') as name, COUNT(*) as count")
            ->groupByRaw("COALESCE(NULLIF(LOWER(device_type), ''), 'unknown')")->get();
        $deviceTotal = max(1, (int) $devices->sum('count'));
        $countries = (clone $visits)->whereNotNull('country')->where('country', '<>', '')
            ->selectRaw('country as name, COUNT(*) as count')->groupBy('country')->orderByDesc('count')->get();
        $countryTotal = max(1, (int) $countries->sum('count'));
        $seconds = DB::connection()->getDriverName() === 'sqlite'
            ? "(strftime('%s', last_seen_at) - strftime('%s', visited_at))"
            : 'TIMESTAMPDIFF(SECOND, visited_at, last_seen_at)';
        $duration = (clone $visits)->selectRaw("AVG(CASE WHEN {$seconds} > 0 THEN {$seconds} ELSE NULL END) as duration")->value('duration');

        return [
            'trend' => collect(range(0, $days - 1))->map(fn ($offset) => [
                'label' => $start->copy()->addDays($offset)->format('M j'),
                'visitors' => (int) ($daily[$start->copy()->addDays($offset)->toDateString()]->visitors ?? 0),
                'pageviews' => (int) ($daily[$start->copy()->addDays($offset)->toDateString()]->pageviews ?? 0),
            ]),
            'sources' => collect(['Organic search', 'Email campaigns', 'Direct', 'Referrals', 'Social'])->map(fn ($name) => [
                'name' => $name, 'count' => (int) ($sourceCounts[$name] ?? 0),
                'percentage' => (int) round(($sourceCounts[$name] ?? 0) / $sourceTotal * 100),
            ])->sortByDesc('count')->values(),
            'devices' => $devices->map(fn ($device) => [
                'name' => ucfirst($device->name), 'count' => (int) $device->count,
                'percentage' => (int) round($device->count / $deviceTotal * 100),
            ])->sortByDesc('count')->values(),
            'countries' => $countries->take(5)->map(fn ($country) => [
                'name' => $country->name, 'count' => (int) $country->count,
                'percentage' => (int) round($country->count / $countryTotal * 100),
            ]),
            'duration' => (int) round($duration ?? 0),
        ];
    }

    public function sentEmails(string $search, string $status, string $opened, string $from, string $to): LengthAwarePaginator
    {
        $query = MarketingEmail::query()->with(['opens', 'campaign', 'campaignStep.template', 'mailService', 'signature']);
        if ($search !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($search)).'%';
            $query->where(function ($query) use ($pattern) {
                $query->whereRaw("LOWER(subject) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(recipients) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereHas('campaign', fn ($campaign) => $campaign->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern]));
            });
        }
        if ($status !== '') {
            $query->whereRaw("COALESCE(NULLIF(delivery_status, ''), CASE WHEN sent_at IS NOT NULL THEN 'delivered' ELSE 'failed' END) = ?", [$status]);
        }
        if ($opened !== '') {
            $query->has('opens', $opened === 'opened' ? '>=' : '<', 1, 'and', fn ($opens) => $opens->whereNotNull('opened_at'));
        }
        if ($from !== '') {
            $query->whereRaw('COALESCE(sent_at, created_at) >= ?', [$from.' 00:00:00']);
        }
        if ($to !== '') {
            $query->whereRaw('COALESCE(sent_at, created_at) < ?', [Carbon::parse($to)->addDay()->startOfDay()]);
        }

        return $query->latest('sent_at')->latest('id')->paginate(50)->withQueryString();
    }
}
