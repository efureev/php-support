# Contributing

Thanks for taking the time to contribute.

## Getting started

The package supports PHP 8.5 and 8.6, and a change has to work on both. With Docker and make there
is nothing else to install:

```bash
make build    # once, and again after changing composer.json
make test     # PHPStan and PHPUnit on both versions, and PHPUnit without ext-intl
```

`make help` lists the rest: a single version, the oldest allowed dependencies, coverage, a shell.

## Before opening a pull request

```bash
make check         # coding standard, and the tests on every supported PHP version
make test-lowest   # the tests with the oldest allowed dependencies
```

Without Docker, on whichever PHP you have:

```bash
composer install
composer phpstan          # static analysis of src/, level 7
composer phpstan-tests    # static analysis of tests/
composer phpunit          # test suite
composer phpcs            # PSR-12 + the project ruleset
composer normalize-check  # composer.json formatting
composer cs-fix           # fixes most style violations automatically
```

The test suite is strict on purpose: it fails on warnings, deprecations, notices
and risky tests. A change that introduces any of those will not pass CI.

Deprecations raised by dependencies rather than by this package are excluded, so
if you see one from `vendor/`, it is not yours to fix.

## Mutation testing

```bash
make mutation                              # the whole of src/, a minute or two
make mutation FILTER=src/Helpers/Str.php   # one file, and every change that went unnoticed
```

Infection changes `src/` in small ways, one at a time, and runs the tests: at least one of them has to
fail. The report is in `storage/mutation/infection.html`. CI runs it when `src/`, `tests/` or the
setup of the tests changes, and fails when the tests notice less than the share set by `minMsi` in
`infection.json5`.

When a change goes unnoticed, look at what it breaks for a user, and write a test for that. When it
breaks nothing, leave it: a test that only repeats the code is of no use. `minMsi` may grow, not shrink.

Without Docker it is `composer mutation`, and needs the pcov or Xdebug extension.

## Expectations for a change

- **Every bug fix comes with a test that fails without it.** Several defects in this package
  were found the same way: by writing a test for code nothing had covered yet.
- **Do not grow `phpstan-baseline.neon` or `phpstan-tests-baseline.neon`.** They hold
  known limits of what generics can express, and findings in fixtures that are not worth
  chasing. Both are meant to shrink, not grow.
- **Public API changes go in `CHANGELOG.md`**, under `Added`, `Changed`,
  `Deprecated`, `Removed`, `Fixed` or `Security` - the changelog linter accepts
  nothing else, and list entries must not end with punctuation.
- **Behaviour changes belong under `Changed`**, not `Fixed`, even when the old
  behaviour was a bug. Someone is relying on it.
- **The documentation changes together with the code.** Every public method has its signature, its
  result and its edge cases on a page in [docs/](./docs/README.md), and a line in the index there. Run
  the examples you write: the comment after a call is its exact result.

## Versioning

The package follows semantic versioning. Breaking changes wait for the next major, and every one
of them is listed in [UPGRADE.md](./UPGRADE.md) with its replacement.
