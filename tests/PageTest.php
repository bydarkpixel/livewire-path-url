<?php

use DarkPixel\LivewirePathUrl\Tests\Fixtures\Catalog;
use DarkPixel\LivewirePathUrl\Tests\Fixtures\RequiredCatalog;
use DarkPixel\LivewirePathUrl\Tests\Fixtures\Shelf;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;

it('fills the properties from the path', function (string $path, string $state) {
    $this->get($path)->assertOk()->assertSee($state);
})->with([
    'nothing' => ['/catalog', 'category= color= page=1'],
    'one filter' => ['/catalog/shoes', 'category=shoes color= page=1'],
    'both, with a query' => ['/catalog/shoes/red?page=2', 'category=shoes color=red page=2'],
    'a placeholder' => ['/catalog/all/red', 'category= color=red'],
    'a placeholder for an enum' => ['/catalog/shoes/all', 'category=shoes color= page=1'],
    'other languages' => ['/catalog/%C4%8Cern%C3%A9%20boty', 'category=Černé boty color='],
    'a zero' => ['/catalog/0', 'category=0 color='],
    'enum and int' => ['/de/shelf/2/30', 'size=2 row=30'],
    'a required placeholder' => ['/de/shelf/any', 'size= row=1'],
    'a component inside of the page' => ['/shop/all/red', 'category= color=red'],
    'a component in a single file' => ['/tags/new', 'tag=new'],
]);

it('escapes what comes from the path', function () {
    $this->get('/catalog/'.rawurlencode('"><script>alert(1)<'))
        ->assertOk()
        ->assertDontSee('<script>alert(1)', escape: false);
});

it('answers with 404 when the path does not fit', function (string $path) {
    $this->get($path)->assertNotFound();
})->with([
    'an unknown case' => '/catalog/shoes/green',
    'an unknown case in a component inside of the page' => '/shop/shoes/green',
    'letters for an enum of integers' => '/de/shelf/large',
    'a number that is no case' => '/de/shelf/3',
    'the constraint of the route' => '/de/shelf/2/1000',
    'a leading zero' => '/de/shelf/2/007',
    'the placeholder of another filter' => '/de/shelf/all',
    'too many segments' => '/catalog/shoes/red/blue',
]);

it('gives mount() the default value for a placeholder', function (string $path, string $state) {
    Route::livewire('/required/{category}/{color}/{row}', RequiredCatalog::class)->middleware('web')->name('required');

    $this->withoutExceptionHandling()->get($path)->assertOk()->assertSee($state);
})->with([
    'only placeholders' => ['/required/all/all/all', 'mounted=|red|1 category= color=red row=1'],
    'only values' => ['/required/shoes/blue/7', 'mounted=shoes|blue|7 category=shoes color=blue row=7'],
]);

it('does not tell visitors the names of classes', function () {
    config(['app.debug' => false]);

    $this->getJson('/catalog/shoes/green')->assertNotFound()->assertExactJson(['message' => 'Not Found']);
});

it('answers with 404 when a number is too big or no number', function (string $row) {
    Route::livewire('/rows/{groesse}/{row}', Shelf::class)->middleware('web')->name('rows');

    $this->get("/rows/2/{$row}")->assertNotFound();
})->with(['99999999999999999999', '1.5', 'one', '%201']);

it('does not start on a page without its parameters', function () {
    Route::get('/embedded', fn () => Blade::render('<html><head></head><body><livewire:catalog /></body></html>'))->middleware('web');

    $this->get('/embedded')->assertOk()->assertSee('category= color=')->assertDontSee('livewire-path-url');
});

it('explains a wrong route', function (Closure $defineRoute, string $message) {
    $defineRoute();

    expect(fn () => $this->withoutExceptionHandling()->get('/wrong/shoes'))->toThrow(LogicException::class, $message);
})->with([
    'no parameters' => [fn () => Route::livewire('/wrong/shoes', Catalog::class)->name('wrong'), 'no parameter {category}, {color}'],
    'a parameter is missing' => [fn () => Route::livewire('/wrong/{category?}', Catalog::class)->name('wrong'), 'no parameter {color}'],
    'no name' => [fn () => Route::livewire('/wrong/{category?}/{color?}', Catalog::class), 'a name'],
    'no place for the placeholder' => [
        fn () => Route::livewire('/wrong/{category?}/{color?}', Catalog::class)->name('wrong')->where('category', 'shoes|hats'),
        'The placeholder [all]',
    ],
]);

it('allows one component with filters on a page', function () {
    Route::get('/two/{category?}/{color?}', fn () => Blade::render('<livewire:catalog /><livewire:lazy-catalog />'))->name('two');

    $this->withoutExceptionHandling()->get('/two');
})->throws('Only one component can keep its state in the path. [lazy-catalog] is the second one');
