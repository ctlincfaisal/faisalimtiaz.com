<?php

namespace Tests\Feature;

use App\Models\MarketingAccount;
use App\Models\User;
use App\Services\LegacyMarketingImporter;
use App\Support\LegacySqlReader;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\TestCase;

class LegacyMarketingImportTest extends TestCase
{
    private array $temporaryFiles = [];

    private int $accountId;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');
        $this->artisan('migrate:fresh', ['--database' => 'sqlite', '--force' => true]);
        $account = MarketingAccount::create(['name' => 'Destination', 'slug' => 'destination', 'plan' => 'free']);
        $this->accountId = $account->id;
        User::create(['name' => 'Owner', 'email' => 'owner@example.test', 'password' => 'password',
            'role' => 'admin', 'marketing_account_id' => $account->id]);
        Queue::fake();
        Mail::fake();
    }

    protected function tearDown(): void
    {
        foreach ($this->temporaryFiles as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }
        parent::tearDown();
    }

    private function dump(array $tables): string
    {
        $sql = "-- Test fixture; SQL statements must never be executed.\nDROP TABLE marketing_leads;\n";
        foreach ($tables as $table => $rows) {
            foreach ($rows as $row) {
                $columns = implode(', ', array_map(fn ($column) => '`'.$column.'`', array_keys($row)));
                $values = implode(', ', array_map(function ($value) {
                    if ($value === null) {
                        return 'NULL';
                    }
                    if (is_int($value)) {
                        return (string) $value;
                    }

                    return "'".strtr($value, ['\\' => '\\\\', "'" => "\\'", "\n" => '\\n', "\r" => '\\r'])."'";
                }, array_values($row)));
                $sql .= 'INSERT INTO `'.$table.'` ('.$columns.') VALUES ('.$values.");\n";
            }
        }
        $path = tempnam(sys_get_temp_dir(), 'legacy-import-test-');
        $this->temporaryFiles[] = $path;
        file_put_contents($path, $sql);

        return $path;
    }

    private function fixture(): string
    {
        $dates = ['created_at' => '2026-09-01 10:00:00', 'updated_at' => '2026-09-01 10:00:00'];
        $template = ['name' => 'Original template', 'subject' => 'Hello', 'subject_options' => '["Hello", "Welcome"]',
            'content' => "Hello 'visitor';\nC:\\demo\\path 👋", 'attachment_path' => 'marketing-attachments/missing.pdf', 'attachment_name' => 'missing.pdf', ...$dates];
        $email = ['recipients' => '["alice@example.test", "optout@example.test"]', 'recipient_count' => 2,
            'subject' => 'Old delivery', 'body' => 'Historical body', 'delivery_status' => 'delivered',
            'delivery_error' => null, 'attachment_path' => null, 'attachment_name' => null, 'sent_at' => '2026-09-01 10:05:00', ...$dates];
        $open = ['email' => 'alice@example.test', 'tracking_id' => 'old-tracking-id', 'opened_at' => '2026-09-01 10:10:00',
            'last_opened_at' => '2026-09-01 10:10:00', 'open_count' => 2, 'ip_address' => null, 'user_agent' => null, ...$dates];

        return $this->dump([
            'marketing_credentials' => [['id' => 1, 'username' => 'legacy', 'password_hash' => 'do-not-import']],
            'marketing_templates' => [['id' => 1, ...$template]],
            'marketing_unsubscribes' => [['id' => 1, 'email' => 'optout@example.test', 'unsubscribed_at' => '2026-09-02 10:00:00', ...$dates]],
            'contacts' => [['id' => 1, 'firstname' => 'Charlie', 'lastname' => 'Example', 'email' => 'charlie@example.test', 'budget' => 'Not specified', 'details' => 'A project inquiry', ...$dates]],
            'marketing_emails' => [
                ['id' => 1, ...$email],
                ['id' => 2, ...array_replace($email, ['recipients' => '["bob@example.test"]', 'recipient_count' => 1, 'delivery_status' => 'pending', 'sent_at' => null])],
            ],
            'marketing_email_opens' => [['id' => 1, 'marketing_email_id' => 1, ...$open]],
            'marketing_followup_emails' => [['id' => 1, 'marketing_email_id' => 1, 'marketing_template_id' => 1,
                'recipients' => '["bob@example.test"]', 'recipient_count' => 1, 'subject' => 'Follow-up', 'body' => 'Follow-up body',
                'status' => 'sent', 'scheduled_at' => '2026-09-03 10:00:00', 'sent_at' => '2026-09-03 10:05:00', 'delivery_error' => null, ...$dates]],
            'marketing_followup_email_opens' => [['id' => 1, 'marketing_followup_email_id' => 1, ...array_replace($open, ['email' => 'bob@example.test', 'tracking_id' => 'old-followup-track'])]],
            'website_visits' => [['id' => 1, 'session_id' => 'old-session', 'url' => 'https://legacy.example.test/about', 'path' => '/about',
                'visited_at' => '2026-09-01 10:00:00', 'last_seen_at' => '2026-09-01 10:01:00', ...$dates]],
            'website_clicks' => [['id' => 1, 'website_visit_id' => 1, 'session_id' => 'old-session', 'url' => 'https://legacy.example.test/about',
                'path' => '/about', 'element' => 'a', 'element_text' => 'Contact', 'x' => 3, 'y' => 10, 'clicked_at' => '2026-09-01 10:00:30', ...$dates]],
        ]);
    }

    public function test_import_remaps_ids_preserves_business_data_and_never_sends_or_imports_credentials(): void
    {
        $other = MarketingAccount::create(['name' => 'Other account', 'slug' => 'other']);
        DB::table('marketing_emails')->insert(['id' => 1, 'marketing_account_id' => $other->id, 'recipients' => '["other@example.test"]',
            'subject' => 'Other tenant', 'body' => 'Do not modify', 'recipient_count' => 1]);
        $path = $this->fixture();
        $summary = app(LegacyMarketingImporter::class)->import($path, 'owner@example.test');
        $this->assertSame(4, $summary['marketing_leads']['inserted']);
        $this->assertDatabaseHas('marketing_leads', ['marketing_account_id' => $this->accountId, 'email' => 'bob@example.test', 'status' => 'contacted']);
        $this->assertDatabaseHas('marketing_leads', ['email' => 'charlie@example.test', 'first_name' => 'Charlie', 'status' => 'new']);
        $this->assertDatabaseHas('marketing_unsubscribes', ['marketing_account_id' => $this->accountId, 'email' => 'optout@example.test']);
        $template = DB::table('marketing_templates')->where('marketing_account_id', $this->accountId)->first();
        $this->assertSame("Hello 'visitor';\nC:\\demo\\path 👋", $template->content);
        $this->assertNull($template->attachment_path);
        $this->assertSame('plain', $template->content_format);
        $email = DB::table('marketing_emails')->where('marketing_account_id', $this->accountId)->where('subject', 'Old delivery')->whereNotNull('sent_at')->first();
        $this->assertNotSame(1, $email->id);
        $tracking = DB::table('marketing_email_opens')->where('marketing_account_id', $this->accountId)->first();
        $this->assertSame($email->id, $tracking->marketing_email_id);
        $this->assertSame(2, $tracking->open_count);
        $followup = DB::table('marketing_followup_emails')->first();
        $this->assertSame($email->id, $followup->marketing_email_id);
        $this->assertSame($template->id, $followup->marketing_template_id);
        $this->assertSame($followup->id, DB::table('marketing_followup_email_opens')->value('marketing_followup_email_id'));
        $visit = DB::table('website_visits')->first();
        $this->assertSame($visit->id, DB::table('website_clicks')->value('website_visit_id'));
        $this->assertDatabaseHas('connected_websites', ['id' => $visit->connected_website_id, 'marketing_account_id' => $this->accountId, 'is_active' => false]);
        $this->assertSame(0, DB::table('marketing_emails')->where('marketing_account_id', $this->accountId)->where('delivery_status', 'pending')->count());
        $this->assertDatabaseHas('marketing_emails', ['id' => 1, 'marketing_account_id' => $other->id, 'body' => 'Do not modify']);
        $this->assertSame(0, DB::table('marketing_credentials')->count());
        Queue::assertNothingPushed();
        Mail::assertNothingSent();

        $counts = [];
        foreach (LegacySqlReader::TABLES as $table) {
            $counts[$table] = DB::table($table)->count();
        }
        DB::table('marketing_templates')->where('id', $template->id)->update(['content' => 'New user edit']);
        app(LegacyMarketingImporter::class)->import($path, 'owner@example.test');
        foreach ($counts as $table => $count) {
            $this->assertSame($count, DB::table($table)->count(), $table);
        }
        $this->assertSame('New user edit', DB::table('marketing_templates')->where('id', $template->id)->value('content'));
    }

    public function test_existing_leads_and_semantically_identical_templates_are_not_overwritten_or_duplicated(): void
    {
        DB::table('marketing_leads')->insert(['marketing_account_id' => $this->accountId, 'email' => 'CHARLIE@example.test', 'first_name' => 'Existing name', 'company' => 'Existing company', 'status' => 'replied']);
        DB::table('marketing_templates')->insert(['marketing_account_id' => $this->accountId, 'name' => 'Original template',
            'subject' => 'Hello', 'subject_options' => '["Hello","Welcome"]', 'content' => "Hello 'visitor';\nC:\\demo\\path 👋"]);
        app(LegacyMarketingImporter::class)->import($this->fixture(), 'owner@example.test');
        $this->assertDatabaseCount('marketing_leads', 4);
        $this->assertDatabaseCount('marketing_templates', 1);
        $this->assertDatabaseHas('marketing_leads', ['email' => 'CHARLIE@example.test', 'first_name' => 'Existing name', 'status' => 'replied', 'company' => 'Existing company']);
    }

    public function test_owner_must_be_explicit_and_website_ownership_conflicts_roll_back_the_entire_import(): void
    {
        $path = $this->fixture();
        try {
            app(LegacyMarketingImporter::class)->import($path, '');
            $this->fail('Owner email must be explicit.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('LEGACY_IMPORT_OWNER_EMAIL', $exception->getMessage());
        }
        $other = MarketingAccount::create(['name' => 'Other account', 'slug' => 'other']);
        DB::table('connected_websites')->insert(['marketing_account_id' => $other->id, 'name' => 'Other site',
            'domain' => 'legacy.example.test', 'tracking_key' => 'existing-secret']);
        try {
            app(LegacyMarketingImporter::class)->import($path, 'owner@example.test');
            $this->fail('Cross-account website assignment must not be allowed.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('different destination account', $exception->getMessage());
        }
        $this->assertDatabaseCount('marketing_leads', 0);
        $this->assertDatabaseCount('marketing_templates', 0);
        $this->assertDatabaseCount('legacy_import_records', 0);
        $this->assertDatabaseHas('connected_websites', ['marketing_account_id' => $other->id, 'tracking_key' => 'existing-secret']);
    }

    public function test_real_provided_backup_imports_with_expected_counts_in_an_isolated_database(): void
    {
        $path = storage_path('app/private/legacy-import/faisalimtiaz.sql');
        if (! is_file($path)) {
            $this->markTestSkipped('Private backup is not distributed in source control.');
        }
        $rows = app(LegacySqlReader::class)->read($path);
        $expected = ['contacts' => 27, 'marketing_templates' => 15, 'marketing_emails' => 179, 'marketing_email_opens' => 630,
            'marketing_followup_emails' => 18, 'marketing_followup_email_opens' => 24, 'marketing_unsubscribes' => 29, 'website_visits' => 542, 'website_clicks' => 223];
        foreach ($expected as $table => $count) {
            $this->assertCount($count, $rows[$table]);
        }
        app(LegacyMarketingImporter::class)->import($path, 'owner@example.test');
        foreach ($expected as $table => $count) {
            $this->assertDatabaseCount($table, $count);
        }
        $this->assertDatabaseCount('marketing_leads', 285);
        $this->assertSame(6, DB::table('marketing_leads')->whereIn('email', DB::table('marketing_unsubscribes')->select('email'))->count());
        $this->assertDatabaseCount('connected_websites', 2);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('marketing_credentials', 0);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertSame(0, DB::table('marketing_emails')->where('delivery_status', 'pending')->count());
        $this->assertSame(4, DB::table('marketing_emails')->where('delivery_error', 'like', '%Legacy import: old pending%')->count());
        app(LegacyMarketingImporter::class)->import($path, 'owner@example.test');
        foreach ($expected as $table => $count) {
            $this->assertDatabaseCount($table, $count);
        }
        $this->assertDatabaseCount('marketing_leads', 285);
        Queue::assertNothingPushed();
        Mail::assertNothingSent();
    }

    public function test_explicit_import_migration_runs_once_and_regular_migrations_do_not_import_data(): void
    {
        $this->assertDatabaseCount('marketing_templates', 0);
        config()->set('legacy_import.source_path', $this->fixture());
        config()->set('legacy_import.owner_email', 'owner@example.test');
        ob_start();
        try {
            $exit = Artisan::call('migrate', ['--path' => 'database/legacy-migrations', '--force' => true]);
        } finally {
            $output = ob_get_clean();
        }
        $this->assertSame(0, $exit);
        $this->assertStringNotContainsString('alice@example.test', $output);
        $this->assertDatabaseCount('marketing_templates', 1);
        $this->assertDatabaseCount('marketing_leads', 4);
        $this->assertSame(0, Artisan::call('migrate', ['--path' => 'database/legacy-migrations', '--force' => true]));
        $this->assertDatabaseCount('marketing_templates', 1);
        Queue::assertNothingPushed();
    }
}
