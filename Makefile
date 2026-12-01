.PHONY: up down logs install test check fresh activate-demo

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

fresh:
	docker compose exec app php artisan migrate:fresh --force
	docker compose exec app php artisan afree:modules:discover

activate-demo:
	docker compose exec app php artisan afree:modules:activate afree_demo
