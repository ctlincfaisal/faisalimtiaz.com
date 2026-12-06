<?php

return [
    'owner_email' => env('LEGACY_IMPORT_OWNER_EMAIL'),
    'source_path' => env('LEGACY_IMPORT_SQL_PATH', storage_path('app/private/legacy-import/faisalimtiaz.sql')),
];
