# php-project (Mini Drive)

A tiny PHP file-sharing app that is **deliberately vulnerable**. It exists only as a target for SBOM / vulnerability scanners.
Never deploy it or expose it to a network.

## What it does

Upload files, download them, create share links, search by name, and import a file from a URL. A small admin area has a ping tool and a page viewer.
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

## Vulnerable dependencies (`composer.json`)

| Package | Version | Used for |
|---|---|---|
| `guzzlehttp/guzzle` | 6.3.0 | Import from URL |
| `symfony/http-foundation` | 4.2.0 | Requests, uploads, file responses |
| `league/flysystem` | 1.0.55 | Storing and deleting files |

## Vulnerable code

| Route | File | Issue |
|---|---|---|
| `POST /upload` | `FileController::upload` | Unrestricted upload: a `.php` file lands in `public/uploads/` and runs |
| `GET /download?name=` | `FileController::download` | Path traversal (`../../src/Config.php`) |
| `POST /import` | `FileController::importUrl` | SSRF, TLS verification off, can also save a `.php` file |
| `GET /search?q=` | `FileController::search` | SQL injection and reflected XSS |
| file names in the list | `templates/index.php` | Stored XSS (names printed unescaped) |
| `GET /share` | `FileController::share` | Predictable token (`md5(id)`) |
| `GET /` | `FileController::index` | `unserialize()` on the `prefs` cookie |
| `GET /admin/ping` | `AdminController::ping` | Command injection |
| `GET /admin/page` | `AdminController::page` | Local file inclusion |
| all `/admin/*` | `AdminController::isAdmin` | Admin check is a forgeable cookie (`role=admin`) |

Also: hardcoded secrets and an AWS-style key in `Config.php`, PHP errors shown to visitors (`display_errors`).

## Run it (Docker)

```bash
docker compose up --build
```

Then open http://127.0.0.1:8080. Stop with `Ctrl+C` and `docker compose down`.

## Scan it

Give your scanner `https://github.com/IRFAN02AHAMED/vulnlab-php-drive/tree/dev`. The scanner must understand `composer.json` / `composer.lock` (PHP).
