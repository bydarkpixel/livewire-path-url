<?php

namespace DarkPixel\LivewirePathUrl\Http;

use Closure;
use DarkPixel\LivewirePathUrl\PageComponent;
use DarkPixel\LivewirePathUrl\PathFilter;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Livewire\Component;
use ReflectionMethod;
use Symfony\Component\HttpFoundation\Response;

/**
 * Livewire gives route parameters to the properties of a page component before the component exists.
 * A placeholder would be "not found" for an enum there, and letters would be an error for an int.
 */
final class PreparePathFilters
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route();

        if ($route instanceof Route && $component = PageComponent::of($route)) {
            foreach (PathFilter::of($component) as $parameter => $filter) {
                $segment = $route->originalParameter($parameter);

                if ($segment === null || $filter->parse($segment) !== null) {
                    continue;
                }

                $route->forgetParameter($parameter);

                if ($filter->default() !== null && $this->isRequiredByMount($component, $parameter)) {
                    $route->setParameter($parameter, $filter->default());
                }
            }
        }

        return $next($request);
    }

    private function isRequiredByMount(Component $component, string $parameter): bool
    {
        if (! method_exists($component, 'mount')) {
            return false;
        }

        foreach ((new ReflectionMethod($component, 'mount'))->getParameters() as $argument) {
            if ($argument->getName() === $parameter) {
                return ! $argument->isOptional();
            }
        }

        return false;
    }
}
