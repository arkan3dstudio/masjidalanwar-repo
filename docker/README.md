# Docker — Masjid Al-Anwar

Arsitektur sama dengan **A3DS Laravel Stack**, tapi khusus proyek ini: kode Laravel = folder induk (`..`).
Dijalankan di **Ubuntu (WSL) atau VPS** dengan Docker Engine + Compose v2. Tidak perlu PHP/Node/Composer/MySQL di host.

| Service | Isi | Port (hanya 127.0.0.1) |
|---|---|---|
| nginx | Nginx 1.30 | 8080 |
| app | PHP-FPM 8.4 + Composer (+ Xdebug, mati default) | – |
| mysql | MySQL 8.4 (volume `mysql-data`) | – (jaringan internal) |
| node | Vite dev server (HMR), hanya dev | 5173 |
| redis / phpmyadmin / mailpit / queue / scheduler | profile opsional | – / 8081 / 8025 / – / – |

Jaringan: `frontend` (port terbuka), `backend` (internal, tanpa internet: DB/Redis), `egress` (PHP keluar untuk Composer).
Hardening: root FS read-only, `cap_drop: ALL`, `no-new-privileges`, limit CPU/RAM, rotasi log, secret lewat file.

## Mulai (dev)

```bash
# Proyek harus berada di filesystem Ubuntu, mis. ~/projects/masjidalanwar-laravel
make setup          # docker/.env, secret, .env Laravel → MySQL, composer install, APP_KEY
make start          # http://localhost:8080/id  ·  admin: /admin
make migrate        # sekali di database baru
make seed           # data contoh
make admin          # akun admin Filament (akun pertama = admin)
```

Lainnya: `make help` · `make stop` (data tetap) · `make status` · `make health` · `make test` · `make logs S=app`.
Layanan opsional: `make start P="pma mail"` atau isi `COMPOSE_PROFILES` di `docker/.env`.
Tanpa `make`: `cd docker && docker compose up -d --wait`, `docker compose exec app php artisan ...`.

`make setup` mengubah `.env` Laravel (DB_*, REDIS_*, MAIL_*, APP_URL) dan mencadangkan aslinya **sekali** ke `.env.docker-backup`.

## File

- `compose.yaml` (dasar) + `compose.dev.yaml` / `compose.prod.yaml` (overlay, dipilih lewat `COMPOSE_FILE`)
- `php/Dockerfile`: target `dev`, `prod` (kode + vendor + aset di-bake), `web` (Nginx prod berisi `public/`)
- `nginx/`, `mysql/my.cnf`, `node/dev.sh`, `scripts/` (setup, start, stop, status, healthcheck, backup, restore, security-scan, lint)
- Tidak di-commit: `.env`, `secrets/`, `backups/`, `reports/`

## Backup & restore

```bash
make backup                                         # docker/backups/*.sql.gz + upload + sha256
make restore FILE=docker/backups/masjidalanwar-db-YYYYmmdd-HHMMSS.sql.gz   # minta ketik nama DB
```

## Produksi (VPS)

Panduan lengkap bertahap (GitHub → VPS → Docker → Nginx + HTTPS → pengamanan): **`docs/DEPLOY-VPS.md`**.

```bash
cp docker/.env.prod.example docker/.env      # isi APP_URL=https://domain-anda
make setup                                    # secret + docker/secrets/app.env dibuat otomatis
make build && make start
make artisan CMD="migrate --force"
```

Nginx Docker tetap di `127.0.0.1:8080`; HTTPS lewat Nginx host + certbot. Upload (`public/uploads`) dan `storage/` = volume.

## Xdebug

`make xdebug-on`, lalu di VS Code jalankan konfigurasi "Listen for Xdebug" (port 9003, pathMappings `/var/www/html` → `${workspaceFolder}`). `make xdebug-off` untuk mematikan.
