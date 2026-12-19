<?php

declare(strict_types=1);

namespace Icphp\Actions;

use Icphp\Core\StringList;
use Psr\Container\ContainerInterface;

/**
 * A minimal PSR-11 container for apps without one: builds a class by building its class-typed constructor
 * parameters, once per class. Register prebuilt services (a PDO, a client) with with().
 */
final class AutowireContainer implements ContainerInterface
{
    private ServiceMap $services;

    private StringList $building;

    public function __construct()
    {
        $this->services = new ServiceMap();
        $this->building = new StringList();
    }

    public function with(string $id, object $service): self
    {
        $this->services = $this->services->with($id, new Service($service));

        return $this;
    }

    #[\Override]
    public function has(string $id): bool
    {
        return $this->services->has($id) || class_exists($id);
    }

    #[\Override]
    public function get(string $id): object
    {
        if ($this->services->has($id)) {
            return $this->services->get($id)->instance;
        }
        if (!class_exists($id)) {
            throw new ServiceNotFound(sprintf('No service "%s": register it with with() or name an existing class.', $id));
        }
        if ($this->building->contains($id)) {
            throw new ServiceNotBuilt(sprintf('Circular dependency while building %s.', $id));
        }
        $outer = $this->building;
        $this->building = $outer->with($id);
        try {
            $service = $this->build($id);
        } finally {
            $this->building = $outer;
        }
        $this->services = $this->services->with($id, new Service($service));

        return $service;
    }

    private function build(string $class): object
    {
        if (!class_exists($class)) {
            throw new ServiceNotFound(sprintf('No class %s.', $class));
        }
        $reflection = new \ReflectionClass($class);
        if (!$reflection->isInstantiable()) {
            throw new ServiceNotBuilt(sprintf('%s is not instantiable; register an instance with with().', $class));
        }
        $arguments = [];
        foreach ($reflection->getConstructor()?->getParameters() ?? [] as $parameter) {
            $type = $parameter->getType();
            if ($type instanceof \ReflectionNamedType && !$type->isBuiltin()) {
                $arguments[] = $this->get($type->getName());
            } elseif ($parameter->isDefaultValueAvailable()) {
                $arguments[] = $parameter->getDefaultValue();
            } else {
                throw new ServiceNotBuilt(sprintf('Cannot autowire $%s of %s; register %s with with().', $parameter->getName(), $class, $class));
            }
        }

        return $reflection->newInstanceArgs($arguments);
    }
}
