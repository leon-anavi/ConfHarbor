export UID := $(shell id -u)
export GID := $(shell id -g)
COMPOSE = docker compose

.PHONY: setup up down build test admin release docs

setup:
	$(COMPOSE) build app
	$(COMPOSE) run --rm --no-deps app composer install
	$(COMPOSE) run --rm node sh -c 'npm ci && npm run build'
	$(COMPOSE) up -d --wait
	$(COMPOSE) exec app php artisan migrate --force

up:
	$(COMPOSE) up -d --wait

down:
	$(COMPOSE) down

build:
	$(COMPOSE) run --rm node sh -c 'npm run typecheck && npm run build'

test: up
	$(COMPOSE) exec app vendor/bin/phpunit

# make admin EMAIL=you@example.org NAME=you
admin:
	$(COMPOSE) exec app php artisan confharbor:admin $(EMAIL) $(NAME)

release:
	./scripts/release.sh

# Preview the documentation at http://localhost:8000
docs:
	$(COMPOSE) run --rm --build --service-ports docs
