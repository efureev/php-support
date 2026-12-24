# Arrays

`Php\Support\Helpers\Arr` is a set of static methods for plain PHP arrays. Only `set`, `remove` and
`removeByValue` change the array they are given, everything else returns a new one.

```php
use Php\Support\Helpers\Arr;
```

The methods that read and write PostgreSQL literals are on the [PostgreSQL](./postgresql.md) page.

## Paths

`get`, `has`, `set` and `remove` take a path: `db.host` is `$array['db']['host']`, `users.0` is the
first element of the list `users`.

- An exact key wins over a path. If the array has a top-level key `db.host`, that is what is read,
  written and removed.
- The separator is the last argument, so keys with dots in them can be reached with another one.
- A path goes into nested `ArrayAccess` objects, such as the collections and `Storage` of this
  package. It does not go into properties of other objects,
  [`Func::dataGet`](./functions.md#dataget) does.

### get

```php
Arr::get(mixed $array, string|int|null $key, mixed $default = null, string $separator = '.'): mixed
```

The value at the path, or the default.

```php
$config = ['db' => ['host' => 'localhost', 'ports' => [5432, 5433]]];

Arr::get($config, 'db.host');                          // 'localhost'
Arr::get($config, 'db.ports.0');                       // 5432
Arr::get($config, 'db/host', null, '/');               // 'localhost'
Arr::get($config, 'db.user', 'postgres');              // 'postgres'
Arr::get($config, 'db.user', static fn() => 'admin');  // 'admin' — called only when it is needed
Arr::get(['db' => ['user' => null]], 'db.user', 'x');  // null — the key is there
Arr::get(null, 'db.host', 'x');                        // 'x' — anything but an array gives the default
```

A `null` key returns the whole array.

### has

```php
Arr::has(ArrayAccess|array $array, string|array $keys, string $separator = '.'): bool
```

Whether the path exists, or every one of several paths. A key that holds `null` exists. An empty
list of keys gives `false`.

```php
$config = ['db' => ['host' => 'localhost', 'user' => null]];

Arr::has($config, 'db.user');               // true
Arr::has($config, ['db.host', 'db.port']);  // false
```

### set

```php
Arr::set(array|ArrayObject &$array, string $key, mixed $value, string $separator = '.'): array|ArrayObject
```

Writes the value in place and returns the whole array, not the part it has changed. Missing levels
are created, and whatever stands in the way of the path is replaced with an array.

```php
$config = ['db' => 'sqlite'];

Arr::set($config, 'cache.ttl', 60);         // ['db' => 'sqlite', 'cache' => ['ttl' => 60]]
Arr::set($config, 'db.host', 'localhost');  // ['db' => ['host' => 'localhost'], 'cache' => ['ttl' => 60]]
```

### remove

```php
Arr::remove(array|ArrayObject &$array, array|string $keys, string $separator = '.'): void
```

Removes one path or several, in place. A path that does not exist is ignored. A list is not
renumbered.

```php
$config = ['db' => ['host' => 'localhost', 'ports' => [5432, 5433]]];

Arr::remove($config, ['db.host', 'db.ports.0']);

$config;  // ['db' => ['ports' => [1 => 5433]]]
```

### exists, accessible

```php
Arr::exists(ArrayAccess|array $array, string|int $key): bool
Arr::accessible(mixed $value): bool
```

`exists` looks for one key at the top level, a dot has no meaning there. `accessible` tells whether
a value is an array or implements `ArrayAccess`.

```php
Arr::exists(['a' => null], 'a');          // true
Arr::exists(['a' => ['b' => 1]], 'a.b');  // false
Arr::accessible(new ArrayObject());       // true
Arr::accessible(new stdClass());          // false
```

## Selecting

### only, except

```php
Arr::only(array $array, array|string|int $keys): array
Arr::except(array $array, array|string|int $keys): array
```

The elements with the given top-level keys, or without them. Missing keys are ignored, the order is
that of the array.

```php
$user = ['id' => 1, 'name' => 'Ada', 'password' => 'secret'];

Arr::only($user, ['name', 'id', 'email']);  // ['id' => 1, 'name' => 'Ada']
Arr::except($user, 'password');             // ['id' => 1, 'name' => 'Ada']
```

### first, last

```php
Arr::first(iterable $array, ?callable $callback = null, mixed $default = null): mixed
Arr::last(array $array, ?callable $callback = null, mixed $default = null): mixed
```

The first or the last element, or the one the callback accepts. The callback receives the value and
the key. When there is none, the result is the default; a closure is called to get it.

```php
Arr::first([5, 8, 13], static fn(int $n) => $n > 5);  // 8
Arr::last([5, 8, 13], static fn(int $n) => $n < 13);  // 8
Arr::last([], null, 'nothing');                       // 'nothing'
```

### where, whereNotNull

```php
Arr::where(array $array, callable $callback): array
Arr::whereNotNull(array $array): array
```

Filter by a callback that receives the value and the key, or drop the `null` values only. Both keep
the keys.

```php
Arr::where([1, 2, 3, 4], static fn(int $n) => $n % 2 === 0);  // [1 => 2, 3 => 4]
Arr::whereNotNull(['a' => null, 'b' => 0, 'c' => '']);        // ['b' => 0, 'c' => '']
```

### random

```php
Arr::random(array $array, ?int $number = null, bool $preserveKeys = false): mixed
```

One random element, or a list of `$number` of them: `random($array)` is an element,
`random($array, 1)` is an array with one element. The elements come in the order of the array.
Asking for more than there is throws `InvalidArgumentException`, and so does an empty array.

```php
Arr::random(['a', 'b', 'c']);           // e.g. 'b'
Arr::random(['a', 'b', 'c'], 2);        // e.g. ['a', 'c']
Arr::random(['a', 'b', 'c'], 2, true);  // e.g. [0 => 'a', 2 => 'c']
Arr::random([]);                        // throws InvalidArgumentException
```

The choice is not cryptographically secure. For drawing lots use
[`shuffle`](#sortrecursive-shuffle).

### duplicates

```php
Arr::duplicates(array $array): array
```

One entry for every value that occurs more than once, under the key of its second occurrence.

```php
Arr::duplicates(['a', 'b', 'a', 'a', 'b']);  // [2 => 'a', 4 => 'b']
Arr::duplicates([1, '1', 2]);                // [1 => '1']
```

Values are compared as strings, as `array_unique()` does: `1`, `'1'` and `true` are equal, and so
are floats that agree in the first 14 digits. Nested arrays are compared by content. Objects are
compared by their string form, or by identity when they have none.

## Reshaping

### pluck

```php
Arr::pluck(iterable $array, string|int|null $value, string|int|null $key = null): array
```

One field of every row, optionally keyed by another one. Rows may be arrays or objects, and a field
may be a path.

```php
$users = [
    ['id' => 1, 'name' => 'Ada', 'team' => ['name' => 'core']],
    ['id' => 2, 'name' => 'Linus', 'team' => ['name' => 'ops']],
];

Arr::pluck($users, 'name');             // ['Ada', 'Linus']
Arr::pluck($users, 'team.name', 'id');  // [1 => 'core', 2 => 'ops']
Arr::pluck($users, 'email');            // [null, null] — a missing field is null
```

With `null` instead of the field the whole row is the value. How a value becomes a key is described
[below](#values-as-keys).

### keyBy

```php
Arr::keyBy(iterable $array, callable|string|int $keyBy): array
```

The same rows under the value of a field or of a callback, which receives the row and its key. When
two rows have the same key, the last one stays.

```php
$users = [['id' => 7, 'name' => 'Ada'], ['id' => 9, 'name' => 'Linus']];

Arr::keyBy($users, 'id');
// [
//     7 => ['id' => 7, 'name' => 'Ada'],
//     9 => ['id' => 9, 'name' => 'Linus'],
// ]

Arr::keyBy(['a', 'bb'], static fn(string $s) => strlen($s));  // [1 => 'a', 2 => 'bb']
```

A string is always the name of a field, even if there is a function with that name, such as `key` or
`date`. Pass a function as `strtolower(...)`.

### dot, undot

```php
Arr::dot(array $array, string $prepend = '', string $separator = '.'): array
Arr::undot(array $array, string $separator = '.'): array
```

Turn a nested array into a flat one with paths for keys, and back.

```php
Arr::dot(['db' => ['host' => 'localhost', 'ports' => [5432]]]);
// ['db.host' => 'localhost', 'db.ports.0' => 5432]

Arr::dot(['host' => 'localhost'], 'db.');  // ['db.host' => 'localhost']
Arr::undot(['db.host' => 'localhost', 'db.port' => 5432]);
// ['db' => ['host' => 'localhost', 'port' => 5432]]
```

An empty nested array stays a value: `['a' => []]` is `['a' => []]` in the flat form too.

### flatten, collapse

```php
Arr::flatten(iterable $array, int|float $depth = INF): array
Arr::collapse(iterable $array): array
```

`flatten` puts nested elements into one list and drops the keys. It goes into arrays and the
collections of this package; `Storage` and other objects stay as they are. `$depth` is the number of
levels to remove.

```php
Arr::flatten([1, [2, [3, [4]]]]);     // [1, 2, 3, 4]
Arr::flatten([1, [2, [3, [4]]]], 1);  // [1, 2, [3, [4]]]
Arr::flatten(['a' => ['b' => 1]]);    // [1]
```

`collapse` joins the elements by one level with the rules of `array_merge()`: string keys are kept,
and the last one wins. It accepts any iterable as an element, and skips everything else.

```php
Arr::collapse([[1, 2], [3], 'skipped']);            // [1, 2, 3]
Arr::collapse([['a' => 1], ['a' => 2, 'b' => 3]]);  // ['a' => 2, 'b' => 3]
```

### merge

```php
Arr::merge(array $res, array $b, bool $replaceArray = true): array
```

`$b` over `$res`. A value under a string key replaces the old one. A value under an integer key that
is taken goes to the end.

`$replaceArray` is for the arrays that both sides have under the same string key: `true` takes the
one from `$b`, `false` merges the two in the same way.

```php
$defaults = ['db' => ['host' => 'localhost', 'port' => 5432]];

Arr::merge($defaults, ['db' => ['host' => 'db1']]);         // ['db' => ['host' => 'db1']]
Arr::merge($defaults, ['db' => ['host' => 'db1']], false);  // ['db' => ['host' => 'db1', 'port' => 5432]]
Arr::merge(['a', 'b'], ['c']);                              // ['a', 'b', 'c']
```

[`Storage::merge`](./storage.md#merge) treats nested lists differently: it replaces them.

### map

```php
Arr::map(array $elements, Closure $func): array
```

`array_map()` that keeps the keys and passes them as the second argument.

```php
Arr::map(['a' => 1, 'b' => 2], static fn(int $n, string $key) => "$key=$n");
// ['a' => 'a=1', 'b' => 'b=2']
```

A built-in function that takes exactly one argument fails on the second one, so wrap it:
`static fn($v) => strtoupper($v)`.

### prepend, wrap

```php
Arr::prepend(array $array, mixed $value, string|int|null $key = null): array
Arr::wrap(mixed $value): array
```

`prepend` without a key puts the value first and renumbers the list. With a key it puts the pair
first, and the old value under that key is gone.

`wrap` makes an array of anything that is not one: `null` becomes an empty array.

```php
Arr::prepend([2, 3], 1);                     // [1, 2, 3]
Arr::prepend(['a' => 1, 'b' => 2], 0, 'b');  // ['b' => 0, 'a' => 1]

Arr::wrap('a');    // ['a']
Arr::wrap(['a']);  // ['a']
Arr::wrap(null);   // []
```

### divide, crossJoin, fillKeysByValues

```php
Arr::divide(array $array): array
Arr::crossJoin(array ...$arrays): array
Arr::fillKeysByValues(array $keys, array $values): array
```

```php
[$keys, $values] = Arr::divide(['a' => 1, 'b' => 2]);  // [['a', 'b'], [1, 2]]

Arr::crossJoin(['S', 'M'], ['red', 'blue']);
// [
//     ['S', 'red'],
//     ['S', 'blue'],
//     ['M', 'red'],
//     ['M', 'blue'],
// ]
```

`fillKeysByValues` is `array_combine()` for arrays of different length: a key without a value gets
`null`, an extra value is dropped.

```php
Arr::fillKeysByValues(['id', 'name', 'email'], [1, 'Ada']);
// ['id' => 1, 'name' => 'Ada', 'email' => null]
```

### replaceByTemplate

```php
Arr::replaceByTemplate(array $array, array $replace): array
```

[`Str::replaceByTemplate`](./strings.md#replacebytemplate) for every string of the array, at any
depth. Values of other types are left alone.

```php
Arr::replaceByTemplate(['to' => '{name}', 'cc' => ['{name}'], 'copies' => 2], ['{name}' => 'Ada']);
// ['to' => 'Ada', 'cc' => ['Ada'], 'copies' => 2]
```

### Values as keys

`pluck`, `keyBy`, `fillKeysByValues` and the grouping methods of the [collections](./collections.md)
use values as array keys. They do it without the losses PHP has here:

| Value                        | Key                                         |
|------------------------------|---------------------------------------------|
| `null`                       | `''`                                        |
| `true`, `false`              | `1`, `0`                                    |
| a whole float, `2.0`         | `2`                                         |
| any other float, `1.5`       | `'1.5'`, so `1.2` and `1.9` stay different  |
| an enum                      | its value, or its name when it has no value |
| an object with a string form | that string                                 |
| an array, any other object   | `InvalidParamException`                     |

## Ordering

### sortRecursive, shuffle

```php
Arr::sortRecursive(array $array, int $options = SORT_REGULAR, bool $descending = false): array
Arr::shuffle(array $array): array
```

`sortRecursive` sorts the array and all nested ones: lists by value, others by key. Enums go by
their values.

```php
Arr::sortRecursive(['b' => [3, 1, 2], 'a' => ['y' => 1, 'x' => 2]]);
// ['a' => ['x' => 2, 'y' => 1], 'b' => [1, 2, 3]]
```

`shuffle` returns a shuffled list without the keys. It uses a cryptographically secure generator,
unlike the `shuffle()` of PHP.

```php
Arr::shuffle([1, 2, 3]);  // e.g. [3, 1, 2]
```

## Removing by value

### removeByValue

```php
Arr::removeByValue(array &$array, mixed $val, bool $reindex = false, bool $strict = false): string|int|null
```

Removes the first element equal to the value, in place. Returns its key, or `null` when there is no
such element.

```php
$tags = ['new', 'sale', 'top'];

Arr::removeByValue($tags, 'sale');  // 1
$tags;                              // [0 => 'new', 2 => 'top']

Arr::removeByValue($tags, 'nope');  // null
```

`$reindex` renumbers the array. The comparison is loose unless `$strict` is set:
`removeByValue(['1'], 1)` removes the string `'1'`.

## Converting

### toArray, dataToArray

```php
Arr::toArray(mixed $items): array
Arr::dataToArray(mixed $items): mixed
```

`toArray` converts the outer value only, `dataToArray` everything inside as well.

```php
use Php\Support\Structures\Collections\ArrayCollection;

enum Role: string
{
    case Admin = 'admin';
}

$user = new class {
    public string $name = 'Ada';
    public Role $role = Role::Admin;
    protected string $password = 'secret';
};

Arr::toArray($user);      // ['name' => 'Ada', 'role' => Role::Admin]
Arr::dataToArray($user);  // ['name' => 'Ada', 'role' => 'admin']

Arr::toArray(new ArrayCollection(['a' => 1]));  // ['a' => 1]
Arr::toArray('text');                           // ['text']
Arr::toArray(null);                             // []
```

Both read an object through `Arrayable`, `Traversable`, `Jsonable` or `JsonSerializable` when it has
one of these, and take its public properties otherwise. `dataToArray` is what
[`Json::encode`](./json.md#how-objects-are-converted) runs first, the details are there. On an
object or an array that contains itself it throws `RecursionException`. A scalar comes back
unchanged.

### toIndexedArray

```php
Arr::toIndexedArray(array $array): array
```

Drops the keys at every level.

```php
Arr::toIndexedArray(['a' => 1, 'b' => ['c' => 2]]);  // [1, [2]]
```

## Kinds of arrays

### isList, isAssoc

```php
Arr::isList(array $array): bool
Arr::isAssoc(array $array): bool
```

A list has the keys `0, 1, 2…` in this order. `isAssoc` is true for everything that is not a list,
so an empty array is a list.

```php
Arr::isList(['a', 'b']);          // true
Arr::isList([1 => 'a']);          // false
Arr::isAssoc(['name' => 'Ada']);  // true
Arr::isAssoc([]);                 // false
```
