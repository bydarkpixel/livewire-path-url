<?php

namespace DarkPixel\LivewirePathUrl\Tests\Fixtures;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/** A small shop, for the tests in PHP and in the browser. */
class DemoServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/views', 'demo');

        Livewire::addNamespace('pages', viewPath: __DIR__.'/views/pages');
        Livewire::component('home', Home::class);
        Livewire::component('catalog', Catalog::class);
        Livewire::component('lazy-catalog', LazyCatalog::class);
        Livewire::component('shelf', Shelf::class);
        Livewire::component('shop', Shop::class);
        Livewire::component('team-page', TeamPage::class);

        Route::middleware(['web', AllowScriptsWithNonce::class])->group(function () {
            Route::livewire('/', Home::class)->name('home');
            Route::livewire('/catalog/{category?}/{color?}', Catalog::class)->name('catalog');
            Route::livewire('/lazy/{category?}/{color?}', LazyCatalog::class)->name('lazy');
            Route::livewire('/shop/{category?}/{color?}', Shop::class)->name('shop');
            Route::livewire('/{locale}/shelf/{groesse}/{row?}', Shelf::class)->name('shelf')->where('row', '[0-9]{1,3}');
            Route::livewire('/team/{team}/{tab?}', TeamPage::class)->name('team');
            Route::livewire('/tags/{tag?}', 'pages::tags')->name('tags');
            Route::get('/plain', fn () => '<p id="state">plain</p><link rel="icon" href="data:,">');
        });
    }
}
