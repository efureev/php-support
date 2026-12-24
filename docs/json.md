# JSON

`Php\Support\Helpers\Json` wraps `json_encode()` and `json_decode()`. The defaults are what you
usually want: slashes and Unicode are not escaped, objects become arrays.

```php
use Php\Support\Helpers\Json;
```

There are two ways to deal with failures. `encode` and `decode` return `null`, `encodeOrThrow` and
`decodeOrThrow` throw `InvalidValueException`, which belongs to the
[exceptions of the package](./exceptions.md).

## Encoding

### encode, encodeOrThrow

```php
Json::encode(
    $value,
    int $options = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
    int $depth = 512
): ?string
Json::encodeOrThrow(
    mixed $value,
    int $options = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
    int $depth = 512
): string
```

```php
Json::encode(['url' => 'a/b', 'name' => 'Ёж']);  // '{"url":"a/b","name":"Ёж"}'

Json::encode("\xff");         // null
json_last_error_msg();        // 'Malformed UTF-8 characters, possibly incorrectly encoded'
Json::encodeOrThrow("\xff");  // throws InvalidValueException
```

**An empty object is written as `[]`.** Objects are converted to arrays first, and an empty array
has no way to tell that it was an object. With `JSON_FORCE_OBJECT` all lists become objects.

```php
Json::encode(['meta' => new stdClass()]);  // '{"meta":[]}'
```

`encode` still throws in two cases: `JsonException` if you pass `JSON_THROW_ON_ERROR`, and
`InvalidParamException` if an iterator has keys that an array cannot have, as `WeakMap` does.

### How objects are converted

Before encoding, everything goes through [`Arr::dataToArray`](./arrays.md#toarray-datatoarray). An
object is read in the first of these ways that it supports:

1. `JsonSerializable::jsonSerialize()`
2. `Jsonable::toJson()`
3. `Arrayable::toArray()`, or iteration if it is `Traversable`
4. a date, a time zone or an interval gives the same fields as in `json_encode()`
5. an enum gives its value, or its name when it has no value
6. any other object gives its public properties

```php
use Php\Support\Interfaces\Arrayable;

enum Status: string
{
    case Draft = 'draft';
}

final class Post implements Arrayable
{
    public function toArray(): array
    {
        return ['status' => Status::Draft, 'at' => new DateTimeImmutable('2026-01-01 UTC')];
    }
}

Json::encode(new Post());
// '{"status":"draft","at":{"date":"2026-01-01 00:00:00.000000","timezone_type":3,"timezone":"UTC"}}'
```

A value that contains itself cannot be encoded: the result is `null`, with the reason in
`json_last_error()`, or an exception.

### prettyPrint, htmlEncode

```php
Json::prettyPrint(mixed $value, int $depth = 512): ?string
Json::htmlEncode($value): ?string
```

`prettyPrint` adds line breaks and indents. `htmlEncode` escapes `<`, `>`, `&` and both quotes, so
the result can be put into a page.

```php
Json::htmlEncode(['text' => '</script>']);  // '{"text":"\u003C\/script\u003E"}'
```

## Decoding

### decode, decodeOrThrow

```php
Json::decode(?string $json, bool $asArray = true, int $options = 0, int $depth = 512)
Json::decodeOrThrow(?string $json, bool $asArray = true, int $options = 0, int $depth = 512): mixed
```

`decode` returns `null` for invalid JSON, for an empty string and for the valid document `null`
alike. When you need to tell them apart, use `decodeOrThrow`: it accepts the document `null` and
throws for the rest.

```php
Json::decode('{"a":1}');            // ['a' => 1]
Json::decode('{"a":1}', false)->a;  // 1
Json::decode('{oops');              // null

Json::decodeOrThrow('{oops');  // throws InvalidValueException
Json::decodeOrThrow('');       // throws InvalidValueException
Json::decodeOrThrow('null');   // null
```

### isValid

```php
Json::isValid(?string $json, int $depth = 512): bool
```

Checks without decoding. `null` and an empty string are not valid.

```php
Json::isValid('{"a":1}');  // true
Json::isValid('{oops');    // false
```

## Interfaces

Implement one of them in `Php\Support\Interfaces` to tell the package how to read your class.

```php
Arrayable::toArray(): array
Jsonable::toJson(int $options = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE): ?string
static Jsonable::fromJson(string $string): ?Jsonable
```

The collections and `Storage` are `Arrayable`, [`Point`](./postgresql.md#point-geopoint) is both.
PHP itself knows neither of the two: `json_encode()` needs `JsonSerializable`, which the collections and
`GeoPoint` implement as well.
