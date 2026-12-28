<div align="center">
  <img src="public/icons/logo.webp" alt="FlipPlay Logo" width="96" />
  <h1>FlipPlay</h1>
  <p><strong>Platform katalog & koleksi media full-stack dengan Laravel 13, JWT Auth, dan Creator Studio.</strong></p>

  <p>
    <img src="https://img.shields.io/badge/Laravel-13-FF2D20?style=flat-square&logo=laravel&logoColor=white" alt="Laravel 13" />
    <img src="https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=flat-square&logo=php&logoColor=white" alt="PHP 8.3+" />
    <img src="https://img.shields.io/badge/Auth-JWT-000000?style=flat-square&logo=jsonwebtokens&logoColor=white" alt="JWT Auth" />
    <img src="https://img.shields.io/badge/CSS-Tailwind-06B6D4?style=flat-square&logo=tailwindcss&logoColor=white" alt="Tailwind CSS" />
    <img src="https://img.shields.io/badge/Docker-Ready-2496ED?style=flat-square&logo=docker&logoColor=white" alt="Docker Ready" />
  </p>

  <p>
    <a href="#-deskripsi-proyek">Deskripsi</a> •
    <a href="#-instalasi-konfigurasi--menjalankan-proyek">Instalasi</a> •
    <a href="#-fitur--cara-penggunaan">Fitur</a> •
    <a href="#-halaman">Halaman</a> •
    <a href="#-api-overview">API</a> •
    <a href="#-docker--deployment">Docker</a>
  </p>
</div>

---

## 📌 Deskripsi Proyek

**FlipPlay** adalah platform katalog dan koleksi media full-stack (anime, drama, manga, dan light novel) yang menggabungkan **REST API berautentikasi JWT** (`/api/*`) dengan frontend statis **HTML + Tailwind CSS** (`public/src/`) dalam satu proyek **Laravel 13**.

Pengguna biasa (`user`) dapat menjelajahi katalog dan menyimpan media ke koleksi pribadi, sedangkan `creator` dapat mengelola serta mengunggah thumbnail konten melalui **Creator Studio**.

## 🚀 Instalasi, Konfigurasi & Menjalankan Proyek

**Prasyarat:** PHP `8.3+`, Composer, dan SQLite (default di `.env.example`, bisa diganti MySQL/PostgreSQL).

### 1. Instalasi

```bash
composer install
cp .env.example .env      # Windows PowerShell: copy .env.example .env
php artisan key:generate
```

### 2. Konfigurasi (`.env`)

Sesuaikan variabel berikut pada file `.env` bila diperlukan:

| Variabel | Default / Keterangan |
| --- | --- |
| `APP_URL` | URL aplikasi, default `http://localhost:8000` |
| `DB_CONNECTION` | Default `sqlite` (pastikan file `database/database.sqlite` ada atau gunakan MySQL/PostgreSQL) |
| `CORS_ALLOWED_ORIGINS` | Opsional, atur jika API diakses dari origin berbeda |

### 3. Database & Storage

```bash
php artisan migrate --seed
php artisan storage:link
```

### 4. Menjalankan Proyek

```bash
php artisan serve
```

Buka **`http://localhost:8000`** (API base URL: `http://localhost:8000/api`).

### Akun Demo (Seeder)

| Role | Email | Password |
| :---: | --- | --- |
| `user` | `user@flipplay.test` | `password` |
| `creator` | `creator@flipplay.test` | `password` |

> `DatabaseSeeder` juga membuat **5 user acak**, **15 media** milik demo creator, dan mengisi koleksi tiap user acak dengan **1–4 media**.

## ✨ Fitur & Cara Penggunaan

| Fitur | Cara Penggunaan |
| --- | --- |
| **Registrasi & Login (JWT)** | Klik tombol **Sign Up** di header untuk mendaftar (otomatis menjadi role `user`). Untuk meminta akun `creator`, hubungi `yenderruaditya@gmail.com` karena perlu persetujuan pemilik web. Gunakan tombol **Login** (atau `/login`) untuk masuk dan mendapatkan token JWT. |
| **Role-Based Access Control** | Setelah login, navbar otomatis menyesuaikan menu sesuai role (`user` / `creator`). Akses ke endpoint dan halaman Creator Studio dilindungi middleware `jwt.auth` & `role:creator`. |
| **Katalog Media Publik** | Buka menu **Catalog** (`/catalog`) tanpa perlu login untuk melihat seluruh daftar media, memfilter tampilan, dan klik kartu media untuk membuka modal preview detail. |
| **Koleksi Pribadi (`user`)** | Setelah login, klik **Dashboard** (`/dashboard`) untuk melihat koleksi pribadi. Tambahkan media dari katalog/detail modal dan hapus media dari koleksi langsung melalui tombol yang tersedia (API: `/api/users/{user}/collection`). |
| **Creator Studio (`creator`)** | Login dengan akun `creator` lalu buka **Creator Studio** (`/creator-studio`) untuk membuat, mengedit, menghapus media milik sendiri, serta mengunggah gambar thumbnail/cover (`POST /api/creator-studio/media/{media}/thumbnail`). |
| **Logout (Revoke Token)** | Klik tombol **Logout** di header untuk mencabut token JWT aktif dan kembali ke halaman `/login`. |
| **Same-Origin Frontend** | Semua halaman disajikan langsung dari `public/src/` dengan `API_BASE_URL: '/api'` sehingga tidak perlu menjalankan server frontend terpisah. |

## 🗺️ Halaman

| URL | File | Deskripsi |
| --- | --- | --- |
| `/` | `public/src/index.html` | Landing page |
| `/catalog` | `public/src/vibe-grid.html` | Katalog media publik (`/vibe-grid` → 301 ke `/catalog`) |
| `/login` | `public/src/login.html` | Login & penyimpanan token JWT |
| `/register` | `public/src/register.html` | Registrasi akun `user` (akun `creator` via kontak pemilik web) |
| `/dashboard` | `public/src/dashboard.html` | Dashboard & koleksi pribadi user |
| `/creator-studio` | `public/src/creator-studio.html` | Kelola media & upload thumbnail (khusus `creator`) |
| `/sitemap.xml` | `routes/web.php` | Sitemap dinamis (`/` & `/catalog`) |

## 🔌 API Overview

| Method | Endpoint | Auth | Keterangan |
| :---: | --- | :---: | --- |
| `POST` | `/api/register` | Public | Daftar akun (otomatis role `user`) |
| `POST` | `/api/login` | Public | Login & dapatkan JWT token |
| `GET` | `/api/media`, `/api/media/{media}` | Public | List & detail media |
| `POST` | `/api/logout` | `jwt.auth` | Revoke token |
| `GET` | `/api/me` | `jwt.auth` | Profil user saat ini |
| `GET` / `POST` | `/api/users` | `jwt.auth` | List & tambah user |
| `GET` | `/api/users/{user}` | `jwt.auth` | Detail user |
| `GET` / `POST` / `DELETE` | `/api/users/{user}/collection` (`/{media}`) | `jwt.auth` | Kelola koleksi media user |
| `CRUD` | `/api/creator-studio/media` | `jwt.auth` + `role:creator` | `apiResource` Creator Studio |
| `POST` | `/api/creator-studio/media/{media}/thumbnail` | `jwt.auth` + `role:creator` | Upload cover/thumbnail |

## 📂 Struktur Folder

<details>
<summary>Klik untuk melihat struktur utama <code>flipplay-api/</code></summary>

```text
flipplay-api/
├── app/Http/Controllers/
│   ├── AuthController.php           # register, login, logout, me
│   ├── MediaController.php          # public media index & show
│   ├── UserController.php           # users & personal media collection
│   └── CreatorStudioController.php  # creator-only CRUD & thumbnail upload
├── database/seeders/
│   └── DatabaseSeeder.php           # demo user/creator, 5 users, 15 media
├── public/
│   ├── icons/                       # images & logo assets (png/jpg/webp)
│   └── src/
│       ├── index.html               # /
│       ├── vibe-grid.html           # /catalog
│       ├── login.html               # /login
│       ├── register.html            # /register
│       ├── dashboard.html           # /dashboard
│       ├── creator-studio.html      # /creator-studio
│       ├── main.css / output.css    # Tailwind CSS source & output
│       └── js/
│           ├── config.js            # API_BASE_URL: '/api'
│           ├── api.js               # JWT fetch wrapper & auth storage
│           ├── nav.js               # role-aware navbar & logout
│           └── media-modal.js       # media detail modal
├── routes/
│   ├── api.php                      # REST API routes
│   └── web.php                      # HTML page routes & /sitemap.xml
├── tests/Feature/
│   └── FlipPlayApiTest.php          # API feature tests
├── Dockerfile                       # PHP 8.4 CLI image
└── .env.example
```

</details>

## 🧪 Testing

```bash
php artisan test
```

## 🐳 Docker / Deployment

`Dockerfile` menggunakan `php:8.4-cli`, membuat symlink storage, menjalankan `php artisan migrate --force`, dan listen di `0.0.0.0:${PORT:-8000}`.

```bash
docker build -t flipplay-api .
docker run -p 8000:8000 \
  -e APP_KEY=base64:... \
  -e APP_URL=http://localhost:8000 \
  flipplay-api
```

> Untuk produksi, set `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY`, dan `APP_URL`. Atur `CORS_ALLOWED_ORIGINS` hanya jika API diakses dari origin berbeda.
