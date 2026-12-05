<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('ai_chatbots')
            ->whereIn('gemini_model', [
                'gemini-2.5-flash',
                'gemini-2.5-flash-lite',
            ])
            ->update([
                'gemini_model' => 'gemini-3.5-flash-lite',
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        // Do not downgrade tenant settings automatically on rollback.
    }
};
