<?php

namespace Siteinel\GuardUi\Tests;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InEngine\Modulus\ModulusServiceProvider;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use Siteinel\Guard\GuardServiceProvider;
use Siteinel\GuardUi\GuardUiServiceProvider;
use Siteinel\Laravel\SiteinelServiceProvider;

class TestCase extends Orchestra
{
    use RefreshDatabase;

    private string $storage;

    protected function setUp(): void
    {
        $this->storage = sys_get_temp_dir().'/siteinel-test-'.bin2hex(random_bytes(8));
        (new Filesystem)->makeDirectory($this->storage.'/framework/views', recursive: true);
        parent::setUp();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        (new Filesystem)->deleteDirectory($this->storage);
    }

    /** Modulus reads which modules are enabled before the test can set anything, so each test has its own storage. */
    protected function resolveApplication()
    {
        return parent::resolveApplication()->useStoragePath($this->storage);
    }

    protected function getPackageProviders($app): array
    {
        return [LivewireServiceProvider::class, ModulusServiceProvider::class, SiteinelServiceProvider::class, GuardServiceProvider::class, GuardUiServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['router']->aliasMiddleware('role', AdminOnly::class);
        $app['view']->addLocation(__DIR__.'/views');
        $app['config']->set([
            'app.key' => 'base64:'.base64_encode(str_repeat('k', 32)),
            'app.url' => 'https://example.com',
            'database.default' => 'testing',
            'cache.default' => 'array',
            'session.driver' => 'array',
            'siteinel-guard-ui.layout' => 'layout',
        ]);
    }
}
