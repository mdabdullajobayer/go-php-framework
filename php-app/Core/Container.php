<?php
namespace Core;

/**
 * Container - Dependency Injection Container
 * 
 * Manages service registration and resolution with support for:
 * - Singleton services
 * - Transient services
 * - Auto-wiring dependencies
 */
class Container
{
    private array $bindings = [];
    private array $singletons = [];
    private array $instances = [];

    /**
     * Register a binding in the container
     */
    public function bind(string $abstract, callable $concrete): void
    {
        $this->bindings[$abstract] = $concrete;
    }

    /**
     * Register a singleton binding
     */
    public function singleton(string $abstract, callable $concrete): void
    {
        $this->singletons[$abstract] = $concrete;
    }

    /**
     * Resolve a service from the container
     */
    public function make(string $abstract)
    {
        // Check if it's a singleton and already instantiated
        if (isset($this->instances[$abstract])) {
            return $this->instances[$abstract];
        }

        // Check if it's a singleton
        if (isset($this->singletons[$abstract])) {
            $instance = $this->singletons[$abstract]($this);
            $this->instances[$abstract] = $instance;
            return $instance;
        }

        // Check if it's a regular binding
        if (isset($this->bindings[$abstract])) {
            return $this->bindings[$abstract]($this);
        }

        // Try to auto-wire the class
        return $this->resolve($abstract);
    }

    /**
     * Auto-wire a class by resolving its constructor dependencies
     */
    private function resolve(string $className)
    {
        if (!class_exists($className)) {
            throw new \Exception("Class {$className} not found");
        }

        $reflector = new \ReflectionClass($className);

        if (!$reflector->isInstantiable()) {
            throw new \Exception("Class {$className} is not instantiable");
        }

        $constructor = $reflector->getConstructor();

        // No constructor, just instantiate
        if ($constructor === null) {
            return new $className;
        }

        $parameters = $constructor->getParameters();
        $dependencies = [];

        foreach ($parameters as $parameter) {
            $type = $parameter->getType();

            if ($type === null) {
                // No type hint, can't auto-wire
                if ($parameter->isDefaultValueAvailable()) {
                    $dependencies[] = $parameter->getDefaultValue();
                } else {
                    throw new \Exception(
                        "Cannot resolve parameter {$parameter->getName()} in {$className}"
                    );
                }
            } elseif ($type instanceof \ReflectionNamedType && !$type->isBuiltin()) {
                // Type-hinted with a class, resolve it recursively
                $dependencies[] = $this->make($type->getName());
            } else {
                // Built-in type (string, int, etc.)
                if ($parameter->isDefaultValueAvailable()) {
                    $dependencies[] = $parameter->getDefaultValue();
                } else {
                    throw new \Exception(
                        "Cannot resolve built-in parameter {$parameter->getName()} in {$className}"
                    );
                }
            }
        }

        return $reflector->newInstanceArgs($dependencies);
    }

    /**
     * Check if a service is bound
     */
    public function has(string $abstract): bool
    {
        return isset($this->bindings[$abstract]) || 
               isset($this->singletons[$abstract]) || 
               isset($this->instances[$abstract]);
    }

    /**
     * Get a singleton instance directly
     */
    public function getInstance(string $abstract)
    {
        return $this->instances[$abstract] ?? null;
    }
}
