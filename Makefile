# Masjid Al-Anwar — pintasan Docker. Jalankan `make help` (di Ubuntu/WSL).
# Semua target hanyalah pembungkus `docker compose` (dijalankan dari docker/)
# dan docker/scripts/*.sh, jadi bisa juga dipakai tanpa make (lihat docker/README.md).

SHELL := /bin/bash
.DEFAULT_GOAL := help
DC := cd docker && docker compose
EXEC := $(DC) exec app
RUN := $(DC) run --rm --no-deps app

## --- Siklus hidup -------------------------------------------------------------
.PHONY: help setup build start stop restart status logs health
help: ## Tampilkan bantuan ini
	@awk 'BEGIN {FS = ":.*##"} /^## /{printf "\n\033[1m%s\033[0m\n", substr($$0,4)} /^[a-zA-Z_-]+:.*##/{printf "  \033[36m%-16s\033[0m %s\n", $$1, $$2}' $(MAKEFILE_LIST)

setup: ## Setup pertama: docker/.env, secret, .env Laravel, vendor, APP_KEY (aman diulang)
	@bash docker/scripts/setup.sh

build: ## Build image aplikasi (dev/prod sesuai APP_TARGET)
	$(DC) build

start: ## Nyalakan layanan inti (+ COMPOSE_PROFILES). Tambahan: make start P="redis mail"
	@bash docker/scripts/start.sh $(P)

stop: ## Hentikan container (volume/data tetap)
	@bash docker/scripts/stop.sh

restart: stop start ## Restart stack

status: ## Container, health, port, dan RAM/CPU
	@bash docker/scripts/status.sh

logs: ## Ikuti log (S=service, mis. make logs S=app)
	$(DC) logs -f --tail=100 $(S)

health: ## Cek kesehatan end-to-end (PASS/FAIL)
	@bash docker/scripts/healthcheck.sh

## --- Laravel -------------------------------------------------------------------
.PHONY: shell artisan composer npm migrate seed fresh test pint tinker admin
shell: ## Shell di container app
	$(EXEC) sh

artisan: ## Artisan: make artisan CMD="route:list"
	$(EXEC) php artisan $(CMD)

composer: ## Composer: make composer CMD="require foo/bar"
	$(RUN) composer $(CMD)

npm: ## npm: make npm CMD="run build"
	$(DC) run --rm --no-deps node npm $(CMD)

migrate: ## Jalankan migrasi yang belum jalan (tidak destruktif)
	$(EXEC) php artisan migrate

seed: ## Isi data contoh (ContohSeeder lewat DatabaseSeeder)
	$(EXEC) php artisan db:seed

fresh: ## HAPUS SEMUA TABEL lalu migrasi + seed ulang (minta konfirmasi)
	@read -r -p "Semua data database proyek akan dihapus. Ketik 'ya': " a && [ "$$a" = ya ]
	$(EXEC) php artisan migrate:fresh --seed

test: ## Jalankan test (PHPUnit)
	$(EXEC) php artisan test --compact

pint: ## Rapikan kode dengan Laravel Pint
	$(EXEC) vendor/bin/pint

tinker: ## Laravel Tinker
	$(EXEC) php artisan tinker

admin: ## Buat akun admin Filament (akun pertama otomatis admin)
	$(EXEC) php artisan make:filament-user

## --- Layanan opsional -----------------------------------------------------------
.PHONY: queue-restart xdebug-on xdebug-off
queue-restart: ## Restart queue worker dengan aman
	$(EXEC) php artisan queue:restart

xdebug-on: ## Aktifkan Xdebug (step debugging)
	@sed -i 's/^XDEBUG_MODE=.*/XDEBUG_MODE=debug/' docker/.env
	$(DC) up -d --wait --no-deps app
	@echo "Xdebug ON — di VS Code: Run > 'Listen for Xdebug' (port 9003)."

xdebug-off: ## Matikan Xdebug
	@sed -i 's/^XDEBUG_MODE=.*/XDEBUG_MODE=off/' docker/.env
	$(DC) up -d --wait --no-deps app

## --- Data & keamanan ----------------------------------------------------------------
.PHONY: backup restore security lint config
backup: ## Backup DB + upload ke docker/backups/
	@bash docker/scripts/backup.sh

restore: ## Restore DB: make restore FILE=docker/backups/x.sql.gz (minta konfirmasi)
	@bash docker/scripts/restore.sh "$(FILE)"

security: ## Audit keamanan (port, hardening, composer/npm audit, Trivy)
	@bash docker/scripts/security-scan.sh

lint: ## Cek statis konfigurasi Docker
	@bash docker/scripts/lint.sh

config: ## Tampilkan konfigurasi Compose hasil gabungan
	$(DC) config
