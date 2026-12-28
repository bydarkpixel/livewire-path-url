<?php

namespace DarkPixel\LivewirePathUrl;

use BackedEnum;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\UrlGenerationException;
use Illuminate\Routing\Route;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Livewire\Component;
use LogicException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** The address of the page that a component keeps its filters in. */
final class Address
{
    /** @var array<string, PathFilter> */
    private readonly array $filters;

    /** @param array<string, mixed> $parameters The route parameters that are not filters, as they were in the address. */
    public function __construct(
        private readonly Component $component,
        private readonly Route $route,
        private readonly array $parameters,
    ) {
        $this->filters = PathFilter::of($component);
    }

    /** Null when the component is on a page that has no parameters for its filters. */
    public static function ofPage(Component $component, Route $route): ?self
    {
        $filters = PathFilter::of($component);
        $missing = array_diff(array_keys($filters), $route->parameterNames());

        if (count($missing) === count($filters) && ! PageComponent::is($component, $route)) {
            return null;
        }

        if ($missing !== []) {
            throw new LogicException("The route [{$route->uri()}] has no parameter {".implode('}, {', $missing).'} for #[PathUrl] of ['.$component->getName().'].');
        }

        if ($route->getName() === null) {
            throw new LogicException("Give the route [{$route->uri()}] a name, #[PathUrl] needs it.");
        }

        $names = array_diff($route->parameterNames(), array_keys($filters));

        $address = new self($component, $route, Arr::only($route->originalParameters(), $names));
        $address->ensurePlaceholdersFit();

        return $address;
    }

    /** @return array{route: string|null, parameters: array<string, mixed>} */
    public function toArray(): array
    {
        return ['route' => $this->route->getName(), 'parameters' => $this->parameters];
    }

    /**
     * Null when the route cannot hold one of the values.
     *
     * @param  array<string, mixed>  $changes  Values by the name of the property.
     */
    public function url(array $changes = []): ?string
    {
        $segments = $this->segments($changes);

        try {
            $url = URL::toRoute($this->route, array_filter([...$this->parameters, ...$segments], fn ($value) => $value !== null), true);
        } catch (UrlGenerationException) {
            return null;
        }

        $path = $this->withoutRoot($this->pathOf($url));

        // Browsers resolve these segments before they send the request.
        if (preg_match('#/\.{1,2}(/|$)#', $path) === 1) {
            return null;
        }

        $found = $this->match($path);

        return $found !== null && Arr::only($found, array_keys($segments)) === array_filter($segments, fn ($value) => $value !== null)
            ? $url
            : null;
    }

    public function path(): ?string
    {
        $url = $this->url();

        return $url === null ? null : $this->pathOf($url);
    }

    /** @return array<string, mixed> */
    public function values(): array
    {
        return array_map(fn (PathFilter $filter) => $filter->value($this->component), $this->filters);
    }

    /** @param array<string, mixed> $parameters Route parameters as they were in the address. */
    public function fill(array $parameters): void
    {
        $this->setValues($this->parse($parameters));
    }

    /**
     * Sets the filters like a visit of the path would do. The path comes from the browser, so it cannot change a
     * locked property. The page loads again then, and mount() can check who may see it.
     */
    public function restore(string $path): bool
    {
        $found = $this->match($this->withoutRoot($path));

        if ($found === null || array_diff_key($found, $this->filters) !== $this->parameters) {
            return false;
        }

        try {
            $values = $this->parse($found);
        } catch (NotFoundHttpException) {
            return false;
        }

        foreach ($this->filters as $parameter => $filter) {
            if ($filter->locked && $filter->wouldChange($this->component, $values[$parameter])) {
                return false;
            }
        }

        $this->setValues($values);

        return true;
    }

    /**
     * @param  array<string, mixed>  $parameters
     * @return array<string, string|int|BackedEnum|null>
     */
    private function parse(array $parameters): array
    {
        return array_map(
            fn (PathFilter $filter) => isset($parameters[$filter->parameter]) ? $filter->parse((string) $parameters[$filter->parameter]) : null,
            $this->filters,
        );
    }

    /** @param array<string, string|int|BackedEnum|null> $values */
    private function setValues(array $values): void
    {
        foreach ($this->filters as $parameter => $filter) {
            $filter->fill($this->component, $values[$parameter]);
        }
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, string|null>
     */
    private function segments(array $changes): array
    {
        $names = array_map(fn (PathFilter $filter) => $filter->name, $this->filters);

        if ($unknown = array_diff(array_keys($changes), $names)) {
            throw new InvalidArgumentException('['.implode(', ', $unknown).'] is not a property with #[PathUrl] of ['.$this->component->getName().'].');
        }

        $segments = [];
        $optional = $this->route->getOptionalParameterNames();
        $needsPlaceholder = false;

        foreach (array_reverse($this->route->parameterNames()) as $parameter) {
            $filter = $this->filters[$parameter] ?? null;

            if ($filter === null) {
                $needsPlaceholder = $needsPlaceholder || isset($this->parameters[$parameter]);

                continue;
            }

            $segment = $filter->segment(
                array_key_exists($filter->name, $changes) ? $changes[$filter->name] : $filter->value($this->component)
            );

            $needsPlaceholder = $needsPlaceholder || $segment !== null || ! array_key_exists($parameter, $optional);

            $segments[$parameter] = $segment ?? ($needsPlaceholder ? $filter->placeholder : null);
        }

        return array_reverse($segments);
    }

    private function ensurePlaceholdersFit(): void
    {
        foreach ($this->filters as $parameter => $filter) {
            $constraint = $this->route->wheres[$parameter] ?? null;

            if ($constraint === null || $this->neverNeedsPlaceholder($parameter)) {
                continue;
            }

            if (preg_match('{^(?:'.$constraint.')$}sDu', $filter->placeholder) !== 1) {
                throw new LogicException("The placeholder [{$filter->placeholder}] of [\${$filter->name}] does not fit the constraint of {{$parameter}} in the route [{$this->route->uri()}]. Allow it there or set another one with #[PathUrl(placeholder: '...')].");
            }
        }
    }

    private function neverNeedsPlaceholder(string $parameter): bool
    {
        return array_key_exists($parameter, $this->route->getOptionalParameterNames())
            && $parameter === Arr::last($this->route->parameterNames());
    }

    /** @return array<string, mixed>|null */
    private function match(string $path): ?array
    {
        $route = clone $this->route;
        $request = Request::create(request()->getSchemeAndHttpHost().'/'.ltrim($path, '/'));

        if (! $route->matches($request)) {
            return null;
        }

        return Arr::only($route->bind($request)->parameters(), $route->parameterNames());
    }

    private function pathOf(string $url): string
    {
        return parse_url($url, PHP_URL_PATH) ?: '/';
    }

    /** An app in a subdirectory has it in every address, but not in its routes. */
    private function withoutRoot(string $path): string
    {
        return Str::chopStart($path, rtrim($this->pathOf(URL::to('/')), '/'));
    }
}
