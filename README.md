# 📋 Project Support (PM)

Aplikasi **Project Support** adalah sistem manajemen project internal berbasis web yang digunakan untuk mengelola lifecycle project, tracking progress/histori, kanban board, laporan, dan data referensi (RKAP, katalog, direktorat). Dibangun dengan **Laravel 13** dan dideploy menggunakan **Docker** (Nginx + PHP-FPM + Redis).

---

## Daftar Isi

1. [Prerequisites](#1-prerequisites)
2. [Quick Start Guide](#2-quick-start-guide)
3. [Environment Setup](#3-environment-setup)
4. [Dependencies Install](#4-dependencies-install)
5. [Database Generation & Verification](#5-database-generation--verification)
6. [Build the Project](#6-build-the-project)
7. [Running the Application](#7-running-the-application)
8. [Application Brief](#8-application-brief)

---

## 1. Prerequisites

Pastikan tools berikut sudah terinstall di mesin lokal:

| Tool | Versi Minimum | Keterangan |
|------|--------------|------------|
| **Docker** | 20.x+ | Container runtime |
| **Docker Compose** | 2.x+ | Orchestration multi-container |
| **Git** | 2.x+ | Version control |

### External Services (harus sudah berjalan)

Aplikasi ini bergantung pada service external yang berjalan di **Docker network `db_default`**:

| Service | Keterangan |
|---------|------------|
| **MySQL** | Database utama (container name: `mysql`, port `3306`) |
| **MinIO** | Object storage untuk evidence file (container name: `minio`, port `9000`) |

> [!IMPORTANT]
> Docker network `db_default` harus sudah ada sebelum menjalankan project ini. Network ini biasanya dibuat oleh docker-compose stack database yang terpisah. Jika belum ada, buat manual:
> ```bash
> docker network create db_default
> ```

---

## 2. Quick Start Guide

Bagi yang sudah familiar, berikut langkah cepat untuk setup dari nol:

```bash
# 1. Clone repository
git clone <repository-url> pm && cd pm

# 2. Setup environment
cp .env.example .env            # atau sesuaikan dari .env yang ada
cp backend/.env.example backend/.env

# 3. Build & jalankan containers
docker compose up -d --build

# 4. Install PHP dependencies
docker compose exec php composer install

# 5. Generate application key
docker compose exec php php artisan key:generate

# 6. Jalankan migrasi database
docker compose exec php php artisan migrate

# 7. Install Node dependencies & build assets
docker compose exec php npm install
docker compose exec php npm run build

# 8. Set permission storage
docker compose exec php chmod -R 775 storage bootstrap/cache

# 9. Akses aplikasi
# → http://localhost:8000
```

---

## 3. Environment Setup

Project ini menggunakan **dua file `.env`**:

### 3.1 Root `.env` (Docker Compose)

File: `.env` di root project — digunakan oleh `docker-compose.yml`.

```dotenv
# Database (sesuaikan dengan MySQL container external)
DB_CONNECTION=mysql
DB_HOST=mysql              # nama container MySQL di network db_default
DB_PORT=3306
DB_DATABASE=pm
DB_USERNAME=username
DB_PASSWORD=password

# Nginx
NGINX_PORT=8000            # port akses aplikasi dari host

# Laravel App
APP_NAME=Laravel
APP_ENV=local
APP_KEY=base64:...         # di-generate otomatis
APP_DEBUG=true
APP_URL=http://localhost:${NGINX_PORT}
```

### 3.2 Backend `.env` (Laravel)

File: `backend/.env` — konfigurasi lengkap Laravel.

```dotenv
# App
APP_NAME="Project Support"
APP_ENV=local              # ubah ke 'production' untuk production
APP_DEBUG=true             # ubah ke 'false' untuk production
APP_URL=http://localhost:8000

# Database
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=pm
DB_USERNAME=username
DB_PASSWORD=password

# Redis (session, cache, queue)
REDIS_CLIENT=phpredis
REDIS_HOST=redis           # nama service Redis di docker-compose
REDIS_PORT=6379

SESSION_DRIVER=redis
CACHE_STORE=redis
QUEUE_CONNECTION=redis

# MinIO (object storage untuk evidence)
MINIO_ACCESS_KEY=admin
MINIO_SECRET_KEY=admin
MINIO_REGION=us-east-1
MINIO_BUCKET=ises
MINIO_ENDPOINT=http://minio:9000

# Mail (opsional, untuk notifikasi backup)
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-email@gmail.com
MAIL_PASSWORD=your-app-password
BACKUP_EMAIL_RECIPIENT=your-email@gmail.com
```

> [!NOTE]
> Referensi lengkap variabel environment bisa dilihat di [`backend/.env.example`](backend/.env.example).

---

## 4. Dependencies Install

### 4.1 PHP Dependencies (Composer)

```bash
docker compose exec php composer install
```

Paket utama yang digunakan:

| Package | Versi | Fungsi |
|---------|-------|--------|
| `laravel/framework` | ^13.0 | Framework utama |
| `laravel/tinker` | ^3.0 | REPL untuk debugging |
| `league/flysystem-aws-s3-v3` | ^3.35 | Driver S3/MinIO storage |

### 4.2 Node.js Dependencies (NPM)

```bash
docker compose exec php npm install
```

Paket frontend yang digunakan:

| Package | Versi | Fungsi |
|---------|-------|--------|
| `vite` | ^7.0.7 | Build tool & HMR |
| `laravel-vite-plugin` | ^2.0.0 | Integrasi Vite + Laravel |
| `tailwindcss` | ^4.0.0 | CSS utility framework |
| `@tailwindcss/vite` | ^4.0.0 | Tailwind Vite plugin |
| `axios` | ^1.11.0 | HTTP client |

---

## 5. Database Generation & Verification

### 5.1 Menjalankan Migrasi

```bash
docker compose exec php php artisan migrate
```

Migrasi yang tersedia:

| Migration | Deskripsi |
|-----------|-----------|
| `0001_01_01_000000_create_users_table` | Tabel users bawaan Laravel |
| `0001_01_01_000001_create_cache_table` | Tabel cache |
| `0001_01_01_000002_create_jobs_table` | Tabel queue jobs |
| `2026_08_13_000001_add_indexes_for_scalability` | Index tambahan untuk optimasi performa |

> [!NOTE]
> Tabel-tabel utama aplikasi (`project`, `hproject`, `nonproject`, `pengguna`, `rdirektorat`, `rproject`, `rrkap`, `rcatalog`) merupakan **tabel legacy** yang sudah ada di database. Migrasi Laravel hanya menambahkan index dan tabel pendukung.

### 5.2 Verifikasi Database

```bash
# Cek status migrasi
docker compose exec php php artisan migrate:status

# Cek koneksi database
docker compose exec php php artisan tinker --execute="DB::connection()->getPdo(); echo 'Database connected!';"
```

### 5.3 Seeder (Opsional)

```bash
docker compose exec php php artisan db:seed
```

> [!WARNING]
> Default seeder hanya membuat User test Laravel (`test@example.com`). Data master (pengguna, direktorat, status project, RKAP, katalog) harus diinput manual melalui UI aplikasi atau diimport dari SQL dump existing.

---

## 6. Build the Project

### 6.1 Build Frontend Assets

**Development** (dengan hot reload):
```bash
docker compose exec php npm run dev
```

**Production** (minified & optimized):
```bash
docker compose exec php npm run build
```

Vite akan memproses:
- `resources/css/app.css` — Tailwind CSS
- `resources/js/app.js` — JavaScript utama

Output build ditempatkan di `backend/public/build/`.

### 6.2 Build Docker Images

```bash
docker compose build
```

Image yang di-build:
- **php** — Custom image dari `php:fpm` dengan ekstensi `pdo_mysql`, `mbstring`, `gd`, `bcmath`, `redis`, `pcntl`, `exif`, plus Composer & Node.js.
- **nginx** — `nginx:alpine` (pull langsung, tanpa custom build).
- **redis** — `redis:alpine` (pull langsung, tanpa custom build).

### 6.3 Optimasi Laravel (Production)

```bash
docker compose exec php php artisan config:cache
docker compose exec php php artisan route:cache
docker compose exec php php artisan view:cache
docker compose exec php php artisan event:cache
```

---

## 7. Running the Application

### 7.1 Development

```bash
# Start semua containers
docker compose up -d

# Watch log
docker compose logs -f

# Jalankan Vite dev server (di dalam container, opsional untuk HMR)
docker compose exec php npm run dev
```

Akses aplikasi: **http://localhost:8000**

Untuk development di **luar Docker** (native PHP), gunakan composer script:

```bash
cd backend
composer dev
```

Perintah ini menjalankan secara bersamaan:
- `php artisan serve` — Laravel dev server
- `php artisan queue:listen` — Queue worker
- `php artisan pail` — Real-time log viewer
- `npm run dev` — Vite HMR

### 7.2 Production

```bash
# 1. Build assets production
docker compose exec php npm run build

# 2. Optimasi Laravel
docker compose exec php php artisan config:cache
docker compose exec php php artisan route:cache
docker compose exec php php artisan view:cache
docker compose exec php php artisan event:cache

# 3. Jalankan containers (daemon mode)
docker compose up -d
```

**Pengaturan production yang perlu diubah di `backend/.env`:**

```dotenv
APP_ENV=production
APP_DEBUG=false
LOG_LEVEL=error
```

> [!TIP]
> PHP-FPM sudah dikonfigurasi untuk production dengan OPCache enabled dan pool settings yang optimal:
> - **OPCache**: memory 128MB, max 10.000 files
> - **PHP-FPM**: dynamic pool, max 50 children, start 10 servers
> - **Upload limit**: max 50MB per file, 55MB total POST

### 7.3 Perintah Berguna

```bash
# Restart containers
docker compose restart

# Stop semua containers
docker compose down

# Masuk ke container PHP
docker compose exec php bash

# Clear semua cache Laravel
docker compose exec php php artisan optimize:clear

# Jalankan tests
docker compose exec php php artisan test
```

---

## 8. Application Brief

### 8.1 Arsitektur

```
┌─────────────────────────────────────────────────────────────────┐
│                        Docker Compose                           │
│                                                                 │
│  ┌──────────┐    ┌──────────────┐    ┌────────┐                │
│  │  Nginx   │───▶│   PHP-FPM    │───▶│ Redis  │                │
│  │ :8000→80 │    │  Laravel 13  │    │ :6379  │                │
│  └──────────┘    └──────┬───────┘    └────────┘                │
│                         │                                       │
│           ──── external network (db_default) ────               │
│                    │              │                              │
│              ┌─────┴─────┐  ┌────┴────┐                        │
│              │   MySQL   │  │  MinIO  │                        │
│              │   :3306   │  │  :9000  │                        │
│              └───────────┘  └─────────┘                        │
└─────────────────────────────────────────────────────────────────┘
```

### 8.2 Tech Stack

| Layer | Teknologi |
|-------|-----------|
| **Backend** | Laravel 13 (PHP 8.2+) |
| **Frontend** | Blade Templates + Tailwind CSS 4 + Vite 7 |
| **Database** | MySQL 8+ |
| **Cache/Session/Queue** | Redis |
| **Object Storage** | MinIO (S3-compatible) |
| **Web Server** | Nginx (Alpine) |
| **Containerization** | Docker + Docker Compose |

### 8.3 Fitur Utama

| Modul | Deskripsi |
|-------|-----------|
| **Dashboard** | Ringkasan total project, distribusi per direktorat, project Development/QA aktif, kalender aktivitas |
| **Manajemen Project** | CRUD project lengkap dengan PIC, direktorat, RKAP, lead/support assignment |
| **Kanban Board** | Visualisasi project per status dengan drag & drop antar kolom |
| **Histori Project** | Tracking progress per project, upload evidence ke MinIO, parse NDE |
| **Non-Project** | CRUD aktivitas non-project |
| **Donut Context Menu** | Ubah status project cepat via right-click context menu |
| **Laporan** | Laporan progress project, non-project, dan kegiatan bulanan |
| **Backup Database** | Backup database dengan notifikasi email |
| **Master Data** | Pengelolaan referensi: Pengguna, Direktorat, Status Project, RKAP, Katalog |

### 8.4 Hak Akses (Roles)

| Level | Role | Akses |
|-------|------|-------|
| `0` | **Admin** | Akses penuh ke semua fitur (referensi, transaksi, laporan, backup) |
| `≠ 0` | **Petugas/Developer** | Dashboard, laporan, dan ubah status project yang di-lead sendiri |

### 8.5 Struktur Direktori

```
pm/
├── backend/                    # Laravel application
│   ├── app/
│   │   ├── Console/Commands/   # Artisan commands (backup, sync MinIO)
│   │   ├── Http/
│   │   │   ├── Controllers/    # 14 controllers
│   │   │   └── Middleware/     # CheckLevelAdmin
│   │   ├── Mail/               # DatabaseBackupMail
│   │   ├── Models/             # 10 Eloquent models
│   │   ├── Providers/          # AppServiceProvider
│   │   └── Services/           # DatabaseBackupService
│   ├── config/                 # Konfigurasi Laravel
│   ├── database/
│   │   ├── migrations/         # Schema migrations
│   │   └── seeders/            # Database seeders
│   ├── public/                 # Document root (index.php)
│   ├── resources/views/        # Blade templates
│   ├── routes/web.php          # Route definitions
│   ├── composer.json           # PHP dependencies
│   ├── package.json            # Node dependencies
│   ├── vite.config.js          # Vite build config
│   └── .env.example            # Template environment variables
├── docker/
│   ├── nginx/default.conf      # Konfigurasi Nginx
│   └── php/
│       ├── Dockerfile          # PHP-FPM image build
│       ├── opcache.ini         # OPCache tuning
│       ├── uploads.ini         # PHP upload limits
│       └── www.conf            # PHP-FPM pool config
├── frontend/                   # (Reserved untuk frontend terpisah)
├── docs/
│   └── petunjuk-teknis.md      # User manual aplikasi
├── docker-compose.yml          # Orchestration
├── .env                        # Root environment (Docker)
└── .gitignore
```

### 8.6 Model & Tabel Database

| Model | Tabel | Deskripsi |
|-------|-------|-----------|
| `Project` | `project` | Data project utama |
| `Hproject` | `hproject` | Histori progress project |
| `Nonproject` | `nonproject` | Aktivitas non-project |
| `Pengguna` | `pengguna` | Data pengguna / petugas |
| `Rdirektorat` | `rdirektorat` | Referensi direktorat |
| `Rproject` | `rproject` | Referensi status project |
| `Rrkap` | `rrkap` | Referensi RKAP |
| `Rcatalog` | `rcatalog` | Referensi katalog aplikasi |
| `Rvulnerability` | `rvulnerability` | Referensi vulnerability assessment |
| `ViewProgress` | `view_progress` | Database view untuk dashboard & laporan |

---

> [!TIP]
> Untuk panduan penggunaan aplikasi dari sisi end-user, lihat dokumen [`docs/petunjuk-teknis.md`](docs/petunjuk-teknis.md).
