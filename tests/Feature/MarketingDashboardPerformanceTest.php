<?php

namespace Tests\Feature;

use App\Models\MarketingAccount;
use App\Models\User;
use App\Services\MarketingDashboardService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MarketingDashboardPerformanceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');
        $this->travelTo(now()->setDate(2026, 12, 6)->setTime(12, 0));

        Schema::create('marketing_emails', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('marketing_account_id');
            $table->string('subject');
            $table->text('body');
            $table->text('recipients');
            $table->integer('recipient_count')->default(1);
            $table->integer('sent_count')->default(0);
            $table->integer('failed_count')->default(0);
            $table->string('delivery_status');
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
        Schema::create('marketing_email_opens', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('marketing_account_id');
            $table->unsignedBigInteger('marketing_email_id')->index();
            $table->timestamp('opened_at')->nullable();
        });
        Schema::create('marketing_leads', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('marketing_account_id');
            $table->string('segment')->nullable();
            $table->string('status');
            $table->timestamps();
        });
        Schema::create('connected_websites', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('marketing_account_id');
            $table->string('name');
            $table->string('domain');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('website_visits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('marketing_account_id');
            $table->unsignedBigInteger('connected_website_id');
            $table->string('session_id');
            $table->string('path');
            $table->string('country')->nullable();
            $table->string('region')->nullable();
            $table->string('city')->nullable();
            $table->timestamp('visited_at');
            $table->timestamp('last_seen_at');
        });
        Schema::create('website_clicks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('marketing_account_id');
            $table->unsignedBigInteger('connected_website_id');
            $table->unsignedBigInteger('website_visit_id');
            $table->timestamp('clicked_at');
        });
        (require database_path('migrations/2026_12_06_000000_add_marketing_dashboard_indexes.php'))->up();

        $owner = new User(['name' => 'Owner', 'email' => 'owner@example.test', 'role' => 'admin',
            'marketing_account_id' => 1, 'marketing_onboarding_completed_at' => now()]);
        $owner->id = 1;
        $owner->setRelation('account', new MarketingAccount(['plan' => 'growth']));
        $this->actingAs($owner);
    }

    private function email(array $overrides = []): int
    {
        return DB::table('marketing_emails')->insertGetId(array_replace([
            'marketing_account_id' => 1, 'subject' => 'Test delivery', 'body' => 'Private full email content',
            'recipients' => '["visitor@example.test"]', 'recipient_count' => 1, 'sent_count' => 1,
            'failed_count' => 0, 'delivery_status' => 'delivered', 'sent_at' => now(),
            'created_at' => now(), 'updated_at' => now(),
        ], $overrides));
    }

    public function test_dashboard_aggregates_dates_and_leads_and_isolates_accounts(): void
    {
        $today = $this->email(['recipient_count' => 3, 'sent_count' => 3]);
        $yesterday = $this->email(['sent_at' => now()->subDay()]);
        $old = $this->email(['sent_at' => now()->subDays(60)]);
        $other = $this->email(['marketing_account_id' => 2, 'sent_count' => 900]);
        foreach ([$today, $yesterday, $old, $other] as $id) {
            DB::table('marketing_email_opens')->insert(['marketing_account_id' => $id === $other ? 2 : 1,
                'marketing_email_id' => $id, 'opened_at' => now()]);
        }
        DB::table('marketing_leads')->insert([
            ['marketing_account_id' => 1, 'segment' => 'Clients', 'status' => 'replied', 'created_at' => now()],
            ['marketing_account_id' => 1, 'segment' => 'Clients', 'status' => 'new', 'created_at' => now()],
            ['marketing_account_id' => 2, 'segment' => 'Other tenant', 'status' => 'replied', 'created_at' => now()],
        ]);

        foreach ([7, 30, 90, 365] as $days) {
            $response = $this->get(route('marketing', ['dashboard_period' => $days]));
            $response->assertOk()->assertViewHas('databaseReady', true);
            $data = $response->viewData('dashboardEmailTrend');
            $this->assertCount($days, $data);
            $this->assertSame(now()->subDays($days - 1)->format('M j'), $data->first()['label']);
            $this->assertSame(now()->format('M j'), $data->last()['label']);
            $this->assertSame(3, $data->last()['sent']);
            $this->assertSame(1, $data->last()['opened']);
            $response->assertViewHas('dashboardEmailsSent', $days < 60 ? 4 : 5);
            $response->assertViewHas('dashboardEstimatedOpens', $days < 60 ? 2 : 3);
            $response->assertViewHas('dashboardLeadTotal', 2)->assertViewHas('dashboardReplies', 1);
            $response->assertDontSee('Other tenant')->assertDontSee('Private full email content');
        }
    }

    public function test_large_history_does_not_load_email_bodies_or_opens_or_create_unbounded_cards(): void
    {
        $row = ['marketing_account_id' => 1, 'subject' => 'Historical', 'body' => str_repeat('long body ', 500),
            'recipients' => '["visitor@example.test"]', 'recipient_count' => 1, 'sent_count' => 1,
            'delivery_status' => 'delivered', 'sent_at' => now()->subDay(), 'created_at' => now(), 'updated_at' => now()];
        for ($batch = 0; $batch < 70; $batch++) {
            DB::table('marketing_emails')->insert(array_fill(0, 100, $row));
            DB::table('marketing_email_opens')->insert(array_map(fn ($id) => [
                'marketing_account_id' => 1, 'marketing_email_id' => $id, 'opened_at' => now()->subDay(),
            ], range($batch * 100 + 1, ($batch + 1) * 100)));
        }
        for ($index = 0; $index < 25; $index++) {
            $this->email(['delivery_status' => 'pending', 'sent_at' => null, 'sent_count' => 0]);
        }
        DB::enableQueryLog();
        $response = $this->get(route('marketing'));
        $queries = collect(DB::getQueryLog())->pluck('query');
        DB::disableQueryLog();

        $response->assertOk()->assertViewHas('databaseReady', true)->assertViewHas('dashboardEmailsSent', 7000);
        $response->assertViewHas('pendingEmailTotal', 25);
        $this->assertCount(MarketingDashboardService::PENDING_LIMIT, $response->viewData('pendingEmails'));
        $response->assertViewHas('dashboardEstimatedOpens', 7000);
        $this->assertLessThan(30, $queries->count());
        $this->assertFalse($queries->contains(fn ($sql) => preg_match('/^select \*/i', $sql)),
            'Dashboard must use aggregates or explicit columns, never hydrate full email histories.');
        $response->assertDontSee('long body')->assertSee('data-dashboard-progress-url', false);
    }

    public function test_batch_progress_rejects_large_batches_and_cannot_return_another_accounts_email(): void
    {
        $own = $this->email(['delivery_status' => 'pending']);
        $other = $this->email(['marketing_account_id' => 2, 'subject' => 'Other tenant secret']);
        $this->getJson(route('marketing.dashboard.progress', ['ids' => [$own, $other]]))
            ->assertOk()->assertJsonCount(1, 'emails')->assertJsonPath('emails.0.id', $own)
            ->assertJsonPath('pending_total', 1)->assertDontSee('Other tenant secret')
            ->assertJsonMissingPath('emails.0.body')->assertJsonMissingPath('emails.0.recipients');
        $this->getJson(route('marketing.dashboard.progress', ['ids' => range(1, 21)]))->assertUnprocessable();
        auth()->logout();
        $this->getJson(route('marketing.dashboard.progress', ['ids' => [$own]]))->assertUnauthorized();
    }

    public function test_website_summaries_respect_the_selected_website_and_account(): void
    {
        foreach ([1 => 1, 2 => 1, 3 => 2] as $website => $account) {
            DB::table('connected_websites')->insert(['id' => $website, 'marketing_account_id' => $account,
                'name' => 'Site '.$website, 'domain' => 'site'.$website.'.test', 'is_active' => true, 'created_at' => now()]);
        }
        foreach ([
            [1, 1, 'returning', 'Pakistan'], [1, 1, 'returning', 'Pakistan'],
            [1, 1, 'second', 'Pakistan'], [1, 2, 'different-site', 'Canada'],
            [2, 3, 'other-tenant', 'Germany'],
        ] as [$account, $website, $session, $country]) {
            $visit = DB::table('website_visits')->insertGetId(['marketing_account_id' => $account,
                'connected_website_id' => $website, 'session_id' => $session, 'path' => '/services',
                'country' => $country, 'region' => 'Region', 'city' => 'City', 'visited_at' => now(), 'last_seen_at' => now()]);
            DB::table('website_clicks')->insert(['marketing_account_id' => $account, 'connected_website_id' => $website,
                'website_visit_id' => $visit, 'clicked_at' => now()]);
        }
        $response = $this->get(route('marketing', ['website_id' => 1]))->assertOk()
            ->assertViewHas('databaseReady', true)->assertViewHas('websiteVisitsTotal', 3)
            ->assertViewHas('websiteClicksTotal', 3)->assertViewHas('activeVisitorsCount', 2);
        $this->assertSame(2, $response->viewData('analyticsTrend')->last()['visitors']);
        $this->assertSame('Pakistan', $response->viewData('dashboardCountryBreakdown')->first()->name);
        $response->assertDontSee('Germany')->assertDontSee('site3.test');
        $this->getJson(route('marketing.dashboard.live-visitors', ['website_id' => 1]))
            ->assertOk()->assertJsonPath('active_visitors', 2);
        $this->get(route('marketing', ['website_id' => 'all']))->assertOk()
            ->assertViewHas('websiteVisitsTotal', 4)->assertViewHas('websiteClicksTotal', 4);
    }
}
