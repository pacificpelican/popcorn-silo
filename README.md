# 🍿 Popcorn Silo

A simple file upload and management utility written in plain PHP. No composer, no build step, from [Alta Redwood](https://altaredwood.work).

## Features

- User accounts (email + password, hashed with `password_hash`)
- Upload files; download, rename, delete, and toggle **private** ↔ **shared**
- Per-file permalink pages (`file.php?id=N`) — visible to the owner, or to anyone if the file is shared
- Front page shows the **most recent shared file**
- Expandable **debug panel** on the front page and profile page: current data store, upload dir writability, PHP upload limits (local JSON deployments also show local path and PHP version)
- Privacy policy and terms of use linked from the footer
- Purple & orange, obviously

## Requirements

- PHP 8+ (works on 7.4+)
- For MySQL storage: the `pdo_mysql` extension and a database

## Quick start (built-in PHP server)

```sh
php -S localhost:8000
```

Then open http://localhost:8000 — the app creates `data/` and `uploads/` automatically and uses the local JSON store.

## Local configuration

Copy [config.local.example.php](config.local.example.php) to `config.local.php` in the project root and uncomment only the settings you want to change. The local file is ignored by Git. Omitted settings, including individual settings under `'mysql'` and `'registration'`, keep their defaults from [config.php](config.php). When set locally, `'invite_codes'` replaces the entire default list; use `[]` to clear it.

## MySQL setup

1. Create the database:

   ```sql
   CREATE DATABASE popcorn_silo CHARACTER SET utf8mb4;
   ```

2. Set `'username'` and `'password'` under `'mysql'` in `config.local.php`. Override the host, port, or database name if they differ from the defaults.
3. Reload the app — tables are created automatically on first connection.

If the MySQL credentials are blank, `pdo_mysql` is missing, or the connection fails, the app falls back to local JSON files in `data/` (`users.json`, `files.json`). The debug panel always shows which store is active.

## Registration & invites

Two settings you can override in `config.local.php` under `'registration'`:

- `'open' => false` — closes signups entirely; the signup page shows a closed notice and direct POSTs are rejected.
- `'invite_codes' => ['KERNEL', 'BUTTER']` — when non-empty, the signup form requires one of these codes. Leave empty for open registration.

## Project layout

```
config.php                  Default settings
config.local.example.php    Template for local overrides
index.php           Front page: most recent shared file + links
login.php           Log in
register.php        Create account
logout.php
settings.php        Account settings: delete account + all data
profile.php         Your files: upload, download, rename, share/unshare, delete
file.php            Per-file permalink page
download.php        Permission-checked download endpoint
action.php          POST handler for file actions (CSRF-protected)
lib/                Store (MySQL/JSON), auth, helpers
assets/style.css    The purple. The orange.
data/               Local JSON store (auto-created)
uploads/            Uploaded file contents (auto-created, random names)
```

## Security notes

- Passwords hashed with `password_hash`; sessions use HttpOnly cookies and regenerate on login.
- All state-changing requests require a CSRF token.
- Uploaded files are stored under random names; downloads go through `download.php`, which enforces the shared/owner permission check. Private files are never exposed at a direct URL.
- The included `.htaccess` files block direct web access to `data/` and `uploads/` on Apache. On nginx or other servers, add an equivalent rule (the built-in PHP server is dev-only anyway).

## License

- The Popcorn Silo project is copyright 2026 [Daniel J. McKeown](https://danieljmckeown.com) & licensed under the [ISC License](https://opensource.org/license/ISC)
