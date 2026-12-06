<?php

return [
    'name' => 'Connect',

    /*
     * Sign in with ORCID (free public API, /authenticate scope only: we read the
     * iD and name, nothing else). Register an app in your ORCID record under
     * Developer tools. Redirect URI: {APP_URL}/contribute/orcid/callback
     * Use sandbox.orcid.org credentials with ORCID_SANDBOX=true while testing.
     */
    // Off until the site has its HTTPS domain and production ORCID keys. While off,
    // /connect stays public but sign-in and every researcher action are closed.
    'sign_in' => (bool) env('CONNECT_SIGN_IN', false),

    'orcid' => [
        'client_id' => env('ORCID_CLIENT_ID'),
        'client_secret' => env('ORCID_CLIENT_SECRET'),
        'sandbox' => (bool) env('ORCID_SANDBOX', false),
    ],

    // A Connect entry stays live this long after its last save or renewal.
    'months' => 12,
];
