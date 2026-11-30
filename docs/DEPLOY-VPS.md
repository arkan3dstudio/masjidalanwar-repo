# Panduan Deploy ke VPS — Website Masjid Al-Anwar

Panduan bertahap dari laptop sampai website online di VPS, lengkap dengan pengamanan dan perawatan.
Ditulis dari proses deploy pertama (30 November 2026) di VPS Tencent Cloud (Ubuntu), memakai:

| Item | Nilai saat ini |
|---|---|
| Repo GitHub (private) | `github.com/arkan3dstudio/masjidalanwar-repo` |
| User VPS | `masjid` |
| Folder di VPS | `~/apps/masjidalanwar-repo` |
| Domain uji | `alanwar.rizapahlawan.my.id` (DNS di Rumahweb, record A → IP VPS) |
| Pintu HTTPS | Nginx host + Let's Encrypt (certbot) → Docker `127.0.0.1:8080` |

Alur:

```
Laptop (kode) ──git push──▶ GitHub (private) ──git clone/pull──▶ VPS
Pengunjung ──HTTPS 443──▶ Nginx host (certbot) ──▶ Docker: Nginx 127.0.0.1:8080 ──▶ PHP-FPM 8.5 (Laravel) ──▶ MySQL 8.4
```

> Aturan emas: **jangan pernah** meng-commit `.env`, `docker/.env`, `docker/secrets/`, `docker/backups/`,
> `database/*.sqlite`, atau `public/uploads/` (sudah diatur di `.gitignore`).

---

## Spesifikasi VPS

| | Minimal | Disarankan |
|---|---|---|
| CPU | 1 vCPU | 2 vCPU |
| RAM | 2 GB (atau 1 GB + swap 2 GB) | 4 GB |
| Disk | 25 GB SSD | 40 GB NVMe |
| OS | Ubuntu 24.04 LTS 64-bit | sama |

Pemakaian terukur: website ± 350 MB RAM saat berjalan; build image butuh puncak ± 1–1,5 GB (karena itu perlu swap).

---

## Tahap 1 — Laptop: kirim kode ke GitHub

Sekali saja (sudah dilakukan):

```powershell
# di folder proyek (VS Code → Terminal)
git init
git add .
git status          # pastikan TIDAK ada: .env, database.sqlite, docker/.env, docker/secrets, public/uploads
git commit -m "Website Masjid Al-Anwar"
git branch -M main
git remote add origin https://github.com/arkan3dstudio/masjidalanwar-repo.git
git push -u origin main
```

Setiap ada perubahan berikutnya:

```powershell
git add .
git commit -m "pesan perubahan"
git push
```

Catatan: repo di GitHub dibuat **Private**, **tanpa** README/.gitignore/license (agar tidak bentrok).
Push pertama memunculkan login GitHub (Git Credential Manager) → *Sign in with your browser*.

---

## Tahap 2 — VPS: persiapan server (sekali)

```bash
# login sebagai root, buat user khusus
adduser masjid
usermod -aG sudo masjid
su - masjid

# update sistem + alat dasar
sudo apt update && sudo apt -y upgrade
sudo apt -y install git make curl ufw
sudo timedatectl set-timezone Asia/Jakarta

# firewall (OpenSSH + web)
sudo ufw allow OpenSSH
sudo ufw allow 'Nginx Full'
sudo ufw --force enable

# swap 2 GB (hanya bila belum ada)
if ! swapon --show | grep -q .; then
  sudo fallocate -l 2G /swapfile && sudo chmod 600 /swapfile && sudo mkswap /swapfile && sudo swapon /swapfile
  echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab
fi

# Docker
curl -fsSL https://get.docker.com | sudo sh
sudo usermod -aG docker $USER
newgrp docker
docker --version && docker compose version
```

Juga buka port **80 dan 443** di **Security Group / Firewall** konsol Tencent Cloud (diperlukan certbot & pengunjung).

---

## Tahap 3 — VPS: akses repo private (deploy key)

```bash
ssh-keygen -t ed25519 -C "vps-masjid" -f ~/.ssh/id_ed25519 -N ""
cat ~/.ssh/id_ed25519.pub
```

1. Salin seluruh baris (`ssh-ed25519 AAAA... vps-masjid`).
2. GitHub → repo → **Settings → Deploy keys → Add deploy key** → Title `VPS Masjid`, tempel kunci,
   **jangan** centang *Allow write access* → **Add key**.
3. Uji:

```bash
ssh -T git@github.com
# hasil: Hi arkan3dstudio/masjidalanwar-repo! You've successfully authenticated...
```

Bila `Permission denied (publickey)`: kunci belum ditambahkan di **Deploy keys repo** (bukan di SSH keys akun),
atau kunci dibuat oleh user lain (`root` vs `masjid`). Sidik jari di GitHub harus sama dengan
`ssh-keygen -lf ~/.ssh/id_ed25519.pub`. Bila GitHub menolak "Key is already in use", buat kunci khusus:

```bash
ssh-keygen -t ed25519 -C "vps-masjid-repo" -f ~/.ssh/id_masjid -N ""
cat >> ~/.ssh/config <<'EOF'
Host github.com
  IdentityFile ~/.ssh/id_masjid
  IdentitiesOnly yes
EOF
chmod 600 ~/.ssh/config
cat ~/.ssh/id_masjid.pub     # tempel sebagai deploy key
```

---

## Tahap 4 — VPS: clone & jalankan website di Docker

```bash
mkdir -p ~/apps && cd ~/apps
git clone git@github.com:arkan3dstudio/masjidalanwar-repo.git
cd masjidalanwar-repo

# konfigurasi produksi
cp docker/.env.prod.example docker/.env
DOMAIN=alanwar.rizapahlawan.my.id
sed -i "s#^APP_URL=.*#APP_URL=https://$DOMAIN#; s/^HOST_UID=.*/HOST_UID=$(id -u)/; s/^HOST_GID=.*/HOST_GID=$(id -g)/" docker/.env
grep -E "^(APP_URL|HOST_UID|HOST_GID|COMPOSE_FILE)=" docker/.env

# secret + konfigurasi Laravel produksi (docker/secrets/app.env) dibuat otomatis
make setup

# build image (5–10 menit pertama kali) lalu jalankan
make build
make start
make artisan CMD="migrate --force"

# data awal: jadwal sholat Medan + akun admin pertama
make artisan CMD="db:seed --class=JamDigitalSeeder --force"
make admin

# cek
make health
curl -s -o /dev/null -w "%{http_code}\n" http://127.0.0.1:8080/id      # harus 200
```

Simpan cadangan `docker/secrets/` (password database & `APP_KEY`) di tempat aman, **bukan** di GitHub.

Bila `make start` gagal dengan `failed to mkdir /var/lib/docker/volumes/...` (biasanya container
`scheduler`/`queue` pada start pertama karena volume diisi bersamaan): jalankan `make start` sekali lagi.

### (Opsional) Pindahkan data dari laptop/Ubuntu

Di Ubuntu (WSL) laptop:

```bash
cd ~/projects/masjidalanwar-laravel
bash docker/scripts/backup.sh
scp docker/backups/masjidalanwar-*TANGGAL* masjid@IP_VPS:~/
```

Di VPS:

```bash
cd ~/apps/masjidalanwar-repo
mkdir -p docker/backups && mv ~/masjidalanwar-*TANGGAL* docker/backups/
make restore FILE=docker/backups/masjidalanwar-db-TANGGAL.sql.gz          # ketik "masjidalanwar"
cd docker && docker compose exec -T app tar -xzf - -C /var/www/html < backups/masjidalanwar-files-TANGGAL.tar.gz && cd ..
make start
```

---

## Tahap 5 — VPS: Nginx host + HTTPS (certbot)

DNS: di pengelola domain (Rumahweb), record **A** `alanwar` → IP VPS.

```bash
sudo tee /etc/nginx/sites-available/alanwar.rizapahlawan.my.id > /dev/null <<'EOF'
# Website Masjid Al-Anwar → Docker (Nginx + Laravel) di 127.0.0.1:8080
server {
    listen 80;
    listen [::]:80;
    server_name alanwar.rizapahlawan.my.id;

    client_max_body_size 25m;    # upload poster/latar (maks. 24 MB di aplikasi)

    location / {
        proxy_pass http://127.0.0.1:8080;
        proxy_http_version 1.1;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
        proxy_set_header X-Forwarded-Host $host;
        proxy_read_timeout 120s;
    }
}
EOF
sudo ln -sf /etc/nginx/sites-available/alanwar.rizapahlawan.my.id /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
curl -s -o /dev/null -w "%{http_code}\n" -H "Host: alanwar.rizapahlawan.my.id" http://127.0.0.1/id   # 200

# HTTPS gratis + redirect http → https (perpanjangan otomatis)
sudo apt -y install certbot python3-certbot-nginx      # bila belum ada
sudo certbot --nginx -d alanwar.rizapahlawan.my.id --redirect
```

Laravel sudah dikonfigurasi mempercayai proxy (`bootstrap/app.php` → `trustProxies`), sehingga semua link,
aset, dan service worker Jam Digital otomatis memakai `https://`.

Uji: `https://alanwar.rizapahlawan.my.id/id`, `/admin`, `/id/jam-digital`.

---

## Tahap 6 — Pengamanan & update otomatis

### 6a. Patch keamanan harian (Ubuntu + Nginx)

```bash
sudo apt -y install unattended-upgrades apt-listchanges

sudo tee /etc/apt/apt.conf.d/20auto-upgrades > /dev/null <<'EOF'
APT::Periodic::Update-Package-Lists "1";
APT::Periodic::Unattended-Upgrade "1";
APT::Periodic::AutocleanInterval "7";
EOF

sudo tee /etc/apt/apt.conf.d/52unattended-masjid > /dev/null <<'EOF'
Unattended-Upgrade::Origins-Pattern {
    "origin=nginx";
};
// Docker Engine TIDAK di-update otomatis (merestart semua container) → update manual bulanan.
Unattended-Upgrade::Package-Blacklist { "docker-ce"; "docker-ce-cli"; "containerd.io"; };
Unattended-Upgrade::Remove-Unused-Dependencies "true";
Unattended-Upgrade::Automatic-Reboot "false";
EOF

sudo unattended-upgrade --dry-run -d 2>&1 | grep -iE "allowed origins" | head -1
```

### 6b. Blokir tebak password SSH (fail2ban)

```bash
sudo apt -y install fail2ban
sudo tee /etc/fail2ban/jail.d/sshd.local > /dev/null <<'EOF'
[sshd]
enabled  = true
maxretry = 5
findtime = 10m
bantime  = 1h
EOF
sudo systemctl enable --now fail2ban
sudo fail2ban-client status sshd
# buka blokir IP sendiri (lewat konsol web Tencent): sudo fail2ban-client set sshd unbanip IP_ANDA
```

### 6c. Backup harian (02.00) & update image Docker bulanan (tgl 1, 03.00)

```bash
mkdir -p ~/bin
cat > ~/bin/update-masjid.sh <<'EOF'
#!/usr/bin/env bash
# Perbarui image dasar (patch keamanan) website Masjid Al-Anwar, lalu nyalakan ulang. Data aman (volume).
set -e
cd "$HOME/apps/masjidalanwar-repo/docker"
echo "=== $(date '+%F %T') mulai"
docker compose pull mysql nginx 2>&1 | tail -2 || true
docker compose build --pull 2>&1 | tail -2
docker compose up -d --wait --wait-timeout 300 2>&1 | tail -2
docker image prune -f >/dev/null
echo "=== $(date '+%F %T') selesai"
EOF
chmod +x ~/bin/update-masjid.sh

( crontab -l 2>/dev/null | grep -vE 'backup\.sh|update-masjid'
  echo "0 2 * * * cd $HOME/apps/masjidalanwar-repo && bash docker/scripts/backup.sh >> docker/backups/cron.log 2>&1"
  echo "0 3 1 * * $HOME/bin/update-masjid.sh >> $HOME/apps/masjidalanwar-repo/docker/backups/update.log 2>&1"
) | crontab -
crontab -l
```

Salin isi `docker/backups/` ke laptop/penyimpanan lain secara berkala — backup yang hanya ada di VPS
yang sama bukan backup.

### 6d. Rutin bulanan (± 5 menit)

```bash
sudo apt update && sudo apt -y upgrade                  # termasuk Docker Engine
[ -f /var/run/reboot-required ] && echo "PERLU REBOOT"  # bila muncul: sudo reboot di jam sepi
tail -5 ~/apps/masjidalanwar-repo/docker/backups/update.log
tail -5 ~/apps/masjidalanwar-repo/docker/backups/cron.log
sudo certbot renew --dry-run                             # pastikan perpanjangan HTTPS lancar
```

### 6e. Pekerjaan rumah keamanan VPS (layanan lain di VPS yang sama)

`ufw` **tidak** melindungi port yang dipublikasikan container Docker. Per 30-11-2026 masih terbuka langsung
ke internet: PostgreSQL `5432`, pgAdmin `8081`, n8n `5678`, dashboard EMQX `18083`.
Tutup dengan mengubah `ports` di compose masing-masing menjadi `"127.0.0.1:PORT:PORT"` (akses tetap lewat
subdomain Nginx / terowongan SSH), lalu `docker compose up -d`. Prioritas utama: **PostgreSQL**.
Port MQTT untuk perangkat IoT (1885, 8884, 8083, 8084) boleh tetap terbuka bila memang dipakai dari luar.

---

## Tahap 7 — Memperbarui website

```powershell
# laptop
git add . && git commit -m "pesan perubahan" && git push
```

```bash
# VPS
cd ~/apps/masjidalanwar-repo
git pull && make build && make start && make artisan CMD="migrate --force"
```

Layar TV Jam Digital ikut memperbarui diri otomatis (cek versi tiap 5 menit, tidak saat adzan/iqamah/sholat).

---

## Tahap 8 — Mengganti domain (mis. `masjidalanwar.or.id`)

1. Pengelola domain: record **A** `masjidalanwar.or.id` (dan `www` bila perlu) → IP VPS.
2. VPS:

```bash
DOMAIN=masjidalanwar.or.id
sudo sed "s/alanwar.rizapahlawan.my.id/$DOMAIN/" /etc/nginx/sites-available/alanwar.rizapahlawan.my.id | sudo tee /etc/nginx/sites-available/$DOMAIN > /dev/null
sudo sed -i '/managed by Certbot/d; /ssl_/d; /listen 443/d; /listen \[::\]:443/d' /etc/nginx/sites-available/$DOMAIN
sudo ln -sf /etc/nginx/sites-available/$DOMAIN /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
sudo certbot --nginx -d $DOMAIN --redirect

cd ~/apps/masjidalanwar-repo
sed -i "s#^APP_URL=.*#APP_URL=https://$DOMAIN#" docker/.env docker/secrets/app.env
make start
grep "^APP_URL=" docker/.env docker/secrets/app.env
```

3. Layar TV: buka `https://DOMAIN-BARU/id/jam-digital` sekali saat online (mode offline menyimpan ulang).

---

## Perintah berguna

| Kebutuhan | Perintah (di `~/apps/masjidalanwar-repo`) |
|---|---|
| Status & RAM | `make status` |
| Cek kesehatan | `make health` |
| Log aplikasi | `make logs S=app` |
| Hentikan / nyalakan | `make stop` / `make start` (data aman) |
| Backup manual | `make backup` |
| Buat akun admin | `make admin` |
| Ganti email/password admin | lihat di bawah |

Ganti email/password admin (isian terlihat saat diketik):

```bash
cd ~/apps/masjidalanwar-repo/docker
docker compose exec app php artisan tinker --execute 'foreach (App\Models\User::all() as $u) echo $u->id." | ".$u->name." | ".$u->email.PHP_EOL;'
read -p "ID akun: " ID; read -p "Email baru: " EMAIL; read -p "Password baru (min. 8): " PW
docker compose exec -e ID="$ID" -e EMAIL="$EMAIL" -e PW="$PW" app php artisan tinker --execute 'App\Models\User::findOrFail(getenv("ID"))->update(["email" => getenv("EMAIL"), "password" => getenv("PW")]); echo "Berhasil".PHP_EOL;'
unset ID EMAIL PW
```

---

## Masalah yang pernah ditemui & solusinya

| Gejala | Penyebab | Solusi |
|---|---|---|
| `git push`: *could not read from remote* | Remote masih alamat contoh / repo belum dibuat | `git remote set-url origin https://github.com/arkan3dstudio/masjidalanwar-repo.git` |
| `ssh -T git@github.com`: *Permission denied (publickey)* | Deploy key belum ditambahkan di repo | Tahap 3 |
| `make start`: *failed to mkdir /var/lib/docker/volumes* | Volume diisi bersamaan oleh beberapa container | Ulangi `make start` |
| Domain menampilkan halaman nginx lain (404) | DNS belum diarahkan/konfigurasi Nginx belum dibuat | Tahap 5 |
| `certbot` gagal (timeout / unauthorized) | Port 80 tertutup di Security Group Tencent, atau DNS belum mengarah ke IP VPS | Buka port 80 & 443 di konsol Tencent; cek `nslookup DOMAIN` = IP VPS |
| Panel admin tanpa tampilan (CSS hilang) | Aset Filament tidak ikut di Git | Sudah ditangani di Dockerfile (`filament:assets`) — cukup `make build` |
| Link/aset `http://` di halaman HTTPS | Laravel tidak mempercayai proxy | Sudah ditangani di `bootstrap/app.php` (`trustProxies`) |


