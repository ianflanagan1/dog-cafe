<?php

declare(strict_types=1);

namespace App\Framework\Container;

use Closure;
use Override;
use Psr\Container\ContainerInterface;
use ReflectionClass;
use ReflectionFunction;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionType;
use ReflectionUnionType;

final class Container implements ContainerInterface
{
    /**
     * @param array<string, string|object> $instructions For each id, the class to build, a Closure that builds the object, or the object
     */
    public function __construct(private array $instructions)
    {
    }

    #[Override]
    public function get(string $id): object
    {
        return $this->resolve(id: $id, loopTracker: []);
    }

    public function set(string $id, string|object $instruction): void
    {
        $this->instructions[$id] = $instruction;
    }

    #[Override]
    public function has(string $id): bool
    {
        return isset($this->instructions[$id]);
    }

    /**
     * @param class-string $class
     * @param array<string, mixed> $provided
     */
    public function call(string $class, string $method, array $provided): mixed
    {
        $instance = $this->get($class);

        $reflectionMethod = new ReflectionMethod($instance, $method);
        $parameters = $reflectionMethod->getParameters();
        $args = $this->buildDependencies(
            parameters: $parameters,
            loopTracker: [$class],
            provided: $provided,
        );

        return $reflectionMethod->invokeArgs($instance, $args);
    }

    /**
     * Resolve a string identifier to an object.
     *
     * If the identifier maps to an instantiated object, it returns the object (singleton).
     * If the identifier maps to a closure, it is invoked with its dependencies resolved,
     * and the result is stored and returned.
     * If the identifier maps to a string (or is absent from the instructions), the class is
     * instantiated by name with dependencies resolved and the result is stored and returned.
     *
     * @param list<string> $loopTracker Tracks already-resolving IDs to detect circular dependencies.
     */
    private function resolve(string $id, array $loopTracker): object
    {
        if (in_array(
            needle: $id,
            haystack: $loopTracker,
            strict: true,
        )) {
            throw new ContainerException('Circular dependency: ' . implode(' -> ', $loopTracker) . ' -> ' . $id);
        }

        $resolving = [...$loopTracker, $id];

        if (! $this->has($id)) {
            return $this->resolveClassName($id, $resolving);
        }

        $instruction = $this->instructions[$id];

        if ($instruction instanceof Closure) {
            return $this->resolveClosure(
                id: $id,
                closure: $instruction,
                loopTracker: $resolving,
            );
        }

        if (is_object($instruction)) {
            return $instruction;
        }

        // It's a string, so resolve it
        return $this->resolve($instruction, $resolving);
    }

    /**
     * @param list<string> $loopTracker Tracks already-resolving IDs to detect circular dependencies.
     */
    private function resolveClosure(string $id, Closure $closure, array $loopTracker): object
    {
        $args = $this->buildDependencies(
            parameters: new ReflectionFunction($closure)->getParameters(),
            loopTracker: $loopTracker,
            provided: [],
        );
        $instance = $closure(...$args);

        if (!is_object($instance)) {
            throw new ContainerException("Cannot resolve: the closure for `$id` did not return an object");
        }

        $this->instructions[$id] = $instance;

        return $instance;
    }

    /**
     * Instantiate a class by name, resolving and injecting its dependencies recursively.
     *
     * @param list<string> $loopTracker Tracks already-resolving IDs to detect circular dependencies.
     */
    private function resolveClassName(string $id, array $loopTracker): object
    {
        if (!class_exists($id)) {
            throw new NotFoundException("Cannot reflect: `$id` is not a class");
        }

        $reflectionClass = new ReflectionClass($id);

        if (!$reflectionClass->isInstantiable()) {
            throw new ContainerException("Cannot reflect: `$id` is not instantiable");
        }

        $constructor = $reflectionClass->getConstructor();

        if (!$constructor instanceof ReflectionMethod) {
            $this->instructions[$id] = new $id();
            return $this->instructions[$id];
        }

        $parameters = $constructor->getParameters();

        if ($parameters === []) {
            $this->instructions[$id] = new $id();
            return $this->instructions[$id];
        }

        $this->instructions[$id] = $reflectionClass->newInstanceArgs($this->buildDependencies(
            parameters: $parameters,
            loopTracker: $loopTracker,
            provided: [],
        ));
        return $this->instructions[$id];
    }

    /**
     * @param list<ReflectionParameter> $parameters
     * @param list<string> $loopTracker Tracks already-resolving IDs to detect circular dependencies.
     * @param array<string, mixed> $provided
     * @return list<mixed>
     */
    private function buildDependencies(array $parameters, array $loopTracker, array $provided): array
    {
        /** @var list<mixed> */
        return array_map(
            callback: fn (ReflectionParameter $reflectionParameter): mixed => $this->buildDependency(
                reflectionParameter: $reflectionParameter,
                loopTracker: $loopTracker,
                provided: $provided,
            ),
            array: array_values(array_filter(
                array: $parameters,
                callback: static fn (ReflectionParameter $reflectionParameter): bool => !$reflectionParameter->isVariadic(),
            )),
        );
    }

    /**
     * @param list<string> $loopTracker Tracks already-resolving IDs to detect circular dependencies.
     * @param array<string, mixed> $provided
     */
    private function buildDependency(ReflectionParameter $reflectionParameter, array $loopTracker, array $provided): mixed
    {
        $name = $reflectionParameter->getName();

        if (array_key_exists($name, $provided)) {
            return $provided[$name];
        }

        $type = $reflectionParameter->getType();

        if (!$type instanceof ReflectionType) {
            throw new ContainerException('Cannot resolve parameter: no type hint provided');
        }

        if (in_array(
            needle: (string) $type,
            haystack: [ContainerInterface::class, Container::class],
            strict: true,
        )) {
            return $this;
        }

        if ($type instanceof ReflectionUnionType) {
            throw new ContainerException('Cannot resolve parameter: union types are not supported yet');
        }

        if ($type instanceof ReflectionNamedType && ! $type->isBuiltin()) {
            return $this->resolve($type->getName(), $loopTracker);
        }

        if ($reflectionParameter->isDefaultValueAvailable()) {
            return $reflectionParameter->getDefaultValue();
        }

        throw new ContainerException('Cannot resolve parameter: ' . $name);
    }
}
