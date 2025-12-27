<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Enable Request Atlas
    |--------------------------------------------------------------------------
    |
    | Master switch to enable or disable tracing. 
    | When set to null (default), Atlas will be automatically DISABLED 
    | in production environments for safety.
    |
    */
    'enabled' => env('ATLAS_ENABLED', null),

    /*
    |--------------------------------------------------------------------------
    | Sampling Rate
    |--------------------------------------------------------------------------
    |
    | Define how many requests should be captured. 
    | 1.0 = 100% of requests. 0.1 = 10% of requests.
    | Useful for high-traffic production environments.
    |
    */
    'sample_rate' => env('ATLAS_SAMPLE_RATE', 1.0),

    /*
    |--------------------------------------------------------------------------
    | Storage Driver
    |--------------------------------------------------------------------------
    |
    | The storage driver used to persist traces.
    | Supported: 'database'
    |
    */
    'storage' => 'database',

    /*
    |--------------------------------------------------------------------------
    | Data Scrubbing (Security)
    |--------------------------------------------------------------------------
    |
    | Sensitive keys that should be masked before being saved to the database.
    | These will be replaced with '********'.
    |
    */
    'scrubbing' => [
        'enabled' => true,
        'parameters' => [
            'password',
            'password_confirmation',
            'current_password',
            'token',
            '_token',
            'secret',
            'key',
            'api_key',
            'api_token',
            'auth_token',
            'authorization',
            'cookie',
            'set-cookie',
            'php-auth-pw',
            'card_number',
            'cvv',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Ignored Patterns
    |--------------------------------------------------------------------------
    |
    | Requests matching these patterns will not be recorded.
    | Accepts shell-style wildcards (e.g., 'api/*', 'admin/*').
    |
    */
    'ignore' => [
        'routes' => [
            'atlas*',
            'telescope/*',
            'horizon/*',
            '_ignition/*',
            '_debugbar/*',
        ],
        'commands' => [
            'atlas:*',
            'queue:*',
            'schedule:*',
        ],
        'queries' => [
            '*telescope*',
            '*cache*telescope*',
            '*migrations*',
            '*information_schema*',
        ],
        'cache' => [
            '*telescope*',
        ],
        'n_plus_one' => [
            'sessions',
            'migrations',
            'telescope_entries',
            'atlas_traces',
            'atlas_nodes',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Event Tracking
    |--------------------------------------------------------------------------
    |
    | Configuration for how events are recorded.
    |
    */
    'events' => [
        // When true, repetitive framework events (Eloquent, Routing, etc.) 
        // are grouped into a single node to reduce database bloat.
        'hide_framework' => env('ATLAS_HIDE_FRAMEWORK_EVENTS', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | View Settings
    |--------------------------------------------------------------------------
    |
    | Configuration for the CLI output.
    |
    */
    'view' => [
        // Default behavior for --simple flag logic
        'hide_internals' => true,
        
        // Patterns to hide when using --simple or default view
        'internal_patterns' => [
            'illuminate:*',
            'atlas_*',
            'telescope_*',
            '*migrations*',
            '*information_schema*',
            '*cache*telescope*',
            'Framework Internal Events*',
        ],
    ],
];