<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('ai_knowledge', 'chatbot_id')) {
            Schema::table('ai_knowledge', function (Blueprint $table) {
                $table->unsignedBigInteger('chatbot_id')->nullable()->after('user_id');
                $table->index(['user_id', 'chatbot_id', 'is_active'], 'ai_knowledge_tenant_active_index');
                $table->foreign('chatbot_id', 'ai_knowledge_chatbot_foreign')
                    ->references('id')
                    ->on('ai_chatbots')
                    ->nullOnDelete();
            });
        }

        // Existing public-site rows are associated only when a matching account and
        // chatbot already exist. Never assign them to an arbitrary tenant.
        $ownerUserId = DB::table('users')
            ->where('role', 'super_admin')
            ->orderBy('id')
            ->value('id');

        if (! $ownerUserId && Schema::hasTable('connected_websites') && Schema::hasTable('marketing_accounts')) {
            $ownerUserId = DB::table('connected_websites as websites')
                ->join('marketing_accounts as accounts', 'accounts.id', '=', 'websites.marketing_account_id')
                ->whereIn('websites.domain', ['faisalimtiaz.com', 'www.faisalimtiaz.com'])
                ->value('accounts.owner_user_id');
        }

        if ($ownerUserId) {
            $chatbotId = DB::table('ai_chatbots')
                ->where('user_id', $ownerUserId)
                ->orderBy('id')
                ->value('id');

            if ($chatbotId) {
                DB::table('ai_knowledge')
                    ->whereNull('chatbot_id')
                    ->update([
                        'user_id' => $ownerUserId,
                        'chatbot_id' => $chatbotId,
                    ]);
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('ai_knowledge', 'chatbot_id')) {
            return;
        }

        Schema::table('ai_knowledge', function (Blueprint $table) {
            $table->dropForeign('ai_knowledge_chatbot_foreign');
            $table->dropIndex('ai_knowledge_tenant_active_index');
            $table->dropColumn('chatbot_id');
        });
    }
};
