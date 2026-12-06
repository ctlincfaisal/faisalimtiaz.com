<?php

namespace Tests\Feature;

use App\Jobs\SendMarketingCampaignStepJob;
use App\Jobs\SendMarketingEmailJob;
use App\Jobs\StartMarketingCampaignJob;
use App\Models\MarketingAccount;
use App\Models\MarketingCampaign;
use App\Models\MarketingCampaignStep;
use App\Models\MarketingEmail;
use App\Models\MarketingMailService;
use App\Models\MarketingLead;
use App\Models\MarketingUnsubscribe;
use App\Models\MarketingSignature;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class CampaignDailySendLimitTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        config()->set('mail.default', 'array');
        DB::purge('sqlite');
        $this->artisan('migrate:fresh', ['--database' => 'sqlite', '--force' => true]);
        $this->travelTo(now()->setDate(2026, 12, 6)->setTime(12, 0));
        $account = MarketingAccount::create(['name' => 'Owner', 'slug' => 'owner', 'plan' => 'growth']);
        $this->actingAs(User::create(['name' => 'Owner', 'email' => 'owner@example.test', 'password' => 'password',
            'role' => 'admin', 'marketing_account_id' => $account->id, 'marketing_onboarding_completed_at' => now()]));
    }

    private function campaign(?int $limit = 2, int $steps = 1): MarketingCampaign
    {
        $campaign = MarketingCampaign::create(['name' => 'Daily campaign', 'status' => 'queued',
            'audience_type' => 'manual', 'manual_recipients' => ['a@example.test', 'b@example.test', 'c@example.test', 'd@example.test', 'e@example.test'],
            'daily_send_limit' => $limit, 'send_rate_per_minute' => 5, 'stop_on_reply' => false,
            'pending_emails' => 3, 'recipient_count' => 5, 'sequence_count' => $steps]);
        for ($index = 1; $index <= $steps; $index++) {
            $campaign->steps()->create(['step_order' => $index, 'wait_days' => $index === 1 ? 0 : 1,
                'subject' => 'Hello', 'body' => 'Campaign message', 'content_format' => 'plain']);
        }

        return $campaign;
    }

    private function email(MarketingCampaign $campaign): MarketingEmail
    {
        return MarketingEmail::create(['marketing_campaign_id' => $campaign->id,
            'recipients' => ['visitor@example.test'], 'recipient_count' => 1, 'subject' => 'Hello',
            'body' => 'Campaign message', 'content_format' => 'plain', 'delivery_status' => 'pending']);
    }

    public function test_jobs_are_scheduled_with_both_daily_limits_and_sequence_waits(): void
    {
        Queue::fake();
        $campaign = $this->campaign(2, 2);
        (new StartMarketingCampaignJob($campaign->id))->handle();
        $jobs = Queue::pushed(SendMarketingCampaignStepJob::class);
        $this->assertCount(10, $jobs);
        foreach ($jobs->groupBy(fn ($job) => $job->delay->toDateString()) as $dailyJobs) {
            $this->assertLessThanOrEqual(2, $dailyJobs->count());
            $times = $dailyJobs->sortBy(fn ($job) => $job->delay->timestamp)->values();
            if ($times->count() > 1) {
                $this->assertGreaterThanOrEqual(12, $times[0]->delay->diffInSeconds($times[1]->delay));
            }
        }
        foreach ($jobs->groupBy('recipient') as $recipientJobs) {
            $this->assertTrue($recipientJobs[1]->delay->greaterThanOrEqualTo($recipientJobs[0]->delay->copy()->addDay()));
        }
        $this->assertSame(10, $campaign->fresh()->pending_emails);
        $this->assertTrue($jobs->every(fn ($job) => $job->sendDelaySeconds === 0));
    }

    public function test_worker_enforces_daily_allowance_and_resumes_without_failing_pending_emails(): void
    {
        Queue::fake();
        $campaign = $this->campaign();
        $emails = collect(range(1, 3))->map(fn () => $this->email($campaign));
        foreach ($emails as $email) {
            (new SendMarketingEmailJob($email->id, 'visitor@example.test', 'test-track'))->handle();
        }
        $this->assertSame(2, $campaign->fresh()->daily_send_count);
        $this->assertSame(2, $campaign->fresh()->sent_count);
        $this->assertSame('pending', $emails[2]->fresh()->delivery_status);
        $this->assertSame(1, $campaign->fresh()->pending_emails);
        Queue::assertPushed(SendMarketingEmailJob::class, fn ($job) => $job->marketingEmailId === $emails[2]->id
            && $job->delay->equalTo(now()->addDay()->startOfDay()));

        // A duplicate completed job does not send or use another daily allowance.
        (new SendMarketingEmailJob($emails[0]->id, 'visitor@example.test', 'test-track'))->handle();
        $this->assertSame(2, $campaign->fresh()->daily_send_count);

        $this->travelTo(now()->addDay()->startOfDay());
        (new SendMarketingEmailJob($emails[2]->id, 'visitor@example.test', 'test-track'))->handle();
        $this->assertSame('delivered', $emails[2]->fresh()->delivery_status);
        $this->assertSame(1, $campaign->fresh()->daily_send_count);
        $this->assertSame('completed', $campaign->fresh()->status);
    }

    public function test_paused_campaign_email_jobs_are_deferred_without_sending(): void
    {
        Queue::fake();
        $campaign = $this->campaign();
        $campaign->update(['status' => 'paused']);
        $email = $this->email($campaign);

        (new SendMarketingEmailJob($email->id, 'visitor@example.test', 'test-track'))->handle();

        $this->assertSame('pending', $email->fresh()->delivery_status);
        Queue::assertPushed(SendMarketingEmailJob::class, function ($job) use ($email) {
            return $job->marketingEmailId === $email->id
                && $job->delay->greaterThanOrEqualTo(now()->addSeconds(50))
                && $job->delay->lessThanOrEqualTo(now()->addSeconds(70));
        });
    }

    public function test_failed_attempts_use_allowance_but_do_not_affect_another_campaign(): void
    {
        Queue::fake();
        $campaign = $this->campaign(1);
        $first = $this->email($campaign);
        $second = $this->email($campaign);
        Mail::shouldReceive('send')->once()->andThrow(new \RuntimeException('Test transport failure'));
        (new SendMarketingEmailJob($first->id, 'visitor@example.test', 'track'))->handle();
        (new SendMarketingEmailJob($second->id, 'visitor@example.test', 'track'))->handle();
        $this->assertSame('failed', $first->fresh()->delivery_status);
        $this->assertSame('pending', $second->fresh()->delivery_status);
        $this->assertSame(1, $campaign->fresh()->daily_send_count);

        $other = $this->campaign(1);
        $this->assertNull(app(\App\Services\CampaignDailySendLimit::class)->reserve($this->email($other)));
        $this->assertSame(1, $other->fresh()->daily_send_count);
    }

    public function test_start_form_validates_saves_and_preserves_daily_limit_on_restart(): void
    {
        Queue::fake();
        $campaign = $this->campaign();
        MarketingMailService::create(['name' => 'SMTP', 'from_email' => 'sender@example.test', 'smtp_host' => 'smtp.example.test',
            'smtp_port' => 587, 'smtp_password' => 'encrypted-test', 'is_active' => true]);
        MarketingSignature::create(['name' => 'Signature', 'image_path' => 'signature.png', 'image_name' => 'signature.png', 'mime_type' => 'image/png', 'is_active' => true]);

        foreach ([0, -1, 1.5, 'invalid', 1000001] as $limit) {
            $this->postJson(route('marketing.campaigns.start'), ['campaign_id' => $campaign->id, 'daily_send_limit' => $limit])
                ->assertUnprocessable()->assertJsonValidationErrors('daily_send_limit');
        }
        Queue::assertNothingPushed();
        $this->post(route('marketing.campaigns.start'), ['campaign_id' => $campaign->id, 'daily_send_limit' => 500, 'send_rate_per_minute' => 10])
            ->assertRedirect(route('marketing', ['tab' => 'campaigns-detail', 'campaign_id' => $campaign->id]));
        $this->assertSame(500, $campaign->fresh()->daily_send_limit);
        $this->get(route('marketing', ['tab' => 'campaigns-create', 'campaign_id' => $campaign->id, 'campaign_step' => 4]))
            ->assertOk()->assertSee('Emails per day')->assertSee('name="daily_send_limit"', false);
        $this->post(route('marketing.campaigns.restart', $campaign))->assertRedirect();
        $copy = MarketingCampaign::latest('id')->firstOrFail();
        $this->assertNotSame($campaign->id, $copy->id);
        $this->assertSame(500, $copy->daily_send_limit);
        $this->assertSame(0, $copy->daily_send_count);
    }

    public function test_no_daily_limit_keeps_existing_scheduling_and_does_not_limit_direct_mail(): void
    {
        Queue::fake();
        $campaign = $this->campaign(null);
        (new StartMarketingCampaignJob($campaign->id))->handle();
        $jobs = Queue::pushed(SendMarketingCampaignStepJob::class);
        $this->assertSame([0, 12, 24, 36, 48], $jobs->pluck('sendDelaySeconds')->all());
        $this->assertNull(app(\App\Services\CampaignDailySendLimit::class)->reserve($this->email($campaign)));
        $this->assertSame(0, $campaign->fresh()->daily_send_count);
        $direct = MarketingEmail::create(['recipients' => ['direct@example.test'], 'recipient_count' => 1,
            'subject' => 'Direct message', 'body' => 'Body', 'delivery_status' => 'pending']);
        $this->assertNull(app(\App\Services\CampaignDailySendLimit::class)->reserve($direct));
    }

    public function test_deferred_jobs_receive_separate_slots_across_days(): void
    {
        $campaign = $this->campaign(2);
        $limiter = app(\App\Services\CampaignDailySendLimit::class);
        $limiter->reserve($this->email($campaign));
        $limiter->reserve($this->email($campaign));
        $times = collect(range(0, 4))->map(fn () => $limiter->reserve($this->email($campaign)));
        $tomorrow = now()->addDay()->startOfDay();
        $this->assertSame([
            $tomorrow->timestamp, $tomorrow->copy()->addSeconds(12)->timestamp,
            $tomorrow->copy()->addDay()->timestamp, $tomorrow->copy()->addDay()->addSeconds(12)->timestamp,
            $tomorrow->copy()->addDays(2)->timestamp,
        ], $times->map->timestamp->all());
        $this->assertSame(2, $campaign->fresh()->daily_send_count);
    }

    public function test_worker_audience_is_scoped_to_the_campaign_owner_without_an_authenticated_session(): void
    {
        Queue::fake();
        $campaign = $this->campaign(1);
        $campaign->update(['audience_type' => 'all_leads']);
        MarketingLead::create(['email' => 'own@example.test']);
        $other = MarketingAccount::create(['name' => 'Other account', 'slug' => 'other-account']);
        MarketingLead::create(['marketing_account_id' => $other->id, 'email' => 'other@example.test']);
        MarketingUnsubscribe::create(['marketing_account_id' => $other->id, 'email' => 'own@example.test', 'unsubscribed_at' => now()]);

        auth()->logout();
        (new StartMarketingCampaignJob($campaign->id))->handle();
        Queue::assertPushed(SendMarketingCampaignStepJob::class, 1);
        Queue::assertPushed(SendMarketingCampaignStepJob::class, fn ($job) => $job->recipient === 'own@example.test');
        $this->assertSame(1, $campaign->fresh()->recipient_count);
    }
}
