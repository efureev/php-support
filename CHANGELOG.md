# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog][keepachangelog] and this project adheres to [Semantic Versioning][semver].

## [Unreleased]

## v7.0.0

See [UPGRADE.md](./UPGRADE.md) for migration instructions.

### Added

- Support PHP 8.6 and test on it: the whole suite, PHPStan included, runs on 8.5 and 8.6
- Add a Docker environment for development: `make test` checks both PHP versions side by side with nothing but Docker on the host
- Add `RecursionException`, a kind of `InvalidValueException`, for a value that contains itself
- Add `docs/`, a reference with a page per area and an index of all methods. The readme keeps what a newcomer needs
- Describe the upgrade from 6.1 in `UPGRADE.md`

### Changed

- `Storage::merge` merges nested maps key by key, as its description always said, instead of replacing them: merging `['db' => ['host' => 'b']]` no longer drops `db.port`. An empty array therefore no longer clears a map, use `set` for that. A nested list is still replaced, and still replaces a map, as a whole
- `Arr::set` and `Arr::remove`, and `Storage` with them, go into a nested `ArrayAccess` object like `Arr::get` does. `Arr::set` used to replace the object with an array
- `Arr::fromPostgresArray` treats an apostrophe as a part of the text. PostgreSQL quotes with `"` only, and `{it's,ok}` used to be read as an empty array
- `Arr::fromPostgresArray` and `fromPostgresArrayWithBraces` throw `InvalidParamException` on a literal that is cut off, malformed or nested deeper than 512 levels. `{1,2` used to give `[1]`, without the last element, and `{1}{2}` inside of an array lost the first one
- `Arr::fromPostgresArray` returns negative integers as `int` rather than `float`, and keeps as strings the integers an `int` cannot hold unchanged: `99999999999999999999` used to become `PHP_INT_MAX`, and `007` became `7`
- `Arr::keyBy` and `ArrayCollection::keyBy` always read a string as a field name. A field called `date` or `key` used to call the function of that name
- A field name given to `sum`, `avg`, `min`, `max`, `median`, `sortBy`, `groupBy`, `countBy` and `unique` works on objects too. It used to read as `null`, which made `sum('price')` a silent `0`
- Grouping and indexing by a fraction keeps the fraction in the key: `1.2` and `1.9` used to share the group `1`
- `Arr::dataToArray` and `Json::encode` convert an enum to its value, or to its name when it has none, instead of an array of both. An enum that implements `Arrayable`, `Jsonable` or `JsonSerializable` keeps that form
- `Arr::keyBy`, `Arr::pluck` and `sortBy` with several fields look for a field by its exact name before they take the name for a path, as `Arr::get` does: `a.b` is `$row['a.b']` when there is one, and `$row['a']['b']` otherwise
- `ArrayCollection::flip` throws `InvalidParamException` on an element that cannot be a key, like an array, instead of skipping it with a warning
- `Arr::flatten` with a depth of `0` or less leaves the nesting alone instead of removing all of it
- `flatten` goes into nested collections, so `$collection->chunk(2)->flatten()` gives the elements back, and `collapse` takes any iterable: it used to drop `HashCollection`, `Storage` and `ArrayObject`
- `sortBy` with several fields throws `InvalidParamException` on a direction it does not know, which used to mean "descending". It knows `true` and `false`, `asc` and `desc`, `SORT_ASC` and `SORT_DESC`, and the `SortDirection` enum of PHP 8.6
- `ArrayCollection::sortBy` and `groupBy` read an array of strings as names of fields and never call it. `sortBy(['Foo', 'bar'])` and `groupBy(['Foo', 'bar'])` used to run `Foo::bar()`, which let names of fields taken from a request choose the method. Pass `Foo::bar(...)` or `[$object, 'bar']` instead
- `Arr::set`, and `Storage` with it, writes to the exact top-level key when there is one, as `Arr::get` reads it: `db.host` of `['db.host' => 'a']` used to go to `['db' => ['host' => …]]`, where the next read did not see it
- `ArrayCollection::unless` passes the value itself to the callbacks, not its negation
- `UseStorage` and `UseConfigurableStorage` write to a declared property that has no value yet, so its type is checked. The value used to go to the storage, and reading the property was an error
- `Func::publicPropertyExists` and `getPropertyValue` try the name as it is before its lowerCamel form, and so find `$user_id` and `$URL`
- `Func::remoteStaticCallOrThrow` throws `InvalidValueException`, still a `RuntimeException`, when there is no target
- `Str` separates every number inside a word when it splits one: `a1b2c3` is `a_1_b_2_c_3` in snake case and `A1B2C3` in camel case. Every other number used to be missed
- `Str::toCamel` and `toLowerCamel` keep the letters of scripts without upper and lower case, like Arabic or Japanese, and digits of any script. They used to drop them
- `Str::toLowerCamel` starts in lower case whatever separators come first: `_UserId` is `userId`
- `Str::replaceByTemplate` goes through the text once, the longest key first, and does not search the values it has inserted
- `ArrayCollection::mapByKey` applies the callback even when no value name is given
- `Str::ucFirst` uses the title case of a letter: `ß` becomes `Ss`, not `SS`
- `Str::ulid` rejects a timestamp that is negative or wider than 48 bits
- `Bit` rejects a binary string wider than an integer or with a trailing line break
- `Number::safeInt` leaves a number with a trailing line break a string
- The string form of `ArrayCollection` ends with the object id: `spl_object_hash()` is deprecated in PHP 8.6
- `Arr::dataToArray` walks nested values itself and does not call a method overriding it for them
- `HashCollection` gives a numeric key as a string to every callback and in `keys()`, as its types declare. It used to be an `int`: a callback that asks for `int $key` now fails
- The package calls its own helpers through `Func`, so a global function of the same name declared by another package cannot change how it works
- `Str::truncate` keeps a last word that fits: `The quick brown fox` cut at 9 gives `The quick...` instead of `The...`
- `Func::dataGet` prefers an exact key to a path, like `Arr::get`: `a.b` of `['a.b' => 1]` used to be missing. A path given as an array is always a path
- `json_encode` writes a `GeoPoint` with `longitude` and `latitude`, like `toJson` and `Json::encode`, instead of `x` and `y`. The class implements `JsonSerializable`, so a child that writes other names overrides `jsonSerialize` rather than `toJson`
- `Jsonable::toJson` declares `int $options`. A class that implements it without the type needs no change

### Fixed

- Fix `Json::encode` and `Arr::dataToArray` losing dates: a `DateTimeInterface` became `[]`
- Fix `Json::encode` and `Arr::dataToArray` exhausting the memory on an object or an array that contains itself: the first returns `null`, or throws when asked to by `JSON_THROW_ON_ERROR`, the second throws `RecursionException`
- Fix `Json::encode`, `Arr::dataToArray`, `Arr::toIndexedArray` and `Arr::sortRecursive` changing the array of the caller when one of its elements is a reference
- Fix `Json::encodeOrThrow` letting `JsonException` through when called with `JSON_THROW_ON_ERROR`
- Fix `Arr::remove` looking up a key inside the branch of the previous one: removing `['x.y', 'z']` could delete `x.z` and keep `z`
- Fix `dataGet` and `mapByKey` failing on a property that is private, protected, static, uninitialised or write-only instead of treating it as missing
- Fix `Json::encode` exhausting the memory on an object whose `jsonSerialize()` returns the object itself: its public fields are written, as `json_encode` does
- Fix `Json::encode` exhausting the memory when every `jsonSerialize()` creates new objects without end: it stops at the given depth
- Fix `Json::encode` and `Arr::dataToArray` losing the content of a `SimpleXMLElement`
- Fix `Arr::toArray` ignoring the data of the object that `jsonSerialize()` returns, and returning private and protected fields of a plain object under names with a null byte
- Fix `Arr::merge`, `Storage`, `ArrayCollection` and `HashCollection` changing the array of the caller when one of its elements is a reference, as `foreach ($rows as &$row)` leaves the last one
- Fix elements of a generator getting lost when its integer keys repeat, as they do after `yield from`, in `mapValue` as well
- Fix `ArrayCollection::diff`, `intersect` and `implode`, `HashCollection::implode` and `Arr::duplicates` failing on enums
- Fix `ArrayCollection::diff`, `intersect` and `Arr::duplicates` taking all nested arrays for equal, and failing on objects without a string form: those are compared by identity
- Fix `ArrayCollection::diff`, `intersect` and `zip` losing elements of a generator that repeats its string keys
- Fix `sort`, `sortDesc`, `sortBy`, `min` and `max` of the collections and `Arr::sortRecursive` giving an arbitrary order of enums, on their own or inside of an array: they go by their values
- Fix `sortBy` with several fields ignoring the rest of them after a comparator that returns `0.0`, `null` or `false`, and failing on `[$object, 'method']`
- Fix `sortBy` with several fields ignoring `descending`, the direction of a callback and `ASC` in capitals, which sorted the other way round
- Fix `Arr::fillKeysByValues` and `ArrayCollection::flip` losing elements that are fractions, `null` or enums
- Fix `pluck` and `keyBy` not finding a property of an object when its name has a dot
- Fix `pluck`, `keyBy`, `groupBy`, `countBy` and `prepend` raising a deprecation on PHP 8.5 when the key is `null`, and failing when it is an enum
- Fix integer offsets of `Storage`, `UseStorage` and `HashCollection`, which raised a `TypeError`, and integer keys in `Arr::has` and `Arr::remove`
- Fix `unset($object['storage'])` failing on an object with `UseStorage`
- Fix fractional offsets: `Storage` took `1.5` for the path `1` → `5`, `UseStorage` raised a `TypeError`
- Fix `UseStorage`, `ConfigurableTrait` and `ReadOnlyProperties` failing on static properties and on those private to a subclass, `ReadOnlyProperties` not finding a property private to the parent that uses it, and `UseStorage` failing on a property with a `set` hook only
- Fix `TraitBooter` leaving a class half booted when booting throws: the next instance tries again
- Fix `Func::remoteCall`, `remoteStaticCall` and `remoteStaticCallOrThrow` failing with an `Error` on a method that is not public or not static, and `remoteCall` ignoring a falsy object, such as an empty `SimpleXMLElement`
- Fix `Func::mapValue` losing elements under keys that are fractions, `null` or enums
- Fix `Func::classBasename` and `classNamespace` giving a part of a file path for an anonymous class
- Fix `TestingHelper::runProtectedMethod` raising a deprecation on PHP 8.6 for a static method of an object
- Fix `$storage[] = $value` overwriting the previously appended element
- Fix `Arr::toPostgresArray`, `Arr::toPostgresPoint` and `Point::toPgDB` rounding floats to 14 digits and raising a warning on `NAN`
- Fix `Arr::toPostgresArray` failing on enums, and `Arr::fromPostgresArrayWithBraces` ignoring custom braces of nested arrays
- Fix `ConditionalHandler` raising a `TypeError` when the condition returns anything but a boolean
- Fix `Arr::fromPostgresArray` reading an array with explicit bounds, `[0:1]={10,20}`, as an empty one
- Fix `Arr::fromPostgresArray` reading a nested array with a space after it, `{{1} ,{2}}`, as the text `Array`
- Fix `Arr::fromPostgresPoint` rejecting `Infinity` and `NaN`, which `Arr::toPostgresPoint` writes
- Fix `Str::contains` missing a Greek word that ends with a sigma when the case is ignored
- Fix `Str::truncate` changing a text that fits when it is not valid UTF-8
- Fix `Str::slugifyWithFormat` leaving runs of a separator made of different characters, like `-_`, in the slug
- Fix `URLify::downcode` changing the case of `Ę`, `Ī`, `Ķ`, `Ū` and the Serbian `Ј`, and leaving separate accents in the text
- Fix `B64::decodeSafe` rejecting data with line breaks or with more padding than it needs
- Fix `Bit::flags` missing the highest bit, and `Number::ordinal` failing on `PHP_INT_MIN`
- Fix `Str::toDelimited` doubling a delimiter of several characters, and `Str::slugify` cutting letters off the text when the separator is made of letters
- Fix `Number::format` changing integers above 2^53, and `Number::isInteger` warning on floats outside the `int` range and missing whole ones from `1.0e14` up
- Fix `Number::humanize` for sizes below one byte and for those that round up to the next unit: `1048575` is `1 MB`, not `1024 KB`
- Fix `casesToEscapeString` not escaping an apostrophe inside a value

### Security

- Fix `Arr::fromPostgresArray` taking twice as long for every `{` that is not closed, so that a string of 40 braces could keep a process busy for hours
- `ArrayCollection::sortBy` and `groupBy` no longer let names of fields taken from a request choose a static method to run, see the entry under Changed

## v6.1.4

### Security

- Fix `Arr::fromPostgresArray` taking twice as long for every nested `{` that is not closed, so that a string of 40 braces could keep a process busy for hours. Of such a text it returns the elements before the array that is cut off, and well-formed literals are read as before. In 7.0 a literal that is cut off is an error

## v6.1.3

No code changes: the library itself is byte-for-byte what 6.1.2 shipped, only less is downloaded with it.

### Added

- Add `.gitattributes` marking the development tooling `export-ignore`, so `composer require` no longer downloads `tests/`, `.github/`, the PHPStan, PHPUnit and PHPCS configs or `CONTRIBUTING.md` into every `vendor/` directory - the archive drops from 904 KB and 139 files to 412 KB and 59
- Normalise line endings to LF through the same file

## v6.1.2

Documentation only - no code changes, nothing to test against when upgrading from 6.1.1.

### Removed

- Remove `AUDIT.md`, whose findings are all closed and released; what it recorded lives in `CHANGELOG.md` and `UPGRADE.md`

### Changed

- Point `CONTRIBUTING.md` at `UPGRADE.md` for the list of breaking changes, replacing a reference to a release plan that no longer existed

## v6.1.1

Documentation only - no code changes, nothing to test against when upgrading from 6.1.0.

### Changed

- Rewrite the README as a product page: what the package is for and what using it looks like, with runnable examples per area, and the full method inventory folded into a collapsible reference
- Document `ConditionalHandler` and `HasPrePostActions`, neither of which was guessable from its name
- Replace the `poser.pugx.org` badges, which cached hard enough to still advertise v5.2.0, with `shields.io` equivalents that read Packagist directly
- Point the CI badge at the documented `actions/workflows/php.yml` URL and make it a link

## v6.1.0

### Added

- Add to `Str`: `padBoth`, `padLeft`, `padRight` (character counts, not bytes), `wrap`, `title`, `uuid` (RFC 4122 v4) and `ulid` (sortable by creation time)
- Add to `Arr`: `sortRecursive`, `divide`, `crossJoin`, `shuffle` (uses the CSPRNG) and `whereNotNull`
- Add to `ArrayCollection`: `median`, `flip`, `zip`, `every`, `some`, `countBy` and `lazy`, which returns a `Generator`
- Add to `HashCollection`: `sortBy`, `partition` and `groupBy`, bringing it level with `ArrayCollection`
- Add to `Number`: `format`, `clamp`, `percentage`, `humanize` and `ordinal`
- Add to `Bit`: `toggleFlag`, `flags`, `hasAll` and `hasAny`
- Add to `Storage`: `merge`, `only` and `except`
- Add `Json::prettyPrint` and `WithEnhances::random`
- Add `homepage` and `support` links to composer.json, and a `normalize-check` script
- Add a CI leg without `ext-intl` so the bundled-map fallback is exercised, and a downloadable coverage artifact

### Changed

- `Str::replaceByTemplate` returns `string` rather than `string|string[]`; a string input always yields a string
- `Func::dataGet` reports a public property holding `null` as present, returning `null` instead of the default
- `ConditionalHandler` no longer types its callbacks as `Closure(mixed ...)`, which rejected every concretely-typed closure
- `Arr::toPostgresPoint` is annotated as accepting floats, which it always did
- `composer test` also analyses `tests/`, through `phpstan-tests.neon`

### Fixed

- Fix `Arr::dataToArray` returning an empty array for a plain object, which made `Json::encode(new stdClass(...))` produce `"[]"`
- Fix `Bit::flags` never returning for large masks: the probe overflowed to zero and looped forever

## v6.0.0

See [UPGRADE.md](./UPGRADE.md) for migration instructions.

### Added

- Add `Php\Support\Func`, a static facade holding every global function's implementation, so the helpers can be called through a name no other package can shadow
- Add `Bit::hasFlagIn`, replacing `Bit::exist`
- Add `B64::decodeOrThrow`
- Add `UPGRADE.md`

### Changed

- Require PHP `^8.5`
- `Str::slugify` collapses repeated separators and trims them off both ends
- `Str::toSnake`, `toKebab`, `toDelimited`, `toScreamingSnake` and `toScreamingDelimited` detect word boundaries in any script, not only ASCII
- `Str::toCamel` and `toLowerCamel` keep non-ASCII letters instead of dropping them
- `Number::safeInt` returns non-integer values unchanged as strings instead of truncating them
- `B64::encodeSafe` uses the RFC 4648 URL-safe alphabet and strips padding; `decodeSafe` still reads the legacy `~` form
- `B64::decode` and `decodeSafe` are strict by default and return `null` for invalid input
- `Bit::decBinPad` rejects negative values
- `URLify::downcode` transliterates through ICU when `ext-intl` is installed, falling back to the bundled maps
- `WithEnhancesForStrings::casesToString` takes `(?callable $decorator, string $delimiter)`, matching `WithEnhances`
- `Point::castFromDatabase` is static
- `HashCollection::offsetSet` throws `InvalidParamException` instead of a bare `TypeError` when appending a non-object
- `ReadOnlyProperties` exposes only the properties named by `readOnlyProperties()`, and nothing by default
- `AdditionalAssertionsTrait::assertClassUsesTraits` uses the package's own trait helpers instead of reimplementing them
- PHPStan runs at level 7; `Arr`'s generic parameters moved from the class to the methods that can bind them
- `phpunit/phpunit` and `ext-intl` are declared in `suggest`

### Removed

- Remove `remoteStaticCallOrTrow`, the misspelled alias deprecated in 5.2.0
- Remove `Interfaces\Prototype` and `Interfaces\Command`
- Remove `UseErrorsBox::setError`, deprecated in 5.3.0
- Remove `Str::seemsUTF8`, a one-line proxy to `URLify::seemsUTF8`
- Remove `Bit::exist` in favour of `hasFlagIn`
- Remove `URLify::seemsUTF8Regex`, unreachable because `ext-mbstring` is required

### Fixed

- Fix `Str::toCamel` silently discarding every character outside the ASCII ranges

## v5.3.0

### Added

- Add `Exceptions\ExceptionInterface`, implemented by every exception of the package, so all of them can be caught in one block regardless of which SPL exception they extend
- Add `Json::decodeOrThrow`, `Json::encodeOrThrow` and `Json::isValid`
- Add to `Storage`: `IteratorAggregate` and `Arrayable` support, `all`, `toArray`, `isEmpty`, `clear`, `countRecursive`, and a `$separator` argument on `set`, `get` and `exist`
- Add to `HashCollection`: `IteratorAggregate` support, `toArray`, `keys`, `values`, `map`, `filter`, `each`, `reduce`, `implode` and the `createFrom` extension hook
- Add to `Arr`: `only`, `except`, `pluck`, `first`, `last`, `flatten`, `wrap`, `dot`, `undot`, `keyBy`, `where`, `isAssoc`, `isList`, and a `$strict` argument on `removeByValue`
- Add to `Str`: `random`, `mask`, `limit`, `contains`, `startsWith`, `endsWith`, `squish`, `after`, `before`, `between`, `ucFirst`, `lcFirst`, `clearCache` and the `CACHE_LIMIT` constant
- Add to `ArrayCollection`: `sum`, `avg`, `min`, `max`, `pluck`, `unique`, `keyBy`, `flatten`, `values`, `implode`, `tap`, `pipe`, `when`, `unless`, `diff`, `intersect`, `take`, `skip`, `toJson`
- Add `WithEnhances`: `hasValue` for int-backed enums, `tryFromName`, `fromName` and `labels`
- Add `UseErrorsBox`: `addError`, `firstError`, `error` and `errorsCount`
- Add `.editorconfig`, `CONTRIBUTING.md`, `SECURITY.md` and issue/PR templates

### Changed

- `Thrower::throw` returns `never`, `Maker::make` and `Singleton::getInstance` return `static`
- `Str` conversion caches are bounded at `CACHE_LIMIT` entries instead of growing without limit
- PHPStan runs at level 6 and no longer excludes `ArrayCollection`, `Point` and `GeoPoint`
- `@psalm-*` annotations converted to `@phpstan-*`
- Upgrade to PHPUnit 13

### Deprecated

- Deprecate `UseErrorsBox::setError`, which appends rather than replaces. Use `addError`

### Fixed

- Fix `URLify::downcode` leaking a language map into later calls: one call with an explicit language gave that map priority for the rest of the process, including calls that asked for no language
- Fix `Testing\TestingHelper::runProtectedMethod` and `::getProperty` raising a `TypeError` when given a class name, although both are documented as accepting `string|object`
- Fix the `@param` annotations of `ArrayCollection::sortBy` and `::sortByMany`, unparseable since the line wrapping in v5.2.1
- Fix `WithEnhances` being annotated `@mixin \UnitEnum` while reading `$case->value`
- Fix `WithEnhances::hasName` naming its parameter `$value`
- Fix `Point::castFromDatabase` declaring `?self` while returning `static`
- Fix `TraitInitializer::initializeTraits` reading an array key without a guard

## v5.2.1

### Fixed

- Fix `Arr::toPostgresArray` producing a broken array literal: an element containing a comma was split
  into several elements, quotes and backslashes leaked from the JSON escaping, and a string equal to
  `null` was written unquoted, so PostgreSQL read it back as SQL NULL
- Fix `Arr::fromPostgresArray` losing a quoted empty string and not unescaping backslash sequences
- Fix `Arr::fromPostgresPoint` turning any malformed value into the point `(0, 0)` with a warning
- Fix `ArrayCollection` and `HashCollection` not implementing `JsonSerializable`, so `json_encode()`
  on a collection silently returned `{}`
- Fix `UseConfigurableStorage` never calling `configureProps()`: an unknown key threw instead of
  being written to the `Storage`
- Fix `UseStorage` treating a declared but uninitialized typed property as present, which made
  reading it a fatal error instead of a storage lookup
- Fix `Arr::fillKeysByValues` returning all-null values for an associative `$keys` array
- Fix `Arr::merge` overwriting instead of appending when an integer key already held `null`
- Fix `Point::fromJson` and `GeoPoint::fromJson` raising warnings and a `TypeError` on a payload
  without the expected keys
- Fix `GeoPoint::toJson` declaring `string` while `Json::encode` may return `null`
- Fix `HasPrePostActions::getCallbackActions('0')` returning every group
- Fix `ConsolePrint` using the CLI-only `STDOUT`/`STDERR` constants
- Fix `Str::truncate` accepting a non-positive length
- Fix `Str::slugifyWithFormat` interpolating `$format` into the pattern unescaped
- Fix `Bit::toInt` silently converting a non-binary string to `0`
- Fix `ArrayCollection::getProperty` ignoring `$throwOnMiss` for arrays
- Fix `ArrayCollection::random` bypassing `createFrom()`, which broke subclasses
- Fix `MissingConfigException::$needKey` being stored but never used
- Fix deprecated `ReflectionMethod::setAccessible()` calls in `Testing\TestingHelper`
- Fix the release workflow not matching patch tags, and CI not running on pull requests

### Changed

- `Arr::toPostgresArray` quotes an element only when the array literal syntax requires it, and writes
  PHP `null` as the `NULL` keyword
- `Arr::set` returns the whole array instead of the innermost sub-array
- `Arr::remove` and `Storage::remove` accept a `$separator` argument, like `get`, `set` and `has`
- `Arr::random` throws `Php\Support\Exceptions\InvalidArgumentException`, a subclass of the global one
- `ArrayCollection::chunk` throws `InvalidParamException` for a non-positive size instead of returning
  an empty collection
- `ArrayCollection::mapByKey` throws `MissingPropertyException` for a missing key or property
- `Str::truncate`, `Str::slugifyWithFormat` and `Bit::toInt` throw `InvalidParamException` on invalid input
- `UseConfigurableStorage::configurable` writes unknown keys to the `Storage` instead of throwing
- PHPUnit now fails on warnings, deprecations, notices and risky tests; deprecations triggered by
  dependencies rather than by this package are excluded via `ignoreIndirectDeprecations`

### Added

- Add `ext-json` and `ext-ctype` to the package requirements
- Add `Arrayable` and `JsonSerializable` to `ArrayCollection` and `HashCollection`, plus
  `HashCollection::toArray`
- Add a PHPCS job to CI and a dependabot configuration

### Removed

- Remove the unused `candidates/` directory and `infection.json`
- Remove the unused `symfony/var-dumper` dev dependency and the `infection` composer script

## v5.2.0

### Added

- Add `Number::MAX_SAFE_INTEGER` constant
- Add global function `remoteStaticCallOrThrow` (now properly defined) with a deprecated `remoteStaticCallOrTrow` alias for backward compatibility

### Fixed

- Fix `remoteStaticCallOrThrow` was never declared because of a wrong `function_exists` guard
- Fix `Arr::removeByValue` losing valid falsy keys (`0`, `''`, `'0'`)
- Fix `Bit::decBinPad` integer overflow on large numbers; `Bit::checkFlag` now uses `!== 0`
- Fix `Number::safeInt` to keep large integer-like strings as string and compare strictly against `MAX_SAFE_INTEGER`; `Number::isInteger` no longer warns on non-scalars
- Fix `ArrayCollection::sortBy` returning an empty collection for a string field name
- Fix `ArrayCollection::getProperty` `UnhandledMatchError` on unsupported target types
- Fix `Str` camel/delimited cache collisions and make `toLowerCamel` multibyte-safe
- Fix `Json::encode` to return `null` only on `false`
- Fix `UseErrorsBox::setError` to read message from any `\Throwable`
- Fix `Whener::when` to use `??` instead of `?:`

### Removed

- Remove `ErrorCollection`
- Remove `UseSetter` trait

## v5.1.3

### Added

- Add lazy initialization of `UseStorage::$storage` via PHP 8.4 property hook
- Add `TO` generic template to `HashCollection`

### Fixed

- Fix implicitly nullable parameter types for `ArrayCollection::filter` and `HasPrePostActions::getCallbackActions` (PHP 8.4 deprecation)

## v5.1.2

### Changed

- Maintenance release (no code changes)

## v5.1.1

### Fixed

- Fix `instance` global function (add generic type hints)
- Fix `value` global function parameter naming

## v5.1.0

### Added

- Add `HashCollection` Collection

## v5.0.0

### Added

- Add `PHP 8.4` support
- Add `UseStorage` trait
- Add `UseConfigurabeStorage` trait

### Removed

- Remove Trait `ArrayStorage`. Use `UseStorage` instead
- Remove Trait `ArrayStorageConfigurableTrait`. Use `UseConfigurabeStorage` instead

## v4.28.0

### Added

- Add global functions: `attributeToGetterMethod`, `attributeToSetterMethod`, `findGetterMethod`, `public_property_exists`, `get_property_value`

## v4.27.0

### Added

- Add func for Enum's traits: `WithEnhances::toKeyValueArray`, `WithEnhances::toValueKeyArray`
- Add `Arr::map`

## v4.26.0

### Added

- Add support `PHP 8.3`

## v4.25.0

### Added

- `Arr::random` - Get one or a specified number of random values from an array
- `ArrayCollection::random` - Get one or a specified number of items randomly from the collection
- `ArrayCollection::clone` - Clone elements and returns Collection
- `ArrayCollection::groupBy` - Group an associative array by a field or using a callback

### Changed

- `ArrayCollection::map` - works with keys now
- `ArrayCollection::createFrom` - receives Collections

## v4.24.0

### Added

- Add an argument `separator` to methods `Arr::set`, `Arr::get`, `Arr::has`

## v4.23.0

### Added

- Add methods `trimPrefix`, `trimSuffix` into `Str`

## v4.22.0

### Added

- Add method `mapInto` into `ArrayCollection`

## v4.21.0

### Added

- Add method `whereInstanceOf` into `ArrayCollection`

## v4.20.0

### Added

- Add method `slugifyWithFormat` into `Str`

## v4.19.0

### Added

- Add traits for
  Enums: [WithEnhances.php](./src/Enums/WithEnhances.php), [WithEnhancesForStrings](./src/Enums/WithEnhancesForStrings.php)
  with following methods:
  - `casesToString`- Returns string of Enum's names or values
  - `casesToEscapeString`- Returns string of Enum's escaped names or values
  - `values`- Returns list of Enum's values
  - `names` - Returns list of Enum's names
  - `hasValue` - Check if the Enum has provided Value
  - `hasName` - Check if the Enum has provided Name

## v4.18.0

### Added

- Add function `Collection::reject`

## v4.17.1

### Changed

- `Collection::filter(Closure $func = null)` - The argument `$func` may be `null`

## v4.17.0

### Added

- Add support `PHP 8.2`

### Removed

- Remove support `PHP 8.0`

## v4.16.0

### Added

- Add global method `dataGet`
- Add helper method `Arr::collapse`
- Add helper method `Arr::prepend`
- Add Structures: `ArrayCollection` and its interfaces

## v4.15.0

### Added

- Add global method `mapValue` Returns an array containing the results of applying func to the items of the $collection
- Add global method `eachValue` Apply a $fn to all the items of the $collection

## v4.14.0

### Added

- Add method `Number::isInteger` Allows you to determine whether the $value is an integer or not

## v4.13.0

### Added

- Add support `PHP 8.1`

## v4.9.0

### Added

- Add method `Str::truncate`: truncate a string to a specified length without cutting a word off
- Add method `Str::slugify`: generate a string safe for use in URLs from any given string
- Add method `Str::seemsUTF8`: checks to see if a string is utf8 encoded
- Add method `Str::removeAccents`: converts all accent characters to ASCII characters
- Add method `URLify::downcode`: transliterates characters to their ASCII equivalents

## v4.8.0

### Added

- Add methods `toPostgresPoint`, `fromPostgresPoint` to `Arr` helper

## v4.7.0

### Added

- Add exception `MissingMethodException`
- Add global function `remoteStaticCallOrTrow`

## v4.6.0

### Added

- Add class `ConditionalHandler`

## v4.5.0

### Added

- Add trait `HasPrePostActions`

## v4.4.2

### Changed

- Add param `removeNull` to method: `Metable::setMetaAttribute`

## v4.4.0

### Added

- Add global function: `does_trait_use`

## v4.3.1

### Added

- Add global function: `remoteCall`
- Add global function: `remoteStaticCall`

## v4.2.0

### Added

- Add method to trait `Metable`: `setMetaAttribute`

## v4.1.0

### Added

- Add new Helper Class: `Number`
- Add method, working with integers: `Number::safeInt`

## v4.0.0

### Changed

- The package has PHP's minimal version is 8.0 now

[keepachangelog]:https://keepachangelog.com/en/1.0.0/

[semver]:https://semver.org/spec/v2.0.0.html

[Unreleased]: https://github.com/efureev/php-support/compare/v7.0.0...HEAD

[7.0.0]: https://github.com/efureev/php-support/compare/v6.1.3...v7.0.0

[6.1.4]: https://github.com/efureev/php-support/compare/v6.1.3...v6.1.4

[6.1.3]: https://github.com/efureev/php-support/compare/v6.1.2...v6.1.3

[6.1.2]: https://github.com/efureev/php-support/compare/v6.1.1...v6.1.2

[6.1.1]: https://github.com/efureev/php-support/compare/v6.1.0...v6.1.1

[6.1.0]: https://github.com/efureev/php-support/compare/v6.0.0...v6.1.0

[6.0.0]: https://github.com/efureev/php-support/compare/v5.3.0...v6.0.0

[5.3.0]: https://github.com/efureev/php-support/compare/v5.2.1...v5.3.0

[5.2.1]: https://github.com/efureev/php-support/compare/v5.2.0...v5.2.1

[5.2.0]: https://github.com/efureev/php-support/compare/v5.1.3...v5.2.0
