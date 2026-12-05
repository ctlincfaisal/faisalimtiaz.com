<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('ai_chatbots', 'daily_request_limit')) {
            Schema::table('ai_chatbots', function (Blueprint $table) {
                $table->unsignedInteger('daily_request_limit')->default(100)->after('conversation_logging_enabled');
            });
        }

        Schema::create('ai_chatbot_daily_usage', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chatbot_id')->constrained('ai_chatbots')->cascadeOnDelete();
            $table->date('usage_date');
            $table->unsignedInteger('request_count')->default(0);
            $table->timestamps();

            $table->unique(['chatbot_id', 'usage_date'], 'ai_chatbot_daily_usage_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_chatbot_daily_usage');

        if (Schema::hasColumn('ai_chatbots', 'daily_request_limit')) {
            Schema::table('ai_chatbots', function (Blueprint $table) {
                $table->dropColumn('daily_request_limit');
            });
        }
    }
};
