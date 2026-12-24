<?php

declare(strict_types=1);

namespace Php\Support\Structures\Collections;

use ArrayIterator;
use Closure;
use JsonSerializable;
use Php\Support\Exceptions\InvalidParamException;
use Php\Support\Exceptions\MissingPropertyException;
use Php\Support\Func;
use Php\Support\Helpers\Arr;
use Php\Support\Helpers\Json;
use Php\Support\Interfaces\Arrayable;
use Stringable;
use Traversable;
use UnitEnum;

use function array_all;
use function array_any;
use function array_chunk;
use function array_find;
use function is_numeric;
use function min;
use function max;
use function implode;
use function array_sum;
use function array_intersect;
use function array_intersect_key;
use function array_diff;
use function array_combine;
use function array_filter;
use function array_key_exists;
use function array_keys;
use function array_map;
use function array_reduce;
use function array_search;
use function array_slice;
use function array_values;
use function arsort;
use function asort;
use function count;
use function current;
use function end;
use function in_array;
use function is_array;
use function is_callable;
use function is_object;
use function key;
use function next;
use function reset;
use function spl_object_id;
use function uasort;

/**
 * @phpstan-template TKey of array-key
 * @phpstan-template T
 * @template-implements Collection<TKey,T>
 * @template-implements Arrayable<TKey,T>
 *
 * @phpstan-type SortDirection string|bool|int|UnitEnum|null
 * @phpstan-type SortComparator (callable(T, T): mixed)|string|array<string|int>
 * @phpstan-type SortComparisons array<array-key, SortComparator|array{0: SortComparator, 1?: SortDirection}>
 *
 * @phpstan-consistent-constructor
 */
class ArrayCollection implements Collection, Stringable, JsonSerializable, Arrayable
{
    /**
     * @var array
     * @phpstan-var array<TKey,T>
     */
    protected array $elements = [];

    /**
     * @param array<TKey,T>|Collection<TKey,T> $elements
     */
    public function __construct(array|Collection $elements = [])
    {
        $this->elements = Arr::withoutReferences($elements instanceof Collection ? $elements->all() : $elements);
    }

    /**
     * {@inheritDoc}
     */
    #[\Override]
    public function toArray(): array
    {
        return $this->elements;
    }

    /**
     * {@inheritDoc}
     */
    #[\Override]
    public function all(): array
    {
        return $this->elements;
    }

    /**
     * @return array<TKey, T>
     */
    #[\Override]
    public function jsonSerialize(): array
    {
        return $this->elements;
    }

    /**
     * {@inheritDoc}
     *
     * @return Traversable<int|string, mixed>
     * @phpstan-return Traversable<TKey, T>
     */
    #[\Override]
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->elements);
    }

    /**
     * @param TKey|null $offset
     * @return bool
     */
    #[\Override]
    public function offsetExists(mixed $offset): bool
    {
        return $offset === null ? array_key_exists('', $this->elements) : $this->containsKey($offset);
    }

    /**
     * @param TKey $offset
     * @return T|null
     */
    #[\Override]
    public function offsetGet(mixed $offset): mixed
    {
        return $this->get($offset);
    }

    /**
     * @param int|string|null $offset
     * @param T $value
     * @phpstan-param TKey|null $offset
     */
    #[\Override]
    public function offsetSet(mixed $offset, mixed $value): void
    {
        if (!isset($offset)) {
            $this->add($value);

            return;
        }

        $this->set($offset, $value);
    }

    /**
     * @param TKey $offset
     * @return void
     */
    #[\Override]
    public function offsetUnset(mixed $offset): void
    {
        $this->remove($offset);
    }

    /**
     * {@inheritDoc}
     *
     * @return int<0, max>
     */
    #[\Override]
    public function count(): int
    {
        return count($this->elements);
    }

    /**
     * {@inheritDoc}
     */
    #[\Override]
    public function containsKey(int|string $key): bool
    {
        return array_key_exists($key, $this->elements);
    }

    /**
     * {@inheritDoc}
     */
    #[\Override]
    public function get(int|string $key): mixed
    {
        return $this->elements[$key] ?? null;
    }


    /**
     * {@inheritDoc}
     */
    #[\Override]
    public function set(int|string $key, mixed $value): void
    {
        $this->elements[$key] = $value;
    }

    /**
     * {@inheritDoc}
     */
    #[\Override]
    public function add(mixed $element): bool
    {
        $this->elements[] = $element;

        return true;
    }

    /**
     * {@inheritDoc}
     */
    #[\Override]
    public function remove(int|string $key): mixed
    {
        if (!array_key_exists($key, $this->elements)) {
            return null;
        }

        $removed = $this->elements[$key];
        unset($this->elements[$key]);

        return $removed;
    }


    /**
     * {@inheritDoc}
     */
    #[\Override]
    public function isEmpty(): bool
    {
        return $this->elements === [];
    }

    /**
     * {@inheritDoc}
     */
    #[\Override]
    public function getKeys(): array
    {
        return array_keys($this->elements);
    }

    /**
     * {@inheritDoc}
     */
    #[\Override]
    public function getValues(): array
    {
        return array_values($this->elements);
    }


    /**
     * {@inheritDoc}
     *
     * @template TMaybeContained
     */
    #[\Override]
    public function contains(mixed $element): bool
    {
        return in_array($element, $this->elements, true);
    }

    /**
     * {@inheritDoc}
     *
     * @phpstan-param Closure(T, TKey):U $func
     *
     * @return static
     * @phpstan-return static<TKey, U>
     *
     * @phpstan-template U
     */
    #[\Override]
    public function map(Closure $func): static
    {
        $keys = array_keys($this->elements);
        $map  = array_map($func, $this->elements, $keys);

        return $this->createFrom(array_combine($keys, $map));
    }

    /**
     * Map the values into a new class.
     *
     * @param string $class
     * @param mixed ...$params
     * @return static
     */
    public function mapInto(string $class, mixed ...$params): static
    {
        return $this->map(static fn($value) => new $class($value, ...$params));
    }

    /**
     * {@inheritDoc}
     *
     * @phpstan-param null|Closure(T,TKey):mixed $func
     *
     * @return static
     * @phpstan-return static<array-key, mixed>
     */
    #[\Override]
    public function mapByKey(string $keyName, ?string $valueName = null, ?Closure $func = null): static
    {
        $result = [];
        foreach ($this->elements as $ind => $element) {
            $value = match (true) {
                $func !== null => $func($element, $ind),
                $valueName !== null => $this->getProperty($element, $valueName),
                default => $element,
            };

            $result[Arr::toKey($this->getProperty($element, $keyName))] = $value;
        }
        return $this->createFrom($result);
    }

    private function getProperty(mixed $target, string|int $keyName, bool $throwOnMiss = true): mixed
    {
        if (is_array($target) || $target instanceof \ArrayAccess) {
            $exists = is_array($target)
                ? array_key_exists($keyName, $target)
                : $target->offsetExists($keyName);

            if ($exists) {
                return $target[$keyName];
            }

            return $throwOnMiss ? throw new MissingPropertyException((string)$keyName) : null;
        }

        if (is_object($target)) {
            if (Func::isReadable($target, (string)$keyName)) {
                return $target->$keyName;
            }

            return $throwOnMiss ? throw new MissingPropertyException((string)$keyName) : null;
        }

        return $throwOnMiss
            ? throw new InvalidParamException('Unsupported target type for property extraction')
            : null;
    }

    /**
     * {@inheritDoc}
     *
     * @return static
     * @phpstan-return static<TKey,T>
     */
    #[\Override]
    public function filter(?Closure $func = null): static
    {
        return $this->createFrom(array_filter($this->elements, $func, ARRAY_FILTER_USE_BOTH));
    }

    /**
     * @param class-string|class-string[] $type
     */
    public function whereInstanceOf(string|array $type): static
    {
        return $this->filter(
            static fn($value) => array_any((array)$type, static fn(string $class) => $value instanceof $class)
        );
    }

    /**
     * {@inheritDoc}
     *
     * @return static
     * @phpstan-return static<TKey,T>
     */
    #[\Override]
    public function reject(Closure $callback): static
    {
        return $this->filter(static fn($value, $key) => !$callback($value, $key));
    }

    /**
     * {@inheritDoc}
     */
    #[\Override]
    public function each(callable $func): static
    {
        foreach ($this as $key => $item) {
            if ($func($item, $key) === false) {
                break;
            }
        }

        return $this;
    }

    /**
     * {@inheritDoc}
     */
    #[\Override]
    public function transform(Closure $func): static
    {
        $this->elements = array_map($func, $this->elements);

        return $this;
    }

    /**
     * {@inheritDoc}
     */
    #[\Override]
    public function merge(iterable $items): static
    {
        return $this->createFrom(array_merge($this->elements, Arr::toArray($items)));
    }

    /**
     * Creates a new instance from the specified elements.
     *
     * This method is provided for derived classes to specify how a new
     * instance should be created when constructor semantics have changed.
     *
     * @param array<K,V>|Collection<K,V> $elements Elements.
     *
     * @return static
     * @phpstan-return static<K,V>
     *
     * @phpstan-template K of array-key
     * @phpstan-template V
     */
    protected function createFrom(array|Collection $elements): static
    {
        return new static($elements);
    }

    /**
     * {@inheritDoc}
     */
    #[\Override]
    public function clear(): void
    {
        $this->elements = [];
    }

    /**
     * {@inheritDoc}
     */
    #[\Override]
    public function removeElement(mixed $element): bool
    {
        $key = array_search($element, $this->elements, true);

        if ($key === false) {
            return false;
        }

        unset($this->elements[$key]);

        return true;
    }

    /**
     * {@inheritDoc}
     */
    #[\Override]
    public function first(): mixed
    {
        return reset($this->elements);
    }

    /**
     * {@inheritDoc}
     */
    #[\Override]
    public function last(): mixed
    {
        return end($this->elements);
    }

    /**
     * {@inheritDoc}
     */
    #[\Override]
    public function key(): int|string|null
    {
        return key($this->elements);
    }

    /**
     * {@inheritDoc}
     */
    #[\Override]
    public function current(): mixed
    {
        return current($this->elements);
    }

    /**
     * {@inheritDoc}
     */
    #[\Override]
    public function next(): mixed
    {
        return next($this->elements);
    }

    /**
     * {@inheritDoc}
     */
    #[\Override]
    public function slice(int $offset, ?int $length = null): array
    {
        return array_slice($this->elements, $offset, $length, true);
    }

    /**
     * {@inheritDoc}
     */
    #[\Override]
    public function exists(Closure $func): bool
    {
        return array_any($this->elements, static fn($element, $key) => $func($key, $element));
    }

    /**
     * {@inheritDoc}
     */
    #[\Override]
    public function partition(Closure $func): array
    {
        $matches = $noMatches = [];

        foreach ($this->elements as $key => $element) {
            if ($func($key, $element)) {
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
     * {@inheritDoc}
     */
    #[\Override]
    public function testForAll(Closure $func): bool
    {
        return array_all($this->elements, static fn($element, $key) => $func($key, $element));
    }

    /**
     * {@inheritDoc}
     *
     * @phpstan-param TMaybeContained $element
     *
     * @return string|int|false
     * @phpstan-return (TMaybeContained is T ? TKey|false : false)
     *
     * @template TMaybeContained
     */
    #[\Override]
    public function indexOf(mixed $element): string|int|bool
    {
        return array_search($element, $this->elements, true);
    }

    /**
     * {@inheritDoc}
     */
    #[\Override]
    public function findFirst(Closure $func): mixed
    {
        return array_find($this->elements, static fn($element, $key) => $func($key, $element));
    }

    /**
     * {@inheritDoc}
     */
    #[\Override]
    public function reduce(Closure $func, mixed $initial = null): mixed
    {
        return array_reduce($this->elements, $func, $initial);
    }

    /**
     * Collapse the collection of items into a single array.
     *
     *
     * @return static
     * @phpstan-return static<int,T>
     */
    public function collapse(): static
    {
        return $this->createFrom(Arr::collapse($this->elements));
    }

    /**
     * Push an element onto the beginning of the collection.
     *
     * @param T $value
     * @param TKey|float|bool|UnitEnum|null $key
     * @return static
     */
    public function prepend(mixed $value, $key = null): static
    {
        $this->elements = func_num_args() === 1
            ? Arr::prepend($this->elements, $value)
            : Arr::prepend($this->elements, $value, Arr::toKey($key));

        return $this;
    }


    /**
     * Push one or more elements onto the end of the collection.
     *
     * @param T ...$values
     * @return static
     */
    public function push(...$values): static
    {
        foreach ($values as $value) {
            $this->elements[] = $value;
        }

        return $this;
    }

    /**
     * Reverse elements order.
     *
     * @return static
     */
    public function reverse(): static
    {
        return $this->createFrom(array_reverse($this->elements, true));
    }

    /**
     * Chunk the collection into chunks of the given size.
     *
     * @param int $size
     *
     * @return static<int, static>
     */
    public function chunk(int $size): static
    {
        if ($size <= 0) {
            throw new InvalidParamException("Chunk size must be a positive integer, $size given", 'size');
        }

        $chunks = [];

        foreach (array_chunk($this->elements, $size, true) as $chunk) {
            $chunks[] = $this->createFrom($chunk);
        }

        return $this->createFrom($chunks);
    }

    #[\Override]
    public function clone(): static
    {
        return $this->createFrom($this);
    }

    /**
     * Push all the given items onto the collection.
     *
     * @param iterable<array-key, T> $source
     */
    #[\Override]
    public function concat(iterable $source): static
    {
        $result = $this->clone();

        foreach ($source as $item) {
            $result->push($item);
        }

        return $result;
    }

    /**
     * Sort through each item with a callback.
     *
     * @param (callable(T, T): int)|null|int $func
     *
     * @return static
     */
    public function sort(callable|int|null $func = null): static
    {
        if (is_callable($func)) {
            $items = $this->elements;
            uasort($items, $func);

            return $this->createFrom($items);
        }

        $marks = array_map(Arr::sortable(...), $this->elements);
        asort($marks, $func ?? SORT_REGULAR);

        return $this->createFrom(array_replace($marks, $this->elements));
    }

    /**
     * Sort items in descending order.
     *
     * @param int $options
     * @return static
     */
    public function sortDesc(int $options = SORT_REGULAR): static
    {
        $marks = array_map(Arr::sortable(...), $this->elements);
        arsort($marks, $options);

        return $this->createFrom(array_replace($marks, $this->elements));
    }

    /**
     * Sort the collection using the given callback, field or several of them. Enums go by their values.
     *
     * A callback on its own returns the value to sort by. In a list a callback compares two elements,
     * and a field or a callback may have a direction: `['name', ['price', 'desc']]`. That is a boolean
     * (true for ascending), `asc` or `desc`, `SORT_ASC` or `SORT_DESC`, or a case of the `SortDirection`
     * enum of PHP 8.6.
     *
     * An array of strings is never called: it lists fields or, inside of a list, is a field with a direction
     * or a path. A static method goes in as `Foo::compare(...)`.
     *
     * @param SortComparisons|(callable(T, TKey): mixed)|string $callback
     * @param int $options Flags of {@see asort()}; several fields are always compared with `<=>`.
     * @param bool $descending With several fields: the direction of those that have none of their own.
     * @return static
     *
     * @throws InvalidParamException on an unknown direction
     */
    public function sortBy(array|string|callable $callback, int $options = SORT_REGULAR, bool $descending = false)
    {
        if (is_array($callback) && !self::isCallback($callback)) {
            if ($descending) {
                $callback = array_map(static fn($comparison) => self::parseComparison($comparison, false), $callback);
            }

            /** @var SortComparisons $callback a callback is ruled out above */
            return $this->sortByMany($callback);
        }

        $callback = $this->valueRetriever($callback);

        $results = [];

        // First we will loop through the items and get the comparator from a callback
        // function which we were given. Then, we will sort the returned values and
        // grab all the corresponding values for the sorted keys from this array.
        foreach ($this->elements as $key => $value) {
            $results[$key] = Arr::sortable($callback($value, $key));
        }

        $descending ? arsort($results, $options)
            : asort($results, $options);

        return $this->createFrom(array_replace($results, $this->elements));
    }

    /**
     * Splits an item of a sort list into a field or a comparator and whether its order is ascending.
     *
     * @return array{mixed, bool}
     */
    private static function parseComparison(mixed $comparison, bool $default = true): array
    {
        if (!is_array($comparison)) {
            return [
                $comparison,
                $default,
            ];
        }

        $direction = $comparison[1] ?? null;

        // PHP 8.5 does not have the SortDirection enum, hence the name of the case
        $name = $direction instanceof UnitEnum ? $direction->name : $direction;

        $ascending = match (is_string($name) ? strtolower($name) : $name) {
            true, SORT_ASC, 'asc', 'ascending' => true,
            false, SORT_DESC, 'desc', 'descending' => false,
            null => $default,
            default => null,
        };

        if ($ascending !== null) {
            return [
                $comparison[0],
                $ascending,
            ];
        }

        if (self::isCallback($comparison)) {
            return [
                $comparison,
                $default,
            ];
        }

        throw new InvalidParamException(
            'Unknown sort direction: ' . (is_scalar($name) ? var_export($name, true) : get_debug_type($name)),
            'callback'
        );
    }

    /**
     * Sort the collection using multiple comparisons.
     *
     * @param SortComparisons $comparisons
     * @return static
     */
    protected function sortByMany(array $comparisons = []): static
    {
        $items       = $this->elements;
        $comparisons = array_map(static fn($comparison) => self::parseComparison($comparison), $comparisons);

        uasort(
            $items,
            function ($a, $b) use ($comparisons) {
                /** @var string|int|array<string|int>|(Closure(T, T): mixed) $prop a field, its path or a callback */
                foreach ($comparisons as [$prop, $ascending]) {
                    $left  = $ascending ? $a : $b;
                    $right = $ascending ? $b : $a;

                    $result = self::isCallback($prop)
                        ? self::compareWith($prop, $left, $right)
                        : Arr::sortable(Arr::field($left, $prop)) <=> Arr::sortable(Arr::field($right, $prop));

                    if ($result !== 0) {
                        return $result;
                    }
                }

                return 0;
            }
        );

        return $this->createFrom($items);
    }

    /**
     * The sign of what a comparator returns: a tie may also be 0.0 or null, and 0.5 is not one.
     */
    private static function compareWith(callable $comparator, mixed $left, mixed $right): int
    {
        $result = $comparator($left, $right);

        // a bool only tells "greater" from the rest
        if ($result === false) {
            return $comparator($right, $left) === true ? -1 : 0;
        }

        return $result <=> 0;
    }

    /**
     * Get one or a specified number of items randomly from the collection.
     *
     * @param (callable(self<TKey, T>): int)|int|null $number
     * @param bool $preserveKeys
     *
     * @return static<int, T>|T
     *
     * @throws \InvalidArgumentException
     */
    #[\Override]
    public function random(callable|int|null $number = null, bool $preserveKeys = false): mixed
    {
        if ($number === null) {
            return Arr::random($this->elements);
        }

        if (is_callable($number)) {
            return $this->createFrom(Arr::random($this->elements, $number($this), $preserveKeys));
        }

        return $this->createFrom(Arr::random($this->elements, $number, $preserveKeys));
    }

    /**
     * Sort the collection keys.
     *
     * @param int $options
     * @param bool $descending
     * @return static
     */
    public function sortKeys(int $options = SORT_REGULAR, bool $descending = false): static
    {
        $items = $this->elements;

        $descending ? krsort($items, $options) : ksort($items, $options);

        return $this->createFrom($items);
    }

    /**
     * Whether an argument that may also name fields is a callback. `['Foo', 'bar']` is not, although PHP can
     * call it: names of fields often come from a request, and must not choose a method to run.
     *
     * @phpstan-assert-if-true callable $value
     */
    private static function isCallback(mixed $value): bool
    {
        return is_object(is_array($value) ? $value[0] ?? null : $value) && is_callable($value);
    }

    protected function useAsCallable(mixed $value): bool
    {
        return !is_string($value) && is_callable($value);
    }

    protected function valueRetriever(mixed $value): callable
    {
        if ($this->useAsCallable($value)) {
            return $value;
        }

        return static fn($item) => Arr::field($item, $value);
    }

    /**
     * Group an associative array by a field or using a callback.
     *
     * An array of strings is never called: it lists the fields to group by, one level for each. A static
     * method goes in as `Foo::bar(...)`.
     *
     * @param (callable(T, TKey): mixed)|array<string|string[]>|string $groupBy
     * @param bool $preserveKeys
     * @phpstan-return static<array-key, static<array-key, T>>
     * @return static<int|string, static<int|string, T>>
     */
    #[\Override]
    public function groupBy(callable|array|string $groupBy, bool $preserveKeys = false): static
    {
        if (is_array($groupBy) && !self::isCallback($groupBy)) {
            /** @var array<string|string[]> $nextGroups a callback is ruled out above */
            $nextGroups = $groupBy;
            $groupBy    = array_shift($nextGroups);
        }

        if (is_array($groupBy) && !self::isCallback($groupBy)) {
            /** @var string[] $path an array inside of the list */
            $path    = $groupBy;
            $groupBy = static fn($item) => Arr::field($item, $path);
        }

        $groupBy = $this->valueRetriever($groupBy);

        /** @var array<array-key, static<array-key, T>> $groups */
        $groups = [];

        foreach ($this->elements as $key => $value) {
            $groupKeys = $groupBy($value, $key);

            foreach (is_array($groupKeys) ? $groupKeys : [$groupKeys] as $groupKey) {
                $groupKey = Arr::toKey($groupKey);

                $groups[$groupKey] ??= $this->createFrom([]);
                $groups[$groupKey]->offsetSet($preserveKeys ? $key : null, $value);
            }
        }

        if (!empty($nextGroups)) {
            /** @var array<array-key, static<array-key, T>> $groups in fact one level deeper per nested field */
            $groups = array_map(static fn(self $group) => $group->groupBy($nextGroups, $preserveKeys), $groups);
        }

        return $this->createFrom($groups);
    }

    #[\Override]
    public function __toString(): string
    {
        return self::class . '@' . spl_object_id($this);
    }

    /**
     * Get the values of a given key, optionally keyed by another one.
     *
     * @param string|int|null $value
     * @param string|int|null $key
     *
     * @return static<array-key, mixed>
     */
    public function pluck(string|int|null $value, string|int|null $key = null): static
    {
        return $this->createFrom(Arr::pluck($this->elements, $value, $key));
    }

    /**
     * Sum the collection, optionally mapping each element first.
     *
     * What is not a number, a boolean included, counts as 0.
     *
     * @param (callable(T, TKey): (int|float))|string|null $callback
     */
    public function sum(callable|string|null $callback = null): int|float
    {
        $values = $this->resolveNumbers($callback);

        return array_sum($values);
    }

    /**
     * Average of the collection, or null when it is empty.
     *
     * What is not a number, a null or a boolean included, counts as 0. {@see self::median()} leaves it out.
     *
     * @param (callable(T, TKey): (int|float))|string|null $callback
     */
    public function avg(callable|string|null $callback = null): int|float|null
    {
        $values = $this->resolveNumbers($callback);

        return $values === [] ? null : array_sum($values) / count($values);
    }

    /**
     * Smallest value of the collection, or null when it is empty. Enums go by their values.
     *
     * @param (callable(T, TKey): mixed)|string|null $callback
     */
    public function min(callable|string|null $callback = null): mixed
    {
        $values = $this->resolveValues($callback);

        return $values === [] ? null : self::extreme($values, -1) ?? min($values);
    }

    /**
     * Largest value of the collection, or null when it is empty. Enums go by their values.
     *
     * @param (callable(T, TKey): mixed)|string|null $callback
     */
    public function max(callable|string|null $callback = null): mixed
    {
        $values = $this->resolveValues($callback);

        return $values === [] ? null : self::extreme($values, 1) ?? max($values);
    }

    /**
     * What min() and max() cannot find: the smallest (-1) or the largest (1) of values with enums among or
     * inside of them.
     *
     * @param non-empty-array<int, mixed> $values
     */
    private static function extreme(array $values, int $sign): mixed
    {
        if (!array_any($values, static fn($value) => $value instanceof UnitEnum || is_array($value))) {
            return null;
        }

        return array_reduce(
            $values,
            static fn($best, $value) => (Arr::sortable($best) <=> Arr::sortable($value)) === -$sign ? $value : $best,
            $values[0]
        );
    }

    /**
     * @param (callable(T, TKey): mixed)|string|null $callback
     *
     * @return array<int, int|float>
     */
    private function resolveNumbers(callable|string|null $callback): array
    {
        return array_map(static fn($value) => is_numeric($value) ? $value + 0 : 0, $this->resolveValues($callback));
    }

    /**
     * @param (callable(T, TKey): mixed)|string|null $callback
     *
     * @return array<int, mixed>
     */
    private function resolveValues(callable|string|null $callback): array
    {
        if ($callback === null) {
            return array_values($this->elements);
        }

        $retriever = $this->valueRetriever($callback);
        $result    = [];

        foreach ($this->elements as $key => $element) {
            $result[] = $retriever($element, $key);
        }

        return $result;
    }

    /**
     * Remove duplicate values. Keys of the first occurrence are preserved.
     *
     * @param (callable(T, TKey): mixed)|string|null $callback
     * @param bool $strict Compare types as well.
     *
     * @return static<TKey, T>
     */
    public function unique(callable|string|null $callback = null, bool $strict = false): static
    {
        $retriever = $callback === null ? null : $this->valueRetriever($callback);
        $seen      = [];
        $result    = [];

        foreach ($this->elements as $key => $element) {
            $marker = $retriever === null ? $element : $retriever($element, $key);

            if (in_array($marker, $seen, $strict)) {
                continue;
            }

            $seen[]       = $marker;
            $result[$key] = $element;
        }

        return $this->createFrom($result);
    }

    /**
     * Key the collection by a field or a callback.
     *
     * @param (callable(T, TKey): mixed)|string|int $keyBy
     *
     * @return static<array-key, T>
     */
    public function keyBy(callable|string|int $keyBy): static
    {
        return $this->createFrom(Arr::keyBy($this->elements, $keyBy));
    }

    /**
     * Flatten a multi-dimensional collection into a single level, nested collections included.
     *
     * @return static<int, mixed>
     */
    public function flatten(int|float $depth = INF): static
    {
        return $this->createFrom(Arr::flatten($this->elements, $depth));
    }

    /**
     * Reset the keys to a sequential range.
     *
     * @return static<int, T>
     */
    public function values(): static
    {
        return $this->createFrom(array_values($this->elements));
    }

    /**
     * Concatenate the elements, optionally plucking a field first.
     */
    public function implode(string $glue = '', string|int|null $field = null): string
    {
        $values = $field === null ? $this->elements : Arr::pluck($this->elements, $field);

        return implode(
            $glue,
            array_map(static fn($value) => (string)($value instanceof UnitEnum ? Arr::toKey($value) : $value), $values)
        );
    }

    /**
     * Pass the collection to the callback and return the collection.
     *
     * @param callable(static): mixed $callback
     */
    public function tap(callable $callback): static
    {
        $callback($this);

        return $this;
    }

    /**
     * Pass the collection to the callback and return its result.
     *
     * @template TPipe
     * @param callable(static): TPipe $callback
     *
     * @return TPipe
     */
    public function pipe(callable $callback): mixed
    {
        return $callback($this);
    }

    /**
     * Apply the callback when the value is truthy. The collection it returns, if any, is the result.
     *
     * @param callable(static, mixed): mixed $callback
     * @param null|callable(static, mixed): mixed $default
     */
    public function when(mixed $value, callable $callback, ?callable $default = null): static
    {
        if ($value) {
            return $callback($this, $value) ?? $this;
        }

        if ($default !== null) {
            return $default($this, $value) ?? $this;
        }

        return $this;
    }

    /**
     * Apply the callback when the value is falsy, and the default one otherwise. Both receive the value.
     *
     * @param callable(static, mixed): mixed $callback
     * @param null|callable(static, mixed): mixed $default
     */
    public function unless(mixed $value, callable $callback, ?callable $default = null): static
    {
        $callback = $value ? $default : $callback;

        return $callback === null ? $this : $callback($this, $value) ?? $this;
    }

    /**
     * Elements that are not present in the given items. Keys are preserved.
     *
     * @param iterable<array-key, T> $items
     *
     * @return static<TKey, T>
     */
    public function diff(iterable $items): static
    {
        $rest = array_diff(Arr::comparable($this->elements), Arr::comparable(self::valuesOf($items)));

        return $this->createFrom(array_intersect_key($this->elements, $rest));
    }

    /**
     * Elements that are also present in the given items. Keys are preserved.
     *
     * @param iterable<array-key, T> $items
     *
     * @return static<TKey, T>
     */
    public function intersect(iterable $items): static
    {
        $common = array_intersect(Arr::comparable($this->elements), Arr::comparable(self::valuesOf($items)));

        return $this->createFrom(array_intersect_key($this->elements, $common));
    }

    /**
     * The elements of an iterable whose keys do not matter: as keys of an array the repeated ones of
     * a generator would hide its elements.
     *
     * @param iterable<mixed> $items
     *
     * @return array<array-key, mixed>
     */
    private static function valuesOf(iterable $items): array
    {
        return is_array($items) || $items instanceof Arrayable
            ? Arr::toArray($items)
            : iterator_to_array($items, false);
    }

    /**
     * Take the first (or, for a negative value, the last) $limit elements.
     *
     * @return static<TKey, T>
     */
    public function take(int $limit): static
    {
        if ($limit < 0) {
            return $this->createFrom(array_slice($this->elements, $limit, null, true));
        }

        return $this->createFrom(array_slice($this->elements, 0, $limit, true));
    }

    /**
     * Skip the first $count elements.
     *
     * @return static<TKey, T>
     */
    public function skip(int $count): static
    {
        return $this->createFrom(array_slice($this->elements, $count, null, true));
    }

    /**
     * JSON representation of the collection.
     */
    public function toJson(int $options = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE): ?string
    {
        return Json::encode($this->elements, $options);
    }

    /**
     * The median value, or null when the collection is empty.
     *
     * @param (callable(T, TKey): mixed)|string|null $callback
     */
    public function median(callable|string|null $callback = null): int|float|null
    {
        $values = array_values(
            array_filter($this->resolveValues($callback), static fn($value) => is_numeric($value))
        );

        if ($values === []) {
            return null;
        }

        sort($values);
        $count  = count($values);
        $middle = (int)floor(($count - 1) / 2);

        return $count % 2 === 1
            ? $values[$middle] + 0
            : (($values[$middle] + $values[$middle + 1]) / 2);
    }

    /**
     * Swap keys and values.
     *
     * @throws InvalidParamException when an element has no sensible key form, like an array
     *
     * @return static<array-key, TKey>
     */
    public function flip(): static
    {
        $result = [];

        foreach ($this->elements as $key => $element) {
            $result[Arr::toKey($element)] = $key;
        }

        return $this->createFrom($result);
    }

    /**
     * Pair each element with the one at the same position in each of the given iterables.
     *
     * @param iterable<array-key, mixed> ...$items
     *
     * @return static<int, static<int, mixed>>
     */
    public function zip(iterable ...$items): static
    {
        $lists  = array_map(static fn($list) => array_values(self::valuesOf($list)), $items);
        $result = [];

        foreach (array_values($this->elements) as $index => $element) {
            $row = [$element];

            foreach ($lists as $list) {
                $row[] = $list[$index] ?? null;
            }

            $result[] = $this->createFrom($row);
        }

        return $this->createFrom($result);
    }

    /**
     * Whether the predicate holds for every element. True for an empty collection.
     *
     * @param callable(T, TKey): bool $callback
     */
    public function every(callable $callback): bool
    {
        return array_all($this->elements, $callback);
    }

    /**
     * Whether the predicate holds for at least one element.
     *
     * @param callable(T, TKey): bool $callback
     */
    public function some(callable $callback): bool
    {
        return array_any($this->elements, $callback);
    }

    /**
     * How many times each value - or each result of the callback - occurs.
     *
     * @param (callable(T, TKey): mixed)|string|null $callback
     *
     * @return static<array-key, int<1, max>>
     */
    public function countBy(callable|string|null $callback = null): static
    {
        $result = [];

        foreach ($this->resolveValues($callback) as $value) {
            $key          = Arr::toKey($value);
            $result[$key] = ($result[$key] ?? 0) + 1;
        }

        return $this->createFrom($result);
    }

    /**
     * A generator over the elements, for iterating without a second copy in memory.
     *
     * @return \Generator<TKey, T>
     */
    public function lazy(): \Generator
    {
        yield from $this->elements;
    }
}
