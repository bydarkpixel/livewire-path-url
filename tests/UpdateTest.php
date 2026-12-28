<?php

use DarkPixel\LivewirePathUrl\Tests\Fixtures\Catalog;
use DarkPixel\LivewirePathUrl\Tests\Fixtures\Shelf;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Livewire\Mechanisms\HandleComponents\CorruptComponentPayloadException;

it('gives the new path of the page to the browser', function (string $page, array $updates, string $path) {
    $snapshot = $this->snapshotOf($this->sendUpdate($this->snapshot($this->get($page)), $updates));

    expect($this->pathUrl($snapshot)['path'])->toBe($path);
})->with([
    'a filter' => ['/catalog', ['category' => 'shoes'], '/catalog/shoes'],
    'a gap' => ['/catalog', ['color' => 'red'], '/catalog/all/red'],
    'the first of two is removed' => ['/catalog/shoes/red', ['category' => ''], '/catalog/all/red'],
    'the last of two is removed' => ['/catalog/shoes/red', ['color' => null], '/catalog/shoes'],
    'a page with a placeholder for an enum' => ['/catalog/shoes/all', ['category' => 'hats'], '/catalog/hats'],
    'the placeholder as a value' => ['/catalog', ['category' => 'all'], '/catalog'],
    'signs with a meaning' => ['/catalog', ['category' => 'a?b#c%2Fd'], '/catalog/a%3Fb%23c%252Fd'],
    'another parameter of the route' => ['/de/shelf/any', ['size' => 2], '/de/shelf/2'],
    'a required parameter' => ['/de/shelf/2/3', ['size' => null, 'row' => 1], '/de/shelf/any'],
    'a component inside of the page' => ['/shop/shoes', ['color' => 'red'], '/shop/shoes/red'],
    'a component in a single file' => ['/tags/new', ['tag' => 'old'], '/tags/old'],
]);

it('keeps other parameters after the filters in their place', function () {
    Route::livewire('/tabs/{category?}/{color?}/{tab?}', Catalog::class)->middleware('web')->name('tabs');

    $update = $this->sendUpdate($this->snapshot($this->get('/tabs/shoes/red/photos')), ['category' => '', 'color' => null]);

    expect($this->pathUrl($this->snapshotOf($update))['path'])->toBe('/tabs/all/all/photos');
});

it('keeps the last path when a value does not fit into it', function (string $page, array $updates) {
    $update = $this->sendUpdate($this->snapshot($this->get($page)), $updates);

    expect($this->pathUrl($this->snapshotOf($update))['path'])->toBe($page);
})->with([
    'a slash' => ['/catalog/shoes', ['category' => 'a/b']],
    'an encoded slash' => ['/catalog/shoes/red', ['category' => 'a/red', 'color' => null]],
    'a step up' => ['/catalog/shoes', ['category' => '..']],
    'the current directory' => ['/catalog/shoes', ['category' => '.']],
    'a route parameter' => ['/catalog/shoes', ['category' => '{color}']],
    'the constraint of the route' => ['/de/shelf/2/3', ['row' => 1000]],
    'a negative number' => ['/de/shelf/2/3', ['row' => -1]],
]);

it('never leaves the host', function (string $category) {
    Route::livewire('/{category?}/{color?}', Catalog::class)->middleware('web')->name('root');

    $update = $this->sendUpdate($this->snapshot($this->get('/shoes')), ['category' => $category]);

    expect($this->pathUrl($this->snapshotOf($update))['path'])->toBe('/shoes');
})->with(['/example.com', '//example.com', '/example.com/red']);

it('adds to the history only when a filter with history changed', function (string $page, array $updates, array $calls, bool $push) {
    $update = $this->sendUpdate($this->snapshot($this->get($page)), $updates, $calls);

    expect($this->pathUrl($this->snapshotOf($update))['push'])->toBe($push);
})->with([
    'changed' => ['/catalog', ['category' => 'shoes'], [], true],
    'the same value' => ['/catalog/shoes', ['category' => 'shoes'], [], false],
    'another property' => ['/catalog', ['search' => 'boot'], [], false],
    'a filter without history' => ['/de/shelf/2', ['row' => 2], [], false],
    'back and forward' => ['/catalog', [], [['__pathUrl', ['/catalog/shoes']]], false],
]);

it('restores the filters of a path', function (string $page, string $path, string $state) {
    $update = $this->sendUpdate($this->snapshot($this->get($page)), calls: [['__pathUrl', [$path]]]);

    expect($update->json('components.0.effects.returns'))->toBe([true])
        ->and($update->json('components.0.effects.html'))->toContain($state)
        ->and($this->pathUrl($this->snapshotOf($update))['path'])->toBe($path);
})->with([
    'more filters' => ['/catalog', '/catalog/shoes/red', 'category=shoes color=red'],
    'fewer filters' => ['/catalog/shoes/red', '/catalog', 'category= color= '],
    'a gap' => ['/catalog/shoes/red', '/catalog/all/blue', 'category= color=blue'],
    'encoded' => ['/catalog', '/catalog/%C4%8Cern%C3%A9%20boty', 'category=Černé boty'],
    'integers' => ['/de/shelf/2/3', '/de/shelf/1', 'size=1 row=1'],
]);

it('does not restore the path of another page', function (mixed $path) {
    $update = $this->sendUpdate($this->snapshot($this->get('/de/shelf/2/3')), calls: [['__pathUrl', [$path]]]);

    expect($update->json('components.0.effects.returns'))->toBe([false])
        ->and($this->pathUrl($this->snapshotOf($update))['path'])->toBe('/de/shelf/2/3');
})->with([
    'another page' => '/catalog/shoes',
    'another parameter' => '/en/shelf/1',
    'an unknown case' => '/de/shelf/9',
    'the constraint' => '/de/shelf/1/1000',
    'another host' => 'https://example.com/de/shelf/1',
    'another host without a scheme' => '//example.com/de/shelf/1',
    'a list' => [['/de/shelf/1']],
    'nothing' => [null],
]);

it('does not change a locked property', function () {
    $this->get('/team/secret')->assertForbidden();

    $page = $this->snapshot($this->get('/team/red'));
    $update = $this->sendUpdate($page, calls: [['__pathUrl', ['/team/secret']]]);

    expect($update->json('components.0.effects.returns'))->toBe([false])
        ->and($update->json('components.0.effects.html') ?? '')->not->toContain('team=secret')
        ->and($this->pathUrl($this->snapshotOf($update))['path'])->toBe('/team/red');
});

it('restores the other filters next to a locked property', function () {
    $update = $this->sendUpdate($this->snapshot($this->get('/team/red')), calls: [['__pathUrl', ['/team/red/photos']]]);

    expect($update->json('components.0.effects.returns'))->toBe([true])
        ->and($update->json('components.0.effects.html'))->toContain('team=red tab=photos');
});

it('compares the other parameters exactly', function () {
    $update = $this->sendUpdate($this->snapshot($this->get('/1/shelf/2')), calls: [['__pathUrl', ['/01/shelf/1']]]);

    expect($update->json('components.0.effects.returns'))->toBe([false]);
});

it('refuses a changed address', function () {
    $snapshot = json_decode($this->snapshot($this->get('/catalog/shoes')), true);
    $snapshot['memo']['pathUrl']['route'] = 'home';

    $this->withoutExceptionHandling()->sendUpdate(json_encode($snapshot), ['category' => 'hats']);
})->throws(CorruptComponentPayloadException::class);

it('survives a route that is gone after a release', function () {
    $snapshot = $this->snapshot($this->get('/catalog/shoes'));

    Route::getRoutes()->getByName('catalog')->action['as'] = 'renamed';
    Route::getRoutes()->refreshNameLookups();

    $this->sendUpdate($snapshot, ['category' => 'hats'])->assertOk();
});

it('keeps the filters while a lazy component loads', function () {
    $page = $this->get('/lazy/all/red')->assertOk()->assertSee('loading');
    preg_match("/__lazyLoad\(&#039;([^&]+)&#039;\)/", $page->getContent(), $matches);

    $update = $this->sendUpdate($this->snapshot($page), calls: [['__lazyLoad', [$matches[1]]]]);

    expect($update->json('components.0.effects.html'))->toContain('category= color=red')
        ->and($this->pathUrl($this->snapshotOf($update)))->toMatchArray(['path' => '/lazy/all/red', 'push' => false]);
});

it('stays out of the way in component tests', function () {
    Livewire::test(Catalog::class)
        ->assertSet('category', '')
        ->set('category', 'shoes')
        ->assertSee('category=shoes');

    Livewire::test(Shelf::class, ['row' => 4])->assertSet('row', 4);
});
