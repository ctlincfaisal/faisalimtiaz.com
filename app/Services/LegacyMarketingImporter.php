<?php

namespace App\Services;

use App\Support\LegacySqlReader;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class LegacyMarketingImporter
{
    private int $accountId;

    private string $sourceHash;

    private array $ids = [];

    private array $summary = [];

    public function import(string $path, string $ownerEmail): array
    {
        $ownerEmail = strtolower(trim($ownerEmail));
        if (! filter_var($ownerEmail, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Set LEGACY_IMPORT_OWNER_EMAIL to the existing destination account owner email.');
        }
        $owner = DB::table('users')->whereRaw('LOWER(email) = ?', [strtolower(trim($ownerEmail))])
            ->whereIn('role', ['admin', 'super_admin'])->first();
        if (! $owner?->marketing_account_id || ! DB::table('marketing_accounts')->where('id', $owner->marketing_account_id)->exists()) {
            throw new RuntimeException('The destination email must belong to an existing marketing admin with an account.');
        }

        $data = app(LegacySqlReader::class)->read($path);
        if (! array_filter($data)) {
            throw new RuntimeException('The SQL backup contains no supported business records.');
        }
        $this->accountId = (int) $owner->marketing_account_id;
        $this->sourceHash = hash_file('sha256', $path);
        $this->ids = [];
        $this->summary = [];

        return DB::transaction(function () use ($data) {
            $this->ids = [];
            $this->summary = [];
            DB::table('marketing_accounts')->where('id', $this->accountId)->lockForUpdate()->first();

            foreach ($data['marketing_unsubscribes'] as $row) {
                $email = $this->email($row['email']);
                if ($email === null) {
                    continue;
                }
                $record = $this->fields($row, ['unsubscribed_at', 'created_at', 'updated_at']);
                $this->remember('marketing_unsubscribes', $row['id'], 'marketing_unsubscribes',
                    ['email' => $email, ...$record], ['email' => $email]);
            }

            foreach ($data['marketing_templates'] as $row) {
                $record = $this->fields($row, ['name', 'subject', 'subject_options', 'content', 'created_at', 'updated_at']);
                if (isset($record['subject_options'])) {
                    $options = json_decode($record['subject_options'], true, 512, JSON_THROW_ON_ERROR);
                    if (! is_array($options)) {
                        throw new RuntimeException('Invalid template subject options.');
                    }
                }
                [$attachments, $notes] = $this->attachments($row);
                $this->remember('marketing_templates', $row['id'], 'marketing_templates',
                    [...$record, ...$attachments, 'content_format' => 'plain'],
                    $this->fields($record, ['name', 'subject', 'content', 'subject_options']), $notes);
            }

            foreach ($data['contacts'] as $row) {
                $record = $this->fields($row, ['firstname', 'lastname', 'email', 'budget', 'details', 'created_at', 'updated_at']);
                $record['email'] = trim((string) $record['email']);
                $this->remember('contacts', $row['id'], 'contacts', $record,
                    $this->fields($record, ['email', 'firstname', 'lastname', 'details', 'created_at']));
            }

            foreach ($data['marketing_emails'] as $row) {
                $record = $this->fields($row, ['recipients', 'recipient_count', 'subject', 'body', 'delivery_status', 'delivery_error', 'sent_at', 'created_at', 'updated_at']);
                $this->recipients($row); // Validate JSON before writing it to MySQL.
                $notes = [];
                if ($record['delivery_status'] === 'pending') {
                    $notes['original_delivery_status'] = 'pending';
                    $record['delivery_status'] = 'failed';
                    $record['delivery_error'] = trim(($record['delivery_error'] ?? '')."\nLegacy import: old pending message archived without sending.");
                }
                [$attachments, $attachmentNotes] = $this->attachments($row);
                $this->remember('marketing_emails', $row['id'], 'marketing_emails',
                    [...$record, ...$attachments, 'content_format' => 'plain', 'sent_count' => 0, 'failed_count' => 0],
                    $this->fields($record, ['recipients', 'subject', 'body', 'created_at']), [...$notes, ...$attachmentNotes]);
            }

            foreach ($data['marketing_email_opens'] as $row) {
                $this->tracking($row, 'marketing_email_opens', 'marketing_emails', 'marketing_email_id');
            }
            foreach ($data['marketing_followup_emails'] as $row) {
                $record = $this->fields($row, ['recipients', 'recipient_count', 'subject', 'body', 'status', 'scheduled_at', 'sent_at', 'delivery_error', 'created_at', 'updated_at']);
                $this->recipients($row);
                $notes = [];
                if ($record['status'] === 'pending') {
                    $notes['original_status'] = 'pending';
                    $record['status'] = 'failed';
                    $record['delivery_error'] = trim(($record['delivery_error'] ?? '')."\nLegacy import: old pending follow-up archived without sending.");
                }
                $record['marketing_email_id'] = $this->requiredId('marketing_emails', $row['marketing_email_id']);
                $record['marketing_template_id'] = isset($row['marketing_template_id'])
                    ? $this->requiredId('marketing_templates', $row['marketing_template_id']) : null;
                $record['template_name'] = $data['marketing_templates'][$row['marketing_template_id'] ?? 0]['name'] ?? null;
                [$attachments, $attachmentNotes] = $this->attachments($row);
                $this->remember('marketing_followup_emails', $row['id'], 'marketing_followup_emails',
                    [...$record, ...$attachments, 'content_format' => 'plain'],
                    $this->fields($record, ['marketing_email_id', 'recipients', 'subject', 'body', 'scheduled_at', 'created_at']), [...$notes, ...$attachmentNotes]);
            }
            foreach ($data['marketing_followup_email_opens'] as $row) {
                $this->tracking($row, 'marketing_followup_email_opens', 'marketing_followup_emails', 'marketing_followup_email_id');
            }

            $this->leads($data);
            $this->analytics($data);

            return $this->summary;
        }, 3);
    }

    private function leads(array $data): void
    {
        $candidates = [];
        foreach (['marketing_emails', 'marketing_followup_emails'] as $table) {
            foreach ($data[$table] as $row) {
                $contacted = in_array($row['delivery_status'] ?? $row['status'] ?? '', ['delivered', 'sent'], true);
                foreach ($this->recipients($row) as $address) {
                    $email = $this->email($address);
                    if ($email !== null) {
                        $candidates[$email] = ($candidates[$email] ?? false) || $contacted;
                    }
                }
            }
        }
        foreach (['marketing_email_opens', 'marketing_followup_email_opens'] as $table) {
            foreach ($data[$table] as $row) {
                $email = $this->email($row['email']);
                if ($email !== null) {
                    $candidates[$email] = ($candidates[$email] ?? false) || filled($row['opened_at']);
                }
            }
        }
        $names = [];
        foreach ($data['contacts'] as $row) {
            $email = $this->email($row['email']);
            if ($email === null) {
                continue;
            }
            $candidates[$email] ??= false;
            $names[$email] ??= $row;
        }
        if ($candidates === []) {
            return;
        }
        $segment = 'Legacy import (October 2026)';
        $this->remember('recovered_segment', 'contacts', 'marketing_lead_segments',
            ['name' => $segment, 'created_at' => now(), 'updated_at' => now()], ['name' => $segment]);
        foreach ($candidates as $email => $contacted) {
            $this->remember('recovered_leads', $email, 'marketing_leads', [
                'email' => $email,
                'first_name' => isset($names[$email]) ? mb_substr(trim((string) $names[$email]['firstname']), 0, 120) : null,
                'last_name' => isset($names[$email]) ? mb_substr(trim((string) $names[$email]['lastname']), 0, 120) : null,
                'company' => null, 'status' => $contacted ? 'contacted' : 'new', 'segment' => $segment,
                'created_at' => now(), 'updated_at' => now(),
            ], ['email' => $email]);
        }
    }

    private function analytics(array $data): void
    {
        $sites = [];
        foreach ($data['website_visits'] as $row) {
            $record = $this->fields($row, [
                'session_id', 'ip_address', 'user_agent', 'url', 'path', 'referrer', 'country', 'region', 'city', 'postal',
                'timezone', 'latitude', 'longitude', 'organization', 'browser', 'browser_version', 'operating_system',
                'device_type', 'screen_width', 'screen_height', 'viewport_width', 'viewport_height', 'visited_at', 'last_seen_at', 'created_at', 'updated_at',
            ]);
            $host = strtolower((string) parse_url((string) $row['url'], PHP_URL_HOST));
            if (! filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
                throw new RuntimeException('Legacy analytics contains a URL without a valid hostname.');
            }
            if (! isset($sites[$host])) {
                $site = DB::table('connected_websites')->where('domain', $host)->first();
                if ($site && (int) $site->marketing_account_id !== $this->accountId) {
                    throw new RuntimeException('A legacy website belongs to a different destination account; resolve website ownership before importing.');
                }
                $sites[$host] = $this->remember('recovered_websites', $host, 'connected_websites', [
                    'name' => $host.' (legacy)', 'domain' => $host, 'tracking_key' => Str::random(48),
                    'is_active' => false, 'created_at' => now(), 'updated_at' => now(),
                ], ['domain' => $host]);
            }
            $siteId = $sites[$host];
            $this->remember('website_visits', $row['id'], 'website_visits',
                [...$record, 'connected_website_id' => $siteId], $this->fields($record, ['session_id', 'url', 'visited_at']));
        }
        foreach ($data['website_clicks'] as $row) {
            $record = $this->fields($row, ['session_id', 'ip_address', 'url', 'path', 'element', 'element_text', 'x', 'y', 'clicked_at', 'created_at', 'updated_at']);
            $visitId = isset($row['website_visit_id']) ? $this->requiredId('website_visits', $row['website_visit_id']) : null;
            $siteId = $visitId ? $this->target('website_visits')->where('id', $visitId)->value('connected_website_id') : null;
            $this->remember('website_clicks', $row['id'], 'website_clicks',
                [...$record, 'website_visit_id' => $visitId, 'connected_website_id' => $siteId],
                ['website_visit_id' => $visitId, ...$this->fields($record, ['session_id', 'url', 'element', 'element_text', 'x', 'y', 'clicked_at'])]);
        }
    }

    private function tracking(array $row, string $table, string $parent, string $foreignKey): void
    {
        $record = $this->fields($row, ['email', 'tracking_id', 'opened_at', 'last_opened_at', 'open_count', 'ip_address', 'user_agent', 'created_at', 'updated_at']);
        $record[$foreignKey] = $this->requiredId($parent, $row[$foreignKey]);
        $collision = DB::table($table)->where('tracking_id', $record['tracking_id'])->first();
        $notes = [];
        if ($collision && ((int) $collision->marketing_account_id !== $this->accountId || (int) $collision->{$foreignKey} !== $record[$foreignKey])) {
            $notes['original_tracking_id'] = $record['tracking_id'];
            $record['tracking_id'] = (string) Str::uuid();
        }
        $this->remember($table, $row['id'], $table, $record, ['tracking_id' => $record['tracking_id']], $notes);
    }

    private function remember(string $sourceTable, string|int $sourceId, string $targetTable, array $record, array $identity, array $notes = []): int
    {
        // Hash natural keys such as email addresses so the import-map key stays short.
        $sourceId = (string) $sourceId;
        if (strlen($sourceId) > 64) {
            $sourceId = hash('sha256', $sourceId);
        }
        $key = ['marketing_account_id' => $this->accountId, 'source_hash' => $this->sourceHash, 'source_table' => $sourceTable, 'source_id' => $sourceId];
        $mapped = DB::table('legacy_import_records')->where($key)->first();
        if ($mapped && $mapped->target_table === $targetTable && $this->target($targetTable)->where('id', $mapped->target_id)->exists()) {
            $this->ids[$sourceTable][$sourceId] = (int) $mapped->target_id;
            $this->summary[$targetTable]['mapped'] = ($this->summary[$targetTable]['mapped'] ?? 0) + 1;

            return (int) $mapped->target_id;
        }
        $query = $this->target($targetTable);
        $jsonIdentity = [];
        foreach ($identity as $column => $value) {
            if (in_array($column, ['recipients', 'subject_options'], true) && $value !== null) {
                $jsonIdentity[$column] = json_decode($value, true, 512, JSON_THROW_ON_ERROR);
            } elseif ($column === 'email') {
                $query->whereRaw('LOWER(email) = ?', [strtolower((string) $value)]);
            } else {
                $query->where($column, $value);
            }
        }
        if (in_array($targetTable, ['contacts', 'marketing_emails', 'marketing_followup_emails', 'website_visits', 'website_clicks'], true)) {
            // Separate source IDs can represent genuine repeated events in the
            // same second. Never collapse those into a single history record.
            $query->whereNotIn('id', DB::table('legacy_import_records')
                ->where('marketing_account_id', $this->accountId)->where('source_hash', $this->sourceHash)
                ->where('source_table', $sourceTable)->where('target_table', $targetTable)
                ->where('source_id', '<>', $sourceId)->select('target_id'));
        }
        $existing = $jsonIdentity === [] ? $query->first(['id']) : $query->get(['id', ...array_keys($jsonIdentity)])
            ->first(function ($candidate) use ($jsonIdentity) {
                foreach ($jsonIdentity as $column => $value) {
                    if (json_decode((string) $candidate->{$column}, true) !== $value) {
                        return false;
                    }
                }

                return true;
            });
        $created = $existing === null;
        $id = $existing ? (int) $existing->id : (int) DB::table($targetTable)->insertGetId(['marketing_account_id' => $this->accountId, ...$record]);
        DB::table('legacy_import_records')->updateOrInsert($key, [
            'target_table' => $targetTable, 'target_id' => $id, 'created_record' => $created,
            'notes' => $notes ? json_encode($notes, JSON_THROW_ON_ERROR) : null, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->ids[$sourceTable][$sourceId] = $id;
        $kind = $created ? 'inserted' : 'existing';
        $this->summary[$targetTable][$kind] = ($this->summary[$targetTable][$kind] ?? 0) + 1;
        if ($notes) {
            $this->summary[$targetTable]['flagged'] = ($this->summary[$targetTable]['flagged'] ?? 0) + 1;
        }

        return $id;
    }

    private function target(string $table): Builder
    {
        return DB::table($table)->where('marketing_account_id', $this->accountId);
    }

    private function requiredId(string $sourceTable, int $sourceId): int
    {
        return $this->ids[$sourceTable][$sourceId] ?? throw new RuntimeException('Missing legacy parent mapping: '.$sourceTable.'.');
    }

    private function fields(array $row, array $columns): array
    {
        return array_intersect_key($row, array_flip($columns));
    }

    private function recipients(array $row): array
    {
        $recipients = json_decode((string) $row['recipients'], true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($recipients) || array_filter($recipients, fn ($recipient) => ! is_string($recipient))) {
            throw new RuntimeException('Invalid legacy recipient list.');
        }

        return $recipients;
    }

    private function email(mixed $value): ?string
    {
        $email = strtolower(trim((string) $value));

        return strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
    }

    private function attachments(array $row): array
    {
        $path = $row['attachment_path'] ?? null;
        if (! $path) {
            return [['attachment_path' => null, 'attachment_name' => null], []];
        }
        $safe = ! str_starts_with($path, '/') && ! str_contains($path, '..') && ! str_contains($path, '\\');
        if ($safe && Storage::disk('local')->exists($path)) {
            return [['attachment_path' => $path, 'attachment_name' => $row['attachment_name']], []];
        }

        return [['attachment_path' => null, 'attachment_name' => null], [
            'missing_attachment_path' => $path, 'missing_attachment_name' => $row['attachment_name'] ?? null,
        ]];
    }
}
