# Upgrade guide

- [6.x → 7.0](#6x--70)
- [5.x → 6.0](#5x--60)

## 6.x → 7.0

PHP 8.6 is supported now, the other requirements are the same, and nothing is removed. What is
different is the result for some inputs, listed here by area. The full list, with the plain bug
fixes, is in the [changelog](./CHANGELOG.md).

The examples share these imports:

```php
use Php\Support\{Func, Storage};
use Php\Support\Helpers\{Arr, Bit, Json, Number, Str};
use Php\Support\Structures\Collections\{ArrayCollection, HashCollection};
use Php\Support\Types\GeoPoint;
```

### Check these first

**`sortBy()` and `groupBy()` never call an array of strings.** `['Foo', 'bar']` used to run
`Foo::bar()` when there was such a method, now it always means two fields. Pass a static method as
`Foo::bar(...)`. Closures, invokable objects and `[$object, 'method']` work as before.

```php
$rows->sortBy(['Foo', 'bar']);  // the fields Foo and bar
$rows->sortBy(Foo::bar(...));   // the callback
```

**`HashCollection` gives keys to callbacks as strings**, and so does `keys()`. PHP stores the key
`'10'` as an integer, and that is what the callbacks used to receive. Declare the parameter as
`string $key`: with `int $key` they may fail.

**`Storage::merge()` merges nested maps** instead of replacing them. To replace or to clear a map,
use `set()`.

```php
$storage = new Storage(['db' => ['host' => 'a', 'port' => 5432]]);

$storage->merge(['db' => ['host' => 'b']])->get('db.port');  // 6.1: null   7.0: 5432
```

**More things are errors.** These used to go on with a wrong result:

| Call                                                                               | Now                                                   |
|------------------------------------------------------------------------------------|-------------------------------------------------------|
| `sortBy([['name', 'down']])`, an unknown direction                                 | `InvalidParamException`; it used to mean "descending" |
| `ArrayCollection::flip()` with an array for an element                             | `InvalidParamException`; it used to skip it           |
| `Str::ulid()` with a negative timestamp or a too big one                           | `InvalidParamException`                               |
| `Bit` with a binary string that is wider than an integer or ends with a line break | `InvalidParamException`                               |
| `Arr::fromPostgresArray('{1,2')`, a literal that is cut off or malformed           | `InvalidParamException`; it used to lose elements     |
| a wrong type for a property without a value, in a class with `UseStorage`          | `TypeError`; the value used to go to the storage      |

### Arrays and `Storage`

**`Arr::set()` and `Arr::remove()` go into nested `ArrayAccess` objects.** `Arr::set()` used to
replace such an object with an array. Both now change the object itself, and `Storage` does the
same.

**`Arr::set()` writes to an exact top-level key**, the one `Arr::get()` reads:

```php
$config = ['db.host' => 'a'];

Arr::set($config, 'db.host', 'b');
// 6.1: ['db.host' => 'a', 'db' => ['host' => 'b']]   7.0: ['db.host' => 'b']
```

**`Arr::fromPostgresArray()` reads more literals correctly:**

```php
Arr::fromPostgresArray("{it's,ok}");  // 6.1: []   7.0: ["it's", 'ok']
Arr::fromPostgresArray('{-5}');       // 6.1: [-5.0]   7.0: [-5]
Arr::fromPostgresArray('{007}');      // 6.1: [7]   7.0: ['007']
```

**`Arr::flatten()` with a depth of 0 or less** returns the elements as they are. It used to flatten
all levels.

**`flatten()` goes into nested collections, `collapse()` accepts any iterable** as an element:

```php
$pairs = (new ArrayCollection([1, 2, 3]))->chunk(2);

count($pairs->flatten());                              // 6.1: 2   7.0: 3
Arr::collapse([[1], new HashCollection(['a' => 2])]);  // 6.1: [1]   7.0: [0 => 1, 'a' => 2]
```

### Fields, keys and groups

**A string for `keyBy()` is always a field.** A field called `date` or `key` used to call the
function of that name. Pass a function as `strtolower(...)`.

**Names of fields work for objects everywhere:** in `sum`, `avg`, `min`, `max`, `median`, `sortBy`,
`groupBy`, `countBy` and `unique`. The field of an object used to read as `null`.

```php
(new ArrayCollection([(object)['price' => 5], (object)['price' => 7]]))->sum('price');  // 6.1: 0   7.0: 12
```

**A field with a dot in its name wins over a path** in `keyBy`, `pluck`, `sortBy` with several
fields and `Func::dataGet()`, as in `Arr::get()`. For the path pass an array to `dataGet()`:

```php
Arr::pluck([['a.b' => 1, 'a' => ['b' => 2]]], 'a.b');        // 6.1: [2]   7.0: [1]
Func::dataGet(['a.b' => 1, 'a' => ['b' => 2]], 'a.b');       // 6.1: 2   7.0: 1
Func::dataGet(['a.b' => 1, 'a' => ['b' => 2]], ['a', 'b']);  // 2 in both
```

**A fraction stays a fraction when it becomes a key**, so `1.2` and `1.9` are two groups:

```php
$prices = new ArrayCollection([['price' => 1.2], ['price' => 1.9]]);

$prices->keyBy('price')->getKeys();  // 6.1: [1]   7.0: ['1.2', '1.9']
```

### Enums and JSON

**`Json::encode()` and `Arr::dataToArray()` write an enum as its value**, or as its name when it has
none, instead of an array of both. An enum that implements `Arrayable`, `Jsonable` or
`JsonSerializable` keeps that form.

```php
enum Status: string
{
    case Draft = 'draft';
}

Json::encode(['status' => Status::Draft]);
// 6.1: '{"status":{"name":"Draft","value":"draft"}}'   7.0: '{"status":"draft"}'
```

**`json_encode()` writes a `GeoPoint` as `toJson()` does**, with `longitude` and `latitude`. If something
reads `x` and `y` from that JSON, change it, or encode a `Point`. `GeoPoint` is `JsonSerializable` now,
which `Json::encode()` asks before `toJson()`: a class of yours that extends `GeoPoint` and overrides
`toJson()` has to override `jsonSerialize()` instead.

```php
json_encode(new GeoPoint(37.6, 55.7));
// 6.1: '{"x":37.6,"y":55.7}'   7.0: '{"longitude":37.6,"latitude":55.7}'
```

### Strings and numbers

```php
Str::toSnake('a1b2c3');                                         // 6.1: 'a_1_b2c_3'   7.0: 'a_1_b_2_c_3'
Str::toCamel('مرحبا');                                          // 6.1: ''   7.0: 'مرحبا'
Str::toLowerCamel('_UserId');                                   // 6.1: 'UserId'   7.0: 'userId'
Str::truncate('The quick brown fox', 9);                        // 6.1: 'The...'   7.0: 'The quick...'
Str::ucFirst('ß');                                              // 6.1: 'SS'   7.0: 'Ss'
Str::replaceByTemplate('{a}', ['{a}' => '{b}', '{b}' => 'x']);  // 6.1: 'x'   7.0: '{b}'
Number::safeInt("5\n");                                         // 6.1: 5   7.0: "5\n"
```

If you keep the results of `toSnake()` and the like for words with numbers in them, compare them
before the upgrade.

### The rest

- `ArrayCollection::unless()` passes the value itself to the callbacks. It used to pass `true` or
  `false`.
- `ArrayCollection::mapByKey()` applies the callback even when no value name is given.
- `Func::publicPropertyExists()` and `getPropertyValue()` find properties like `$user_id` and `$URL`
  too: they try the name as it is before its lower camel form.
- `Func::remoteStaticCallOrThrow()` without a class throws `InvalidValueException`, which is still a
  `\RuntimeException`.
- `Jsonable::toJson()` declares `int $options`. Classes that implement it without the type need no
  change.
- The string form of `ArrayCollection` ends with the id of the object instead of its hash.
- `Arr::dataToArray()` does not call a method that overrides it for nested values.
- `Arr` has new internal methods: `comparable()`, `field()`, `fieldsOf()`, `sortable()`, `toKey()` and
  `withoutReferences()`. A class of yours that extends `Arr` and has a method of the same name with
  another signature fails to load: rename it.
- The package does not call its own global functions any more. If you replaced one of them to change
  how the package works, that has no effect.

## 5.x → 6.0

### Requirements

PHP 8.5 or newer. `ext-intl` is not required but is strongly recommended: with it,
`Str::slugify()` and `Str::removeAccents()` transliterate the whole of Unicode instead of the
subset the bundled character maps cover.

### Removed

| Removed | Replacement |
|---|---|
| `remoteStaticCallOrTrow()` | `remoteStaticCallOrThrow()` — the misspelling was deprecated in 5.2.0 |
| `Php\Support\Interfaces\Prototype` | none; it declared only `__clone()`, which every object has |
| `Php\Support\Interfaces\Command` | none; a single `execute(): void`, unused |
| `UseErrorsBox::setError()` | `addError()` — deprecated in 5.3.0 |
| `Str::seemsUTF8()` | `URLify::seemsUTF8()` — the method was a one-line proxy |
| `Bit::exist()` | `Bit::hasFlagIn()` — same behaviour, a name that says what it does |
| `URLify::seemsUTF8Regex()` | none; it was the no-mbstring branch, unreachable since mbstring is required |

### Changed behaviour

These return different results for inputs they used to mishandle. Check any place where you store
or compare their output.

**`Str::slugify()` trims and collapses separators.**

```php
Str::slugify('Hello World!');   // 5.x: 'hello-world-'   6.0: 'hello-world'
Str::slugify('  --Hello--  ');  // 5.x: '-hello-'        6.0: 'hello'
```

**`Str::toSnake()` and friends split non-Latin words; `toCamel()` no longer discards them.**

```php
Str::toSnake('ПриветМир');   // 5.x: 'приветмир'   6.0: 'привет_мир'
Str::toCamel('ÜberStraße');  // 5.x: 'berStrae'    6.0: 'ÜberStraße'
```

The second one was silent data loss: every character outside the ASCII ranges was dropped.

**`Number::safeInt()` no longer truncates.**

```php
Number::safeInt('1.9');   // 5.x: 1 (int)   6.0: '1.9' (string)
```

**`B64` uses the RFC 4648 URL-safe alphabet.**

```php
B64::encodeSafe($data);  // 5.x: padding written as '~'   6.0: padding stripped
```

Output is now unpadded base64url, the form JWT and Go's `base64.RawURLEncoding` use. Python's
`urlsafe_b64decode` needs the padding put back, `atob()` in a browser needs `-` and `_` replaced with
`+` and `/`. `decodeSafe()` still accepts the old `~` form, so URLs minted by 5.x keep working.

`B64::decode()` is strict by default and returns `null` for invalid input instead of `''`. Pass
`false` as the second argument for the old lenient behaviour, or use the new `decodeOrThrow()`.

**`URLify::downcode()` transliterates more.** With `ext-intl` installed, text the bundled maps left
untouched — the `Œ`/`œ` ligature, CJK — is now transliterated.

### Signature changes

**`WithEnhancesForStrings::casesToString()` takes its arguments in the other order**, matching
`WithEnhances`:

```php
// 5.x
Status::casesToString('|', $decorator);
// 6.0
Status::casesToString($decorator, '|');
```

Both arguments are optional; the default decorator is the case value.

**`Point::castFromDatabase()` is static.**

```php
(new Point())->castFromDatabase($value);  // 5.x
Point::castFromDatabase($value);          // 6.0
```

**`Bit::decBinPad()` rejects negative values**, and `HashCollection::offsetSet()` throws
`InvalidParamException` — instead of a bare `TypeError` — when you append a non-object without a key.

### `ReadOnlyProperties` exposes nothing by default

The trait used to return any declared property, private ones included, so every internal field was
publicly readable. It now serves an explicit allow-list:

```php
class User
{
    use ReadOnlyProperties;

    protected string $name   = 'John';
    private string $password = 'secret';

    protected function readOnlyProperties(): array
    {
        return ['name'];
    }
}
```

Without the override the trait exposes nothing. The allow-list is a method rather than a property
because PHP requires a property declared in both a trait and the using class to be defined
identically.

### The global functions now live in a class

`Php\Support\Func` holds the implementations; the global functions are thin wrappers over it and
keep their names, so existing calls continue to work.

Prefer the class where it matters: every global is declared under `function_exists()`, so a name
already taken — Laravel defines `value()`, `class_basename()` and `class_uses_recursive()` — wins
silently, and which implementation runs depends on autoload order.

```php
value($x);              // still works
Func::value($x);        // cannot be shadowed
```

One name differs: `findSetterMethodByProp()` is `Func::findSetterMethod()`, symmetric with
`findGetterMethod()`. The global keeps its old name.
