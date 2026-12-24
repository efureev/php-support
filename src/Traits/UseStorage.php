<?php

declare(strict_types=1);

namespace Php\Support\Traits;

use ArrayAccess;
use Php\Support\Storage;
use ReflectionProperty;

/**
 * @template TKey of array-key
 * @template TValue
 * @implements ArrayAccess<TKey, TValue>
 * @mixin ArrayAccess<TKey, TValue>
 */
trait UseStorage
{
    // phpcs:disable PSR2.Classes.PropertyDeclaration -- PHPCS 4.0 does not support property hooks yet
    private Storage $storage {
        get => $this->storage ??= new Storage();
    }
    // phpcs:enable PSR2.Classes.PropertyDeclaration

    /**
     * A declared but uninitialized typed property must not shadow the storage:
     * `property_exists()` alone is true for it and reading such a property is a fatal error.
     */
    protected function propertyExists(string $name): bool
    {
        return $name !== 'storage'
            && property_exists($this, $name)
            && (new ReflectionProperty($this, $name))->isInitialized($this);
    }


    public function set(string $name, mixed $value): void
    {
        if ($this->propertyExists($name)) {
            $this->$name = $value;
            return;
        }

        $this->storage->set($name, $value);
    }

    public function get(string $name, mixed $default = null): mixed
    {
        if ($this->propertyExists($name)) {
            return $this->$name;
        }

        return $this->storage->get($name, $default);
    }

    public function __get(string $name): mixed
    {
        return $this->get($name);
    }

    public function __set(string $name, mixed $value): void
    {
        $this->set($name, $value);
    }

    public function __isset(string $name): bool
    {
        return $this->propertyExists($name) || $this->storage->exist($name);
    }

    public function __unset(string $name): void
    {
        if ($this->propertyExists($name)) {
            unset($this->$name);
            return;
        }

        $this->storage->remove($name);
    }

    public function offsetExists(mixed $key): bool
    {
        return $this->propExists((string)$key);
    }

    public function propExists(string $name): bool
    {
        return $this->propertyExists($name) || $this->storage->exist($name);
    }

    public function offsetGet(mixed $key): mixed
    {
        return $this->get((string)$key);
    }

    public function offsetSet(mixed $key, mixed $value): void
    {
        if ($key === null) {
            $this->storage[] = $value;

            return;
        }

        $this->set((string)$key, $value);
    }

    public function offsetUnset(mixed $key): void
    {
        // not `unset($this->$key)`: in here that would reach the private property of the trait itself
        $this->__unset((string)$key);
    }
}
