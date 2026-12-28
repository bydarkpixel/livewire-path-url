<?php

use DarkPixel\LivewirePathUrl\Http\ScriptController;
use DarkPixel\LivewirePathUrl\PathUrl;
use DarkPixel\LivewirePathUrl\Tests\Fixtures\Catalog;
use DarkPixel\LivewirePathUrl\Tests\Fixtures\Color;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Livewire\Component;
use Livewire\Livewire;

/** Opens a page and gives what the callback finds in the component. */
function onPage(string $path, Closure $callback): mixed
{
    $result = null;

    Livewire::listen('render', function (Component $component) use ($callback, &$result) {
        if ($component instanceof Catalog) {
            $result = $callback($component);
        }
    });

    test()->withoutExceptionHandling()->get($path)->assertOk();

    return $result;
}

it('makes links to other filters', function (array $changes, string $url) {
    expect(onPage('/catalog/shoes/red', fn (Catalog $catalog) => $catalog->pathUrl($changes)))->toBe($url);
})->with([
    'the current one' => [[], 'http://localhost/catalog/shoes/red'],
    'another category' => [['category' => 'hats'], 'http://localhost/catalog/hats/red'],
    'an enum' => [['color' => Color::Blue], 'http://localhost/catalog/shoes/blue'],
    'the value of an enum' => [['color' => 'blue'], 'http://localhost/catalog/shoes/blue'],
    'without a category' => [['category' => null], 'http://localhost/catalog/all/red'],
    'without filters' => [['category' => '', 'color' => null], 'http://localhost/catalog'],
]);

it('makes no link when the value does not fit', function () {
    expect(onPage('/catalog', fn (Catalog $catalog) => $catalog->pathUrl(['category' => 'a/b'])))->toBeNull();
});

it('refuses links with an unknown property', function () {
    onPage('/catalog', fn (Catalog $catalog) => $catalog->pathUrl(['page' => 2]));
})->throws(InvalidArgumentException::class, '[page] is not a property with #[PathUrl]');

it('uses the prefix, the domain and the bindings of the route', function () {
    Route::livewire('/{tenant:slug}/shop/{category?}/{color?}', Catalog::class)
        ->domain('{country}.example.com')
        ->middleware('web')
        ->name('domain');

    expect(onPage('http://cz.example.com/acme/shop/shoes', fn (Catalog $catalog) => $catalog->pathUrl(['color' => 'red'])))
        ->toBe('http://cz.example.com/acme/shop/shoes/red');
});

it('works in a subdirectory', function () {
    $server = ['SCRIPT_NAME' => '/app/index.php', 'SCRIPT_FILENAME' => '/var/www/app/index.php'];

    $snapshot = $this->snapshot($this->call('GET', '/app/catalog/shoes', server: $server));

    expect($this->pathUrl($snapshot)['path'])->toBe('/app/catalog/shoes');
});

it('prints the canonical address', function (string $path, string $canonical) {
    $this->get($path)->assertOk()->assertSee('<link rel="canonical" href="'.$canonical.'">', escape: false);
})->with([
    'filters' => ['/catalog/shoes/red', 'http://localhost/catalog/shoes/red'],
    'a placeholder that is not needed' => ['/catalog/shoes/all', 'http://localhost/catalog/shoes'],
    'only the allowed query' => ['/catalog/shoes?utm_source=mail&page=2', 'http://localhost/catalog/shoes?page=2'],
    'a page without filters' => ['/?page=2&ref=mail', 'http://localhost?page=2'],
    'a component inside of the page' => ['/shop/all/red', 'http://localhost/shop/all/red'],
]);

it('prints the canonical address without a query', function () {
    expect(Blade::render('@pathUrlCanonical'))->toBe('<link rel="canonical" href="http://localhost">');
});

it('adds the script once, with the nonce of the page', function () {
    $page = $this->get('/catalog')->assertOk();

    preg_match_all('#<script src="http://localhost/livewire-path-url/script\?v=[0-9a-f]+" data-navigate-track nonce="([^"]+)"></script>#', $page->getContent(), $matches);

    expect($matches[1])->toHaveCount(1)
        ->and($page->headers->get('Content-Security-Policy'))->toContain("'nonce-{$matches[1][0]}'");
});

it('adds the script without a nonce when the page has none', function () {
    Route::livewire('/open/{category?}/{color?}', Catalog::class)->middleware('web')->name('open');

    $this->get('/open')->assertOk()->assertSee('data-navigate-track></script>', escape: false);
});

it('adds no script to other pages', function () {
    $this->get('/')->assertOk()->assertDontSee('livewire-path-url/script');
});

it('serves the script', function () {
    $response = $this->get(route('livewire-path-url.script'))->assertOk();

    expect($response->headers->get('Content-Type'))->toBe('text/javascript; charset=utf-8')
        ->and($response->headers->getCacheControlDirective('max-age'))->toBe('31536000')
        ->and($response->baseResponse->getFile()->getRealPath())->toBe(realpath(ScriptController::PATH));
});

it('refuses properties that no segment can hold', function (Component $component, string $message) {
    Livewire::component('broken', $component::class);

    expect(fn () => Livewire::test('broken'))->toThrow($message);
})->with([
    'a list' => [
        fn () => new class extends Component
        {
            #[PathUrl]
            public array $colors = [];
        },
        'has to be a string, an int or a backed enum',
    ],
    'no default' => [
        fn () => new class extends Component
        {
            #[PathUrl]
            public string $category;
        },
        'needs a default value or a nullable type',
    ],
]);
