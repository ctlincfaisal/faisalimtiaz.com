<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $indexes = [
        'marketing_emails' => [
            'dashboard_account_sent_index' => ['marketing_account_id', 'sent_at'],
            'dashboard_account_pending_index' => ['marketing_account_id', 'delivery_status', 'id'],
        ],
        'marketing_email_opens' => [
            'dashboard_account_email_opened_index' => ['marketing_account_id', 'marketing_email_id', 'opened_at'],
        ],
        'marketing_leads' => [
            'dashboard_account_lead_created_index' => ['marketing_account_id', 'created_at'],
        ],
        'website_visits' => [
            'dashboard_account_website_visited_index' => ['marketing_account_id', 'connected_website_id', 'visited_at'],
            'dashboard_account_website_active_index' => ['marketing_account_id', 'connected_website_id', 'last_seen_at'],
        ],
        'website_clicks' => [
            'dashboard_account_website_clicked_index' => ['marketing_account_id', 'connected_website_id', 'clicked_at'],
        ],
    ];

    public function up(): void
    {
        foreach ($this->indexes as $table => $indexes) {
            foreach ($indexes as $name => $columns) {
                Schema::table($table, fn (Blueprint $blueprint) => $blueprint->index($columns, $name));
            }
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as $table => $indexes) {
            foreach ($indexes as $name => $columns) {
                Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropIndex($name));
            }
        }
    }
};
