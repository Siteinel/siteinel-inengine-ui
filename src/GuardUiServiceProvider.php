<?php

namespace Siteinel\GuardUi;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;
use InEngine\Modulus\ModuleServiceProvider;
use Livewire\Livewire;
use Siteinel\GuardUi\Http\PreviewController;
use Siteinel\GuardUi\Livewire\SiteinelDashboard;
use Siteinel\Laravel\Siteinel;
use Spatie\LaravelPackageTools\Package;

/** The settings screen of siteinel/guard, for admins of an InEngine site. */
class GuardUiServiceProvider extends ModuleServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package->name('siteinel-guard-ui')->hasConfigFile()->hasViews();
    }

    public function packageRegistered(): void
    {
        parent::packageRegistered();
        // Laravel merges no package config once the host's is cached.
        config(['siteinel-guard-ui' => (array) config('siteinel-guard-ui', []) + require dirname(__DIR__).'/config/siteinel-guard-ui.php']);
    }

    public function packageBooted(): void
    {
        /** @var array{prefix: string, as: string, middleware: list<string>} $route */
        $route = config('siteinel-guard-ui.route');
        $prefix = trim($route['prefix'], '/');
        Livewire::component('siteinel-guard-ui.dashboard', SiteinelDashboard::class);
        // Livewire checks an action only with middleware it knows, and "role:admin" is not among them.
        $this->app->booted(static function () use ($route): void {
            $names = array_map(static fn (string $name): string => explode(':', $name, 2)[0], array_diff($route['middleware'], ['web']));
            $known = Route::getMiddleware();
            Livewire::addPersistentMiddleware(array_values(array_map(static fn (string $name): string => $known[$name] ?? $name, $names)));
        });
        // The owner must reach the settings whatever they say, so the check skips the screen.
        if (config('siteinel-guard-ui.leave_alone', true)) {
            Siteinel::leaveAlone($prefix, $prefix.'/preview/*');
        }
        if ($this->app->routesAreCached()) {
            return;
        }
        Route::middleware($route['middleware'])->prefix($prefix)->as($route['as'])->group(static function (): void {
            Route::get('/', SiteinelDashboard::class)->name('dashboard');
            // The captcha posts to it and knows no form token. It changes nothing.
            Route::match(['get', 'post'], 'preview/{kind}', PreviewController::class)->name('preview')->withoutMiddleware(
                array_values(array_filter(['Illuminate\Foundation\Http\Middleware\ValidateCsrfToken', PreventRequestForgery::class], class_exists(...)))
            );
        });
    }

    /** @return list<string> */
    public function modulusManualAttentionItems(): array
    {
        return [
            'Siteinel UI: needs the role `admin`, or other middleware in config siteinel-guard-ui.route.',
            'Siteinel UI: with cached routes, run `php artisan route:cache` again.',
            'Siteinel UI: the screen is plain markup. For the design of the host, set "view" and "layout" in config/siteinel-guard-ui.php.',
        ];
    }

    protected function modulusPackageName(): string
    {
        return 'siteinel/guard-ui';
    }
}
