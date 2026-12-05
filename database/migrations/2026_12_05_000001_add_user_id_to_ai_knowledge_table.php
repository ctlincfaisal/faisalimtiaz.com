<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_knowledge', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->after('id');
            $table->index(['user_id', 'is_active'], 'ai_knowledge_user_active_index');
            $table->foreign('user_id', 'ai_knowledge_user_foreign')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
        });

        $ownerUserId = $this->existingWebsiteOwnerUserId();

        if ($ownerUserId !== null) {
            DB::table('ai_knowledge')
                ->whereNull('user_id')
                ->update(['user_id' => $ownerUserId]);
        }
    }

    public function down(): void
    {
        Schema::table('ai_knowledge', function (Blueprint $table) {
            $table->dropForeign('ai_knowledge_user_foreign');
            $table->dropIndex('ai_knowledge_user_active_index');
            $table->dropColumn('user_id');
        });
    }

    private function existingWebsiteOwnerUserId(): ?int
    {
        if (! Schema::hasTable('users')) {
            return null;
        }

        $ownerUserId = null;

        // Prefer the owner of the Faisal website's connected marketing tenant.
        if (Schema::hasTable('connected_websites') && Schema::hasTable('marketing_accounts')) {
            $accountId = DB::table('connected_websites')
                ->whereIn('domain', ['faisalimtiaz.com', 'www.faisalimtiaz.com'])
                ->whereNotNull('marketing_account_id')
                ->value('marketing_account_id');

            if ($accountId) {
                $ownerUserId = DB::table('marketing_accounts')
                    ->where('id', $accountId)
                    ->value('owner_user_id');
            }
        }

        // A super admin is the safest fallback when the website is not registered
        // as a connected tenant yet. Do not assign to an arbitrary user.
        if (! $ownerUserId) {
            $ownerUserId = DB::table('users')
                ->where('role', 'super_admin')
                ->value('id');
        }

        return $ownerUserId ? (int) $ownerUserId : null;
    }
};
