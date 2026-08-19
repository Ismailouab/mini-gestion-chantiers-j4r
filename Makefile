export UID := $(shell id -u)
export GID := $(shell id -g)

DC = docker compose
PHP = $(DC) exec -T php
CONSOLE = $(PHP) php bin/console
DB_NAME = $(or $(MYSQL_DATABASE),gestion_chantiers)
DB_USER = $(or $(MYSQL_USER),app)
DB_ROOT_PASSWORD = $(or $(MYSQL_ROOT_PASSWORD),root)

.DEFAULT_GOAL := install
.PHONY: install start stop db-init test

# Construit l'image, installe les dépendances, démarre les conteneurs et prépare la base.
install:
	$(DC) build php
	$(DC) run --rm --no-deps php composer install --no-interaction
	$(MAKE) db-init
	@echo "Application disponible sur http://localhost:8000"

start:
	$(DC) up -d --wait

stop:
	$(DC) down

# Recrée la base de données, exécute les migrations et charge les fixtures.
db-init: start
	$(CONSOLE) doctrine:database:drop --if-exists --force
	$(CONSOLE) doctrine:database:create
	$(CONSOLE) doctrine:migrations:migrate --no-interaction
	$(CONSOLE) doctrine:fixtures:load --no-interaction

# Doctrine ajoute le suffixe "_test" : seul root peut créer cette base et l'ouvrir à "app".
test: start
	$(DC) exec -T database mariadb -uroot -p$(DB_ROOT_PASSWORD) -e "CREATE DATABASE IF NOT EXISTS $(DB_NAME)_test; GRANT ALL PRIVILEGES ON $(DB_NAME)_test.* TO '$(DB_USER)'@'%';"
	$(CONSOLE) --env=test doctrine:migrations:migrate --no-interaction
	$(PHP) php bin/phpunit
