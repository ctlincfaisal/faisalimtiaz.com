<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('legacy_import_records')) {
            return;
        }
        Schema::create('legacy_import_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('marketing_account_id')->constrained('marketing_accounts')->cascadeOnDelete();
            $table->string('source_hash', 64);
            $table->string('source_table', 64);
            $table->string('source_id', 64);
            $table->string('target_table', 64);
            $table->unsignedBigInteger('target_id');
            $table->boolean('created_record');
            $table->json('notes')->nullable();
            $table->timestamps();
            $table->unique(['marketing_account_id', 'source_hash', 'source_table', 'source_id'], 'legacy_import_source_unique');
        });
    }

    public function down(): void
    {
        // Preserve the record map together with the recovered business data.
        // Removing it would allow duplicate imports after a migration refresh.
    }
};
