# Collections

The package has two collections in `Php\Support\Structures\Collections`:

- [`ArrayCollection`](#arraycollection) is an ordered map, a PHP array with methods. Use it for
  lists and rows.
- [`HashCollection`](#hashcollection) has string keys and takes the key of an object from its class.
  Use it for registries.

Both are `Countable`, iterable, `ArrayAccess`, `JsonSerializable` and
[`Arrayable`](./json.md#interfaces).

In the examples below a comment after a call that returns a collection shows its elements.

## ArrayCollection

```php
use Php\Support\Structures\Collections\ArrayCollection;

$orders = new ArrayCollection([
    ['id' => 1, 'customer' => 'ada', 'total' => 120, 'paid' => true],
    ['id' => 2, 'customer' => 'linus', 'total' => 200, 'paid' => false],
    ['id' => 3, 'customer' => 'ada', 'total' => 80, 'paid' => true],
]);
```

### What to know first

**Most methods return a new collection.** The ones that change it in place are `add`, `set`,
`remove`, `removeElement`, `clear`, `push`, `prepend` and `transform`, and so does writing through
`$collection[…]`.

**Keys are kept.** After `filter`, `sort` or `unique` the elements still have the keys they had.
Such a collection becomes an object in JSON, call [`values`](#values-getvalues-getkeys) first:

```php
$ids = $orders->pluck('id')->skip(1);

json_encode($ids);            // '{"1":2,"2":3}'
json_encode($ids->values());  // '[2,3]'
```

**Callbacks receive the value and the key**, in this order. Four methods do it the other way round,
the key and then the value:
[`exists`, `findFirst`, `partition` and `testForAll`](#exists-findfirst-partition-testforall). Only
`transform` and `reduce` do not pass the key at all.

The key also goes to a PHP function passed as `name(...)`. `strtoupper(...)` takes one argument and
fails, `trim(...)` and `intval(...)` take the key for their second one. Wrap them:
`static fn($v) => trim($v)`.

**A string is the name of a field**, never a function, wherever a method accepts both.
`sum('count')` adds up the fields `count`. A row may be an array, an `ArrayAccess` or an object with
public properties, and the name may be a path: `customer.name`.

**A collection shares nested references with the array it was made from**, as any copy of a PHP
array does. Only the top level is detached.

### Creating

```php
new ArrayCollection(array|Collection $elements = [])
clone(): static
```

The constructor takes an array or another collection. Turn other iterables into an array with
[`Arr::toArray`](./arrays.md#toarray-datatoarray) first; it keeps the elements of a generator whose
integer keys repeat.

```php
use Php\Support\Helpers\Arr;

$rows = (static function () {
    yield 'a';
    yield 'b';
})();

new ArrayCollection(Arr::toArray($rows));  // ['a', 'b']
```

### all, toArray, toJson

```php
all(): array
toArray(): array
toJson(int $options = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE): ?string
```

`all` and `toArray` both return the elements as they are, nested collections included. `toJson` runs
[`Json::encode`](./json.md#encode-encodeorthrow), which converts nested objects, and `json_encode()`
works too.

```php
$orders->pluck('id')->all();     // [1, 2, 3]
$orders->pluck('id')->toJson();  // '[1,2,3]'
```

### Reading elements

#### get, containsKey, contains, indexOf

```php
get(int|string $key): mixed
containsKey(int|string $key): bool
contains(mixed $element): bool
indexOf(mixed $element): string|int|bool
```

`get` returns `null` for a key that is not there, and so does `$collection[$key]`. `contains` and
`indexOf` compare strictly; `indexOf` returns `false` when nothing is found.
`isset($collection[$key])` is true for a `null` element, as `containsKey` is.

```php
$letters = new ArrayCollection(['a' => 1, 'b' => 2]);

$letters->get('b');       // 2
$letters['z'];            // null
$letters->contains('2');  // false — it is an integer there
$letters->indexOf(2);     // 'b'
```

#### first, last

```php
first(): mixed
last(): mixed
```

An empty collection gives `false`, not `null`. Neither takes a callback, use
[`findFirst`](#exists-findfirst-partition-testforall).

```php
$orders->pluck('id')->first();       // 1
$orders->pluck('id')->last();        // 3
(new ArrayCollection([]))->first();  // false
```

#### key, current, next

```php
key(): int|string|null
current(): mixed
next(): mixed
```

The position inside the collection, as in the PHP functions of the same names. `first` and `last`
move it. Prefer `foreach`.

#### count, isEmpty

```php
count(): int
isEmpty(): bool
```

#### values, getValues, getKeys

```php
values(): static
getValues(): array
getKeys(): array
```

`values` is a collection with the keys `0, 1, 2…`, `getValues` is the same as an array.

#### random

```php
random(callable|int|null $number = null, bool $preserveKeys = false): mixed
```

One element without an argument, a collection with a number. A callback receives the collection and
returns the number. Asking for more than there is throws `InvalidArgumentException`.

```php
$orders->pluck('id')->random();                                                         // e.g. 2
$orders->pluck('id')->random(2);                                                        // e.g. [1, 3]
$orders->random(static fn(ArrayCollection $all) => intdiv($all->count(), 2))->count();  // 1
```

### Changing in place

#### add, push, prepend, set

```php
add(mixed $element): bool
push(...$values): static
prepend(mixed $value, $key = null): static
set(int|string $key, mixed $value): void
```

`add` and `push` append; `push` takes several values and can be chained. `prepend` puts an element
first and renumbers a list, with a key it replaces the element that had it.

```php
$list = new ArrayCollection(['b']);

$list->push('c', 'd')->prepend('a');  // ['a', 'b', 'c', 'd']
$list[] = 'e';
$list->count();                       // 5
```

#### remove, removeElement, clear

```php
remove(int|string $key): mixed
removeElement(mixed $element): bool
clear(): void
```

`remove` returns the removed element, or `null`. `removeElement` looks for the first identical
element and tells whether there was one.

```php
$tags = new ArrayCollection(['new', 'sale']);

$tags->remove(0);              // 'new'
$tags->removeElement('sale');  // true
$tags->isEmpty();              // true
```

#### transform

```php
transform(Closure $func): static
```

`map` in place. The callback receives the value only.

```php
(new ArrayCollection([1, 2]))->transform(static fn(int $n) => $n * 10);  // [10, 20]
```

### Selecting

#### filter, reject

```php
filter(?Closure $func = null): static
reject(Closure $callback): static
```

Keep, or drop, what the callback is true for. `filter` without a callback drops everything falsy:
`0`, `''`, `null`, `[]`.

```php
$numbers = new ArrayCollection([5, 0, 7]);

$numbers->filter();                                 // [0 => 5, 2 => 7]
$numbers->filter(static fn(int $n) => $n > 5);      // [2 => 7]
$numbers->reject(static fn(int $n) => $n > 5);      // [0 => 5, 1 => 0]
$numbers->filter(static fn($n, $key) => $key < 1);  // [5]
```

#### whereInstanceOf

```php
whereInstanceOf(string|array $type): static
```

The elements that are instances of a class, or of any of several.

```php
$mixed = new ArrayCollection([new ArrayObject(), new stdClass(), 'text']);

$mixed->whereInstanceOf(Countable::class)->count();                     // 1
$mixed->whereInstanceOf([Countable::class, stdClass::class])->count();  // 2
```

#### take, skip, slice

```php
take(int $limit): static
skip(int $count): static
slice(int $offset, ?int $length = null): array
```

`take` with a negative number takes the last elements. All of them keep the keys, integer ones too.
`slice` returns an array.

```php
$ids = $orders->pluck('id');

$ids->take(2);      // [1, 2]
$ids->take(-1);     // [2 => 3]
$ids->skip(1);      // [1 => 2, 2 => 3]
$ids->slice(1, 1);  // [1 => 2]
```

#### unique

```php
unique(callable|string|null $callback = null, bool $strict = false): static
```

The first of equal elements, or of elements with an equal field. The comparison is loose by default,
so `1` and `'1'` are the same.

```php
$orders->unique('customer')->pluck('id');      // [1, 2]
(new ArrayCollection([1, '1', 2]))->unique();  // [0 => 1, 2 => 2]
```

#### diff, intersect

```php
diff(iterable $items): static
intersect(iterable $items): static
```

The elements that are not among the given ones, or that are. The keys are those of the collection.

```php
$ids = new ArrayCollection([1, 2, 3]);

$ids->diff([2]);              // [0 => 1, 2 => 3]
$ids->intersect(['2', '3']);  // [1 => 2, 2 => 3]
```

Elements are compared as strings, as in `array_diff()`: `1`, `'1'` and `true` are equal, and so are
floats that agree in the first 14 digits. Nested arrays are compared by content, objects without a
string form by identity.

#### exists, findFirst, partition, testForAll

```php
exists(Closure $func): bool
findFirst(Closure $func): mixed
partition(Closure $func): array
testForAll(Closure $func): bool
```

**These four pass the key first and the value second.**

`findFirst` returns the element, or `null`. `partition` returns two collections, the elements that
match and the rest.

```php
$ages = new ArrayCollection(['ada' => 36, 'linus' => 21]);

$ages->exists(static fn(string $name, int $age) => $age > 30);     // true
$ages->findFirst(static fn(string $name, int $age) => $age < 30);  // 21

[$older, $younger] = $ages->partition(static fn(string $name, int $age) => $age > 30);

$older;    // ['ada' => 36]
$younger;  // ['linus' => 21]
```

#### every, some

```php
every(callable $callback): bool
some(callable $callback): bool
```

`testForAll` and `exists` with the usual order: the value, then the key. `every` is true for an
empty collection.

```php
$orders->every(static fn(array $order) => $order['total'] > 0);  // true
$orders->some(static fn(array $order) => !$order['paid']);       // true
```

### Transforming

#### map, mapInto

```php
map(Closure $func): static
mapInto(string $class, mixed ...$params): static
```

`map` keeps the keys. `mapInto` creates an object of the class from every element,
`new $class($element, ...$params)`.

```php
$prices = new ArrayCollection(['a' => 10, 'b' => 20]);

$prices->map(static fn(int $price, string $key) => "$key: $price");  // ['a' => 'a: 10', 'b' => 'b: 20']

(new ArrayCollection(['UTC']))->mapInto(DateTimeZone::class)->first()->getName();  // 'UTC'
```

#### pluck

```php
pluck(string|int|null $value, string|int|null $key = null): static
```

One field of every element, optionally under another one. See [`Arr::pluck`](./arrays.md#pluck).

```php
$orders->pluck('total');        // [120, 200, 80]
$orders->pluck('total', 'id');  // [1 => 120, 2 => 200, 3 => 80]
```

#### keyBy, mapByKey

```php
keyBy(callable|string|int $keyBy): static
mapByKey(string $keyName, ?string $valueName = null, ?Closure $func = null): static
```

Both put the elements under the value of a field, and the last one stays when two have the same.
`keyBy` takes a field or a callback and works as [`Arr::keyBy`](./arrays.md#keyby).

`mapByKey` is strict: a field that is missing throws `MissingPropertyException`, and paths are not
supported. The value is the result of the callback, or the field `$valueName`, or the whole element.

```php
$orders->keyBy('id')->get(2)['customer'];  // 'linus'
$orders->mapByKey('id', 'total');          // [1 => 120, 2 => 200, 3 => 80]
$orders->mapByKey('id', 'discount');       // throws MissingPropertyException: Missing property: discount
```

#### groupBy

```php
groupBy(callable|array|string $groupBy, bool $preserveKeys = false): static
```

A collection of collections. The argument is one of these:

- a field;
- a list of fields, which makes one level for each of them;
- a callback, which receives the value and the key. If it returns an array, the element goes to
  every group in it.

```php
$orders->groupBy('customer')->map(static fn(ArrayCollection $own) => $own->sum('total'));
// ['ada' => 200, 'linus' => 200]

$orders->groupBy(['customer', 'paid'])->get('ada')->get(1)->pluck('id');  // [1, 3]

$orders->groupBy(static fn(array $order) => $order['total'] > 100 ? 'large' : 'small')->getKeys();
// ['large', 'small']
```

Elements get new keys inside a group, `$preserveKeys` keeps the old ones. How a value becomes a key
is described in [Values as keys](./arrays.md#values-as-keys): `true` in the example has become `1`.

**An array of strings always lists fields and is never called**, even when it looks like
`['Class', 'method']`. The names may come from a request, and a request must not choose what to run.
See [Callbacks and fields](#callbacks-and-fields).

#### countBy

```php
countBy(callable|string|null $callback = null): static
```

How many times each element, field or result of the callback occurs.

```php
$orders->countBy('customer');                       // ['ada' => 2, 'linus' => 1]
(new ArrayCollection(['a', 'b', 'a']))->countBy();  // ['a' => 2, 'b' => 1]
```

#### flatten, collapse, chunk

```php
flatten(int|float $depth = INF): static
collapse(): static
chunk(int $size): static
```

`flatten` and `collapse` work as [the methods of `Arr`](./arrays.md#flatten-collapse). `chunk`
splits into collections of the given size, which keep the keys. A size below 1 throws
`InvalidParamException`.

```php
$letters = new ArrayCollection(['a', 'b', 'c']);

$letters->chunk(2);             // [['a', 'b'], [2 => 'c']]
$letters->chunk(2)->flatten();  // ['a', 'b', 'c']
```

#### merge, concat

```php
merge(iterable $items): static
concat(iterable $source): static
```

`merge` replaces the elements under equal string keys and appends the rest, as `array_merge()`.
`concat` appends everything and ignores the keys of the source.

```php
$settings = new ArrayCollection(['color' => 'red']);

$settings->merge(['color' => 'blue']);   // ['color' => 'blue']
$settings->concat(['color' => 'blue']);  // ['color' => 'red', 0 => 'blue']
```

#### flip, zip

```php
flip(): static
zip(iterable ...$items): static
```

`flip` swaps keys and values; an element that cannot be a key, such as an array, throws
`InvalidParamException`. `zip` pairs the elements by position and fills the gaps with `null`. It is
as long as the collection, extra items are dropped.

```php
(new ArrayCollection(['a', 'b']))->flip();       // ['a' => 0, 'b' => 1]
(new ArrayCollection(['a', 'b']))->zip([1, 2]);  // [['a', 1], ['b', 2]]
```

### Sorting

All of these keep the keys. Enums are ordered by their values.

#### sort, sortDesc, sortKeys, reverse

```php
sort(callable|int|null $func = null): static
sortDesc(int $options = SORT_REGULAR): static
sortKeys(int $options = SORT_REGULAR, bool $descending = false): static
reverse(): static
```

`sort` takes a comparison of two elements or the flags of PHP's `sort()`.

```php
$files = new ArrayCollection(['img12', 'img2']);

$files->sort();                                     // [0 => 'img12', 1 => 'img2']
$files->sort(SORT_NATURAL);                         // [1 => 'img2', 0 => 'img12']
$files->sort(static fn($a, $b) => strcmp($b, $a));  // [1 => 'img2', 0 => 'img12']
$files->reverse();                                  // [1 => 'img2', 0 => 'img12']
```

#### sortBy

```php
sortBy(array|string|callable $callback, int $options = SORT_REGULAR, bool $descending = false)
```

By a field, by the value a callback returns, or by a list of several things:

```php
$orders->sortBy('total')->pluck('id');                                      // [3, 1, 2]
$orders->sortBy('total', descending: true)->pluck('id');                    // [2, 1, 3]
$orders->sortBy(static fn(array $order) => -$order['total'])->pluck('id');  // [2, 1, 3]
$orders->sortBy(['customer', ['total', 'desc']])->pluck('id');              // [1, 3, 2]
```

An item of the list is a field, or a pair of a field and a direction. The direction is `'asc'` or
`'desc'` in any case, `true` for ascending or `false`, `SORT_ASC` or `SORT_DESC`, or a case of the
`SortDirection` enum of PHP 8.6. Anything else throws `InvalidParamException`. `$descending` is the
direction of the items that have none, and `$options` does not apply to a list.

```php
$orders->sortBy([['total', 'down']]);  // throws InvalidParamException: Unknown sort direction: 'down'
```

A callback inside a list is a different thing from a callback on its own: it compares two elements,
as in `usort()`.

```php
$byTotal = static fn(array $a, array $b) => $a['total'] <=> $b['total'];

$orders->sortBy(['customer', $byTotal])->pluck('id');            // [3, 1, 2]
$orders->sortBy(['customer', [$byTotal, 'desc']])->pluck('id');  // [1, 3, 2]
```

A missing field counts as `null`. A request that supplies the names of fields cannot choose a
function to run: a string is never called, and neither is an array of strings.

#### Callbacks and fields

`sortBy` and `groupBy` take an array both as a list of fields and as a callback. This is how they
tell one from the other:

| Argument                       | Meaning                                     |
|--------------------------------|---------------------------------------------|
| `'total'`                      | a field, even if there is such a function   |
| `['customer', 'total']`        | two fields, even if there is such a method  |
| `static fn(array $order) => …` | a callback                                  |
| an object with `__invoke()`    | a callback                                  |
| `[$object, 'method']`          | a callback                                  |
| `Foo::method(...)`             | a callback, the way to pass a static method |

Inside a list an array of strings is one item: for `sortBy` a field and a direction, for `groupBy` a
path. A path with a direction is written `[['customer', 'name'], 'desc']` or
`['customer.name', 'desc']`.

### Calculating

#### sum, avg, median, min, max

```php
sum(callable|string|null $callback = null): int|float
avg(callable|string|null $callback = null): int|float|null
median(callable|string|null $callback = null): int|float|null
min(callable|string|null $callback = null): mixed
max(callable|string|null $callback = null): mixed
```

Over the elements, a field of theirs or the results of a callback. For an empty collection `sum` is
`0` and the others are `null`.

```php
$orders->sum('total');                                         // 400
$orders->sum(static fn(array $order) => $order['total'] * 2);  // 800
$orders->avg('total');                                         // 133.33333333333334
$orders->median('total');                                      // 120
$orders->max('total');                                         // 200
```

What is not a number, `null` and booleans included, counts as `0` for `sum` and `avg`. `median`
leaves it out:

```php
$grades = new ArrayCollection([4, 5, null]);

$grades->avg();     // 3
$grades->median();  // 4.5
```

#### reduce

```php
reduce(Closure $func, mixed $initial = null): mixed
```

The callback receives the result so far and the value, without the key.

```php
(new ArrayCollection([1, 2, 3]))->reduce(static fn(int $sum, int $n) => $sum + $n, 0);  // 6
```

#### implode

```php
implode(string $glue = '', string|int|null $field = null): string
```

```php
$orders->implode(', ', 'id');  // '1, 2, 3'
```

### Chaining

#### each, tap, pipe

```php
each(callable $func): static
tap(callable $callback): static
pipe(callable $callback): mixed
```

`each` calls the function for every element and stops when it returns `false`. `tap` passes the
whole collection to the callback and ignores the result, `pipe` returns it.

```php
$orders->pipe(static fn(ArrayCollection $all) => $all->sum('total') / $all->count() > 100);  // true
```

#### when, unless

```php
when(mixed $value, callable $callback, ?callable $default = null): static
unless(mixed $value, callable $callback, ?callable $default = null): static
```

`when` calls the callback if the value is truthy and the default one otherwise, `unless` does the
opposite. The callback receives the collection and the value. It returns a collection, or nothing to
go on with the same one.

```php
$limit = 1;

$orders
    ->when($limit, static fn(ArrayCollection $all, int $limit) => $all->take($limit))
    ->pluck('id');  // [1]
```

#### lazy

```php
lazy(): Generator
```

A generator over the elements, for functions that need one.

### Your own collection class

Methods that return a new collection create it with `static`, so a subclass keeps its type through a
chain. A subclass with a different constructor overrides the protected
`createFrom(array|Collection $elements): static`.

```php
final class Orders extends ArrayCollection
{
    public function paid(): static
    {
        return $this->filter(static fn(array $order) => $order['paid']);
    }
}

(new Orders($orders))->sortBy('total')->paid()->pluck('id');  // [3, 1]
```

To accept collections in your own code, use the interfaces: `ReadableCollection` has the methods
that read, `Collection` extends it with the ones that write and `ArrayAccess`.

## HashCollection

A map with string keys. An object can be added without a key: its class becomes one.

```php
use Php\Support\Structures\Collections\HashCollection;

final class SendEmail
{
}

$handlers = new HashCollection();

$handlers[] = new SendEmail();

$handlers->hasKey(SendEmail::class);                          // true
$handlers->get(SendEmail::class) === $handlers['SendEmail'];  // true
```

### Reading and writing

```php
new HashCollection(array $elements = [])
get(string $key): mixed
set(string $key, mixed $value): void
add(object $element): bool
remove(string $key): mixed
hasKey(string $key): bool
contains(mixed $element): bool
clear(): void
count(): int
isEmpty(): bool
all(): array
toArray(): array
keys(): array
values(): array
```

- `add` and `$collection[] =` put an object under the name of its class. A second object of the same
  class replaces the first one.
- Appending something else without a key throws `InvalidParamException`.
- `get` and `remove` return `null` for a key that is not there.
- `keys` and `values` return arrays.

```php
$limits = new HashCollection(['daily' => 10]);

$limits->set('weekly', 50);
$limits->remove('daily');  // 10
$limits->keys();           // ['weekly']
$limits[] = 5;             // throws InvalidParamException
```

### Working with the elements

```php
map(Closure $func): static
filter(?Closure $func = null): static
each(callable $func): static
reduce(Closure $func, mixed $initial = null): mixed
implode(string $glue = ''): string
sortBy(?Closure $callback = null, bool $descending = false): static
partition(Closure $func): array
groupBy(Closure $groupBy): array
find(Closure $func): mixed
```

They work as in `ArrayCollection`, with these differences:

- `partition` passes the value first and the key second, as the rest do. Only `find` passes the key
  first.
- `reduce` passes the key as the third argument.
- `sortBy` takes a closure, or nothing to sort by the elements themselves. It does not take names of
  fields.
- `groupBy` returns a PHP array of collections and keeps the keys inside the groups.

```php
$limits = new HashCollection(['daily' => 10, 'weekly' => 50, 'hourly' => 1]);

$limits->sortBy();  // ['hourly' => 1, 'daily' => 10, 'weekly' => 50]
$limits->find(static fn(string $name, int $limit) => $limit > 5);  // 10
$limits->groupBy(static fn(int $limit) => $limit < 20 ? 'low' : 'high');
// [
//     'low' => ['daily' => 10, 'hourly' => 1],
//     'high' => ['weekly' => 50],
// ]
```

### Numeric keys

PHP turns a key like `'10'` into the integer `10`. `keys` and all callbacks give it back as a
string, but `foreach` and `all` do not:

```php
$codes = new HashCollection(['10' => 'ten']);

$codes->keys();             // ['10']
array_keys($codes->all());  // [10]
```
