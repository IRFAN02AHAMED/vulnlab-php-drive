# php-project (Mini Drive)

A tiny PHP file-sharing app used as a target for SBOM / vulnerability scanners. This branch has every known issue fixed.
The other branches keep deliberate vulnerabilities, so never deploy those.

## What it does

Upload files (txt, csv, pdf, png, jpg, gif), download them, create share links, search by name, and import a file from a URL. A small admin area has a ping tool and a page viewer.
Storage is SQLite (`data/app.sqlite`, created automatically) plus the `public/uploads/` folder.

## Layout

```
public/index.php      front controller (routing)
src/                  Config, Database, View, FileController, AdminController, SafeFetcher
templates/            index.php, about.php
docker/apache.conf    Apache config (web root = public/)
composer.json         PHP libraries (this is the SBOM source)
Dockerfile, docker-compose.yml
```

## Branch levels

| Branch | Level | Contents |
|---|---|---|
| `prod`, `main` | High | Original code and libraries: every issue below is present |
| `uat` | Medium | Critical and high issues fixed; medium and low issues left on purpose |
| `dev` | None (this branch) | Everything fixed, libraries at current versions with no known advisories |

## Dependencies (`composer.json`)

| Package | Version | Used for |
|---|---|---|
| `guzzlehttp/guzzle` | 7.19.1 | Import from URL |
| `symfony/http-foundation` | 7.4.27 | Requests, uploads, file responses |
| `league/flysystem` | 3.36.0 | Storing and deleting files |

`composer audit` reports no advisories on this branch. The base image is `php:8.3-apache`.

## Code issues

All issues found in the original app are fixed on this branch:

| Route | File | Fix |
|---|---|---|
| `POST /upload`, `POST /import` | `FileController::store` | Extension allowlist, random stored names, PHP execution disabled in `public/uploads/` |
| `GET /download?name=` | `Config::uploadPath` | `basename` plus `realpath` check inside the uploads folder |
| `POST /import` | `SafeFetcher` | http/https on ports 80/443 only, host resolved and private, loopback and link-local addresses refused, TLS verified, no redirects, 10 s timeout, 5 MB limit |
| `GET /search?q=`, `GET /share` | `FileController` | Prepared statements |
| search box, file names | `templates/index.php` | Output escaped with `View::e` |
| `GET /share` | `FileController::shareToken` | Token is `HMAC-SHA256(APP_SECRET, id)`, compared with `hash_equals` |
| `GET /` | `FileController::index` | `prefs` cookie is JSON, `unserialize()` removed |
| `GET /admin/ping` | `AdminController::ping` | Host validated and passed through `escapeshellarg` |
| `GET /admin/page` | `AdminController::page` | Page name must be in an allowlist |
| all `/admin/*` | `AdminController::isAdmin` | Needs the `admin_token` cookie equal to `ADMIN_TOKEN` (compared with `hash_equals`) |
| `src/bootstrap.php` | | `display_errors` off, errors go to the log |
| `src/Config.php` | | No secrets in code; `APP_SECRET` and `ADMIN_TOKEN` come from the environment |

## Configuration

Copy `.env.example` to `.env` and set `APP_SECRET` and `ADMIN_TOKEN`. Without a `.env`, `docker-compose.yml` passes development-only placeholder values.
The app stops with an error if a variable is missing. Admin routes need a cookie `admin_token` with the value of `ADMIN_TOKEN`.

## Run it (Docker)

```bash
docker compose up --build
```

Then open http://127.0.0.1:8080. Stop with `Ctrl+C` and `docker compose down`.

## Scan it

Give your scanner `https://github.com/IRFAN02AHAMED/vulnlab-php-drive/tree/dev`. The scanner must understand `composer.json` / `composer.lock` (PHP).
