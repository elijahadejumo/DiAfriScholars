<?php

return [
    'name' => 'Pipeline',

    // Free key from https://openalex.org/settings/api. Without one, requests share
    // a small daily budget with everyone on the same IP address.
    'openalex_api_key' => env('OPENALEX_API_KEY'),

    // Crawlers identify the project. No personal contact details.
    'user_agent' => 'DiAfriScholars/0.1 (+'.env('CATALOG_REPOSITORY_URL', 'https://github.com/elijahadejumo/DiAfriScholars').')',

    // Default OpenAlex field filter: null for all fields (e.g. 17 Computer Science).
    'default_field' => null,
    'min_works' => 5,
];
