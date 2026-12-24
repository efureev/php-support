# PostgreSQL

Reading and writing of two PostgreSQL types, arrays and points, in their text form. There is no
connection to a database here: you get a string to bind to a query, or parse a string that a query
returned.

```php
use Php\Support\Helpers\Arr;
use Php\Support\Types\{GeoPoint, Point};
```

For an `IN` list of enum values see
[`casesToEscapeString`](./enums.md#casestostring-casestoescapestring).

## Arrays

### Arr::toPostgresArray

```php
Arr::toPostgresArray(array $array): string
```

The literal of an array. Keys are dropped, nested arrays become nested ones, an enum gives its
value. An element is quoted only if the syntax needs it, and a comma or a quote inside of a value is
escaped.

```php
Arr::toPostgresArray(['a,b', 'plain', '', null]);  // '{"a,b",plain,"",NULL}'
Arr::toPostgresArray([1, 2.5, true]);              // '{1,2.5,true}'
Arr::toPostgresArray([[1, 2], [3, 4]]);            // '{{1,2},{3,4}}'
```

The result is one value of an array type. Bind it as a parameter, it is not escaped for being put
into the text of a query.

### Arr::fromPostgresArray

```php
Arr::fromPostgresArray(?string $s, int $start = 0, ?int &$end = null): array
```

The elements of a literal, as PostgreSQL writes it. `$start` and `$end` serve the parsing of nested
arrays, leave them out.

```php
Arr::fromPostgresArray('{"a,b",plain}');  // ['a,b', 'plain']
Arr::fromPostgresArray('{{1,2},{3,4}}');  // [[1, 2], [3, 4]]
Arr::fromPostgresArray('[0:1]={10,20}');  // [10, 20] — with explicit bounds
Arr::fromPostgresArray(null);             // []
```

A literal does not say what type the column has, so not every value survives the way there and back:

- **`NULL` becomes the string `'NULL'`.**
- **What looks like a number becomes one.** `1.10` and `1e5` from a `text[]` come back as `1.1` and
  `100000.0`. An integer that an `int` cannot hold unchanged, too large or with leading zeros, stays
  a string.
- **Booleans become the strings `'t'` and `'f'`**, as PostgreSQL writes them.
- A string that does not begin like an array literal gives an empty array. One that does but is cut off,
  malformed or nested deeper than 512 levels throws `InvalidParamException`.

```php
Arr::fromPostgresArray('{NULL,1.10,007,t}');  // ['NULL', 1.1, '007', 't']
```

Where this matters, select `to_json(column)` instead and use
[`Json::decode`](./json.md#decode-decodeorthrow).

### Arr::fromPostgresArrayWithBraces

```php
Arr::fromPostgresArrayWithBraces(
    ?string $s,
    int $start = 0,
    ?int &$end = null,
    array $braces = ['{', '}']
): array
```

The same parser for a notation with other braces. An apostrophe is a quote there too.

```php
Arr::fromPostgresArrayWithBraces("['a','b,c']", braces: ['[', ']']);  // ['a', 'b,c']
```

## Points

### Arr::toPostgresPoint, Arr::fromPostgresPoint

```php
Arr::toPostgresPoint(array $array): ?string
Arr::fromPostgresPoint(?string $value): ?array
```

A pair of numbers to a literal and back. An array of another length and a malformed literal give
`null`.

```php
Arr::toPostgresPoint([37.6, 55.7]);     // '(37.6,55.7)'
Arr::fromPostgresPoint('(37.6,55.7)');  // [37.6, 55.7]
Arr::fromPostgresPoint('37.6,55.7');    // null
```

### Point, GeoPoint

```php
new Point(float $x = 0, float $y = 0)
static fromArray(array $array): ?self
static castFromDatabase(?string $value): ?static
static fromJson(?string $string): ?Jsonable
static calcDistance(Point $point1, Point $point2): float
toArray(): array
toJson(int $options = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE): ?string
toPgDB(): string
```

Objects for a point, with public properties `x` and `y`. `GeoPoint` is a `Point` whose JSON has
`longitude`, which is `x`, and `latitude`, which is `y`.

```php
$point = GeoPoint::castFromDatabase('(37.6,55.7)');

$point->x;         // 37.6
$point->toPgDB();  // '(37.6,55.7)'
$point->toJson();  // '{"longitude":37.6,"latitude":55.7}'

GeoPoint::fromJson('{"longitude":37.6,"latitude":55.7}')->y;  // 55.7
Point::fromArray([1, 2])->toArray();                          // [1.0, 2.0]
```

- `castFromDatabase` and `fromJson` return `null` for a value that does not describe a point.
  `fromArray` throws `InvalidParamException` if there are not exactly two elements.
- `calcDistance` is the distance on a plane, in the units of the coordinates. It is not a distance
  on the surface of the Earth.
- `json_encode($point)` gives the same as `toJson()`. For a `GeoPoint` that is the work of
  `jsonSerialize()`: a class that extends it to write other names has to override this method.

```php
Point::calcDistance(new Point(0, 0), new Point(3, 4));  // 5.0
```
