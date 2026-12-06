<?php

use App\Services\LegacyMarketingImporter;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $summary = app(LegacyMarketingImporter::class)->import(
            (string) config('legacy_import.source_path'),
            (string) config('legacy_import.owner_email'),
        );
        // Counts only: never print message bodies, credentials or contact addresses.
        foreach ($summary as $table => $counts) {
            echo $table.': '.json_encode($counts).PHP_EOL;
        }
    }

    public function down(): void
    {
        // Business data and its import map are intentionally retained. Deleting
        // restored records could remove edits or records now referenced by new activity.
    }
};
