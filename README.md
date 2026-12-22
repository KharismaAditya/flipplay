# FlipPlay

Full-stack web app built with **Laravel 13**, combining a **JWT-authenticated REST API** (`/api/*`) and static **HTML + Tailwind CSS** pages served from `public/src/`. Includes role-based access control (`user` vs `creator`), personal media collections, and **Creator Studio** with thumbnail uploads.

## Structure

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
│       ├── vibe-grid.html           # /catalog (/vibe-grid redirects 301)
│       ├── login.html               # /login
│       ├── register.html            # /register
│       ├── dashboard.html           # /dashboard
│       ├── creator-studio.html      # /creator-studio
│       ├── main.css / output.css    # Tailwind CSS source & compiled output
│       └── js/
│           ├── config.js            # API_BASE_URL: '/api' (same-origin)
│           ├── api.js               # JWT fetch wrapper & auth storage
│           ├── nav.js               # role-aware navbar & logout handler
│           └── media-modal.js       # media detail modal
├── routes/
│   ├── api.php                      # REST API routes
│   └── web.php                      # HTML page routes & /sitemap.xml
├── tests/Feature/
│   └── FlipPlayApiTest.php          # API feature tests
├── Dockerfile                       # PHP 8.4 CLI image
└── .env.example
```

## Prerequisites

- PHP 8.3+ & Composer
- SQLite (default in `.env.example`), or MySQL / PostgreSQL if configured
- Docker (optional)

## Quick Start

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

> On Windows PowerShell, use `copy .env.example .env`.

App runs at `http://localhost:8000` (API at `http://localhost:8000/api`). `public/src/js/config.js` uses same-origin `API_BASE_URL: '/api'`.

### Pages

| URL | File | Description |
| --- | --- | --- |
| `/` | `public/src/index.html` | Landing page |
| `/catalog` | `public/src/vibe-grid.html` | Public media catalog (`/vibe-grid` 301-redirects here) |
| `/login` | `public/src/login.html` | Login (stores JWT token) |
| `/register` | `public/src/register.html` | Register (`user` or `creator`) |
| `/dashboard` | `public/src/dashboard.html` | User dashboard & collection |
| `/creator-studio` | `public/src/creator-studio.html` | Creator-only media CRUD & thumbnail upload |
| `/sitemap.xml` | `routes/web.php` | Dynamic sitemap (`/` and `/catalog`) |

### Seeded Demo Accounts

| Role | Email | Password |
| --- | --- | --- |
| `user` | `user@flipplay.test` | `password` |
| `creator` | `creator@flipplay.test` | `password` |

`DatabaseSeeder` also creates 5 random users, 15 media items owned by the demo creator, and attaches 1–4 random media items to each random user's collection.

## API Overview

| Method | Endpoint | Auth | Notes |
| --- | --- | --- | --- |
| `POST` | `/api/register` | Public | Create `user` or `creator` account |
| `POST` | `/api/login` | Public | Returns JWT token |
| `GET` | `/api/media`, `/api/media/{media}` | Public | List & view media |
| `POST` | `/api/logout` | `jwt.auth` | Revoke token |
| `GET` | `/api/me` | `jwt.auth` | Current user profile |
| `GET`/`POST` | `/api/users`, `GET /api/users/{user}` | `jwt.auth` | Users |
| `GET`/`POST`/`DELETE` | `/api/users/{user}/collection` (`/{media}`) | `jwt.auth` | Manage user media collection |
| `apiResource` | `/api/creator-studio/media` | `jwt.auth` + `role:creator` | Creator CRUD |
| `POST` | `/api/creator-studio/media/{media}/thumbnail` | `jwt.auth` + `role:creator` | Upload cover image |

## Tests

```bash
php artisan test
```

## Docker / Deployment

`Dockerfile` uses `php:8.4-cli`, links storage, runs `php artisan migrate --force`, and serves on `0.0.0.0:${PORT:-8000}`.

```bash
docker build -t flipplay-api .
docker run -p 8000:8000 -e APP_KEY=base64:... -e APP_URL=http://localhost:8000 flipplay-api
```

In production, set `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY`, `APP_URL`, and `CORS_ALLOWED_ORIGINS` (only needed if a separate origin calls `/api`).
