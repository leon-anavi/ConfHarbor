<?php

// OAuth sign-in. A provider is offered only when its client ID is configured.
// Redirect URI to register: <APP_URL>/cfp/auth/<google|linkedin>/callback

$callback = fn (string $provider) => rtrim((string) env('APP_URL'), '/')."/cfp/auth/{$provider}/callback";

return [
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => $callback('google'),
    ],
    'linkedin-openid' => [
        'client_id' => env('LINKEDIN_CLIENT_ID'),
        'client_secret' => env('LINKEDIN_CLIENT_SECRET'),
        'redirect' => $callback('linkedin'),
    ],
];
