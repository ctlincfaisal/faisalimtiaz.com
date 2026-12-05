<?php

namespace Tests\Feature;

use App\Models\MarketingAccount;
use App\Models\MarketingEmail;
use App\Models\MarketingLead;
use App\Models\ConnectedWebsite;
use App\Models\WebsiteVisit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class MarketingPortalPerformanceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');
        $this->artisan('migrate:fresh', ['--database' => 'sqlite', '--force' => true]);
        $account = MarketingAccount::create(['name' => 'Large account', 'slug' => 'large', 'plan' => 'growth']);
        $this->actingAs(User::create(['name' => 'Owner', 'email' => 'owner@example.test', 'password' => 'password',
            'marketing_account_id' => $account->id, 'role' => 'admin', 'marketing_onboarding_completed_at' => now()]));
    }

    public function test_large_email_history_is_not_loaded_on_unrelated_pages_and_sent_emails_are_paginated(): void
    {
        $row = ['marketing_account_id' => auth()->user()->marketing_account_id, 'recipients' => '["lead@example.test"]',
            'recipient_count' => 1, 'subject' => 'Campaign delivery', 'body' => str_repeat('Email body ', 200),
            'sent_count' => 1, 'delivery_status' => 'delivered', 'sent_at' => now(), 'created_at' => now(), 'updated_at' => now()];
        for ($batch = 0; $batch < 70; $batch++) {
            DB::table('marketing_emails')->insert(array_fill(0, 100, $row));
        }
        $retrieved = 0;
        Event::listen('eloquent.retrieved: '.MarketingEmail::class, function () use (&$retrieved) { $retrieved++; });
        foreach (['analytics', 'performance', 'campaigns-create', 'campaigns-list', 'settings', 'ai-chatbot', 'leads', 'leads-generate', 'templates-list', 'sent-emails'] as $tab) {
            $retrieved = 0;
            $response = $this->get(route('marketing', ['tab' => $tab]));
            $response->assertOk()->assertViewHas('databaseReady', true);
            $this->assertLessThanOrEqual($tab === 'sent-emails' ? 50 : 0, $retrieved, $tab.' must not hydrate account email history');
            if ($tab === 'sent-emails') {
                $this->assertSame(7000, $response->viewData('sentEmails')->total());
                $this->assertCount(50, $response->viewData('sentEmails'));
                $this->assertSame(7000, $response->viewData('sentEmailTotal'));
            }
        }
        $this->get(route('marketing', ['tab' => 'sent-emails', 'page' => 2]))
            ->assertOk()->assertViewHas('sentEmails', fn ($emails) => $emails->firstItem() === 51 && $emails->count() === 50);
    }

    public function test_sent_email_filters_apply_before_pagination_and_cannot_match_another_tenant(): void
    {
        $base = ['marketing_account_id' => auth()->user()->marketing_account_id, 'recipients' => '["target@example.test"]',
            'recipient_count' => 1, 'subject' => 'Unique 50% offer', 'body' => 'Hello', 'delivery_status' => 'delivered',
            'sent_at' => now()->subDay(), 'created_at' => now(), 'updated_at' => now()];
        $id = DB::table('marketing_emails')->insertGetId($base);
        DB::table('marketing_email_opens')->insert(['marketing_account_id' => $base['marketing_account_id'],
            'marketing_email_id' => $id, 'email' => 'target@example.test', 'tracking_id' => 'test-tracking', 'opened_at' => now()]);
        $other = MarketingAccount::create(['name' => 'Other', 'slug' => 'other']);
        DB::table('marketing_emails')->insert(array_replace($base, ['marketing_account_id' => $other->id]));
        foreach ([['sent_search' => '50%'], ['sent_search' => 'TARGET@example.test'], ['sent_opened' => 'opened'],
            ['sent_status' => 'delivered', 'sent_from' => now()->subDay()->toDateString(), 'sent_to' => now()->toDateString()]] as $filters) {
            $this->get(route('marketing', ['tab' => 'sent-emails', ...$filters]))->assertOk()
                ->assertViewHas('sentEmails', fn ($emails) => $emails->total() === 1 && $emails->first()->id === $id);
        }
        $this->get(route('marketing', ['tab' => 'sent-emails', 'sent_opened' => 'not-opened']))->assertOk()
            ->assertViewHas('sentEmails', fn ($emails) => $emails->total() === 0);
    }

    public function test_lead_histories_are_kept_for_only_the_displayed_page(): void
    {
        for ($index = 0; $index < 60; $index++) {
            $lead = MarketingLead::create(['email' => 'lead'.$index.'@example.test', 'first_name' => 'Lead '.$index]);
            MarketingEmail::create(['recipients' => [$lead->email], 'recipient_count' => 1, 'subject' => 'Hello '.$index,
                'body' => 'History '.$index, 'sent_at' => now(), 'delivery_status' => 'delivered']);
        }
        $response = $this->get(route('marketing', ['tab' => 'leads']))->assertOk()->assertViewHas('leadsReady', true);
        $history = $response->viewData('leadEmailHistory');
        $this->assertCount(25, $history);
        foreach ($response->viewData('marketingLeads') as $lead) {
            $this->assertCount(1, $history[$lead->email]);
            $this->assertSame('History '.substr($lead->email, 4, strpos($lead->email, '@') - 4), $history[$lead->email][0]['body']);
        }
    }

    public function test_analytics_groups_large_visit_histories_without_hydrating_them(): void
    {
        $website = ConnectedWebsite::create(['name' => 'Website', 'domain' => 'example.test', 'tracking_key' => str_repeat('a', 48), 'is_active' => true]);
        $row = ['marketing_account_id' => auth()->user()->marketing_account_id, 'connected_website_id' => $website->id,
            'session_id' => 'same-visitor', 'url' => 'https://example.test/services', 'path' => '/services',
            'referrer' => 'https://news.example.test', 'device_type' => 'desktop', 'country' => 'Pakistan',
            'region' => 'Punjab', 'city' => 'Multan', 'visited_at' => now()->subDay(), 'last_seen_at' => now()->subDay()->addMinutes(2)];
        for ($batch = 0; $batch < 70; $batch++) {
            DB::table('website_visits')->insert(array_fill(0, 100, $row));
        }
        $retrieved = 0;
        Event::listen('eloquent.retrieved: '.WebsiteVisit::class, function () use (&$retrieved) { $retrieved++; });
        $response = $this->get(route('marketing', ['tab' => 'analytics']))->assertOk()
            ->assertViewHas('databaseReady', true)->assertViewHas('analyticsAvgSessionSeconds', 120);
        $this->assertSame(7000, $response->viewData('analyticsTrend')->sum('pageviews'));
        $this->assertSame(1, $response->viewData('analyticsTrend')->sum('visitors'));
        $this->assertSame(7000, $response->viewData('trafficSources')->firstWhere('name', 'Referrals')['count']);
        $this->assertLessThan(100, $retrieved);
    }
}
