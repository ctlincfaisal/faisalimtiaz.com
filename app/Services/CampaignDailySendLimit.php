<?php

namespace App\Services;

use App\Models\MarketingCampaign;
use App\Models\MarketingEmail;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class CampaignDailySendLimit
{
    /** Reserve one delivery attempt, or return the time it should be retried. */
    public function reserve(MarketingEmail $email): ?Carbon
    {
        if (! $email->marketing_campaign_id) {
            return null;
        }

        return DB::transaction(function () use ($email) {
            $campaign = MarketingCampaign::query()->whereKey($email->marketing_campaign_id)
                ->where('marketing_account_id', $email->marketing_account_id)->lockForUpdate()->first();
            if (! $campaign || ! $campaign->daily_send_limit) {
                return null;
            }

            $today = now()->startOfDay();
            if ($campaign->daily_send_date?->toDateString() !== $today->toDateString()) {
                $campaign->forceFill(['daily_send_date' => $today, 'daily_send_count' => 0]);
            }

            if ($campaign->daily_send_count < $campaign->daily_send_limit) {
                $campaign->forceFill(['daily_send_count' => $campaign->daily_send_count + 1])->save();

                return null;
            }

            // Give deferred jobs separate future slots rather than waking them all at midnight.
            $resume = $today->copy()->addDay();
            if ($campaign->daily_next_deferred_at?->greaterThan($resume)) {
                $resume = $campaign->daily_next_deferred_at->copy();
            }
            $spacing = (int) ceil(60 / max(1, min(20, $campaign->send_rate_per_minute ?: 5)));
            $lastSlot = $resume->copy()->startOfDay()->addSeconds(($campaign->daily_send_limit - 1) * $spacing);
            if ($resume->greaterThan($lastSlot)) {
                $resume = $resume->copy()->addDay()->startOfDay();
            }
            $campaign->forceFill(['daily_next_deferred_at' => $resume->copy()->addSeconds($spacing)])->save();

            return $resume;
        }, 3);
    }
}
