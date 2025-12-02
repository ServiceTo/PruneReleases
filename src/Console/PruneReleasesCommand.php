<?php

namespace ServiceTo\PruneReleases\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class PruneReleasesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'releases:prune
                            {--dry-run : Show what would be deleted without actually deleting}
                            {--keep= : Override the number of releases to keep}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Prune old deployment releases while preserving the current symlinked release';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $releasesDir = config('prune-releases.releases_directory');
        $currentSymlink = config('prune-releases.current_symlink');
        $keep = $this->option('keep') ?? config('prune-releases.keep', 5);
        $dryRun = $this->option('dry-run') || config('prune-releases.dry_run', false);

        // Validate releases directory exists
        if (!File::isDirectory($releasesDir)) {
            $this->error("Releases directory does not exist: {$releasesDir}");
            $this->log('error', "Releases directory does not exist: {$releasesDir}");
            return 1;
        }

        // Get the current release path
        $currentRelease = null;
        if (File::exists($currentSymlink)) {
            $currentRelease = realpath($currentSymlink);
            $this->info("Current release: {$currentRelease}");
            $this->log('info', "Current release: {$currentRelease}");
        } else {
            $this->warn("Current symlink not found: {$currentSymlink}");
            $this->log('warning', "Current symlink not found: {$currentSymlink}");
        }

        // Get all releases sorted by modification time (newest first)
        $releases = collect(File::directories($releasesDir))
            ->map(function ($dir) {
                return [
                    'path' => $dir,
                    'name' => basename($dir),
                    'time' => File::lastModified($dir),
                    'realpath' => realpath($dir),
                ];
            })
            ->sortByDesc('time')
            ->values();

        if ($releases->isEmpty()) {
            $this->info("No releases found in {$releasesDir}");
            $this->log('info', "No releases found in {$releasesDir}");
            return 0;
        }

        $this->info("Found {$releases->count()} release(s)");
        $this->log('info', "Found {$releases->count()} release(s)");

        // Determine which releases to keep
        $toKeep = $releases->take($keep);
        $toDelete = $releases->skip($keep);

        // Ensure current release is never deleted
        if ($currentRelease) {
            $toDelete = $toDelete->reject(function ($release) use ($currentRelease) {
                return $release['realpath'] === $currentRelease;
            });

            // If current release is not in the "keep" list, mention it
            $currentInKeepList = $toKeep->contains(function ($release) use ($currentRelease) {
                return $release['realpath'] === $currentRelease;
            });

            if (!$currentInKeepList) {
                $this->warn("Current release is older than {$keep} most recent releases but will be preserved");
                $this->log('warning', "Current release is older than {$keep} most recent releases but will be preserved");
            }
        }

        // Display summary
        $this->newLine();
        $this->info("Releases to keep ({$toKeep->count()}):");
        foreach ($toKeep as $release) {
            $isCurrent = $currentRelease && $release['realpath'] === $currentRelease;
            $marker = $isCurrent ? ' <-- CURRENT' : '';
            $this->line("  - {$release['name']}{$marker}");
        }

        if ($toDelete->count() > 0) {
            $this->newLine();
            $this->info("Releases to delete ({$toDelete->count()}):");
            foreach ($toDelete as $release) {
                $this->line("  - {$release['name']}");
            }

            if ($dryRun) {
                $this->newLine();
                $this->warn("DRY RUN: No releases were actually deleted");
                $this->log('info', "DRY RUN: Would delete {$toDelete->count()} release(s)");
            } else {
                $this->newLine();
                if ($this->confirm('Do you want to delete these releases?', true)) {
                    $deletedCount = 0;
                    $failedCount = 0;

                    foreach ($toDelete as $release) {
                        try {
                            File::deleteDirectory($release['path']);
                            $this->line("Deleted: {$release['name']}");
                            $this->log('info', "Deleted release: {$release['name']}");
                            $deletedCount++;
                        } catch (\Exception $e) {
                            $this->error("Failed to delete {$release['name']}: {$e->getMessage()}");
                            $this->log('error', "Failed to delete release {$release['name']}: {$e->getMessage()}");
                            $failedCount++;
                        }
                    }

                    $this->newLine();
                    $this->info("Successfully deleted {$deletedCount} release(s)");
                    if ($failedCount > 0) {
                        $this->error("Failed to delete {$failedCount} release(s)");
                    }
                } else {
                    $this->warn("Operation cancelled");
                    return 0;
                }
            }
        } else {
            $this->newLine();
            $this->info("No releases to delete");
            $this->log('info', "No releases to delete");
        }

        return 0;
    }

    /**
     * Log a message if logging is enabled
     */
    protected function log($level, $message)
    {
        if (config('prune-releases.logging', true)) {
            Log::$level("[PruneReleases] {$message}");
        }
    }
}
