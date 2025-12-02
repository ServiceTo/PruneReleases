<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Releases Directory
    |--------------------------------------------------------------------------
    |
    | The full path to the releases directory where deployment releases are stored.
    | This should match your deployment script's releases directory.
    |
    | Default: /var/www/{app-name}/releases
    |
    */

    'releases_directory' => env('PRUNE_RELEASES_DIR', base_path('../releases')),

    /*
    |--------------------------------------------------------------------------
    | Keep Releases
    |--------------------------------------------------------------------------
    |
    | The number of recent releases to keep. Older releases will be deleted.
    | The currently symlinked release is always preserved regardless of this value.
    |
    | Default: 5
    |
    */

    'keep' => env('PRUNE_RELEASES_KEEP', 5),

    /*
    |--------------------------------------------------------------------------
    | Current Symlink Path
    |--------------------------------------------------------------------------
    |
    | The full path to the "current" symlink that points to the active release.
    | This release will never be deleted even if it's older than the keep threshold.
    |
    | Default: /var/www/{app-name}/current
    |
    */

    'current_symlink' => env('PRUNE_RELEASES_CURRENT', base_path('../current')),

    /*
    |--------------------------------------------------------------------------
    | Schedule
    |--------------------------------------------------------------------------
    |
    | Configure when the prune job should run. Options:
    | - 'daily' - Run once per day at midnight
    | - 'hourly' - Run every hour
    | - 'weekly' - Run once per week
    | - cron expression - Custom cron expression (e.g., '0 3 * * *' for 3am daily)
    |
    | Default: daily
    |
    */

    'schedule' => env('PRUNE_RELEASES_SCHEDULE', 'daily'),

    /*
    |--------------------------------------------------------------------------
    | Dry Run
    |--------------------------------------------------------------------------
    |
    | When enabled, the package will log what would be deleted without actually
    | deleting anything. Useful for testing your configuration.
    |
    | Default: false
    |
    */

    'dry_run' => env('PRUNE_RELEASES_DRY_RUN', false),

    /*
    |--------------------------------------------------------------------------
    | Logging
    |--------------------------------------------------------------------------
    |
    | Enable detailed logging of prune operations.
    |
    | Default: true
    |
    */

    'logging' => env('PRUNE_RELEASES_LOGGING', true),

];
