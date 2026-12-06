<?php

return [
    'name' => 'Catalog',

    // Show the "fictional sample data" banner. Turn off once real, reviewed records load.
    'sample_data' => env('CATALOG_SAMPLE_DATA', false),

    // Private channel for removal and sensitive correction requests (never a public issue).
    'contact_email' => env('CATALOG_CONTACT_EMAIL', 'privacy@diafrischolars.example'),

    'repository_url' => env('CATALOG_REPOSITORY_URL', 'https://github.com/elijahadejumo/DiAfriScholars'),

    'per_page' => 20,
];
