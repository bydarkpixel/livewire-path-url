<?php

namespace DarkPixel\LivewirePathUrl;

use DarkPixel\LivewirePathUrl\Http\ScriptController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use Livewire\ComponentHook;
use Livewire\Livewire;
use Livewire\Mechanisms\HandleComponents\ComponentContext;
use LogicException;

use function Livewire\store;

final class SupportPathUrl extends ComponentHook
{
    /** The key of the page's address in the request, and of our data in the snapshot of the component. */
    public const KEY = 'pathUrl';

    /** What the browser calls on back and forward. */
    private const RESTORE = '__pathUrl';

    private string $path = '/';

    /** @var array<string, mixed>|null The values before this request changed them, null when they are set for the first time. */
    private ?array $before = null;

    public function skip(): bool
    {
        return PathFilter::of($this->component) === [];
    }

    /** @param array<string, mixed> $params */
    public function mount(array $params): void
    {
        $route = request()->route();

        if (Livewire::isLivewireRequest() || $route === null) {
            return;
        }

        $address = Address::ofPage($this->component, $route);

        if ($address === null) {
            return;
        }

        if (request()->attributes->has(self::KEY)) {
            throw new LogicException("Only one component can keep its state in the path. [{$this->component->getName()}] is the second one with #[PathUrl] on the route [{$route->uri()}].");
        }

        $address->fill($route->originalParameters());

        $this->path = request()->getBaseUrl().request()->getPathInfo();

        $this->storeSet(self::KEY, $address);
        request()->attributes->set(self::KEY, $address);
    }

    /** @param array<string, mixed> $memo */
    public function hydrate(array $memo): void
    {
        $route = Route::getRoutes()->getByName($memo[self::KEY]['route'] ?? '');

        if ($route === null) {
            return;
        }

        $address = new Address($this->component, $route, $memo[self::KEY]['parameters']);

        $this->path = $memo[self::KEY]['path'];
        $this->before = ($memo['lazyLoaded'] ?? true) ? $address->values() : null;

        $this->storeSet(self::KEY, $address);
    }

    /** @param array<int, mixed> $params */
    public function call(string $method, array $params, callable $returnEarly): void
    {
        if ($method !== self::RESTORE) {
            return;
        }

        $path = $params[0] ?? null;
        $isRestored = is_string($path) && $this->address()?->restore($path) === true;

        if ($isRestored) {
            $this->before = null;
        }

        $returnEarly($isRestored);
    }

    public function dehydrate(ComponentContext $context): void
    {
        $address = $this->address();

        if ($address === null) {
            return;
        }

        $context->addMemo(self::KEY, [
            ...$address->toArray(),
            'path' => $address->path() ?? $this->path,
            'push' => $this->changedWithHistory($address),
        ]);

        $this->storePush('assets', $this->script(), 'livewire-path-url');
    }

    private function address(): ?Address
    {
        return store($this->component)->get(self::KEY);
    }

    private function changedWithHistory(Address $address): bool
    {
        if ($this->before === null) {
            return false;
        }

        $values = $address->values();

        foreach (PathFilter::of($this->component) as $parameter => $filter) {
            if ($filter->history && $values[$parameter] !== $this->before[$parameter]) {
                return true;
            }
        }

        return false;
    }

    private function script(): string
    {
        $src = e(route('livewire-path-url.script', ['v' => hash_file('xxh32', ScriptController::PATH)]));
        $nonce = Vite::cspNonce();

        return "<script src=\"{$src}\" data-navigate-track".($nonce ? ' nonce="'.e($nonce).'"' : '').'></script>';
    }
}
