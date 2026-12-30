export UID := $(shell id -u)
export GID := $(shell id -g)
COMPOSE = docker compose

.PHONY: setup up down

setup:
	$(COMPOSE) build app
	$(COMPOSE) run --rm --no-deps app composer install
	$(COMPOSE) up -d --wait
	$(COMPOSE) exec app php artisan migrate --force

up:
	$(COMPOSE) up -d --wait

down:
	$(COMPOSE) down
