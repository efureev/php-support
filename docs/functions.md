# Functions

`Php\Support\Func` is a set of static methods for values, classes and calls. Each of them is a
global function as well:

```php
use Php\Support\Func;

$order = ['customer' => ['city' => 'London']];

Func::dataGet($order, 'customer.city');  // 'London'
dataGet($order, 'customer.city');        // 'London'
```

**Prefer the class in a library.** A global function is declared only if the name is free. Laravel,
for one, has `value()`, `class_basename()` and `class_uses_recursive()` of its own, and which of the
two you call then depends on the order of loading. Nothing can take the place of `Func`.

The names are the same, except for these:

| Method                 | Global function          |
|------------------------|--------------------------|
| `classBasename`        | `class_basename`         |
| `classUsesRecursive`   | `class_uses_recursive`   |
| `traitUsesRecursive`   | `trait_uses_recursive`   |
| `doesTraitUse`         | `does_trait_use`         |
| `publicPropertyExists` | `public_property_exists` |
| `findSetterMethod`     | `findSetterMethodByProp` |

## Values

### dataGet

```php
Func::dataGet(mixed $target, string|array|int|null $key, mixed $default = null): mixed
```

A value inside nested arrays and objects. An asterisk stands for every element of a list.

```php
$order = (object)['customer' => ['name' => 'Ada'], 'lines' => [['sku' => 'A1'], ['sku' => 'B2']]];

Func::dataGet($order, 'customer.name');           // 'Ada'
Func::dataGet($order, 'lines.*.sku');             // ['A1', 'B2']
Func::dataGet($order, 'customer.email', 'none');  // 'none'
Func::dataGet($order, ['customer', 'name']);      // 'Ada'
```

It differs from [`Arr::get`](./arrays.md#get) in two ways: it reads public properties of objects, and
it knows the asterisk. A private or protected property counts as missing.

As in `Arr::get`, an exact key at the top wins over a path. A path given as an array is always a path:

```php
$prices = ['a.b' => 1, 'a' => ['b' => 2]];

Func::dataGet($prices, 'a.b');       // 1
Func::dataGet($prices, ['a', 'b']);  // 2
```

### value

```php
Func::value(mixed $value, mixed ...$params): mixed
```

Calls a closure or an object with `__invoke()`, and returns anything else as it is. A string is
never called, even if it is the name of a function.

```php
Func::value(static fn(int $n) => $n * 2, 4);  // 8
Func::value('date');                          // 'date'
```

### when

```php
Func::when(mixed $condition, mixed $value, mixed $default = null): mixed
```

`$value` if the condition is truthy, `$default` otherwise. Each of the three may be a closure, and
only the one that is needed is called. The closure for the value receives the condition.

```php
Func::when(5, static fn(int $n) => $n + 1);           // 6
Func::when(false, 'yes', static fn() => 'computed');  // 'computed'
```

### isTrue

```php
Func::isTrue(mixed $val, bool $returnNull = false): ?bool
```

Reads a setting as a boolean. `'1'`, `'true'`, `'yes'` and `'on'` are true in any case, other
strings are false. What is not a string is judged by its truthiness. With `$returnNull` the result
is `null` for `null` and for a string that is neither a yes nor a no.

```php
Func::isTrue('Yes');          // true
Func::isTrue('off');          // false
Func::isTrue('maybe');        // false
Func::isTrue('maybe', true);  // null
```

### mapValue, eachValue

```php
Func::mapValue(callable $fn, iterable $collection, mixed ...$args): array
Func::eachValue(callable $fn, iterable $collection, mixed ...$args): void
```

Call the function for every element of any iterable. It receives the value, the key and the extra
arguments. `mapValue` collects the results under the same keys, and an element of a generator that
repeats an integer key is appended. `eachValue` does not stop on `false`.

```php
Func::mapValue(static fn(int $n, string $key, int $by) => $n * $by, ['a' => 1, 'b' => 2], 10);
// ['a' => 10, 'b' => 20]
```

## Classes

### classBasename, classNamespace

```php
Func::classBasename(string|object $class): string
Func::classNamespace(object|string $class): string
```

```php
Func::classBasename('App\Models\User');   // 'User'
Func::classNamespace('App\Models\User');  // 'App\Models'
Func::classNamespace('User');             // ''
```

### instance

```php
Func::instance(string|object|null $instance, mixed ...$params): ?object
```

Creates an object of the class, or returns the object it is given. `null` if there is no such class.
Do not pass a name from user input.

```php
Func::instance(ArrayObject::class, [1, 2])->count();  // 2
Func::instance('Nope');                               // null
```

### classUsesRecursive, traitUsesRecursive, doesTraitUse

```php
Func::classUsesRecursive(object|string $class): array
Func::traitUsesRecursive(string $trait): array
Func::doesTraitUse(string $class, string $trait): bool
```

`classUsesRecursive` lists the traits of a class, of its parents, and of those traits. The other two
do not look at the parents.

```php
use Php\Support\Traits\{Maker, Thrower};

class Failure extends RuntimeException
{
    use Thrower;
}

class NetworkFailure extends Failure
{
    use Maker;
}

array_values(Func::classUsesRecursive(NetworkFailure::class));
// ['Php\Support\Traits\Thrower', 'Php\Support\Traits\Maker']

Func::doesTraitUse(Failure::class, Thrower::class);         // true
Func::doesTraitUse(NetworkFailure::class, Thrower::class);  // false
```

## Calls by name

### remoteCall, remoteStaticCall, remoteStaticCallOrThrow

```php
Func::remoteCall(?object $class, string $method, mixed ...$params): mixed
Func::remoteStaticCall(object|string|null $class, string $method, mixed ...$params): mixed
Func::remoteStaticCallOrThrow(object|string|null $class, string $method, mixed ...$params): mixed
```

Call a public method if there is one. The first two return `null` when the class, the object or the
method does not exist. The third throws `InvalidValueException` without a class and
`MissingMethodException` without a method.

```php
$list = new ArrayObject([1, 2]);

Func::remoteCall($list, 'count');                           // 2
Func::remoteCall($list, 'missing');                         // null
Func::remoteStaticCall(ArrayObject::class, 'missing');      // null
Func::remoteStaticCallOrThrow(ArrayObject::class, 'make');  // throws MissingMethodException
```

## Properties and accessors

### publicPropertyExists, getPropertyValue

```php
Func::publicPropertyExists(object $instance, string $attribute): ?string
Func::getPropertyValue(object $instance, string $attribute): mixed
```

Find a public property by its name as given, or in lower camel case. `publicPropertyExists` returns
the name it has found, not a boolean, and `null` if there is none.

```php
$user = new class {
    public int $userId = 7;
};

Func::publicPropertyExists($user, 'user_id');  // 'userId'
Func::getPropertyValue($user, 'user_id');      // 7
Func::getPropertyValue($user, 'email');        // null
```

### findGetterMethod, findSetterMethod

```php
Func::findGetterMethod(object $instance, string $attribute): ?string
Func::findSetterMethod(object $instance, string $attribute): ?string
Func::attributeToGetterMethod(string $attribute): string
Func::attributeToSetterMethod(string $attribute): string
```

The name of the accessor if the object has it, whatever its visibility, or `null`.
`attributeToGetterMethod` and `attributeToSetterMethod` only build the name: `get` or `set` and the
attribute with a capital, nothing else is converted.

```php
Func::findGetterMethod(new ArrayObject(), 'iterator');  // 'getIterator'
Func::findSetterMethod(new ArrayObject(), 'iterator');  // null
Func::attributeToGetterMethod('user_id');               // 'getUser_id'
```
