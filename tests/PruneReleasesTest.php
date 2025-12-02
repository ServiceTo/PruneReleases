<?php

namespace ServiceTo\PruneReleases\Tests;

use Orchestra\Testbench\TestCase;
use Illuminate\Support\Facades\File;
use ServiceTo\PruneReleases\PruneReleasesServiceProvider;

class PruneReleasesTest extends TestCase
{
    protected function getPackageProviders($app)
    {
        return [
            PruneReleasesServiceProvider::class,
        ];
    }

    protected function getEnvironmentSetUp($app)
    {
        // Setup default configuration
        $app['config']->set('prune-releases.releases_directory', sys_get_temp_dir() . '/test-releases');
        $app['config']->set('prune-releases.current_symlink', sys_get_temp_dir() . '/test-current');
        $app['config']->set('prune-releases.keep', 5);
        $app['config']->set('prune-releases.logging', false);
    }

    public function test_command_is_registered()
    {
        $this->artisan('releases:prune --dry-run')
            ->assertExitCode(1); // Expects error since directory doesn't exist
    }

    public function test_config_is_loaded()
    {
        $this->assertEquals(5, config('prune-releases.keep'));
        $this->assertEquals('daily', config('prune-releases.schedule'));
    }

    public function test_service_provider_is_registered()
    {
        $this->assertTrue($this->app->providerIsLoaded(PruneReleasesServiceProvider::class));
    }
}
