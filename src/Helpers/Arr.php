<?php

declare(strict_types=1);

namespace Php\Support\Helpers;

use ArrayAccess;
use ArrayObject;
use BackedEnum;
use Closure;
use JsonSerializable;
use Php\Support\Exceptions\InvalidArgumentException;
use Php\Support\Exceptions\InvalidParamException;
use Php\Support\Exceptions\RecursionException;
use Php\Support\Func;
use Php\Support\Interfaces\Arrayable;
use Php\Support\Interfaces\Jsonable;
use Php\Support\Structures\Collections\HashCollection;
use Php\Support\Structures\Collections\ReadableCollection;
use Random\Randomizer;
use SimpleXMLElement;
use Stringable;
use Traversable;
use UnitEnum;

use function array_diff_assoc;
use function array_last;
use function array_merge;
use function array_push;
use function array_rand;
use function array_search;
use function array_shift;
use function array_unique;
use function array_unshift;
use function array_values;
use function explode;
use function func_num_args;
use function is_array;
use function is_int;
use function is_numeric;
use function is_object;
use function str_contains;
use function str_replace;

/**
 * Array helpers.
 *
 * Every method is static, so the generic parameters live on the methods: a @template on the class
 * only ever binds for an instance, which this class never has.
 */
class Arr
{
    /**
     * Collapse an array of arrays, collections and other iterables into a single array.
     *
     * An element of any other type is skipped.
     *
     * @template TKey of array-key
     * @template T
     * @param iterable<TKey,T> $array
     * @return array<T>
     */
    public static function collapse(iterable $array): array
    {
        $results = [];

        foreach ($array as $values) {
            if (is_iterable($values)) {
                $results[] = $values instanceof ReadableCollection ? $values->all() : self::toArray($values);
            }
        }

        return array_merge([], ...$results);
    }

    /**
     * Remove one element from array by value
     *
     * @template T
     * @param array<T> $array
     * @param mixed $val If $val is a string, the comparison is done in a case-sensitive manner.
     * @param bool $reindex
     * @param bool $strict Compare types as well. Loose by default for backward compatibility,
     *                     which means removeByValue(['1'], 1) removes the string '1'.
     *
     * @return string|int|null Index of removed element or null if it don't exist
     */
    public static function removeByValue(
        array &$array,
        mixed $val,
        bool $reindex = false,
        bool $strict = false
    ): string|int|null {
        $key = array_search($val, $array, $strict);

        if ($key === false) {
            return null;
        }

        unset($array[$key]);

        if ($reindex) {
            $array = array_values($array);
        }

        return $key;
    }

    /**
     * Simple variable to array
     *
     * The input is mixed, so the element type cannot be carried through to the result.
     *
     * @param mixed $items
     *
     * @return array<array-key, mixed>
     */
    public static function toArray(mixed $items): array
    {
        if (is_array($items)) {
            return $items;
        }

        if ($items instanceof Arrayable) {
            return $items->toArray();
        }

        if ($items instanceof Traversable) {
            return self::traversableToArray($items);
        }

        if ($items instanceof Jsonable) {
            $res = Json::decode($items->toJson());
            return is_array($res) ? $res : [];
        }

        if ($items instanceof JsonSerializable) {
            $data = $items->jsonSerialize();

            return match (true) {
                $data === $items => Func::publicProperties($items),
                is_object($data) => self::toArray($data),
                default => (array)$data,
            };
        }

        return is_object($items) ? self::fieldsOf($items) : (array)$items;
    }

    /**
     * The public fields of an object as a cast to an array gives them: with those of a date, which are not
     * declared, and with a closure wrapped. The cast also yields the other fields, under names that start
     * with a null byte.
     *
     * @internal
     *
     * @return array<array-key, mixed>
     */
    public static function fieldsOf(object $object): array
    {
        return array_filter(
            (array)$object,
            static fn(int|string $name) => !str_starts_with((string)$name, "\0"),
            ARRAY_FILTER_USE_KEY
        );
    }

    /**
     * iterator_to_array() that keeps every element: generators repeat their integer keys as soon as
     * they are joined with `yield from`, and the later element would replace the earlier one.
     *
     * @param Traversable<mixed, mixed> $items
     *
     * @return array<array-key, mixed>
     */
    private static function traversableToArray(Traversable $items): array
    {
        // it iterates over repeated tags under the same key; the cast collects them into a list. Of
        // a selection of several elements, `$xml->item`, it takes the first one, as json_encode() does
        if ($items instanceof SimpleXMLElement) {
            return (array)$items;
        }

        $result = [];

        foreach ($items as $key => $value) {
            $key = self::toKey($key);

            if (is_int($key) && array_key_exists($key, $result)) {
                $result[] = $value;
            } else {
                $result[$key] = $value;
            }
        }

        return $result;
    }

    /**
     * Nested variable data to array
     *
     * An enum becomes its value (a pure one its name) unless it has an array or JSON form of its own,
     * a date the same fields json_encode() writes. Nested values
     * are walked by the method itself: an override is not called for them.
     *
     * @param mixed $items
     *
     * @return array|mixed|null
     * @throws RecursionException when an object or an array contains itself
     * @throws InvalidParamException when an iterator yields a key an array cannot have
     */
    public static function dataToArray(mixed $items): mixed
    {
        return (new DataConverter())->convert($items);
    }

    private static function enumValue(UnitEnum $enum): int|string
    {
        return $enum instanceof BackedEnum ? $enum->value : $enum->name;
    }

    /**
     * Turns the value of a field into an array key, for grouping and indexing by it.
     *
     * PHP would do most of this itself, but not without damage: null and fractions are deprecated as
     * offsets, a fraction is truncated into its neighbour's key, and an enum is a TypeError.
     *
     * @internal
     *
     * @throws InvalidParamException when the value has no sensible key form
     */
    public static function toKey(mixed $value): int|string
    {
        return match (true) {
            is_int($value), is_string($value) => $value,
            $value === null => '',
            is_bool($value) => (int)$value,
            is_float($value) => Number::isInteger($value) ? (int)$value : self::numberLiteral($value),
            $value instanceof UnitEnum => self::enumValue($value),
            $value instanceof Stringable => (string)$value,
            default => throw new InvalidParamException(
                sprintf('A value of type %s cannot be used as an array key', get_debug_type($value)),
                'value'
            ),
        };
    }

    /**
     * A copy that is safe to write to: assigning to an element that is a reference, such as
     * `foreach ($rows as &$row)` leaves behind, would change the array it has come from.
     *
     * @internal
     *
     * @template TKey of array-key
     * @template T
     * @param array<TKey, T> $items
     *
     * @return array<TKey, T>
     */
    public static function withoutReferences(array $items): array
    {
        $result = [];

        foreach ($items as $key => $item) {
            $result[$key] = $item;
        }

        return $result;
    }

    /**
     * The value to order an element by: PHP considers any enum both greater and less than another one.
     *
     * @internal
     */
    public static function sortable(mixed $value): mixed
    {
        return match (true) {
            $value instanceof UnitEnum => self::enumValue($value),
            // `[$row['status'], $row['id']]` is the usual way to sort by two values
            is_array($value) => array_map(self::sortable(...), $value),
            default => $value,
        };
    }

    /**
     * @template TKey of array-key
     * @template T
     * @param array<TKey, T> $res array to be merged to
     * @param array<TKey, T> $b array to be merged from
     * @param bool $replaceArray What to do with an array under a string key both arrays have: take the one
     *                           from $b, or merge the two in the same way. Values under integer keys
     *                           that are taken are appended.
     *
     * @return array<TKey|int, T|array<mixed>> the merged array (the original arrays are not changed.)
     */
    public static function merge(array $res, array $b, bool $replaceArray = true): array
    {
        $res = self::withoutReferences($res);

        foreach ($b as $key => $val) {
            if (is_int($key)) {
                if (array_key_exists($key, $res)) {
                    $res[] = $val;
                } else {
                    $res[$key] = $val;
                }
            } else {
                if (is_array($val) && isset($res[$key]) && is_array($res[$key])) {
                    $res[$key] = ($replaceArray ? $val : self::merge($res[$key], $val, $replaceArray));
                } else {
                    $res[$key] = $val;
                }
            }
        }

        return $res;
    }

    /**
     * Changes PHP array to default Postgres array format.
     *
     * String keys are dropped, see {@see self::toIndexedArray()}.
     * Elements are quoted only when the PostgreSQL array literal syntax requires it: empty strings,
     * the literal `NULL` and values containing `{`, `}`, `,`, `"`, a backslash or whitespace.
     *
     * @template TKey of array-key
     * @template T
     * @param array<TKey, T> $array
     *
     * @return string
     */
    public static function toPostgresArray(array $array): string
    {
        return self::toPostgresArrayLiteral(self::toIndexedArray($array));
    }

    /**
     * @param array<int, mixed> $array
     */
    private static function toPostgresArrayLiteral(array $array): string
    {
        $parts = [];

        foreach ($array as $value) {
            $parts[] = self::toPostgresArrayElement($value);
        }

        return '{' . implode(',', $parts) . '}';
    }

    private static function toPostgresArrayElement(mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (is_int($value) || is_float($value)) {
            return self::numberLiteral($value);
        }

        if (is_array($value) || $value instanceof Arrayable || $value instanceof Traversable) {
            return self::toPostgresArrayLiteral(self::toIndexedArray(self::toArray($value)));
        }

        if ($value instanceof UnitEnum) {
            return self::toPostgresArrayElement(self::enumValue($value));
        }

        return self::quotePostgresValue((string)$value);
    }

    /**
     * The shortest literal that reads back as the same number.
     *
     * A plain cast rounds to the `precision` ini setting - 14 digits by default, while a float
     * holds up to 17 - so 123456789012.345 would be stored as 123456789012.35. NAN is spelled out
     * because casting it raises a warning since PHP 8.5.
     */
    private static function numberLiteral(int|float $value): string
    {
        if (is_float($value) && is_nan($value)) {
            return 'NaN';
        }

        if (is_float($value) && is_finite($value)) {
            foreach ([15, 16, 17] as $digits) {
                $literal = sprintf("%.{$digits}H", $value);

                if ((float)$literal === $value) {
                    return $literal;
                }
            }
        }

        return (string)$value;
    }

    /**
     * Wraps a value into double quotes when the PostgreSQL array literal syntax requires it.
     */
    private static function quotePostgresValue(string $value): string
    {
        if ($value !== '' && strcasecmp($value, 'NULL') !== 0 && !preg_match('/[{},"\\\\\\s]/', $value)) {
            return $value;
        }

        return '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], $value) . '"';
    }

    /**
     * @param array<array-key, int|float> $array Exactly two coordinates: [x, y]
     * @return ?string
     */
    public static function toPostgresPoint(array $array): ?string
    {
        if (count($array) !== 2) {
            return null;
        }

        return '(' . implode(',', array_map(self::numberLiteral(...), $array)) . ')';
    }

    /**
     * Remove named keys from arrays
     *
     * @param array<array-key, mixed> $array
     *
     * @return list<mixed>
     */
    public static function toIndexedArray(array $array): array
    {
        return array_map(
            static fn($value) => is_array($value) ? static::toIndexedArray($value) : $value,
            array_values($array)
        );
    }

    /**
     * Load from PG array to PHP array
     *
     * Numbers become int or float. An integer literal an int cannot hold unchanged - too large, or
     * with leading zeros - stays a string.
     *
     * @param string|null $s
     * @param int $start
     * @param ?int $end
     * @param array{string,string} $braces
     *
     * @return array<int, mixed>
     *
     * @throws InvalidParamException on a literal that is cut off or malformed
     */
    public static function fromPostgresArrayWithBraces(
        ?string $s,
        int $start = 0,
        ?int &$end = null,
        array $braces = [
            '{',
            '}',
        ]
    ): array {
        return empty($s) || $s[0] !== $braces[0] ? [] : self::parsePostgresArray($s, $start, $end, $braces);
    }

    /**
     * @param array{string,string} $braces
     *
     * @return array<int, mixed>
     */
    private static function parsePostgresArray(
        string $s,
        int $start,
        ?int &$end,
        array $braces,
        int $depth = 1
    ): array {
        // far more than the 6 dimensions of PostgreSQL, and still little memory
        if ($depth > 512) {
            throw new InvalidParamException('Malformed array literal: more than 512 levels', 's');
        }

        [
            $braceOpen,
            $braceClose,
        ] = $braces;

        // PostgreSQL quotes with `"` only: an apostrophe is a part of the text, as in {it's}.
        // Other braces belong to other notations, ['a','b'] for one, where it is a quote as well.
        $quotes = $braceOpen === '{' ? '"' : '"\'';

        $return   = [];
        $string   = false;
        $quote    = '';
        $hasValue = false;
        $len      = strlen($s);
        $v        = '';

        for ($i = $start + 1; $i < $len; $i++) {
            $ch = $s[$i];

            if ($string) {
                if ($ch === '\\' && $i + 1 < $len) {
                    $v .= $s[++$i];
                    continue;
                }

                if ($ch === $quote) {
                    $string = false;
                    continue;
                }

                $v .= $ch;
                continue;
            }

            if ($ch === $braceClose) {
                if ($hasValue || $return !== []) {
                    $return[] = $v;
                }
                $end = $i;

                return array_map(
                    static fn($item) => is_string($item) ? self::castPostgresNumber($item) : $item,
                    $return
                );
            }

            if ($ch === $braceOpen && is_string($v) && trim($v) === '') {
                $v        = self::parsePostgresArray($s, $i, $i, $braces, $depth + 1);
                $hasValue = true;
                continue;
            }

            if ($ch === ',') {
                $return[] = $v;
                $v        = '';
                $hasValue = false;
                continue;
            }

            // only spaces may stand next to a nested array
            if (is_array($v) && ctype_space($ch)) {
                continue;
            }

            if (is_array($v) || $ch === $braceOpen) {
                throw new InvalidParamException("Malformed array literal: unexpected text at offset $i", 's');
            }

            if (str_contains($quotes, $ch)) {
                $string   = true;
                $quote    = $ch;
                $hasValue = true;
                continue;
            }

            $v       .= $ch;
            $hasValue = true;
        }

        throw new InvalidParamException("Malformed array literal: '$braceClose' is missing", 's');
    }

    private static function castPostgresNumber(string $value): int|float|string
    {
        if (!is_numeric($value)) {
            return $value;
        }

        if ((string)(int)$value === $value) {
            return (int)$value;
        }

        return preg_match('/^-?\d{2,}$/D', $value) ? $value : (float)$value;
    }

    /**
     * @param string|null $s
     * @param int $start
     * @param ?int $end
     *
     * @return array<int, mixed>
     *
     * @throws InvalidParamException on a literal that is cut off or malformed
     */
    public static function fromPostgresArray(?string $s, int $start = 0, ?int &$end = null): array
    {
        // PostgreSQL writes the bounds when they do not start from 1: [0:1]={10,20}
        if ($s === null || $start !== 0 || !preg_match('/^(?:\[[-+]?\d+:[-+]?\d+\])+=(?=\{)/', $s, $bounds)) {
            return static::fromPostgresArrayWithBraces($s, $start, $end);
        }

        $offset = strlen($bounds[0]);
        $end    = null;
        $result = static::fromPostgresArrayWithBraces(substr($s, $offset), 0, $end);
        $end    = $end === null ? null : $end + $offset;

        return $result;
    }

    /**
     * Parses a PostgreSQL point literal `(x,y)`.
     *
     * Returns `null` for anything that is not a well-formed point.
     *
     * @param ?string $value
     *
     * @return ?array{float,float}
     */
    public static function fromPostgresPoint(?string $value): ?array
    {
        if ($value === null || $value === '') {
            return null;
        }

        $number = '[-+]?\\d*\\.?\\d+(?:e[-+]?\\d+)?|[-+]?inf(?:inity)?|nan';

        if (!preg_match('/^\\(\\s*(' . $number . ')\\s*,\\s*(' . $number . ')\\s*\\)$/i', $value, $m)) {
            return null;
        }

        $toFloat = static fn(string $literal): float => match (strtolower(ltrim($literal, '+'))) {
            'inf', 'infinity' => INF,
            '-inf', '-infinity' => -INF,
            'nan' => NAN,
            default => (float)$literal,
        };

        return [
            $toFloat($m[1]),
            $toFloat($m[2]),
        ];
    }

    /**
     * Get an item from an array using "dot" notation.
     *
     * @param mixed $array
     * @param string|int|null $key
     * @param mixed $default
     * @param non-empty-string $separator
     */
    public static function get(
        mixed $array,
        string|int|null $key,
        mixed $default = null,
        string $separator = '.'
    ): mixed {
        if (!static::accessible($array)) {
            return Func::value($default);
        }

        if ($key === null) {
            return $array;
        }

        if (static::exists($array, $key)) {
            return $array[$key];
        }

        if (is_int($key) || !str_contains($key, $separator)) {
            return $array[$key] ?? Func::value($default);
        }

        foreach (explode($separator, $key) as $segment) {
            if (static::accessible($array) && static::exists($array, $segment)) {
                $array = $array[$segment];
            } else {
                return Func::value($default);
            }
        }

        return $array;
    }

    /**
     * Determine whether the given value is array accessible.
     *
     * @param mixed $value
     *
     * @return bool
     */
    public static function accessible(mixed $value): bool
    {
        return is_array($value) || $value instanceof ArrayAccess;
    }

    /**
     * Determine if the given key exists in the provided array.
     *
     * @template TKey of array-key
     * @template T
     * @param ArrayAccess<TKey, T>|array<TKey, T> $array
     * @param string|int $key
     *
     * @return bool
     */
    public static function exists(ArrayAccess|array $array, string|int $key): bool
    {
        if ($array instanceof ArrayAccess) {
            return $array->offsetExists($key);
        }

        return array_key_exists($key, $array);
    }

    /**
     * Check if an item or items exist in an array using "dot" notation.
     *
     * @template TKey of array-key
     * @template T
     * @param ArrayAccess<TKey,T>|array<TKey,T> $array
     * @param string|array<string|int> $keys
     * @param non-empty-string $separator
     * @return bool
     */
    public static function has(ArrayAccess|array $array, string|array $keys, string $separator = '.'): bool
    {
        $keys = (array)$keys;

        if (!$array || $keys === []) {
            return false;
        }

        foreach ($keys as $key) {
            $subKeyArray = $array;

            if (static::exists($array, $key)) {
                continue;
            }

            foreach (explode($separator, (string)$key) as $segment) {
                if (static::accessible($subKeyArray) && static::exists($subKeyArray, $segment)) {
                    $subKeyArray = $subKeyArray[$segment];
                } else {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Set an array item to a given value using "dot" notation.
     *
     * Like get(), it prefers an exact top-level key to a path and goes into nested ArrayAccess objects;
     * anything else in the way of the path is replaced by an array.
     *
     * @param array<array-key, mixed>|ArrayObject<array-key, mixed> $array
     * @param-out array<array-key, mixed>|ArrayObject<array-key, mixed> $array
     * @param string $key
     * @param mixed $value
     * @param non-empty-string $separator
     * @return array<array-key, mixed>|ArrayObject<array-key, mixed> The whole array, not the leaf
     */
    public static function set(
        array|ArrayObject &$array,
        string $key,
        mixed $value,
        string $separator = '.'
    ): array|ArrayObject {
        if (static::exists($array, $key)) {
            $array[$key] = $value;

            return $array;
        }

        $path = explode($separator, $key);

        if (is_array($array)) {
            self::setInArray($array, $path, $value);
        } else {
            self::setInObject($array, $path, $value);
        }

        return $array;
    }

    /**
     * @param array<array-key, mixed> $target
     * @param non-empty-list<string> $path
     */
    private static function setInArray(array &$target, array $path, mixed $value): void
    {
        $key = array_shift($path);

        if ($path === []) {
            $target[$key] = $value;

            return;
        }

        $child = $target[$key] ?? null;

        if ($child instanceof ArrayAccess) {
            self::setInObject($child, $path, $value);

            return;
        }

        if (!is_array($child)) {
            $target[$key] = [];
        }

        // drops the second reference to the nested array, which would make PHP copy it on write
        unset($child);

        self::setInArray($target[$key], $path, $value);
    }

    /**
     * @param ArrayAccess<array-key, mixed> $target
     * @param non-empty-list<string> $path
     */
    private static function setInObject(ArrayAccess $target, array $path, mixed $value): void
    {
        $key = array_shift($path);

        if ($path === []) {
            $target[$key] = $value;

            return;
        }

        $child = $target[$key] ?? null;

        if ($child instanceof ArrayAccess) {
            self::setInObject($child, $path, $value);

            return;
        }

        // an object hands out a copy of a nested array, so the changed copy has to be put back
        $child = is_array($child) ? $child : [];
        self::setInArray($child, $path, $value);
        $target[$key] = $child;
    }

    /**
     * Remove one or many array items from a given array using "dot" notation.
     *
     * @param array<array-key, mixed>|ArrayObject<array-key, mixed> $array
     * @param array<string|int>|string $keys
     * @param non-empty-string $separator
     *
     * @return void
     */
    public static function remove(array|ArrayObject &$array, array|string $keys, string $separator = '.'): void
    {
        foreach ((array)$keys as $key) {
            // if the exact key exists in the top-level, remove it
            if (static::exists($array, $key)) {
                unset($array[$key]);

                continue;
            }

            $path = explode($separator, (string)$key);

            if (is_array($array)) {
                self::removeFromArray($array, $path);
            } else {
                self::removeFromObject($array, $path);
            }
        }
    }

    /**
     * @param array<array-key, mixed> $target
     * @param non-empty-list<string> $path
     *
     * @return bool Whether there was anything to remove
     */
    private static function removeFromArray(array &$target, array $path): bool
    {
        $key = array_shift($path);

        if (!array_key_exists($key, $target)) {
            return false;
        }

        if ($path === []) {
            unset($target[$key]);

            return true;
        }

        return match (true) {
            is_array($target[$key]) => self::removeFromArray($target[$key], $path),
            $target[$key] instanceof ArrayAccess => self::removeFromObject($target[$key], $path),
            default => false,
        };
    }

    /**
     * Leaves the object alone when there is nothing to remove: it may well be a read-only one.
     *
     * @param ArrayAccess<array-key, mixed> $target
     * @param non-empty-list<string> $path
     *
     * @return bool Whether there was anything to remove
     */
    private static function removeFromObject(ArrayAccess $target, array $path): bool
    {
        $key = array_shift($path);

        if (!static::exists($target, $key)) {
            return false;
        }

        if ($path === []) {
            unset($target[$key]);

            return true;
        }

        $child = $target[$key];

        if ($child instanceof ArrayAccess) {
            return self::removeFromObject($child, $path);
        }

        if (!is_array($child) || !self::removeFromArray($child, $path)) {
            return false;
        }

        // see setInObject()
        $target[$key] = $child;

        return true;
    }

    /**
     * Replace templates into array
     * Key = search value
     * Value = replace value
     *
     * @template TKey of array-key
     * @template T
     * @param array<TKey, T> $array
     * @param array<string, string> $replace
     *
     * @return array<TKey, T>
     */
    public static function replaceByTemplate(array $array, array $replace): array
    {
        return array_map(static fn($item) => self::itemReplaceByTemplate($item, $replace), $array);
    }

    /**
     * Replace templates into item
     *
     * @param mixed $item
     * @param array<string, string> $replace
     *
     * @return string|string[]|mixed
     */
    private static function itemReplaceByTemplate(mixed $item, array $replace): mixed
    {
        if (is_array($item)) {
            return self::replaceByTemplate($item, $replace);
        }

        if (is_string($item)) {
            return Str::replaceByTemplate($item, $replace);
        }

        return $item;
    }

    /**
     * Find duplicates into an array
     *
     * @template TKey of array-key
     * @template T
     * @param array<TKey, T> $array
     *
     * @return array<TKey, T>
     */
    public static function duplicates(array $array): array
    {
        $items = self::comparable($array);

        return array_intersect_key($array, array_unique(array_diff_assoc($items, array_unique($items))));
    }

    /**
     * array_diff(), array_unique() and the like compare elements as strings. An enum or an object cannot
     * become one, and an array becomes the same `Array` whatever it holds: they get marks instead.
     * Objects are compared by identity, unless they have a string form.
     *
     * @internal
     *
     * @param array<array-key, mixed> $items
     *
     * @return array<array-key, mixed>
     */
    public static function comparable(array $items): array
    {
        return array_map(
            static fn($item) => is_string($item) || is_int($item) ? $item : self::comparisonMark($item),
            $items
        );
    }

    private static function comparisonMark(mixed $item, int $depth = 0): mixed
    {
        if (!is_array($item)) {
            return match (true) {
                $item instanceof UnitEnum => "\0" . $item::class . "\0" . $item->name,
                is_object($item) && !$item instanceof Stringable => "\0" . $item::class . "\0" . spl_object_id($item),
                // a cast raises a warning since PHP 8.5
                is_float($item) && is_nan($item) => 'NAN',
                default => $item,
            };
        }

        if ($depth > 512) {
            throw new RecursionException('Recursion detected: an array contains itself');
        }

        // `==` does not care about the order of keys either
        ksort($item, SORT_STRING);

        $marks = "\0[";

        foreach ($item as $key => $value) {
            $mark   = (string)self::comparisonMark($value, $depth + 1);
            $marks .= strlen((string)$key) . ':' . $key . strlen($mark) . ':' . $mark;
        }

        return $marks;
    }

    /**
     * Fill a keyed array by values from another array
     *
     * @template TKey of array-key
     * @template T
     * @param array<TKey|float|bool|null|UnitEnum|Stringable> $keys
     * @param array<T> $values
     *
     * @return array<array-key, T|null>
     */
    public static function fillKeysByValues(array $keys, array $values): array
    {
        $result = [];
        $values = array_values($values);

        foreach (array_values($keys) as $index => $keyName) {
            $result[self::toKey($keyName)] = $values[$index] ?? null;
        }

        return $result;
    }

    /**
     * Push an item onto the beginning of an array.
     *
     * @template TKey of array-key
     * @template T
     * @template TValue
     * @param array<TKey, T> $array
     * @param TValue $value
     * @param string|int|null $key
     * @return array<array-key, T|TValue>
     */
    public static function prepend(array $array, mixed $value, string|int|null $key = null): array
    {
        if (func_num_args() === 2) {
            array_unshift($array, $value);
        } else {
            $array = [self::toKey($key) => $value] + $array;
        }

        return $array;
    }

    /**
     * Get one or a specified number of random values from an array.
     *
     * @template TKey of array-key
     * @template T
     * @param array<TKey, T> $array
     * @param int|null $number
     * @param bool $preserveKeys
     * @return T[]|array<TKey, T>
     *
     * @throws InvalidArgumentException
     */
    public static function random(array $array, ?int $number = null, bool $preserveKeys = false): mixed
    {
        $requested = $number ?? 1;

        $count = count($array);

        if ($requested > $count) {
            throw new InvalidArgumentException(
                "You requested {$requested} items, but there are only {$count} items available."
            );
        }

        if ($number === 0) {
            return [];
        }

        if ($number === null) {
            return $array[array_rand($array)];
        }

        $keys = array_rand($array, $number);

        $results = [];

        if ($preserveKeys) {
            foreach ((array)$keys as $key) {
                $results[$key] = $array[$key];
            }
        } else {
            foreach ((array)$keys as $key) {
                $results[] = $array[$key];
            }
        }

        return $results;
    }

    /**
     * @template TKey of array-key
     * @template T
     * @template U
     * @param array<TKey, T> $elements
     * @param Closure $func
     * @phpstan-param Closure(T, TKey): U $func
     * @return array<TKey, U>
     */
    public static function map(array $elements, Closure $func): array
    {
        $keys = array_keys($elements);
        $map  = array_map($func, $elements, $keys);

        return array_combine($keys, $map);
    }

    /**
     * Get a subset of the items, keeping only the given keys.
     *
     * @template TKey of array-key
     * @template T
     * @param array<TKey, T> $array
     * @param string[]|int[]|string|int $keys
     *
     * @return array<TKey, T>
     */
    public static function only(array $array, array|string|int $keys): array
    {
        return array_intersect_key($array, array_flip((array)$keys));
    }

    /**
     * Get all of the items except for those with the given keys.
     *
     * @template TKey of array-key
     * @template T
     * @param array<TKey, T> $array
     * @param string[]|int[]|string|int $keys
     *
     * @return array<TKey, T>
     */
    public static function except(array $array, array|string|int $keys): array
    {
        return array_diff_key($array, array_flip((array)$keys));
    }

    /**
     * Pluck an array of values from an array, optionally keyed by another field.
     *
     * Both `$value` and `$key` support the "dot" notation understood by {@see self::get()}.
     *
     * @template TKey of array-key
     * @template T
     * @param iterable<TKey, T> $array
     * @param string|int|null $value
     * @param string|int|null $key
     *
     * @return array<mixed>
     */
    public static function pluck(iterable $array, string|int|null $value, string|int|null $key = null): array
    {
        $results = [];

        foreach ($array as $item) {
            $itemValue = $value === null ? $item : self::field($item, $value);

            if ($key === null) {
                $results[] = $itemValue;
                continue;
            }

            $results[self::toKey(self::field($item, $key))] = $itemValue;
        }

        return $results;
    }

    /**
     * Reads a field of a row by name: an exact key wins over the "dot" path, as in {@see self::get()},
     * and the row may be an object. A path may also come as an array of its segments.
     *
     * @internal
     *
     * @param string|int|array<string|int|null>|null $name
     */
    public static function field(mixed $item, string|int|array|null $name): mixed
    {
        if ($name === null || is_array($name)) {
            return Func::dataGet($item, $name);
        }

        if (static::accessible($item) && static::exists($item, $name)) {
            return $item[$name];
        }

        // without a dot dataGet() looks for the same property itself
        return is_object($item) && str_contains((string)$name, '.') && Func::isReadable($item, (string)$name)
            ? $item->{$name}
            : Func::dataGet($item, $name);
    }

    /**
     * Return the first element passing a given truth test.
     *
     * @template TKey of array-key
     * @template T
     * @param iterable<TKey, T> $array
     * @param null|callable(T, TKey): bool $callback
     * @param mixed $default
     *
     * @return mixed
     */
    public static function first(iterable $array, ?callable $callback = null, mixed $default = null): mixed
    {
        foreach ($array as $key => $value) {
            if ($callback === null || $callback($value, $key)) {
                return $value;
            }
        }

        return Func::value($default);
    }

    /**
     * Return the last element passing a given truth test.
     *
     * @template TKey of array-key
     * @template T
     * @param array<TKey, T> $array
     * @param null|callable(T, TKey): bool $callback
     * @param mixed $default
     *
     * @return mixed
     */
    public static function last(array $array, ?callable $callback = null, mixed $default = null): mixed
    {
        if ($callback === null) {
            return $array === [] ? Func::value($default) : array_last($array);
        }

        return static::first(array_reverse($array, true), $callback, $default);
    }

    /**
     * Flatten a multi-dimensional array into a single level, nested collections included.
     *
     * @param iterable<mixed> $array
     * @param int|float $depth How many levels to flatten; INF for all of them, 0 or less for none.
     *
     * @return array<mixed>
     */
    public static function flatten(iterable $array, int|float $depth = INF): array
    {
        $result = [];

        foreach ($array as $item) {
            $nested = $item instanceof ReadableCollection || $item instanceof HashCollection ? $item->all() : $item;

            if (is_array($nested) && $depth >= 1) {
                array_push($result, ...static::flatten($nested, $depth - 1));
            } else {
                $result[] = $item;
            }
        }

        return $result;
    }

    /**
     * If the given value is not an array and not null, wrap it in one.
     *
     * @param mixed $value
     *
     * @return array<mixed>
     */
    public static function wrap(mixed $value): array
    {
        if ($value === null) {
            return [];
        }

        return is_array($value) ? $value : [$value];
    }

    /**
     * Flatten a nested array into a single level using the "dot" notation.
     *
     * @param array<mixed> $array
     * @param string $prepend
     * @param non-empty-string $separator
     *
     * @return array<string, mixed>
     */
    public static function dot(array $array, string $prepend = '', string $separator = '.'): array
    {
        $results = [];

        foreach ($array as $key => $value) {
            if (is_array($value) && $value !== []) {
                $results += static::dot($value, $prepend . $key . $separator, $separator);
                continue;
            }

            $results[$prepend . $key] = $value;
        }

        return $results;
    }

    /**
     * Expand a "dot" notated array back into a nested one. The inverse of {@see self::dot()}.
     *
     * @param array<string, mixed> $array
     * @param non-empty-string $separator
     *
     * @return array<mixed>
     */
    public static function undot(array $array, string $separator = '.'): array
    {
        $results = [];

        foreach ($array as $key => $value) {
            static::set($results, (string)$key, $value, $separator);
        }

        return $results;
    }

    /**
     * Key an array by a field or using a callback.
     *
     * A string is always a field name, even when a function with that name exists.
     *
     * @template TKey of array-key
     * @template T
     * @param iterable<TKey, T> $array
     * @param (callable(T, TKey): array-key)|string|int $keyBy
     *
     * @return array<array-key, T>
     */
    public static function keyBy(iterable $array, callable|string|int $keyBy): array
    {
        $results = [];

        foreach ($array as $key => $item) {
            $resolved = is_string($keyBy) || is_int($keyBy) ? self::field($item, $keyBy) : $keyBy($item, $key);

            $results[self::toKey($resolved)] = $item;
        }

        return $results;
    }

    /**
     * Filter the array using the given callback, preserving keys.
     *
     * @template TKey of array-key
     * @template T
     * @param array<TKey, T> $array
     * @param callable(T, TKey): bool $callback
     *
     * @return array<TKey, T>
     */
    public static function where(array $array, callable $callback): array
    {
        return array_filter($array, $callback, ARRAY_FILTER_USE_BOTH);
    }

    /**
     * Determine whether the array is associative, that is: not a list.
     *
     * @param array<mixed> $array
     */
    public static function isAssoc(array $array): bool
    {
        return !array_is_list($array);
    }

    /**
     * Determine whether the array is a list: sequential integer keys starting at 0.
     *
     * @param array<mixed> $array
     */
    public static function isList(array $array): bool
    {
        return array_is_list($array);
    }

    /**
     * Sort the array, and every nested array, by value - or by key for associative ones. Enums go by
     * their values.
     *
     * @param array<array-key, mixed> $array
     * @param int $options
     * @param bool $descending
     *
     * @return array<array-key, mixed>
     */
    public static function sortRecursive(array $array, int $options = SORT_REGULAR, bool $descending = false): array
    {
        $array = array_map(
            static fn($value) => is_array($value) ? static::sortRecursive($value, $options, $descending) : $value,
            $array
        );

        if (static::isAssoc($array)) {
            $descending ? krsort($array, $options) : ksort($array, $options);

            return $array;
        }

        $marks = array_map(self::sortable(...), $array);

        $descending ? arsort($marks, $options) : asort($marks, $options);

        return array_values(array_replace($marks, $array));
    }

    /**
     * Split the array into its keys and its values.
     *
     * @param array<array-key, mixed> $array
     *
     * @return array{array<int, array-key>, array<int, mixed>}
     */
    public static function divide(array $array): array
    {
        return [
            array_keys($array),
            array_values($array),
        ];
    }

    /**
     * Every combination of one element from each of the given arrays.
     *
     * @param array<array-key, mixed> ...$arrays
     *
     * @return array<int, array<int, mixed>>
     */
    public static function crossJoin(array ...$arrays): array
    {
        $results = [[]];

        foreach ($arrays as $array) {
            $append = [];

            foreach ($results as $product) {
                foreach ($array as $item) {
                    $product[] = $item;
                    $append[]  = $product;
                    array_pop($product);
                }
            }

            $results = $append;
        }

        return $results;
    }

    /**
     * Shuffle the array. Keys are not preserved.
     *
     * Uses the CSPRNG, unlike shuffle(), so the result is safe for drawing and sampling.
     *
     * @param array<array-key, mixed> $array
     *
     * @return array<int, mixed>
     */
    public static function shuffle(array $array): array
    {
        return new Randomizer()->shuffleArray($array);
    }

    /**
     * Drop the null values, preserving keys.
     *
     * @param array<array-key, mixed> $array
     *
     * @return array<array-key, mixed>
     */
    public static function whereNotNull(array $array): array
    {
        return array_filter($array, static fn($value) => $value !== null);
    }
}
