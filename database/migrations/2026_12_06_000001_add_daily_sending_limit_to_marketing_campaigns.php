<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('marketing_campaigns', function (Blueprint $table) {
            $table->unsignedInteger('daily_send_limit')->nullable();
            $table->date('daily_send_date')->nullable();
            $table->unsignedInteger('daily_send_count')->default(0);
            $table->timestamp('daily_next_deferred_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('marketing_campaigns', function (Blueprint $table) {
            $table->dropColumn(['daily_send_limit', 'daily_send_date', 'daily_send_count', 'daily_next_deferred_at']);
        });
    }
};
