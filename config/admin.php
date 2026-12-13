<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default Administrator Seeder Configuration
    |--------------------------------------------------------------------------
    |
    | These values are used by AdminUserSeeder to provision the initial
    | administrator account. In production, explicit secure credentials must
    | be provided via environment variables and unsafe development defaults
    | are rejected.
    |
    */

    'name' => env('ADMIN_NAME', 'Restaurant Admin'),
    'email' => env('ADMIN_EMAIL', 'admin@restaurant.test'),
    'password' => env('ADMIN_PASSWORD'),
];
