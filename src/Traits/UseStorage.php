<?php

declare(strict_types=1);

namespace Php\Support\Traits;

use ArrayAccess;
use Php\Support\Func;
use Php\Support\Helpers\Arr;
use Php\Support\Storage;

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
     * Whether a name belongs to a property that can be read. One without a value yet, a static one or
     * one private to a subclass must not shadow the storage: `property_exists()` alone is true for them,
     * and reading them is an error.
     */
    protected function propertyExists(string $name): bool
    {
        $property = $name === 'storage' ? null : Func::accessibleProperty($this, $name, self::class);

        return $property !== null && Func::hasValue($this, $property);
    }

    public function set(string $name, mixed $value): void
    {
        if ($this->propertyExists($name) || $this->propertyAwaitsValue($name)) {
            $this->$name = $value;
            return;
        }

        $this->storage->set($name, $value);
    }

    /**
     * A property that cannot be read, not initialised yet or with a `set` hook only, takes a value all the same.
     */
    private function propertyAwaitsValue(string $name): bool
    {
        $property = $name === 'storage' ? null : Func::accessibleProperty($this, $name, self::class);

        return $property !== null && !Func::hasValue($this, $property);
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
        return is_float($key) ? isset($this->storage[$key]) : $this->propExists((string)Arr::toKey($key));
    }

    public function propExists(string $name): bool
    {
        return $this->propertyExists($name) || $this->storage->exist($name);
    }

    public function offsetGet(mixed $key): mixed
    {
        return is_float($key) ? $this->storage[$key] : $this->get((string)Arr::toKey($key));
    }

    public function offsetSet(mixed $key, mixed $value): void
    {
        if ($key === null || is_float($key)) {
            $this->storage[$key] = $value;

            return;
        }

        $this->set((string)Arr::toKey($key), $value);
    }

    public function offsetUnset(mixed $key): void
    {
        if (is_float($key)) {
            unset($this->storage[$key]);

            return;
        }

        // not `unset($this->$key)`: in here that would reach the private property of the trait itself
        $this->__unset((string)Arr::toKey($key));
    }
}
