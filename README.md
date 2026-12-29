# Livewire Path URL

Keep the filters of a Livewire component in the path of the address: `/catalog/shoes/red` instead of `/catalog?category=shoes&color=red`.

```php
#[PathUrl(history: true)]
public string $category = '';
```

It works like `#[Url]` of Livewire, only for the path. A filter changes the address, a link with filters opens the right page, and reload, back and forward keep the filters.

## Install

You need PHP 8.3 or newer, Laravel 12 or 13 and Livewire 4.4.14 or newer.

The package is not on Packagist yet, so tell Composer where it is:

```sh
composer config repositories.livewire-path-url vcs https://github.com/bydarkpixel/livewire-path-url
composer require bydarkpixel/livewire-path-url:^0.1
```

Composer writes the exact commit into `composer.lock`. Commit that file, and read the [release notes](https://github.com/bydarkpixel/livewire-path-url/releases) before you update.

There is nothing to publish or to build. The package adds its small script to the pages that need it.

## Use

Give the route one parameter for each filter, and a name:

```php
Route::livewire('/catalog/{category?}/{color?}', Catalog::class)->name('catalog');
```

Add `#[PathUrl]` to the properties with the same names:

```php
use DarkPixel\LivewirePathUrl\PathUrl;

class Catalog extends Component
{
    #[PathUrl(history: true)]
    public string $category = '';

    #[PathUrl(history: true)]
    public ?Color $color = null;

    public function render()
    {
        return view('livewire.catalog', [
            'products' => Product::query()
                ->when($this->category, fn ($query) => $query->where('category', $this->category))
                ->when($this->color, fn ($query) => $query->where('color', $this->color))
                ->paginate(),
        ]);
    }
}
```

That is all. Change the properties as always, with `wire:model.live`, `wire:click` or in PHP.

The route decides how the address looks. Prefixes, domains, other parameters such as `{locale}` and constraints with `where()` work as in every Laravel route. The routes have to be in the `web` group, which is the default for `routes/web.php`.

### Which address belongs to which filters

| Category | Color | Address |
| --- | --- | --- |
| | | `/catalog` |
| shoes | | `/catalog/shoes` |
| shoes | red | `/catalog/shoes/red` |
| | red | `/catalog/all/red` |

A filter is not set when it is empty or has the default value of the property. Filters at the end that are not set are left out. A filter that is not set gets the placeholder `all` when something follows it, or when its parameter is required.

So `all` cannot be a real value. If you have a category with this name, choose another placeholder. If the route has a constraint, allow the placeholder there: `->where('category', 'all|shoes|hats')`.

### Options

| Option | Default | What it does |
| --- | --- | --- |
| `as` | the name of the property | The name of the route parameter |
| `history` | `false` | `true` adds a step for the back button for each change. `false` replaces the address, like `#[Url]` |
| `placeholder` | `'all'` | The segment for a filter that is not set |

The property can be a `string`, an `int` or a backed enum. It needs a default value or a nullable type. Use a default that means "not set", such as `''` or `null`. If the default is a real value, such as `'shoes'`, an empty filter has no address of its own: after a reload you get `shoes` again.

### Links

Search engines do not click buttons. Use links, and `pathUrl()` gives you their address:

```blade
<a href="{{ $this->pathUrl(['category' => 'shoes']) }}" wire:click.prevent="$set('category', 'shoes')">Shoes</a>
```

The other filters stay as they are. The keys are the names of the properties. The result is `null` when the route cannot hold the value, or when the component is on a page without these route parameters.

### Canonical address

Put this into the `<head>` of your layout:

```blade
@pathUrlCanonical(['page'])
```

```html
<link rel="canonical" href="https://example.com/catalog/shoes?page=2">
```

The list has the query parameters that belong to the canonical address. All others, such as `utm_source`, are left out. On pages without `#[PathUrl]` you get the current address.

## Good to know

- **Values come from the address, so visitors can write anything there.** Check them like all input. An enum or a constraint does it for you: an unknown enum case or a word for an `int` is a 404.
- **A value that does not fit** the route, for example one with a slash, stays in the component, but the address keeps the last one that worked. Laravel cannot tell a slash in a value from the end of a segment. Use slugs.
- **Back and forward do not load the page again.** They set the properties without `mount()` and without the `updated` hooks, so that a `resetPage()` in `updatedCategory()` does not throw away `?page=2`. Load your data in `render()` or in computed properties. If the request fails, the page loads again.
- **If `mount()` checks who may see a value, add `#[Locked]` to the property.** Visitors can set every property that is not locked, also without this package. Back and forward to another value of a locked property load the page again, so `mount()` runs.
- **`#[Url]` and `WithPagination` work together with it.** A click that changes the path and the page number is one step back. Livewire restores its own `#[Url]` properties on back only when they have `history: true`.
- **One component on a page can own the path.** A second one gives an error. The component can be the page itself, a component inside of it, or a lazy one, but it has to be there when the page loads.
- **On a page without the route parameters** the component works, but does not touch the address. The same is true in `Livewire::test()`.
- **A static route wins or loses by its place**, as always in Laravel. If you have `/catalog/create`, a category `create` cannot have an address.
- **The canonical tag is for the page that the server sends.** It does not change with the filters in the browser.
- **Content Security Policy:** the script tag gets the nonce of `Vite::useCspNonce()`.
- **Livewire has no public API for all of this.** The package uses some internals of Livewire 4, so test it when you update Livewire.

Properties of form objects, models, lists and Livewire 3 are not supported.

## Development

```sh
composer install
composer check   # code style, static analysis and tests
composer format  # fix the code style

npm ci
npx playwright-core install --only-shell chromium
npm run lint
npm test         # tests in a browser
```

To open the demo of the browser tests yourself, run `php -S 127.0.0.1:8000 tests/browser/server.php` and open `/catalog`. To use a Chromium that you already have, set `CHROMIUM_PATH`.

## Help

Questions and bugs: [open an issue](https://github.com/bydarkpixel/livewire-path-url/issues). If you want somebody to set this up for you, write to [DarkPixel](https://dark-pixel.com).

## License

MIT
