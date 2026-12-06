<?php

namespace App\Jobs;

use App\Models\MarketingCampaign;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class StartMarketingCampaignJob implements ShouldQueue
{
    use Queueable;

    public $tries = 1;

    public $timeout = 120;

    public function __construct(public int $campaignId) {}

    public function handle(): void
    {
        $campaign = MarketingCampaign::with('steps')->find($this->campaignId);
        if (! $campaign) {
            return;
        }

        if ($campaign->status === 'paused') {
            self::dispatch($this->campaignId)
                ->onConnection('database')
                ->delay(now()->addMinute());

            return;
        }

        if (! in_array($campaign->status, ['queued', 'running'], true)) {
            return;
        }

        $recipients = $campaign->audienceEmails();
        $steps = $campaign->steps;
        if ($recipients->isEmpty() || $steps->isEmpty()) {
            $campaign->update([
                'status' => 'completed',
                'recipient_count' => $recipients->count(),
                'sequence_count' => $steps->count(),
                'started_at' => $campaign->started_at ?: now(),
                'completed_at' => now(),
            ]);

            return;
        }

        $campaign->update([
            'status' => 'running',
            'recipient_count' => $recipients->count(),
            'sequence_count' => $steps->count(),
            'started_at' => $campaign->started_at ?: now(),
            'current_step' => 1,
            'pending_emails' => $recipients->count() * $steps->count(),
            'sent_count' => 0,
            'failed_count' => 0,
        ]);

        $sendRatePerMinute = max(1, min(20, (int) ($campaign->send_rate_per_minute ?: 5)));
        $recipientIndex = 0;
        $delayDays = 0;
        $scheduleStart = now();
        $nextDailySend = $scheduleStart->copy();
        $dailyDate = null;
        $dailyCount = 0;
        $previousSends = [];
        foreach ($steps as $step) {
            $delayDays += $step->step_order === 1 ? 0 : max(0, (int) $step->wait_days);
            foreach ($recipients as $recipient) {
                if ($campaign->daily_send_limit) {
                    $earliest = $scheduleStart->copy()->addDays($delayDays);
                    if (isset($previousSends[$recipient])) {
                        $afterPrevious = $previousSends[$recipient]->copy()->addDays(max(0, (int) $step->wait_days));
                        if ($afterPrevious->greaterThan($earliest)) {
                            $earliest = $afterPrevious;
                        }
                    }
                    if ($earliest->greaterThan($nextDailySend)) {
                        $nextDailySend = $earliest->copy();
                    }
                    if ($dailyDate !== $nextDailySend->toDateString()) {
                        $dailyDate = $nextDailySend->toDateString();
                        $dailyCount = 0;
                    }
                    if ($dailyCount >= $campaign->daily_send_limit) {
                        $nextDailySend = $nextDailySend->copy()->addDay()->startOfDay();
                        $dailyDate = $nextDailySend->toDateString();
                        $dailyCount = 0;
                    }
                    SendMarketingCampaignStepJob::dispatch($campaign->id, $step->id, $recipient)
                        ->onConnection('database')->delay($nextDailySend->copy());
                    $previousSends[$recipient] = $nextDailySend->copy();
                    $nextDailySend->addSeconds((int) ceil(60 / $sendRatePerMinute));
                    $dailyCount++;

                    continue;
                }

                $sendDelaySeconds = (int) floor(($recipientIndex * 60) / $sendRatePerMinute);
                SendMarketingCampaignStepJob::dispatch($campaign->id, $step->id, $recipient, $sendDelaySeconds)
                    ->onConnection('database')
                    ->delay(now()->addDays($delayDays));
                $recipientIndex++;
            }
        }
    }
}
