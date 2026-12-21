# php-project (Mini Drive)

A tiny PHP file-sharing app that is **deliberately vulnerable** (this branch: medium level). It exists only as a target for SBOM / vulnerability scanners.
Never deploy it or expose it to a network.

## What it does

Upload files (txt, csv, pdf, png, jpg, gif), download them, create share links, search by name, and import a file from a URL. A small admin area has a ping tool and a page viewer.
Storage is SQLite (`data/app.sqlite`, created automatically) plus the `public/uploads/` folder.

## Layout

```
public/index.php      front controller (routing)
src/                  Config, Database, View, FileController, AdminController
templates/            index.php, about.php
docker/apache.conf    Apache config (web root = public/)
composer.json         PHP libraries (this is the SBOM source)
Dockerfile, docker-compose.yml
```

## Branch levels

| Branch | Level | Contents |
|---|---|---|
| `prod`, `main` | High | Original code and libraries: every issue below is present |
| `uat` | Medium (this branch) | Critical and high issues fixed; medium and low issues left on purpose |
| `dev` | None | Everything fixed, libraries at current versions with no known advisories |

## Dependencies (`composer.json`)

| Package | Version | Used for |
|---|---|---|
| `guzzlehttp/guzzle` | 7.19.1 | Import from URL |
| `symfony/http-foundation` | 5.4.59 | Requests, uploads, file responses |
| `league/flysystem` | 1.1.10 | Storing and deleting files |

`composer audit` reports no critical, high or medium advisories on this branch. One low advisory remains in `league/flysystem` 1.x (the 1.x line is no longer maintained).
The base image is still `php:7.4-apache` (end of life), which is a known weak spot for image scanners.

## Code issues

Fixed on this branch:

| Route | File | Fix |
|---|---|---|
| `POST /upload`, `POST /import` | `FileController::store` | Extension allowlist, random stored names, PHP execution disabled in `public/uploads/` |
| `GET /download?name=` | `Config::uploadPath` | `basename` plus `realpath` check inside the uploads folder |
| `GET /search?q=`, `GET /share` | `FileController` | Prepared statements (no SQL injection) |
| `GET /` | `FileController::index` | `prefs` cookie is JSON, `unserialize()` removed |
| `GET /admin/ping` | `AdminController::ping` | Host validated and passed through `escapeshellarg` |
| `GET /admin/page` | `AdminController::page` | Page name must be in an allowlist |
| all `/admin/*` | `AdminController::isAdmin` | Needs the `admin_token` cookie equal to `ADMIN_TOKEN` (compared with `hash_equals`) |

Still present (medium and low, on purpose):

| Where | Issue |
|---|---|
| `GET /search?q=`, file names in the list | Reflected and stored XSS (output not escaped) |
| `GET /share` | Predictable token (`md5(id)`) |
| `POST /import` | SSRF and TLS verification off |
| `src/bootstrap.php` | PHP errors shown to visitors (`display_errors`) |
| `src/Config.php` | Hardcoded secrets and an AWS-style key; `ADMIN_TOKEN` falls back to the hardcoded password |

## Run it (Docker)

```bash
docker compose up --build
```

Then open http://127.0.0.1:8080. Admin routes need a cookie `admin_token` with the value of `ADMIN_TOKEN` (the hardcoded password if the variable is not set). Stop with `Ctrl+C` and `docker compose down`.

## Scan it

Give your scanner `https://github.com/IRFAN02AHAMED/vulnlab-php-drive/tree/dev`. The scanner must understand `composer.json` / `composer.lock` (PHP).
