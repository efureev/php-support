<?php

declare(strict_types=1);

namespace Php\Support;

use ArrayAccess;
use ArrayIterator;
use Countable;
use IteratorAggregate;
use JsonSerializable;
use Php\Support\Helpers\Arr;
use Php\Support\Helpers\Json;
use Php\Support\Interfaces\Arrayable;
use Traversable;

/**
 * @template TKey of array-key
 * @template TValue
 * @implements ArrayAccess<TKey, TValue>
 * @implements IteratorAggregate<TKey, TValue>
 * @implements Arrayable<TKey, TValue>
 * @mixin ArrayAccess<TKey, TValue>
 *
 * @phpstan-consistent-constructor
 */
class Storage implements ArrayAccess, Countable, IteratorAggregate, JsonSerializable, Arrayable
{
    /**
     * Takes the name for itself: `$storage->data` is the whole array, not the value stored under `data`.
     *
     * @var array<TKey, TValue>
     */
    public private(set) array $data = [];

    /**
     * @param array<TKey, TValue> $init
     */
    public function __construct(array $init = [])
    {
        $this->data = Arr::withoutReferences($init);
    }

    /**
     * @param non-empty-string $separator
     */
    public function set(string $key, mixed $value, string $separator = '.'): void
    {
        Arr::set($this->data, $key, $value, $separator);
    }

    /**
     * @param non-empty-string $separator
     */
    public function remove(string $key, string $separator = '.'): void
    {
        Arr::remove($this->data, $key, $separator);
    }

    /**
     * @param non-empty-string $separator
     */
    public function get(string $key, mixed $default = null, string $separator = '.'): mixed
    {
        return Arr::get($this->data, $key, $default, $separator);
    }

    /**
     * @param non-empty-string $separator
     */
    public function exist(string $key, string $separator = '.'): bool
    {
        return Arr::has($this->data, $key, $separator);
    }

    /**
     * Gets a native PHP array of the stored data.
     *
     * @return array<TKey, TValue>
     */
    public function all(): array
    {
        return $this->data;
    }

    /**
     * {@inheritDoc}
     *
     * @return array<TKey, TValue>
     */
    #[\Override]
    public function toArray(): array
    {
        return $this->data;
    }

    /**
     * Checks whether the storage holds no data.
     */
    public function isEmpty(): bool
    {
        return $this->data === [];
    }

    /**
     * Removes every stored value.
     */
    public function clear(): void
    {
        $this->data = [];
    }

    /**
     * Merge the given data in, recursively. Existing keys are overwritten.
     *
     * Nested maps are merged key by key, so an empty array changes nothing in a map. A nested list is
     * replaced, and replaces what was there, as a whole. So is a nested object, another storage included.
     * Values under integer keys that are already taken at the top level are appended.
     *
     * @param array<array-key, mixed>|self<array-key, mixed> $data
     */
    public function merge(array|self $data): static
    {
        $merged = $this->data;

        foreach ($data instanceof self ? $data->all() : $data as $key => $value) {
            if (is_int($key) && array_key_exists($key, $merged)) {
                $merged[] = $value;
            } else {
                $merged[$key] = self::mergeValue($merged[$key] ?? null, $value);
            }
        }

        /** @var array<TKey, TValue> $merged */
        $this->data = $merged;

        return $this;
    }

    private static function mergeValue(mixed $current, mixed $value): mixed
    {
        if (
            !is_array($current) || array_is_list($current)
            || !is_array($value) || ($value !== [] && array_is_list($value))
        ) {
            return $value;
        }

        $current = Arr::withoutReferences($current);

        foreach ($value as $key => $item) {
            $current[$key] = self::mergeValue($current[$key] ?? null, $item);
        }

        return $current;
    }

    /**
     * A new storage holding only the given top-level keys.
     *
     * @param string[]|string $keys
     *
     * @return static
     */
    public function only(array|string $keys): static
    {
        return new static(Arr::only($this->data, (array)$keys));
    }

    /**
     * A new storage without the given top-level keys.
     *
     * @param string[]|string $keys
     *
     * @return static
     */
    public function except(array|string $keys): static
    {
        return new static(Arr::except($this->data, (array)$keys));
    }

    /**
     * @return Traversable<TKey, TValue>
     */
    #[\Override]
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->data);
    }

    public function __isset(string $name): bool
    {
        return $this->exist($name);
    }

    public function __get(string $name): mixed
    {
        return $this->get($name);
    }

    public function __set(string $name, mixed $value): void
    {
        $this->set($name, $value);
    }

    public function __unset(string $name): void
    {
        $this->remove($name);
    }

    #[\Override]
    public function offsetExists(mixed $offset): bool
    {
        return $this->exist((string)Arr::toKey($offset), self::separatorFor($offset));
    }

    #[\Override]
    public function offsetGet(mixed $offset): mixed
    {
        return $this->get((string)Arr::toKey($offset), null, self::separatorFor($offset));
    }

    #[\Override]
    public function offsetSet(mixed $offset, mixed $value): void
    {
        if ($offset === null) {
            $this->data[] = $value;

            return;
        }

        $this->set((string)Arr::toKey($offset), $value, self::separatorFor($offset));
    }

    #[\Override]
    public function offsetUnset(mixed $offset): void
    {
        $this->remove((string)Arr::toKey($offset), self::separatorFor($offset));
    }

    /**
     * The dot of a fraction does not make a path of it.
     *
     * @return non-empty-string
     */
    private static function separatorFor(mixed $offset): string
    {
        return is_float($offset) ? "\0" : '.';
    }

    /**
     * Number of top-level keys. Nested values created through the dot notation are not counted;
     * use {@see self::countRecursive()} for that.
     */
    #[\Override]
    public function count(): int
    {
        return count($this->data);
    }

    /**
     * Number of scalar (non-array) values, at any depth.
     *
     * @return int<0, max>
     */
    public function countRecursive(): int
    {
        $count = static function (array $data) use (&$count): int {
            $result = 0;

            foreach ($data as $value) {
                $result += is_array($value) ? $count($value) : 1;
            }

            return $result;
        };

        return $count($this->data);
    }

    #[\Override]
    public function __toString(): string
    {
        return (string)Json::encode($this->data);
    }

    /**
     * @return array<TKey, TValue>
     */
    #[\Override]
    public function jsonSerialize(): array
    {
        return $this->data;
    }
}
