DOCKER_COMP = docker compose

PHP_CONT = $(DOCKER_COMP) exec php

PHP      = $(PHP_CONT) php
COMPOSER = $(PHP_CONT) composer
SYMFONY  = $(PHP) bin/console

build:
	@$(DOCKER_COMP) build --pull --no-cache
up:
	@$(DOCKER_COMP) up --detach --wait
down:
	@$(DOCKER_COMP) down --remove-orphans
bash:
	@$(PHP_CONT) bash
composer-install:
	@$(COMPOSER) install
db-migrate:
	@$(SYMFONY) doctrine:migrations:migrate
cc:
	@$(SYMFONY) cache:clear