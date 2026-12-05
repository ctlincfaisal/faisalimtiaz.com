<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('ai_chatbots', 'conversation_logging_enabled')) {
            Schema::table('ai_chatbots', function (Blueprint $table) {
                $table->boolean('conversation_logging_enabled')->default(true)->after('is_active');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('ai_chatbots', 'conversation_logging_enabled')) {
            Schema::table('ai_chatbots', function (Blueprint $table) {
                $table->dropColumn('conversation_logging_enabled');
            });
        }
    }
};
