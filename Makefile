# Raccourcis de développement JobFind — usage : make <cible>
.PHONY: help install db fixtures reset start worker test alertes

help: ## Affiche cette aide
	@grep -E '^[a-z]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-10s\033[0m %s\n", $$1, $$2}'

install: ## Installe les dépendances et prépare les dossiers d'upload
	composer install
	mkdir -p var/uploads/cv public/uploads/logos

db: ## Crée la base et applique les migrations
	php bin/console doctrine:database:create --if-not-exists
	php bin/console doctrine:migrations:migrate --no-interaction

fixtures: ## Charge les données de démonstration
	php bin/console doctrine:fixtures:load --no-interaction

reset: ## Recrée entièrement la base avec les données de démo
	php bin/console doctrine:database:drop --force --if-exists
	$(MAKE) db fixtures

start: ## Lance Docker et le serveur Symfony
	docker compose up -d
	symfony serve -d

worker: ## Consomme la file d'e-mails asynchrones
	php bin/console messenger:consume async -vv

test: ## Lance les tests PHPUnit
	php bin/phpunit

alertes: ## Envoie les alertes emploi (à planifier chaque jour)
	php bin/console app:alertes:envoyer
