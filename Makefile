.PHONY: up down logs install test check check-docker check-migrations fresh activate-demo relay

up:
	docker compose up --build -d

down:
	docker compose down

logs:
	docker compose logs -f --tail=100

install:
	composer install
	cp -n .env.example .env
	php artisan key:generate

test:
	php artisan test

check:
	composer validate
	php artisan afree:modules:validate
	php artisan test
	vendor/bin/pint --test
	vendor/bin/phpstan analyse --no-progress --memory-limit=512M
	vendor/bin/deptrac analyse
	composer audit --no-interaction

# Runs the project checks against a dedicated PostgreSQL database.
check-docker:
	docker compose --profile testing run --rm test

# Wipes only the isolated test database before checking core migrations.
check-migrations:
	docker compose --profile testing run --rm test sh -lc 'php artisan db:wipe --force && php artisan migrate --force && php artisan migrate:reset --force && php artisan migrate --force && php artisan afree:modules:activate afree_demo'

relay:
	docker compose exec app php artisan afree:outbox:relay

fresh:
	docker compose exec app php artisan migrate:fresh --force
	docker compose exec app php artisan afree:modules:discover

activate-demo:
	docker compose exec app php artisan afree:modules:activate afree_demo
