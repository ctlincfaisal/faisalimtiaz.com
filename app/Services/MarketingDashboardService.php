<?php

namespace App\Services;

use App\Models\ConnectedWebsite;
use App\Models\MarketingEmail;
use App\Models\MarketingEmailOpen;
use App\Models\MarketingLead;
use App\Models\WebsiteClick;
use App\Models\WebsiteVisit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class MarketingDashboardService
{
    public const PENDING_LIMIT = 20;

    public function overview(Request $request, int $days): array
    {
        $start = now()->startOfDay()->subDays($days - 1);
        $end = now()->endOfDay();
        // Model queries retain the authenticated marketing-account scope.
        $emails = MarketingEmail::query()->whereBetween('sent_at', [$start, $end]);
        $sentByDay = (clone $emails)
            ->selectRaw('DATE(sent_at) as day, SUM(CASE WHEN sent_count > 0 THEN sent_count ELSE recipient_count END) as total')
            ->groupByRaw('DATE(sent_at)')->pluck('total', 'day');

        // Preserve the dashboard definition: opens belong to emails sent in this period.
        $opens = MarketingEmailOpen::query()
            ->join('marketing_emails', 'marketing_emails.id', '=', 'marketing_email_opens.marketing_email_id')
            ->whereColumn('marketing_emails.marketing_account_id', 'marketing_email_opens.marketing_account_id')
            ->whereNotNull('marketing_email_opens.opened_at')
            ->whereBetween('marketing_emails.sent_at', [$start, $end]);
        $opened = (clone $opens)->count();
        $opensByDay = (clone $opens)
            ->whereBetween('marketing_email_opens.opened_at', [$start, $end]);
        // The existing chart counts opens on the email's send date.
        $opensByDay = $opensByDay->whereRaw('DATE(marketing_emails.sent_at) = DATE(marketing_email_opens.opened_at)')
            ->selectRaw('DATE(marketing_email_opens.opened_at) as day, COUNT(*) as total')
            ->groupByRaw('DATE(marketing_email_opens.opened_at)')->pluck('total', 'day');

        $categories = MarketingLead::query()->where('created_at', '>=', $start)
            ->selectRaw("COALESCE(NULLIF(TRIM(segment), ''), 'Uncategorized') as category, COUNT(*) as total, SUM(CASE WHEN status = 'replied' THEN 1 ELSE 0 END) as replied")
            ->groupByRaw("COALESCE(NULLIF(TRIM(segment), ''), 'Uncategorized')")->get();
        $leadTotal = (int) $categories->sum('total');
        $replies = (int) $categories->sum('replied');

        $websites = ConnectedWebsite::query()->latest()->get(['id', 'name', 'domain', 'is_active']);
        $website = $request->has('website_id')
            ? $websites->firstWhere('id', $request->integer('website_id'))
            : $websites->firstWhere('is_active', true);
        $visits = WebsiteVisit::query()->exceptOwnTraffic()
            ->when($website, fn ($query) => $query->where('connected_website_id', $website->id))
            ->where('visited_at', '>=', $start);
        $visitDays = (clone $visits)->selectRaw('DATE(visited_at) as day, COUNT(*) as pageviews, COUNT(DISTINCT NULLIF(session_id, \'\')) as visitors')
            ->groupByRaw('DATE(visited_at)')->get()->keyBy('day');
        $countries = (clone $visits)->whereNotNull('country')->where('country', '<>', '')
            ->selectRaw('country as name, COUNT(*) as count')->groupBy('country')->orderByDesc('count')->limit(4)->get();

        return [
            'dashboardEmailsSent' => (int) $sentByDay->sum(),
            'dashboardEstimatedOpens' => $opened,
            'dashboardEmailTrend' => collect(range(0, $days - 1))->map(fn ($offset) => [
                'label' => $start->copy()->addDays($offset)->format('M j'),
                'sent' => (int) ($sentByDay[$start->copy()->addDays($offset)->toDateString()] ?? 0),
                'opened' => (int) ($opensByDay[$start->copy()->addDays($offset)->toDateString()] ?? 0),
            ]),
            'dashboardLeadTotal' => $leadTotal,
            'dashboardReplies' => $replies,
            'dashboardLeadConversionRate' => $leadTotal ? round($replies / $leadTotal * 100, 1) : 0,
            'dashboardEmailConversions' => $this->emailConversionCount($website, $start),
            'dashboardLeadCategories' => $categories->map(fn ($category) => [
                'name' => $category->category,
                'total' => (int) $category->total,
                'conversion' => round($category->replied / $category->total * 100, 1),
                'trend' => $category->replied > 0 ? '+'.$category->replied.' replied' : 'No replies yet',
                'trend_positive' => $category->replied > 0,
            ])->sortByDesc('conversion')->take(5)->values(),
            'pendingEmails' => MarketingEmail::query()->where('delivery_status', 'pending')->latest('id')
                ->limit(self::PENDING_LIMIT)->get(['id', 'subject', 'recipient_count', 'sent_count', 'failed_count', 'delivery_status']),
            'pendingEmailTotal' => MarketingEmail::query()->where('delivery_status', 'pending')->count(),
            'connectedWebsites' => $websites,
            'selectedWebsite' => $website,
            'selectedWebsiteId' => $website?->id,
            'websiteVisitsTotal' => (int) $visitDays->sum('pageviews'),
            'websiteClicksTotal' => WebsiteClick::query()->exceptOwnTraffic()
                ->when($website, fn ($query) => $query->where('connected_website_id', $website->id))
                ->where('clicked_at', '>=', $start)->count(),
            'activeVisitorsCount' => WebsiteVisit::query()->exceptOwnTraffic()
                ->when($website, fn ($query) => $query->where('connected_website_id', $website->id))
                ->where('last_seen_at', '>=', now()->subMinutes(5))->where('session_id', '<>', '')
                ->distinct()->count('session_id'),
            'analyticsTrend' => collect(range(0, $days - 1))->map(fn ($offset) => [
                'label' => $start->copy()->addDays($offset)->format('M j'),
                'visitors' => (int) ($visitDays[$start->copy()->addDays($offset)->toDateString()]->visitors ?? 0),
                'pageviews' => (int) ($visitDays[$start->copy()->addDays($offset)->toDateString()]->pageviews ?? 0),
            ]),
            'dashboardCountryBreakdown' => $countries,
            'dashboardTopPages' => (clone $visits)->selectRaw('path, COUNT(*) as visits_count')
                ->groupBy('path')->orderByDesc('visits_count')->limit(4)->get(),
        ];
    }

    private function emailConversionCount(?ConnectedWebsite $website, $start): int
    {
        if (! Schema::hasColumn('website_visits', 'url')) {
            return 0;
        }

        return WebsiteVisit::query()
            ->when($website, fn ($query) => $query->where('connected_website_id', $website->id))
            ->where('visited_at', '>=', $start)
            ->where(function ($query) {
                $query->whereNull('city')
                    ->orWhereNull('region')
                    ->orWhereNull('country')
                    ->orWhere(function ($query) {
                        $query->where('city', '<>', 'Mountain View')
                            ->orWhere('region', '<>', 'California')
                            ->orWhere('country', '<>', 'United States');
                    });
            })
            ->whereRaw('LOWER(url) LIKE ?', ['%utm_source=email%'])
            ->whereNotNull('session_id')
            ->distinct()
            ->count('session_id');
    }
}
