<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('ai_chatbots', 'suggested_questions')) {
            Schema::table('ai_chatbots', function (Blueprint $table) {
                $table->json('suggested_questions')->nullable()->after('welcome_message');
            });
        }
    }

    public function down(): void
    {
        Schema::table('ai_chatbots', function (Blueprint $table) {
            $table->dropColumn('suggested_questions');
        });
    }
};
