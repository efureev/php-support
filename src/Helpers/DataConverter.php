<?php

declare(strict_types=1);

namespace Php\Support\Helpers;

use DateInterval;
use DateTimeInterface;
use DateTimeZone;
use JsonSerializable;
use Php\Support\Exceptions\InvalidParamException;
use Php\Support\Exceptions\RecursionException;
use Php\Support\Interfaces\Arrayable;
use Php\Support\Interfaces\Jsonable;
use ReflectionReference;
use Traversable;
use UnitEnum;

use function get_object_vars;
use function is_array;
use function is_object;
use function spl_object_id;

/**
 * Turns nested objects into arrays, for {@see Arr::dataToArray()} and {@see Json::encode()}.
 *
 * An instance is good for one conversion at a time.
 *
 * @internal
 */
final class DataConverter
{
    /**
     * How many times in a row jsonSerialize() may return yet another JsonSerializable.
     */
    private const int MAX_HOPS = 512;

    /**
     * What is being converted right now: objects by id, arrays behind a reference by the id of that
     * reference. The objects and not just the ids: PHP reuses the id of a freed object, and
     * the temporaries jsonSerialize() returns would pass for a cycle.
     *
     * @var array<int|string, object>
     */
    private array $path = [];

    /**
     * Why the conversion has been given up, one of JSON_ERROR_*. It stays null when the exception comes
     * from the converted objects themselves.
     */
    public private(set) ?int $error = null;

    /**
     * @param int $maxDepth How deep arrays may be nested. Without a limit the conversion never ends when
     *                      each step creates new objects.
     */
    public function __construct(private readonly int $maxDepth = PHP_INT_MAX)
    {
    }

    /**
     * @throws RecursionException when an object or an array contains itself, or is nested too deep
     * @throws InvalidParamException when an iterator yields a key an array cannot have
     */
    public function convert(mixed $value): mixed
    {
        return $this->walk($value, 0);
    }

    private function walk(mixed $value, int $depth, int $hops = 0): mixed
    {
        if (is_array($value)) {
            return $this->walkArray($value, $depth + 1);
        }

        if (!is_object($value)) {
            return $value;
        }

        $id = spl_object_id($value);

        if (isset($this->path[$id]) || $hops > self::MAX_HOPS) {
            $this->fail(JSON_ERROR_RECURSION, 'Recursion detected: ' . $value::class . ' contains itself');
        }

        $this->path[$id] = $value;

        $result = $this->walkObject($value, $depth, $hops);

        unset($this->path[$id]);

        return $result;
    }

    private function walkObject(object $object, int $depth, int $hops): mixed
    {
        if ($object instanceof JsonSerializable) {
            $data = $object->jsonSerialize();

            // when it has returned the object itself, json_encode() writes the public fields
            return $data === $object
                ? $this->walkArray(get_object_vars($object), $depth + 1)
                : $this->walk($data, $depth, $hops + 1);
        }

        if ($object instanceof Jsonable) {
            return Json::decode($object->toJson());
        }

        $data = match (true) {
            $object instanceof Arrayable, $object instanceof Traversable => Arr::toArray($object),
            // the fields of a date are synthesised: a cast sees them, get_object_vars() does not
            $object instanceof DateTimeInterface,
            $object instanceof DateTimeZone,
            $object instanceof DateInterval => Arr::fieldsOf($object),
            $object instanceof UnitEnum => Arr::toKey($object),
            default => get_object_vars($object),
        };

        return is_array($data) ? $this->walkArray($data, $depth + 1) : $data;
    }

    /**
     * @param array<array-key, mixed> $items
     *
     * @return array<array-key, mixed>
     */
    private function walkArray(array $items, int $depth): array
    {
        if ($depth > $this->maxDepth) {
            // at the first branch: a tree has 2^depth of them as soon as each node has two children
            $this->fail(JSON_ERROR_DEPTH, 'Maximum stack depth exceeded');
        }

        // A new array rather than a by-reference loop: when an element of the source is a reference -
        // any `foreach ($rows as &$row)` leaves one behind - writing to it would change the caller's data
        $result = [];

        foreach ($items as $key => $value) {
            // an array can only contain itself through a reference
            $reference = is_array($value) ? ReflectionReference::fromArrayElement($items, $key) : null;

            if ($reference === null) {
                $result[$key] = $this->walk($value, $depth);
                continue;
            }

            $id = $reference->getId();

            if (isset($this->path[$id])) {
                $this->fail(JSON_ERROR_RECURSION, 'Recursion detected: an array contains itself');
            }

            $this->path[$id] = $reference;
            $result[$key]    = $this->walk($value, $depth);

            unset($this->path[$id]);
        }

        return $result;
    }

    private function fail(int $error, string $message): never
    {
        $this->error = $error;

        throw new RecursionException($message);
    }
}
