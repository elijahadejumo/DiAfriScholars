<?php

return [
    'name' => 'Contributions',

    /*
     * "Join with LinkedIn" (OpenID Connect). Create an app at
     * https://www.linkedin.com/developers/apps, add the product
     * "Sign In with LinkedIn using OpenID Connect", and add the redirect URL
     * {APP_URL}/join/linkedin/callback. Sign-in stays hidden until both keys are set.
     */
    'linkedin' => [
        'client_id' => env('LINKEDIN_CLIENT_ID'),
        'client_secret' => env('LINKEDIN_CLIENT_SECRET'),
    ],
];
