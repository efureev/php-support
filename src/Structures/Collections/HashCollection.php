<?php

declare(strict_types=1);

namespace Php\Support\Structures\Collections;

use ArrayAccess;
use ArrayIterator;
use Closure;
use Countable;
use IteratorAggregate;
use JsonSerializable;
use Php\Support\Exceptions\InvalidParamException;
use Php\Support\Helpers\Arr;
use Php\Support\Interfaces\Arrayable;
use Traversable;
use UnitEnum;

use function array_filter;
use function asort;
use function arsort;
use function array_key_exists;
use function array_keys;
use function array_map;
use function array_values;
use function count;
use function in_array;
use function implode;

/**
 * A string-keyed map.
 *
 * PHP turns a numeric string key into an integer, so iterating yields 10 for '10'. The accessors take
 * that back, and callbacks always receive a string.
 *
 * @template T
 * @template TO of object
 * @implements ArrayAccess<string, T>
 * @implements IteratorAggregate<string, T>
 * @implements Arrayable<string, T>
 *
 * @phpstan-consistent-constructor
 */
class HashCollection implements ArrayAccess, Countable, IteratorAggregate, JsonSerializable, Arrayable
{
    /**
     * @param array<string, T> $elements
     */
    public function __construct(protected array $elements = [])
    {
        $this->elements = Arr::withoutReferences($elements);
    }

    /**
     * Gets a native PHP array of the elements.
     *
     * @return array<string, T>
     */
    public function all(): array
    {
        return $this->elements;
    }

    /**
     * Gets a native PHP array representation of the collection.
     *
     * @return array<string, T>
     */
    #[\Override]
    public function toArray(): array
    {
        return $this->elements;
    }

    /**
     * @return array<string, T>
     */
    #[\Override]
    public function jsonSerialize(): array
    {
        return $this->elements;
    }

    /**
     * Checks whether the collection contains an element with the specified key/index.
     *
     * @param string $key The key/index to check for.
     *
     * @return bool TRUE if the collection contains an element with the specified key/index,
     *              FALSE otherwise.
     */
    public function hasKey(string $key): bool
    {
        return array_key_exists($key, $this->elements);
    }

    /**
     * Gets the element at the specified key/index.
     *
     * @param string $key The key/index of the element to retrieve.
     *
     * @return T|null
     */
    public function get(string $key): mixed
    {
        return $this->elements[$key] ?? null;
    }


    /**
     * Sets an element in the collection at the specified key/index.
     *
     * @param string $key The key/index of the element to set.
     * @param T $value The element to set.
     */
    public function set(string $key, mixed $value): void
    {
        $this->elements[$key] = $value;
    }


    /**
     * Adds an element at the end of the collection.
     *
     * @phpstan-param TO $element The element to add.
     */
    public function add(object $element): bool
    {
        $this->elements[$element::class] = $element;

        return true;
    }

    /**
     * Removes the element at the specified index from the collection.
     *
     * @param string $key The key/index of the element to remove.
     *
     * @return T|null The removed element or NULL, if the collection did not contain the element.
     */
    public function remove(string $key): mixed
    {
        if (!array_key_exists($key, $this->elements)) {
            return null;
        }

        $removed = $this->elements[$key];
        unset($this->elements[$key]);

        return $removed;
    }

    /**
     * @return int<0, max>
     */
    #[\Override]
    public function count(): int
    {
        return count($this->elements);
    }

    /**
     * @param string $offset
     */
    #[\Override]
    public function offsetExists(mixed $offset): bool
    {
        return $this->hasKey((string)$offset);
    }

    /**
     * @param string $offset
     *
     * @return T|null
     */
    #[\Override]
    public function offsetGet(mixed $offset): mixed
    {
        return $this->get((string)$offset);
    }

    /**
     * @param string|null $offset
     * @param T $value
     */
    #[\Override]
    public function offsetSet(mixed $offset, mixed $value): void
    {
        if (isset($offset)) {
            $this->set((string)$offset, $value);

            return;
        }

        // $collection[] = $value derives the key from the element's class, so it needs an object.
        // It used to reach add() unchecked and fail with a bare TypeError from a private method.
        if (!is_object($value)) {
            throw new InvalidParamException(
                sprintf(
                    'Appending without a key needs an object (its class becomes the key), %s given; use set()',
                    get_debug_type($value)
                ),
                'value'
            );
        }

        $this->add($value);
    }

    /**
     * @param string $offset
     */
    #[\Override]
    public function offsetUnset(mixed $offset): void
    {
        $this->remove((string)$offset);
    }

    /**
     * Checks whether the collection is empty (contains no elements).
     */
    public function isEmpty(): bool
    {
        return $this->elements === [];
    }

    /**
     * Checks whether an element is contained in the collection.
     * This is an O(n) operation, where n is the size of the collection.
     *
     * @param TMaybeContained $element The element to search for.
     *
     * @return bool TRUE if the collection contains the element, FALSE otherwise.
     * @phpstan-return (TMaybeContained is T ? bool : false)
     *
     * @template TMaybeContained
     */
    public function contains(mixed $element): bool
    {
        return in_array($element, $this->elements, true);
    }

    /**
     * Clears the collection, removing all elements.
     */
    public function clear(): void
    {
        $this->elements = [];
    }

    /**
     * Returns the first element of this collection that satisfies the predicate $func.
     *
     * @param Closure(string, T):bool $func The predicate.
     *
     * @return null|T The first element respecting the predicate, null if no element respects the predicate.
     */
    public function find(Closure $func): mixed
    {
        return array_find($this->elements, static fn($element, $key) => $func((string)$key, $element));
    }

    /**
     * Creates a new instance from the given elements.
     *
     * Provided for derived classes that need different construction semantics.
     *
     * @param array<string, mixed> $elements
     *
     * @return static
     */
    protected function createFrom(array $elements): static
    {
        return new static($elements);
    }

    /**
     * @return Traversable<string, T>
     */
    #[\Override]
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->elements);
    }

    /**
     * Gets all keys of the collection.
     *
     * @return string[]
     */
    public function keys(): array
    {
        return array_map(strval(...), array_keys($this->elements));
    }

    /**
     * Gets all values of the collection.
     *
     * @return T[]
     */
    public function values(): array
    {
        return array_values($this->elements);
    }

    /**
     * Applies the given function to each element and returns a new collection.
     *
     * @template U
     * @param Closure(T, string):U $func
     *
     * @return static<U, TO>
     */
    public function map(Closure $func): static
    {
        $keys = $this->keys();
        $map  = array_map($func, $this->elements, $keys);

        return $this->createFrom(array_combine($keys, $map));
    }

    /**
     * Returns all elements that satisfy the predicate. Keys are preserved.
     *
     * @param null|Closure(T, string):bool $func
     *
     * @return static<T, TO>
     */
    public function filter(?Closure $func = null): static
    {
        $verdicts = $this->elements;

        if ($func !== null) {
            // The callback is called by array_map() and not from here: a call from this file would be
            // strict about scalar types, and `fn(int $value)` would stop accepting '42'
            $keys     = $this->keys();
            $verdicts = array_combine($keys, array_map($func, $this->elements, $keys));
        }

        return $this->createFrom(array_intersect_key($this->elements, array_filter($verdicts)));
    }

    /**
     * Applies the given function to each element. Returning false stops the iteration.
     *
     * @param callable(T, string):mixed $func
     */
    public function each(callable $func): static
    {
        foreach ($this->elements as $key => $element) {
            if ($func($element, (string)$key) === false) {
                break;
            }
        }

        return $this;
    }

    /**
     * Reduces the collection to a single value.
     *
     * @template TReturn
     * @param Closure(TReturn|null, T, string):TReturn $func
     * @param TReturn|null $initial
     *
     * @return TReturn|null
     */
    public function reduce(Closure $func, mixed $initial = null): mixed
    {
        $result = $initial;

        foreach ($this->elements as $key => $element) {
            $result = $func($result, $element, (string)$key);
        }

        return $result;
    }

    /**
     * Concatenates the elements with the given glue.
     */
    public function implode(string $glue = ''): string
    {
        return implode(
            $glue,
            array_map(
                static fn($element) => (string)($element instanceof UnitEnum ? Arr::toKey($element) : $element),
                $this->elements
            )
        );
    }

    /**
     * Sort by the value the callback returns, or by the value itself. Enums go by their values. Keys are
     * preserved.
     *
     * @param null|Closure(T, string):mixed $callback
     *
     * @return static<T, TO>
     */
    public function sortBy(?Closure $callback = null, bool $descending = false): static
    {
        $marks = [];

        foreach ($this->elements as $key => $element) {
            $marks[$key] = Arr::sortable($callback === null ? $element : $callback($element, (string)$key));
        }

        $descending ? arsort($marks) : asort($marks);

        $result = [];

        foreach (array_keys($marks) as $key) {
            $result[$key] = $this->elements[$key];
        }

        return $this->createFrom($result);
    }

    /**
     * Split into the elements satisfying the predicate and the rest. Keys are preserved.
     *
     * @param Closure(T, string):bool $func
     *
     * @return array{0: static<T, TO>, 1: static<T, TO>}
     */
    public function partition(Closure $func): array
    {
        $matches = $noMatches = [];

        foreach ($this->elements as $key => $element) {
            if ($func($element, (string)$key)) {
                $matches[$key] = $element;
            } else {
                $noMatches[$key] = $element;
            }
        }

        return [
            $this->createFrom($matches),
            $this->createFrom($noMatches),
        ];
    }

    /**
     * Group the elements by the key the callback returns.
     *
     * @param Closure(T, string):mixed $groupBy
     *
     * @return array<array-key, static<T, TO>>
     */
    public function groupBy(Closure $groupBy): array
    {
        $groups = [];

        foreach ($this->elements as $key => $element) {
            $groups[Arr::toKey($groupBy($element, (string)$key))][$key] = $element;
        }

        return array_map(fn(array $group) => $this->createFrom($group), $groups);
    }
}
