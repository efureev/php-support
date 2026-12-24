# Numbers, bits and Base64

Three classes of static methods in `Php\Support\Helpers`.

```php
use Php\Support\Helpers\{B64, Bit, Number};
```

## Number

### format

```php
Number::format(
    int|float $value,
    int $decimals = 0,
    string $decimalSeparator = '.',
    string $thousandsSeparator = ' '
): string
```

`number_format()` with a space between the thousands.

```php
Number::format(1234567.891, 2);            // '1 234 567.89'
Number::format(1234567.891, 2, ',', '.');  // '1.234.567,89'
```

### humanize

```php
Number::humanize(int|float $bytes, int $precision = 1): string
```

A size in bytes for people. The units go by 1024, from `B` to `PB`. A negative size throws
`InvalidParamException`.

```php
Number::humanize(500);         // '500 B'
Number::humanize(1536);        // '1.5 KB'
Number::humanize(1234567, 2);  // '1.18 MB'
Number::humanize(1024);        // '1 KB' — trailing zeros are dropped
```

### ordinal

```php
Number::ordinal(int $value): string
```

The number with its English suffix.

```php
Number::ordinal(1);   // '1st'
Number::ordinal(12);  // '12th'
Number::ordinal(22);  // '22nd'
```

### clamp

```php
Number::clamp(int|float $value, int|float $min, int|float $max): int|float
```

The value, or the nearest end of the range. A range with `$min` above `$max` throws
`InvalidParamException`.

```php
Number::clamp(15, 0, 10);  // 10
Number::clamp(7, 0, 10);   // 7
```

### percentage

```php
Number::percentage(int|float $value, int|float $total, int $precision = 2): ?float
```

`null` when the total is zero.

```php
Number::percentage(1, 3);     // 33.33
Number::percentage(50, 200);  // 25.0
Number::percentage(1, 0);     // null
```

### safeInt

```php
Number::safeInt(int|string $value): int|string
```

An integer for an API that JavaScript reads. JavaScript is exact only up to
`Number::MAX_SAFE_INTEGER`, 9007199254740991. A larger integer, by its absolute value, comes back as
a string, a smaller one as an `int`. A string that is not an integer is returned as it is.

```php
Number::safeInt('42');              // 42
Number::safeInt(9007199254740993);  // '9007199254740993'
Number::safeInt('1.9');             // '1.9'
Number::safeInt('007');             // 7
```

### isInteger

```php
Number::isInteger(mixed $value): bool
```

True for an integer, for a whole float within the range of `int`, and for a string that is written
exactly as an integer is.

```php
Number::isInteger('42');   // true
Number::isInteger(4.0);    // true
Number::isInteger('042');  // false
Number::isInteger('4.0');  // false
Number::isInteger(true);   // false
```

## Bit

Flags in an integer. Where a method takes `int|string $value`, a string is a binary number: `'110'`
is `6`. A string with anything but `0` and `1`, or with more bits than an integer has, throws
`InvalidParamException`.

```php
const READ   = 1;
const WRITE  = 2;
const DELETE = 4;
```

### grant, addFlag, removeFlag, toggleFlag

```php
Bit::grant(array $list): int
Bit::addFlag(int|string $value, int $bit): int
Bit::removeFlag(int|string $value, int $bit): int
Bit::toggleFlag(int|string $value, int $bit): int
```

`grant` makes a mask of a list of flags. The others return a changed mask.

```php
$mask = Bit::grant([READ, WRITE]);  // 3

Bit::addFlag($mask, DELETE);    // 7
Bit::removeFlag($mask, WRITE);  // 1
Bit::toggleFlag($mask, READ);   // 2
```

### checkFlag, hasAll, hasAny, hasFlagIn

```php
Bit::checkFlag(int|string $value, int $bit): bool
Bit::hasAll(int|string $value, array $bits): bool
Bit::hasAny(int|string $value, array $bits): bool
Bit::hasFlagIn(array $list, int $bit): bool
```

```php
$mask = Bit::grant([READ, WRITE]);

Bit::checkFlag($mask, WRITE);          // true
Bit::hasAll($mask, [READ, DELETE]);    // false
Bit::hasAny($mask, [READ, DELETE]);    // true
Bit::hasFlagIn([READ, WRITE], WRITE);  // true — the list is made into a mask first
```

`checkFlag` with several bits at once is true if any of them is set, use `hasAll` to check for all.
For an empty list both `hasAll` and `hasAny` are false.

### flags

```php
Bit::flags(int|string $value): array
```

The flags a mask consists of, the lowest first.

```php
Bit::flags(6);  // [2, 4]
```

### decBinPad

```php
Bit::decBinPad(int $bit, int $length): string
```

A binary number padded with zeros. `$length` is the least width, a longer number is not cut. A
negative argument throws `InvalidParamException`.

```php
Bit::decBinPad(5, 8);    // '00000101'
Bit::decBinPad(255, 4);  // '11111111'
```

## B64

### encode, decode, decodeOrThrow

```php
B64::encode(string $data): string
B64::decode(string $data, bool $strict = true): ?string
B64::decodeOrThrow(string $data): string
```

`decode` returns `null` for characters outside of the alphabet, unlike `base64_decode()`, which
skips them. With `$strict` set to `false` they are skipped here too. `decodeOrThrow` throws
`InvalidParamException`.

```php
B64::encode('Hello');       // 'SGVsbG8='
B64::decode('SGVsbG8=');    // 'Hello'
B64::decode('SGVs!bG8=');   // null
B64::decodeOrThrow('***');  // throws InvalidParamException
```

### encodeSafe, decodeSafe

```php
B64::encodeSafe(string $data): string
B64::decodeSafe(string $data, bool $strict = true): ?string
```

Base64url: `-` and `_` for `+` and `/`, and no padding, as in JWT and in Go's
`base64.RawURLEncoding`. Python's `urlsafe_b64decode()` needs the padding back, `atob()` in a
browser needs `+` and `/` back.

```php
B64::encode("\xff\xfe\xfd\xfc");      // '//79/A=='
B64::encodeSafe("\xff\xfe\xfd\xfc");  // '__79_A'
B64::decodeSafe('SGVsbG8');           // 'Hello'
```

`decodeSafe` accepts the value with or without the padding, and with the `~` that version 5 wrote
for it.
