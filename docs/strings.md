# Strings

`Php\Support\Helpers\Str` is a set of static methods for UTF-8 strings. Lengths and positions are
counted in characters, not in bytes, and letters of any script are letters.

```php
use Php\Support\Helpers\Str;
```

`URLify`, which does the transliteration for slugs, is [at the end of the page](#transliteration).

## Case

### toSnake, toKebab, toScreamingSnake

```php
Str::toSnake(string $str): string
Str::toKebab(string $str): string
Str::toScreamingSnake(string $str): string
```

```php
Str::toSnake('getHTTPResponse');         // 'get_http_response' — an acronym is one word
Str::toSnake('ПриветМир');               // 'привет_мир'
Str::toKebab('BackgroundColor');         // 'background-color'
Str::toScreamingSnake('maxUploadSize');  // 'MAX_UPLOAD_SIZE'
Str::toSnake('user2FA');                 // 'user_2_fa' — a number is a word of its own
```

Spaces, `_` and `-` separate words. Other punctuation stays where it is: `foo.bar` is `foo.bar` in
snake case.

### toDelimited, toScreamingDelimited

```php
Str::toDelimited(string $str, string $delimiter): string
Str::toScreamingDelimited(string $str, string $delimiter, bool $screaming): string
```

The same with a delimiter of your own.

```php
Str::toDelimited('getHTTPResponse', '.');                 // 'get.http.response'
Str::toScreamingDelimited('getHTTPResponse', '.', true);  // 'GET.HTTP.RESPONSE'
```

### toCamel, toLowerCamel, toCamelInitCase

```php
Str::toCamel(string $str): string
Str::toLowerCamel(string $str): string
Str::toCamelInitCase(string $str, bool $initCase): string
```

```php
Str::toCamel('user_first_name');  // 'UserFirstName'
Str::toCamel('über_straße');      // 'ÜberStraße'
Str::toLowerCamel('user_id');     // 'userId'
Str::toLowerCamel('_UserId');     // 'userId'
```

Everything except letters and digits is dropped, but only spaces, `_` and `-` start a new word.
Capitals inside a word are kept, so an acronym in front loses only the first one:

```php
Str::toCamel('foo.bar-baz');      // 'FoobarBaz'
Str::toLowerCamel('HTTPServer');  // 'hTTPServer'
```

`toCamelInitCase` is what both of them use: `$initCase` says whether the first word gets a capital.

### title, ucFirst, lcFirst

```php
Str::title(string $str): string
Str::ucFirst(string $str): string
Str::lcFirst(string $str): string
```

`title` capitalises every word and puts the rest in lower case. The other two change the first
letter only.

```php
Str::title('hello wORLD');  // 'Hello World'
Str::ucFirst('élan');       // 'Élan'
Str::lcFirst('École');      // 'école'
```

### clearCache

```php
Str::clearCache(): void
```

The snake, kebab, delimited and camel conversions remember their results for the life of the
process. Each of the two caches is limited to `Str::CACHE_LIMIT` strings, 1000, so they do not grow
without end. Call `clearCache` in a long-running worker to free them earlier.

## Slugs

### slugify

```php
Str::slugify(string $str, string $separator = '-', bool $firstLetterOnly = false): string
```

Lower-case Latin letters and digits, with one separator between the words and none at the ends.

```php
Str::slugify('Привет, мир!');       // 'privet-mir'
Str::slugify('Il était une fois');  // 'il-etait-une-fois'
Str::slugify('Hello World', '_');   // 'hello_world'
Str::slugify('!!!');                // '' — there may be nothing left
```

`$firstLetterOnly` is for places where a digit must not come first, such as an HTML id: the first
digit becomes a word. Only that digit does, so `10` turns into `one0`.

```php
Str::slugify('7 wonders', firstLetterOnly: true);  // 'seven-wonders'
```

The result for a non-Latin text depends on `ext-intl`, see [Transliteration](#transliteration).

### slugifyWithFormat

```php
Str::slugifyWithFormat(
    string $str,
    string $separator = '-',
    string $format = '([^a-z\d]+)',
    bool $firstLetterOnly = false
): string
```

`$format` is a regular expression, without delimiters, for what separates the words. It is applied
to the text in lower case. An invalid one throws `InvalidParamException`. Do not take it from user
input.

```php
Str::slugifyWithFormat('Release Notes v1.2.txt', '-', '([^a-z\d.]+)');  // 'release-notes-v1.2.txt'
```

### removeAccents

```php
Str::removeAccents(string $str, string $language = ''): string
```

Transliterates to ASCII and keeps the case, the spaces and the punctuation. The language is the one
of [`URLify::downcode`](#transliteration).

```php
Str::removeAccents('Crème Brûlée');  // 'Creme Brulee'
Str::removeAccents('Über', 'de');    // 'Ueber'
```

## Shortening and masking

### truncate, limit

```php
Str::truncate(string $str, int $length, string $append = '...'): string
Str::limit(string $str, int $length = 100, string $append = '...'): string
```

Both leave a text that fits alone. `limit` cuts at exactly `$length` characters. `truncate` then
goes back to the last space, so it does not leave a part of a word; a single long word is still cut.

```php
Str::limit('The quick brown fox', 12);     // 'The quick br...'
Str::truncate('The quick brown fox', 12);  // 'The quick...'
Str::truncate('Supercalifragilistic', 5);  // 'Super...'
```

`$append` is not counted, so the result can be longer than `$length`. `truncate` also drops a last
word that would fit exactly: with a length of `9` the example gives `The...`. A length below 1
throws `InvalidParamException`.

### mask, replaceStrTo

```php
Str::mask(string $str, string $character = '*', int $index = 0, ?int $length = null): string
Str::replaceStrTo(string $str, int $from_start, int $from_end, string $toStr = '*'): string
```

`mask` hides `$length` characters from `$index` on, or everything up to the end. A negative index
counts from the end. `replaceStrTo` takes the number of characters to leave at both ends.

```php
Str::mask('4111111111111111', '*', 4, 8);  // '4111********1111'
Str::mask('4111111111111111', '*', -4);    // '411111111111****'
Str::mask('secret');                       // '******'

Str::replaceStrTo('4111111111111111', 4, 4);  // '4111********1111'
Str::replaceStrTo('abc', 2, 2);               // 'abc' — nothing between the ends, nothing is hidden
```

The last line matters when you hide something secret: a short value comes back as it is.

## Spaces and padding

### squish, removeMultiSpace

```php
Str::squish(string $str): string
Str::removeMultiSpace(string $str): string
```

Both replace a run of spaces, tabs and line breaks with one space. `squish` also trims the ends. A
non-breaking space is left alone.

```php
Str::squish("  too   much \n space ");            // 'too much space'
Str::removeMultiSpace("  too   much \n space ");  // ' too much space '
```

### padLeft, padRight, padBoth

```php
Str::padLeft(string $str, int $length, string $pad = ' '): string
Str::padRight(string $str, int $length, string $pad = ' '): string
Str::padBoth(string $str, int $length, string $pad = ' '): string
```

`str_pad()` that counts characters. A string that is long enough stays as it is, an empty `$pad`
throws `InvalidParamException`.

```php
Str::padLeft('7', 3, '0');   // '007'
Str::padRight('ё', 3, '.');  // 'ё..'
Str::padBoth('ab', 5, '-');  // '-ab--'
```

### wrap

```php
Str::wrap(string $str, string $before, ?string $after = null): string
```

```php
Str::wrap('name', '"');       // '"name"'
Str::wrap('name', '<', '>');  // '<name>'
```

## Searching

### contains, startsWith, endsWith

```php
Str::contains(string $haystack, string|array $needles, bool $ignoreCase = false): bool
Str::startsWith(string $haystack, string|array $needles): bool
Str::endsWith(string $haystack, string|array $needles): bool
```

True when at least one of the needles matches. An empty needle never does, unlike in
`str_contains()`.

```php
Str::contains('Hello World', ['foo', 'World']);  // true
Str::contains('Hello World', 'WORLD');           // false
Str::contains('Hello World', 'WORLD', true);     // true
Str::startsWith('report.pdf', ['doc', 'rep']);   // true
Str::endsWith('report.pdf', '.pdf');             // true
```

### before, after, between

```php
Str::before(string $str, string $search): string
Str::after(string $str, string $search): string
Str::between(string $str, string $from, string $to): string
```

The part of the string around the first occurrence. When there is none, `before` and `after` return
the whole string, and `between` returns an empty one.

```php
Str::before('user@example.com', '@');  // 'user'
Str::after('user@example.com', '@');   // 'example.com'
Str::after('user', '@');               // 'user'

Str::between('[a] [b]', '[', ']');  // 'a'
Str::between('a', '[', ']');        // ''
```

### trimPrefix, trimSuffix

```php
Str::trimPrefix(string $str, string $prefix): string
Str::trimSuffix(string $str, string $suffix): string
```

Remove the prefix or the suffix once, if it is there. `ltrim()` and `rtrim()` take a set of
characters instead.

```php
Str::trimSuffix('index.php', '.php');  // 'index'
Str::trimPrefix('foofoobar', 'foo');   // 'foobar'
```

### isRegExp

```php
Str::isRegExp(string $regex): bool
```

Whether the string is a valid regular expression, delimiters included.

```php
Str::isRegExp('/^a+$/');  // true
Str::isRegExp('/(/');     // false
```

## Templates

### replaceByTemplate

```php
Str::replaceByTemplate(string $str, array $replace): string
```

Replaces the keys of the array with its values. There is no special syntax: a placeholder is any
string. The text is gone through once and the longest key goes first, so a value that looks like a
placeholder is not replaced again.

```php
Str::replaceByTemplate('{greeting}, {name}!', ['{greeting}' => 'Hello', '{name}' => 'Ada']);
// 'Hello, Ada!'

Str::replaceByTemplate('{a}', ['{a}' => '{b}', '{b}' => 'x']);  // '{b}'
```

For the strings of an array there is [`Arr::replaceByTemplate`](./arrays.md#replacebytemplate).

## Identifiers

### random, uuid, ulid

```php
Str::random(int $length = 16): string
Str::uuid(): string
Str::ulid(?int $timestampMs = null): string
```

`random` gives Latin letters and digits from a cryptographically secure generator, fit for tokens.
`uuid` is a random UUID, version 4 of RFC 4122.

`ulid` is 26 characters that sort by the time of creation. Within one millisecond the order is
random. The timestamp may be given in milliseconds; one that is negative or wider than 48 bits
throws `InvalidParamException`.

```php
Str::random();             // e.g. 'yI78MVdvVS2I3W7k'
Str::uuid();               // e.g. 'c09631aa-fb25-4aec-8695-30b1731750d2'
Str::ulid();               // e.g. '01HF7YAT00ZH292J4YT36GQVNR'
Str::ulid(1700000000000);  // e.g. '01HF7YAT00ZH292J4YT36GQVNR' — the first ten characters are the time
```

## Transliteration

`Php\Support\Helpers\URLify` turns text into ASCII. `slugify` and `removeAccents` are built on it.

```php
URLify::downcode(string $text, string $language = ''): string
URLify::seemsUTF8(string $string): bool
```

```php
use Php\Support\Helpers\URLify;

URLify::downcode('Übergröße');        // 'Ubergrosse'
URLify::downcode('Übergröße', 'de');  // 'Uebergroesse'

URLify::seemsUTF8("\xe9t\xe9");  // false
```

`$language` applies the rules of one language first: `de`, `el`, `tr`, `ru`, `uk`, `cs`, `pl`, `ro`,
`lv`, `lt`, `vn`, `ar`, `sr`, `az`, `fi` or `fa`. An unknown one is ignored. Text that is not valid
UTF-8 is taken for ISO-8859-1.

**Install `ext-intl` if you deal with more than Latin.** With it the whole of Unicode is
transliterated by ICU. Without it the package uses maps of its own, which cover Latin, Cyrillic,
Greek and some more scripts, but not the `Œ` ligature or Chinese and Japanese:

```php
Str::slugify('Œuvre');  // 'oeuvre' — 'uvre' without ext-intl
Str::slugify('日本語');    // 'ri-ben-yu' — '' without ext-intl
```

The two also differ in details: `Київ` is `Kiiv` with ICU and `Kiyiv` with the maps. If you store
slugs, keep the extension the same on all servers.
