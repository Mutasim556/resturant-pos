<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Restaurant Node Deployment Mode
    |--------------------------------------------------------------------------
    |
    | Supported modes: "cloud" (central administration) or "branch_local"
    | (independent branch-local POS server). Controlled exclusively via
    | environment configuration.
    |
    */
    'mode' => env('RESTAURANT_NODE_MODE', 'cloud'),

    'node_id' => env('RESTAURANT_NODE_ID', '01JNODECLOUDDEFAULT00000000'),

    'node_name' => env('RESTAURANT_NODE_NAME', 'Cloud Administration Node'),

    'branch_id' => env('RESTAURANT_BRANCH_ID'),

    'app_version' => env('APP_VERSION', '1.0.0'),

    'schema_version' => env('RESTAURANT_SCHEMA_VERSION', '2026.12.14.1'),
];
