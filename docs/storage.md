# Storage

`Php\Support\Storage` holds nested data and gives access to it by a path. The same value can be
reached with a method, as a property or as an array element.

```php
use Php\Support\Storage;

$storage = new Storage(['user' => ['name' => 'Ada', 'roles' => ['admin']]]);
```

```php
$storage->get('user.name');  // 'Ada'
$storage['user.name'];       // 'Ada'
$storage->user;              // ['name' => 'Ada', 'roles' => ['admin']]
isset($storage->nope);       // false

$storage->set('user.age', 36);
$storage['user.city'] = 'London';
$storage->theme       = 'dark';

$storage->all();
// [
//     'user' => ['name' => 'Ada', 'roles' => ['admin'], 'age' => 36, 'city' => 'London'],
//     'theme' => 'dark',
// ]
```

Paths follow the [rules of `Arr`](./arrays.md#paths): an exact key wins over a path, and a path goes
into nested `ArrayAccess` objects. `Storage` is also `Countable`, iterable over its top level,
`JsonSerializable` and [`Arrayable`](./json.md#interfaces). As a string it is its JSON.

To give an object of your own such a storage, use the trait [`UseStorage`](./traits.md#usestorage).

## Good to know

**A nested array cannot be changed through brackets or a property.**
`$storage->user['name'] = 'Linus'` changes a copy, and PHP raises a notice about it. Use the path:
`$storage['user.name'] = 'Linus'`.

**`$storage->data` is the whole array.** The property takes the name for itself, and it is read-only
from outside. A value under the key `data` is available as `$storage['data']` or
`$storage->get('data')`.

**`clone` detaches the arrays, not the objects.** A nested object, another storage included, is
shared by both copies.

**A storage shares nested references with the array it was made from**, as any copy of a PHP array
does. Only the top level is detached.

## Methods

### get, exist

```php
get(string $key, mixed $default = null, string $separator = '.'): mixed
exist(string $key, string $separator = '.'): bool
```

The value at the path, or the default, which may be a closure. `exist` is true for a key that holds
`null`, and `isset()` on a storage works the same way.

```php
$storage->get('user.email', 'none');    // 'none'
$storage->get('user/name', null, '/');  // 'Ada'
$storage->exist('user.roles.0');        // true
```

### set, remove

```php
set(string $key, mixed $value, string $separator = '.'): void
remove(string $key, string $separator = '.'): void
```

`set` creates the missing levels and replaces with an array whatever stands in the way. `remove`
ignores a path that does not exist. The array forms are `$storage['a.b'] = 1` and
`unset($storage['a.b'])`; `$storage[] = 1` appends to the top level.

A float as an offset, `$storage[1.5]`, is one key and not a path.

### merge

```php
merge(array|self $data): static
```

Merges the data in place, at any depth, and returns the same storage.

- Nested maps are merged key by key, so an empty array does not clear a map. Use `set` for that.
- A nested list is replaced as a whole, and it replaces a map as a whole. So does an object.
- A value under an integer key that is taken at the top level is appended.

```php
$config = new Storage(['db' => ['host' => 'localhost', 'port' => 5432], 'hosts' => ['a', 'b']]);

$config->merge(['db' => ['host' => 'db1'], 'hosts' => ['c']]);
// ['db' => ['host' => 'db1', 'port' => 5432], 'hosts' => ['c']]

$config->merge(['db' => []])->get('db.port');  // 5432
```

### only, except

```php
only(array|string $keys): static
except(array|string $keys): static
```

A new storage with the given top-level keys, or without them. These are keys, not paths.

```php
$storage = new Storage(['app' => ['debug' => true], 'db' => 'pgsql']);

$storage->only('app');        // ['app' => ['debug' => true]]
$storage->except('app');      // ['db' => 'pgsql']
$storage->only('app.debug');  // []
```

### all, toArray

```php
all(): array
toArray(): array
```

The stored array. Nested objects are not converted,
[`Arr::dataToArray`](./arrays.md#toarray-datatoarray) does that.

### count, countRecursive, isEmpty, clear

```php
count(): int
countRecursive(): int
isEmpty(): bool
clear(): void
```

`count` is the number of top-level keys, `countRecursive` the number of values at any depth that are
not arrays.

```php
$storage = new Storage(['user' => ['name' => 'Ada', 'age' => 36], 'theme' => 'dark']);

count($storage);             // 2
$storage->countRecursive();  // 3
```
