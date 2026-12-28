<?php

namespace DarkPixel\LivewirePathUrl;

use DarkPixel\LivewirePathUrl\Http\PreparePathFilters;
use DarkPixel\LivewirePathUrl\Http\ScriptController;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Component;
use Livewire\Livewire;

use function Livewire\store;

class LivewirePathUrlServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Livewire connects its hooks while it boots, and it can boot before this package.
        $this->app->booting(fn () => Livewire::componentHook(SupportPathUrl::class));
    }

    public function boot(Router $router): void
    {
        $router->prependMiddlewareToGroup('web', PreparePathFilters::class);
        Livewire::addPersistentMiddleware(PreparePathFilters::class);

        if (! $this->app->routesAreCached()) {
            Route::get('livewire-path-url/script', ScriptController::class)->name('livewire-path-url.script');
        }

        Component::macro('pathUrl', function (array $changes = []): ?string {
            /** @var Component $this */
            return store($this)->get(SupportPathUrl::KEY)?->url($changes);
        });

        Blade::directive('pathUrlCanonical', fn (string $query) => '<?php echo \\'.Canonical::class."::link({$query}); ?>");
    }
}
