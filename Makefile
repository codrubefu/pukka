DC := docker compose
EXEC := $(DC) exec app

.PHONY: up down build sh logs migrate test test-db swagger composer artisan pint

up: ## Start all containers
	$(DC) up -d

down: ## Stop all containers
	$(DC) down

build: ## Rebuild the PHP image
	$(DC) build app

sh: ## Shell inside the app container
	$(EXEC) bash

logs:
	$(DC) logs -f app nginx

migrate: ## Run migrations on the database from .env (uses DB_MIGRATE_* credentials if set)
	$(EXEC) php artisan migrate

test-db: ## Create the test database on sqlserver-test
	$(DC) exec sqlserver-test bash -c 'MSSQL_SA_PASSWORD="$$MSSQL_SA_PASSWORD" bash /usr/local/bin/init-test-db.sh'

test: test-db ## Run the test suite against sqlserver-test
	$(EXEC) php artisan config:clear
	$(EXEC) php artisan test

swagger: ## Regenerate the OpenAPI document
	$(EXEC) php artisan l5-swagger:generate

pint: ## Format code
	$(EXEC) ./vendor/bin/pint

composer: ## make composer c="require foo/bar"
	$(EXEC) composer $(c)

artisan: ## make artisan c="route:list"
	$(EXEC) php artisan $(c)
