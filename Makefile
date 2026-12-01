.DEFAULT_GOAL := help

# The php and front containers run as the host user, so the files they make belong to them (docker-compose.yml).
export UID := $(shell id -u)
export GID := $(shell id -g)

PHP = docker compose exec php
FRONT = docker compose exec front

help:
	@echo ""
	@echo "  make init         - first start: build, install, migrate, fixtures, test"
	@echo ""
	@echo "  make build        - build and start the containers"
	@echo "  make up           - start the containers"
	@echo "  make down         - stop the containers"
	@echo "  make logs         - follow the container logs"
	@echo "  make shell        - shell in the PHP container"
	@echo ""
	@echo "  make install      - composer install (the front container installs its npm packages itself)"
	@echo "  make migrate      - run the migrations"
	@echo "  make fixtures     - load the sample products (replaces the data)"
	@echo "  make diff         - generate a migration from the entities"
	@echo "  make db-reset     - drop, create and migrate the database"
	@echo ""
	@echo "  make test         - all checks: PHPUnit with a coverage summary, PHPStan, PHP CS Fixer (fixes the code),"
	@echo "                      TypeScript, oxlint, Vitest"
	@echo "  make coverage     - test coverage as HTML: backend/var/coverage/index.html, frontend/coverage/index.html"
	@echo ""

init: build install migrate fixtures test

build:
	docker compose up -d --build

up:
	docker compose up -d

down:
	docker compose down

logs:
	docker compose logs -f

shell:
	$(PHP) bash

install:
	$(PHP) composer install --no-interaction

migrate:
	$(PHP) php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration

fixtures:
	$(PHP) php bin/console doctrine:fixtures:load --no-interaction

diff:
	$(PHP) php bin/console doctrine:migrations:diff

db-reset:
	$(PHP) php bin/console doctrine:database:drop --force --if-exists
	$(PHP) php bin/console doctrine:database:create
	$(MAKE) migrate

test-db:
	$(PHP) php bin/console doctrine:database:drop --force --if-exists --env=test
	$(PHP) php bin/console doctrine:database:create --env=test
	$(PHP) php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration --env=test
	$(PHP) php bin/console doctrine:fixtures:load --no-interaction --env=test

test: test-db
	$(PHP) vendor/bin/phpunit --coverage-text --only-summary-for-coverage-text
	$(PHP) vendor/bin/phpstan analyse
	$(PHP) vendor/bin/php-cs-fixer fix
	$(FRONT) npx tsc -b
	$(FRONT) npm run lint
	$(FRONT) npm test

coverage: test-db
	$(PHP) vendor/bin/phpunit --coverage-html var/coverage --coverage-text --only-summary-for-coverage-text
	$(FRONT) npm run coverage
	@echo ""
	@echo "Reports: backend/var/coverage/index.html, frontend/coverage/index.html"

.PHONY: help init build up down logs shell install migrate fixtures diff db-reset test-db test coverage
