<?php

namespace DarkPixel\LivewirePathUrl;

use BackedEnum;
use Livewire\Attributes\Locked;
use Livewire\Component;
use LogicException;
use ReflectionAttribute;
use ReflectionNamedType;
use ReflectionObject;
use ReflectionProperty;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use UnexpectedValueException;

/** One property with the PathUrl attribute and the route parameter that holds it. */
final class PathFilter
{
    public readonly string $name;

    public readonly string $parameter;

    public readonly string $placeholder;

    public readonly bool $history;

    /** Livewire lets only the server change this property. */
    public readonly bool $locked;

    /** 'string', 'int' or the class of a backed enum. */
    private readonly string $type;

    private function __construct(private readonly ReflectionProperty $property, PathUrl $attribute)
    {
        $this->name = $property->getName();
        $this->parameter = $attribute->as ?? $this->name;
        $this->placeholder = $attribute->placeholder;
        $this->history = $attribute->history;
        $this->locked = $property->getAttributes(Locked::class, ReflectionAttribute::IS_INSTANCEOF) !== [];
        $this->type = $this->resolveType();
    }

    /** @return array<string, self> The filters by the name of their route parameter. */
    public static function of(Component $component): array
    {
        $filters = [];

        foreach ((new ReflectionObject($component))->getProperties() as $property) {
            foreach ($property->getAttributes(PathUrl::class) as $attribute) {
                $filter = new self($property, $attribute->newInstance());

                $filters[$filter->parameter] = $filter;
            }
        }

        return $filters;
    }

    public function value(Component $component): mixed
    {
        return $this->property->isInitialized($component)
            ? $this->property->getValue($component)
            : $this->default();
    }

    public function fill(Component $component, string|int|BackedEnum|null $value): void
    {
        $this->property->setValue($component, $value ?? $this->default());
    }

    public function wouldChange(Component $component, string|int|BackedEnum|null $value): bool
    {
        return $this->value($component) !== ($value ?? $this->default());
    }

    /** Null means that the filter is not set. */
    public function parse(string $segment): string|int|BackedEnum|null
    {
        if ($segment === $this->placeholder) {
            return null;
        }

        if ($this->type === 'string') {
            return $segment;
        }

        if (! $this->hasIntegers()) {
            return $this->toCase($segment);
        }

        if ((string) (int) $segment !== $segment) {
            throw $this->doesNotFit($segment);
        }

        return $this->type === 'int' ? (int) $segment : $this->toCase((int) $segment);
    }

    /** Null means that the filter needs no segment of its own. */
    public function segment(mixed $value): ?string
    {
        $segment = $this->toString($value);

        return in_array($segment, ['', $this->placeholder, $this->toString($this->default())], strict: true)
            ? null
            : $segment;
    }

    private function toString(mixed $value): string
    {
        return (string) ($value instanceof BackedEnum ? $value->value : $value);
    }

    private function toCase(string|int $value): BackedEnum
    {
        return $this->type::tryFrom($value) ?? throw $this->doesNotFit($value);
    }

    private function hasIntegers(): bool
    {
        if ($this->type === 'int') {
            return true;
        }

        return is_int($this->type::cases()[0]->value ?? null);
    }

    public function default(): mixed
    {
        return $this->property->getDefaultValue();
    }

    private function resolveType(): string
    {
        $type = $this->property->getType();

        if ($type === null) {
            return 'string';
        }

        $name = $type instanceof ReflectionNamedType ? $type->getName() : '';

        if (! in_array($name, ['string', 'int'], strict: true) && ! is_subclass_of($name, BackedEnum::class)) {
            throw new LogicException("{$this->describe()} has to be a string, an int or a backed enum to work with #[PathUrl].");
        }

        if (! $type->allowsNull() && ! $this->property->hasDefaultValue()) {
            throw new LogicException("{$this->describe()} needs a default value or a nullable type to work with #[PathUrl].");
        }

        return $name;
    }

    private function doesNotFit(string|int $value): NotFoundHttpException
    {
        // Visitors can see the message of a 404, for example in a JSON answer. The details are only for the log and the debug page.
        return new NotFoundHttpException(
            'Not Found',
            new UnexpectedValueException("[{$value}] is not a value of {$this->describe()}."),
        );
    }

    private function describe(): string
    {
        return "Property [\${$this->property->getName()}] of [{$this->property->getDeclaringClass()->getName()}]";
    }
}
