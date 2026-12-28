<?php

namespace DarkPixel\LivewirePathUrl;

use Illuminate\Routing\Route;
use Livewire\Component;
use Livewire\Livewire;

/** The Livewire component that a route shows as a full page. */
final class PageComponent
{
    public static function of(Route $route): ?Component
    {
        $component = $route->getAction('livewire_component') ?? $route->getControllerClass();

        if ($component === null || $component instanceof Component) {
            return $component;
        }

        if ($route->getAction('livewire_component') === null && ! is_subclass_of($component, Component::class)) {
            return null;
        }

        return Livewire::new($component);
    }

    public static function is(Component $component, Route $route): bool
    {
        return self::of($route)?->getName() === $component->getName();
    }
}
