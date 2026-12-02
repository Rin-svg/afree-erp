.PHONY: up down logs install test check check-migrations fresh activate-demo relay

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

# Wipes the Docker database, then checks that every core migration can be
# rolled back and applied again.
check-migrations:
	docker compose exec app php artisan db:wipe --force
	docker compose exec app php artisan migrate --force
	docker compose exec app php artisan migrate:reset --force
	docker compose exec app php artisan migrate --force
	docker compose exec app php artisan afree:modules:discover

relay:
	docker compose exec app php artisan afree:outbox:relay

fresh:
	docker compose exec app php artisan migrate:fresh --force
	docker compose exec app php artisan afree:modules:discover

activate-demo:
	docker compose exec app php artisan afree:modules:activate afree_demo
