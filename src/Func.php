<?php

declare(strict_types=1);

namespace Php\Support;

use Closure;
use Php\Support\Exceptions\InvalidValueException;
use Php\Support\Exceptions\MissingMethodException;
use Php\Support\Helpers\Arr;
use Php\Support\Helpers\Str;
use Php\Support\Structures\Collections\ReadableCollection;
use PropertyHookType;
use ReflectionProperty;

/**
 * The package's free functions, as static methods.
 *
 * `src/Global/base.php` declares the same helpers as global functions, each guarded by
 * `function_exists()`. That guard means a name already taken - by Laravel's `value()` or
 * `class_basename()`, for instance - silently wins, and the behaviour of code calling it changes
 * with autoload order. It also left the names in three styles at once: `class_basename`,
 * `dataGet`, `public_property_exists`.
 *
 * This class is the addressable entry point. Every method is camelCase, nothing can be shadowed,
 * and the global functions are thin wrappers over it, so both spellings run the same code.
 *
 * @see \Php\Support\Helpers\Arr for array helpers
 * @see \Php\Support\Helpers\Str for string helpers
 */
final class Func
{
    /**
     * Resolves a value: calls a closure or an invokable object, returns anything else as-is, the name of
     * a function included.
     */
    public static function value(mixed $value, mixed ...$params): mixed
    {
        return $value instanceof Closure || (is_object($value) && is_callable($value))
            ? $value(...$params)
            : $value;
    }

    /**
     * Get an item from an array or object using "dot" notation. An exact key wins over the path, as in
     * {@see Arr::get()}; a path given as an array is always a path.
     *
     * `*` fans out over an iterable, collecting the remaining path from every element.
     *
     * @param mixed $target
     * @param string|int|(string|int|null)[]|null $key
     * @param mixed $default
     */
    public static function dataGet(mixed $target, string|array|int|null $key, mixed $default = null): mixed
    {
        if ($key === null) {
            return $target;
        }

        if (is_string($key) && str_contains($key, '.')) {
            if (Arr::accessible($target) && Arr::exists($target, $key)) {
                return $target[$key];
            }

            if (is_object($target) && self::isReadable($target, $key)) {
                return $target->{$key};
            }
        }

        $key = is_array($key) ? $key : explode('.', (string)$key);

        foreach ($key as $i => $segment) {
            unset($key[$i]);

            if ($segment === null) {
                return $target;
            }

            if ($segment === '*') {
                if ($target instanceof ReadableCollection) {
                    $target = $target->all();
                } elseif (!is_iterable($target)) {
                    return self::value($default);
                }

                $result = [];

                foreach ($target as $item) {
                    $result[] = self::dataGet($item, $key);
                }

                return in_array('*', $key, true) ? Arr::collapse($result) : $result;
            }

            if (Arr::accessible($target) && Arr::exists($target, $segment)) {
                $target = $target[$segment];
            } elseif (is_object($target) && self::isReadable($target, (string)$segment)) {
                $target = $target->{$segment};
            } else {
                return self::value($default);
            }
        }

        return $target;
    }

    /**
     * Whether the property can be read from outside the object, including one that holds null.
     *
     * isset() covers public, hooked and magic properties, but not a null one - and for that
     * property_exists() is too generous: it is also true for private, static and uninitialised
     * properties, where the read itself is an error.
     *
     * Behind __get() a declared property counts as readable when the class has no __isset() to say
     * otherwise, and when it holds null: the usual __isset() answers "no" for that as well.
     *
     * @internal
     */
    public static function isReadable(object $target, string $property): bool
    {
        if (!property_exists($target, $property)) {
            return isset($target->{$property});
        }

        $reflection = new ReflectionProperty($target, $property);

        // even isset() is an error on a property that only has a `set` hook
        if ($reflection->isVirtual() && !$reflection->hasHook(PropertyHookType::Get)) {
            return false;
        }

        if (isset($target->{$property})) {
            return true;
        }

        if ($reflection->isStatic()) {
            return false;
        }

        if ($reflection->isPublic() && $reflection->isInitialized($target)) {
            return true;
        }

        if (!method_exists($target, '__get')) {
            return false;
        }

        return !method_exists($target, '__isset')
            || (!$reflection->isVirtual()
                && $reflection->isInitialized($target)
                && $reflection->getRawValue($target) === null);
    }

    /**
     * The declared or dynamic property that code of the $scope class reaches as `$target->{$name}`.
     *
     * property_exists() is also true for a static property and for one private to a subclass. For one that
     * is private to the scope, when the object is of a subclass, it depends on whether there is a value.
     *
     * @internal
     *
     * @param class-string $scope
     */
    public static function accessibleProperty(object $target, string $name, string $scope): ?ReflectionProperty
    {
        foreach ([$scope, $target] as $owner) {
            if (!property_exists($owner, $name)) {
                continue;
            }

            $property = new ReflectionProperty($owner, $name);
            $isOwn    = $property->getDeclaringClass()->name === $scope;

            if (!$property->isStatic() && ($property->isPrivate() ? $isOwn : $owner === $target)) {
                return $property;
            }
        }

        return null;
    }

    /**
     * Whether a property has something to read: a value or, for a virtual one, a `get` hook.
     *
     * @internal
     */
    public static function hasValue(object $target, ReflectionProperty $property): bool
    {
        return $property->isVirtual()
            ? $property->hasHook(PropertyHookType::Get)
            : $property->isInitialized($target);
    }

    /**
     * get_object_vars() as code outside the object sees it.
     *
     * @internal
     *
     * @return array<string, mixed>
     */
    public static function publicProperties(object $target): array
    {
        return get_object_vars($target);
    }

    /**
     * Applies $fn to every element, keeping the keys. An element under a repeated integer key is appended.
     *
     * @template TKey of array-key
     * @template TValue
     * @param callable $fn
     * @param iterable<TKey, TValue> $collection
     * @param mixed ...$args
     * @return array<array-key, mixed>
     */
    public static function mapValue(callable $fn, iterable $collection, mixed ...$args): array
    {
        $result = [];

        foreach ($collection as $key => $value) {
            $mapped = $fn($value, $key, ...$args);
            $key    = Arr::toKey($key);

            // a generator repeats its integer keys as soon as it is joined with `yield from`
            if (is_int($key) && array_key_exists($key, $result)) {
                $result[] = $mapped;
            } else {
                $result[$key] = $mapped;
            }
        }

        return $result;
    }

    /**
     * Applies $fn to every element for its side effects.
     *
     * @template TKey of array-key
     * @template TValue
     * @param callable $fn
     * @param iterable<TKey, TValue> $collection
     * @param mixed ...$args
     */
    public static function eachValue(callable $fn, iterable $collection, mixed ...$args): void
    {
        foreach ($collection as $key => $value) {
            $fn($value, $key, ...$args);
        }
    }

    /**
     * Returns $value when $condition is truthy, $default otherwise.
     *
     * All three are resolved like {@see self::value()} does, except that $value is only called when it is
     * a closure: it receives the resolved condition.
     */
    public static function when(mixed $condition, mixed $value, mixed $default = null): mixed
    {
        if ($result = self::value($condition)) {
            return $value instanceof Closure ? $value($result) : $value;
        }

        return self::value($default);
    }

    /**
     * The namespace of a class, without the class name itself.
     */
    public static function classNamespace(object|string $class): string
    {
        if (is_object($class)) {
            $class = $class::class;
        }

        return implode('\\', array_slice(explode('\\', self::withoutPath($class)), 0, -1));
    }

    /**
     * Interprets a value as a boolean, understanding "true"/"yes"/"on"/"1" and their opposites.
     *
     * @param bool $returnNull Return null instead of false when the value cannot be interpreted
     */
    public static function isTrue(mixed $val, bool $returnNull = false): ?bool
    {
        if ($val === null && $returnNull) {
            return null;
        }

        $boolVal = is_string($val)
            ? filter_var($val, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)
            : (bool)$val;

        return $boolVal === null && !$returnNull ? false : $boolVal;
    }

    /**
     * Returns the object as-is, or instantiates the class name.
     *
     * @template T of object
     * @param T|class-string<T>|null $instance
     * @param mixed ...$params
     * @return T|null
     */
    public static function instance(string|object|null $instance, mixed ...$params): ?object
    {
        if (is_object($instance)) {
            return $instance;
        }

        if (is_string($instance) && class_exists($instance)) {
            return new $instance(...$params);
        }

        return null;
    }

    /**
     * The class name without its namespace.
     */
    public static function classBasename(string|object $class): string
    {
        $class = is_object($class) ? $class::class : $class;

        return basename(str_replace('\\', '/', self::withoutPath($class)));
    }

    /**
     * The name of an anonymous class goes on with a null byte and the path of the file.
     */
    private static function withoutPath(string $class): string
    {
        return explode("\0", $class, 2)[0];
    }

    /**
     * All traits used by a trait and by its own traits.
     *
     * @return array<string, string>
     */
    public static function traitUsesRecursive(string $trait): array
    {
        $traits = class_uses($trait);

        if (!$traits) {
            return [];
        }

        foreach ($traits as $trt) {
            $traits += self::traitUsesRecursive($trt);
        }

        return $traits;
    }

    /**
     * Whether a class uses a trait, directly or through another trait.
     */
    public static function doesTraitUse(string $class, string $trait): bool
    {
        return isset(self::traitUsesRecursive($class)[$trait]);
    }

    /**
     * All traits used by a class, its parents and their traits.
     *
     * @return array<string, string>
     */
    public static function classUsesRecursive(object|string $class): array
    {
        if (is_object($class)) {
            $class = $class::class;
        }

        $results = [];

        foreach (array_reverse((array)class_parents($class)) + [$class => $class] as $cls) {
            $results += self::traitUsesRecursive((string)$cls);
        }

        return array_unique($results);
    }

    /**
     * Calls a static method when it exists and is public, returns null otherwise. A method that is not
     * public goes to __callStatic() when the class has it, as in any call.
     */
    public static function remoteStaticCall(object|string|null $class, string $method, mixed ...$params): mixed
    {
        return $class !== null && self::hasStaticMethod($class, $method)
            ? $class::$method(...$params)
            : null;
    }

    private static function hasStaticMethod(object|string $class, string $method): bool
    {
        $class = is_object($class) ? $class::class : $class;

        // is_callable() alone would also agree to whatever __callStatic() may answer
        return class_exists($class) && method_exists($class, $method) && is_callable([$class, $method]);
    }

    /**
     * Calls a static method or throws.
     *
     * @throws InvalidValueException when no target is given
     * @throws MissingMethodException when the target has no such public static method
     */
    public static function remoteStaticCallOrThrow(object|string|null $class, string $method, mixed ...$params): mixed
    {
        if ($class === null || $class === '') {
            throw new InvalidValueException('Target Class is absent');
        }

        if (self::hasStaticMethod($class, $method)) {
            return $class::$method(...$params);
        }

        $strClass = is_object($class) ? $class::class : $class;

        throw new MissingMethodException("$strClass::$method");
    }

    /**
     * Calls an instance method when it exists and is public, returns null otherwise. A method that is not
     * public goes to __call() when the class has it, as in any call.
     */
    public static function remoteCall(?object $class, string $method, mixed ...$params): mixed
    {
        return $class !== null && method_exists($class, $method) && is_callable([$class, $method])
            ? $class->$method(...$params)
            : null;
    }

    /**
     * The conventional getter name for an attribute.
     */
    public static function attributeToGetterMethod(string $attribute): string
    {
        return 'get' . ucfirst($attribute);
    }

    /**
     * The conventional setter name for an attribute.
     */
    public static function attributeToSetterMethod(string $attribute): string
    {
        return 'set' . ucfirst($attribute);
    }

    /**
     * The getter for an attribute, when the object has one, whatever its visibility.
     */
    public static function findGetterMethod(object $instance, string $attribute): ?string
    {
        $method = self::attributeToGetterMethod($attribute);

        return method_exists($instance, $method) ? $method : null;
    }

    /**
     * The setter for an attribute, when the object has one, whatever its visibility.
     */
    public static function findSetterMethod(object $instance, string $attribute): ?string
    {
        $method = self::attributeToSetterMethod($attribute);

        return method_exists($instance, $method) ? $method : null;
    }

    /**
     * The name of the public property matching an attribute, or null: the attribute itself or its
     * lowerCamel form.
     */
    public static function publicPropertyExists(object $instance, string $attribute): ?string
    {
        $properties = self::publicProperties($instance);

        return array_find(
            [
                $attribute,
                Str::toLowerCamel($attribute),
            ],
            static fn(string $name): bool => array_key_exists($name, $properties)
        );
    }

    /**
     * The value of the public property matching an attribute, or null.
     */
    public static function getPropertyValue(object $instance, string $attribute): mixed
    {
        $property = self::publicPropertyExists($instance, $attribute);

        return $property === null ? null : $instance->$property;
    }
}
