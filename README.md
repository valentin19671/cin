# Cinemax (PHP MVC)

Minimal starter for a YouTube-like site: videos, search & filters, users, comments, admin panel, heartbeat watch progress -> points & levels.

## Quick start
1) PHP 8.1+, MySQL 8.x, Apache/Nginx. Enable mod_rewrite if Apache.
2) Create DB `cinemax`. Import SQL in `scripts/migrations/0001_init.sql`.
3) Copy `.env` and set DB creds.
4) `public/` is the web root. Point your vhost there.
5) Ensure `storage/sessions`, `storage/logs`, `public/uploads` are writable.
6) Login admin after seed (if provided) or promote a user manually.

## Default routes (examples)
- `/` homepage
- `/login`, `/register`, `/logout`
- `/video/{slug}` video page
- `/search`
- `/profile`
- `/admin` (admin area)

## API (minimal demo)
- `POST /api/v1/auth/login`, `POST /api/v1/auth/register`, `POST /api/v1/progress/heartbeat`, etc.

This is a starter, not production-hardened. Add validations, monitoring, CDN for videos, etc.
