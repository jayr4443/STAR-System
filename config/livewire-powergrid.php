<?php

/**
 * PowerGrid Configuration
 *
 * Publish with: php artisan vendor:publish --tag=livewire-powergrid-config
 * This file is pre-configured for the STAR DR system theme.
 */

return [
    /*
    |--------------------------------------------------------------------------
    | PowerGrid Theme
    |--------------------------------------------------------------------------
    | Supported: "tailwind" | "bootstrap5"
    | We use "tailwind" since the project already uses Tailwind-like utility
    | classes. The custom CSS in app.blade.php overrides all table appearance.
    */
    'theme' => \PowerComponents\LivewirePowerGrid\Themes\Tailwind::class,

    /*
    |--------------------------------------------------------------------------
    | Cache
    |--------------------------------------------------------------------------
    | Enables caching of datasource results to reduce database queries.
    | Enable in production; disable during development/debugging.
    */
    'cache_enabled'  => env('POWERGRID_CACHE_ENABLED', false),
    'cache_ttl'      => env('POWERGRID_CACHE_TTL', 180),     // seconds
    'cache_prefix'   => 'powergrid_',
    'cache_driver'   => env('POWERGRID_CACHE_DRIVER', 'file'),

    /*
    |--------------------------------------------------------------------------
    | Exportable
    |--------------------------------------------------------------------------
    | Disk used when exporting files (null = default disk).
    */
    'exportable' => [
        'default_filesystem_driver' => env('FILESYSTEM_DRIVER', 'local'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Filter
    |--------------------------------------------------------------------------
    | 'inline'  – filter inputs appear inline in the toolbar
    | 'outside' – filter inputs appear below the toolbar
    */
    'filter' => 'inline',

    /*
    |--------------------------------------------------------------------------
    | Queue Export
    |--------------------------------------------------------------------------
    | When enabled, large exports are dispatched to a queue job.
    */
    'queue_export_enabled' => false,
    'queue_export_connection' => env('QUEUE_CONNECTION', 'sync'),
    'queue_export_queue'      => 'default',

    /*
    |--------------------------------------------------------------------------
    | Column Actions
    |--------------------------------------------------------------------------
    */
    'actions_position_right' => true,

    /*
    |--------------------------------------------------------------------------
    | Plugins
    |--------------------------------------------------------------------------
    */
    'plugins' => [],
];
