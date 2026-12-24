# Everyday commands. Everything runs in Docker, so the host needs nothing but Docker and make.

export HOST_UID := $(shell id -u)
export HOST_GID := $(shell id -g)

RUN := docker compose run --rm -T

# Docker mounts something of its own over these. Where they do not exist yet, a Linux daemon would
# create them in the working copy as root, and nothing on the host could write there afterwards.
MOUNTPOINTS := vendor storage .phpunit.cache

# runs a command in a service and marks every line of its output with the name of that service
prefixed = bash -c 'set -o pipefail; $(RUN) $(1) $(2) 2>&1 | sed "s/^/[$(1)] /"'

.DEFAULT_GOAL := help

.PHONY: help
help: ## Show this list
	@grep -E '^[a-zA-Z0-9._-]+:.*## ' $(firstword $(MAKEFILE_LIST)) | sed -E 's/:.*## /|/' | awk -F'|' '{printf "  %-14s %s\n", $$1, $$2}'

.PHONY: mountpoints
mountpoints:
	@mkdir -p $(MOUNTPOINTS)

.PHONY: build
build: ## Build the images; run it again after changing composer.json
	docker compose build

.PHONY: test
test: ## PHPStan and PHPUnit on PHP 8.5 and 8.6, and PHPUnit without ext-intl, side by side
	@$(MAKE) --no-print-directory -j3 test-8.5 test-8.6 test-no-intl

.PHONY: test-8.5
test-8.5: mountpoints ## PHPStan and PHPUnit on PHP 8.5
	@$(call prefixed,php85,composer test)

.PHONY: test-8.6
test-8.6: mountpoints ## PHPStan and PHPUnit on PHP 8.6
	@$(call prefixed,php86,composer test)

.PHONY: test-no-intl
test-no-intl: mountpoints ## PHPUnit without ext-intl
	@$(call prefixed,php85-no-intl,composer phpunit)

.PHONY: test-lowest
test-lowest: export DEPS := lowest
test-lowest: export COMPOSER_FLAGS := --prefer-lowest
test-lowest: ## PHPStan and PHPUnit on both versions with the oldest allowed dependencies
	docker compose build php85 php86
	@$(MAKE) --no-print-directory -j2 test-8.5 test-8.6

.PHONY: lint
lint: mountpoints ## Coding standard and the format of composer.json
	$(RUN) php85 sh -c 'composer phpcs && composer validate --strict --no-check-lock && composer normalize-check'

.PHONY: fix
fix: mountpoints ## Fix what the coding standard can fix by itself
	$(RUN) php85 composer cs-fix

.PHONY: coverage
coverage: mountpoints ## Coverage report in storage/coverage/html
	docker compose --profile coverage build coverage
	$(RUN) coverage

.PHONY: mutation
mutation: mountpoints ## Mutation testing of src/, report in storage/mutation; FILTER=src/Helpers/Str.php for one file
	docker compose --profile coverage build coverage
	$(RUN) coverage composer mutation $(if $(FILTER),-- --filter=$(FILTER) --min-msi=0 --show-mutations=max)

.PHONY: check
check: lint test ## Lint and tests. CI also runs test-lowest and checks the changelog

.PHONY: shell
shell: mountpoints ## A shell with PHP 8.5; SERVICE=php86 for another one
	docker compose run --rm $(or $(SERVICE),php85) sh
