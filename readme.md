<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="art/hero-dark.png">
    <img src="art/hero-light.png" alt="PHP Support. Strict helpers, no dependencies. Arr::get($config, 'db.host') gives 'localhost'">
  </picture>
</p>

<h1 align="center">PHP Support</h1>

<p align="center">
  <strong>The small things you write in every project, written once.</strong><br>
  Array and string helpers, collections, a dot-notation storage, enums, typed exceptions and traits, with no runtime dependencies.
</p>

<p align="center">
  <a href="https://packagist.org/packages/efureev/support"><img src="https://img.shields.io/packagist/v/efureev/support" alt="Latest Stable Version"></a>
  <a href="https://www.php.net/releases/8.5/en.php"><img src="https://img.shields.io/badge/php-%3E%3D%208.5-blue" alt="PHP Version"></a>
  <a href="https://github.com/efureev/php-support/actions/workflows/php.yml"><img src="https://github.com/efureev/php-support/actions/workflows/php.yml/badge.svg?branch=master" alt="Build Status"></a>
  <a href="https://packagist.org/packages/efureev/support"><img src="https://img.shields.io/packagist/dt/efureev/support" alt="Total Downloads"></a>
  <a href="./LICENSE"><img src="https://img.shields.io/packagist/l/efureev/support" alt="License"></a>
</p>

Most projects grow their own `helpers.php`: a getter for nested arrays, a slugifier, a check of a
bit mask. This package is that file, extracted, tested and documented.

- **No runtime dependencies**, only extensions that come with PHP.
- **Characters, not bytes.** Case conversion, padding, shortening and masking work in any script.
- **One interface for all exceptions of the package**, so a single `catch` covers them.
- **Tested on PHP 8.5 and 8.6**, with and without `ext-intl`. The tests cover 98% of the lines and
  fail on any warning or deprecation, and PHPStan checks the code at level 7.

## Install

```bash
composer require efureev/support
```

It needs PHP 8.5 or newer with `ctype`, `json` and `mbstring`. Install `ext-intl` as well if you
make slugs of non-Latin text: without it the package uses
[character maps of its own](./docs/strings.md#transliteration), which know less.

<details>
<summary>Older PHP</summary>

Composer picks the newest version that your PHP can run. To set it yourself:

| PHP       | Version                                    |
|-----------|--------------------------------------------|
| 8.4       | `composer require efureev/support "^5.3"`  |
| 8.1 – 8.3 | `composer require efureev/support "^4.29"` |
| 8.0       | `composer require efureev/support "^4.16"` |
| 7.4       | `composer require efureev/support "^3.1"`  |
| 7.2 – 7.3 | `composer require efureev/support "^2.14"` |

</details>

## A quick look

Nested arrays without a pile of `isset()`, and rows without loops:

```php
use Php\Support\Helpers\Arr;

$config = ['db' => ['host' => 'localhost', 'ports' => [5432, 5433]]];

Arr::get($config, 'db.host');              // 'localhost'
Arr::get($config, 'db.user', 'postgres');  // 'postgres'
Arr::set($config, 'db.user', 'admin');
Arr::has($config, 'db.user');              // true

$users = [['id' => 7, 'name' => 'Ada'], ['id' => 9, 'name' => 'Linus']];

Arr::pluck($users, 'name', 'id');  // [7 => 'Ada', 9 => 'Linus']
```

Strings in any language:

```php
use Php\Support\Helpers\Str;

Str::slugify('Привет, мир!');              // 'privet-mir'
Str::toSnake('getHTTPResponse');           // 'get_http_response'
Str::truncate('The quick brown fox', 12);  // 'The quick...'
Str::mask('4111111111111111', '*', 4, 8);  // '4111********1111'
```

Collections that can be chained:

```php
use Php\Support\Structures\Collections\ArrayCollection;

$orders = new ArrayCollection([
    ['id' => 1, 'customer' => 'ada', 'total' => 120, 'paid' => true],
    ['id' => 2, 'customer' => 'linus', 'total' => 200, 'paid' => false],
    ['id' => 3, 'customer' => 'ada', 'total' => 80, 'paid' => true],
]);

$orders->sortBy(['customer', ['total', 'desc']])->pluck('id')->all();  // [1, 3, 2]

$orders
    ->filter(static fn(array $order) => $order['paid'])
    ->groupBy('customer')
    ->map(static fn(ArrayCollection $own) => $own->sum('total'))
    ->all();  // ['ada' => 200]
```

What PHP's enums do not have:

```php
use Php\Support\Enums\WithEnhancesForStrings;

enum Status: string
{
    use WithEnhancesForStrings;

    case Draft     = 'draft';
    case Published = 'published';
}

Status::labels();               // ['draft' => 'Draft', 'published' => 'Published']
Status::tryFromName('Draft');   // Status::Draft
Status::casesToEscapeString();  // "'draft', 'published'" — for an SQL IN list
```

## Documentation

| Page                                                 | What is there                                                                      |
|------------------------------------------------------|------------------------------------------------------------------------------------|
| [Arrays](./docs/arrays.md)                           | paths like `db.host`, selecting, reshaping, sorting                                |
| [Strings](./docs/strings.md)                         | case, slugs, shortening and masking, UUID and ULID, transliteration                |
| [Collections](./docs/collections.md)                 | `ArrayCollection` for lists and rows, `HashCollection` for registries              |
| [Storage](./docs/storage.md)                         | nested data behind a path, as an object or as an array                             |
| [JSON](./docs/json.md)                               | encoding and decoding that can throw, objects and enums included                   |
| [Numbers, bits and Base64](./docs/numbers.md)        | formatting, sizes, integers safe for JavaScript, flags, base64url                  |
| [Enums](./docs/enums.md)                             | names, values and labels, lookup by name                                           |
| [PostgreSQL](./docs/postgresql.md)                   | array and point literals                                                           |
| [Conditional handler](./docs/conditional-handler.md) | a piece of work that knows its condition                                           |
| [Traits](./docs/traits.md)                           | singleton, errors, metadata, configuration, storage and hooks for your own classes |
| [Exceptions](./docs/exceptions.md)                   | what is thrown and when, and ready exceptions for your code                        |
| [Functions](./docs/functions.md)                     | `dataGet`, `isTrue`, `classBasename` and others, as `Func` or as global functions  |
| [Testing helpers](./docs/testing.md)                 | assertions and access to private members for PHPUnit                               |

Looking for a method? There is an [index of all of them](./docs/README.md#index-of-methods).

To move to a new version, read the [upgrade guide](./UPGRADE.md). What has changed in each one is in
the [changelog](./CHANGELOG.md).

## Contributing

Bug reports and pull requests are welcome. [CONTRIBUTING.md](./CONTRIBUTING.md) tells how to run the
tests, for which you need nothing but Docker and make. Please report a vulnerability
[in private](./SECURITY.md).

## License

MIT, see [LICENSE](./LICENSE).
