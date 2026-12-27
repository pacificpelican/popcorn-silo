# 🍿 Popcorn Silo

A plain-PHP file storage app from [Alta Redwood](https://altaredwood.work). Upload files to a private account, then choose which ones to share publicly. No Composer or build step.

## Requirements

- PHP 8+ recommended; the code also runs on PHP 7.4.
- Write access for PHP to the upload and data directories.
- Optional: a MySQL database and PHP's `pdo_mysql` extension.

## Quick start (built-in PHP server)

From the project root:

```sh
php -S localhost:8000
```

Open <http://localhost:8000>. With the default configuration, the app uses local JSON files and requires no database setup. Use PHP's built-in server for local development only.

## Using the web UI

1. **Create an account** with an email address and a password of at least eight characters, or **Log in** if you already have one. A deployment can close registration or require an invite code.
2. In **My files**, choose a file and click **Upload**. New uploads are private. The list shows your files' names, sizes, upload times, and visibility, with controls to download, rename, share, or delete each file.
3. To make a file public, click **Share** in **My files**, then click the filename to open its permalink. The permalink's **Share** button opens the browser's share sheet when supported or tries to copy the link. It does **not** change visibility. Use **Make private** in **My files** to stop public access.
4. To remove your account and its files, use **Settings**. There is no built-in undo.

The home page highlights the newest upload among files that are currently shared, not the file most recently switched to shared. A file's permalink shows its name, size, upload time, visibility, and an owner label rather than the owner's email address. The footer links to the [privacy policy](privacy.php) and [terms of use](terms.php).

## How it works

1. **Requests and sessions.** Each PHP page loads the shared [app bootstrap](lib/app.php), which brings in storage, helpers, and authentication. Signing in verifies the stored password hash, regenerates the session ID, and records the user's ID in the PHP session. PHP uses the app-local `data/sessions/` directory when it is writable, otherwise it uses its configured session location. With the app-local directory, about 1 in 100 requests deletes session files unused for 7 days, so idle visitors are signed out after a week. The app doesn't change cleanup settings for the fallback location.
2. **Metadata and file contents.** [The storage layer](lib/store.php) keeps accounts and file metadata in MySQL when configured and available, or in `users.json` and `files.json` otherwise. The file bytes always live on disk in `upload_dir` under a random storage name, even with MySQL. Renaming updates the display and download name without moving the stored file or changing its permalink.
3. **Access checks.** Both the permalink and download routes check the same visibility rule: a private file is accessible to its owner only; a shared file is public without a login. Only the owner can rename, change visibility, or delete a file. The download route sends the bytes as an attachment rather than serving the stored file directly.
4. **Deletion.** Deleting one file removes its stored contents and metadata. Deleting an account does the same for all its uploads, removes the account record, and signs the user out.

## HTTP endpoints (browser API)

The UI uses server-rendered HTML, ordinary form posts, and a PHP session cookie. There is no separate JSON REST API or API token authentication. Methods below describe how the browser uses each route.

| Route | Method | What it does |
| --- | --- | --- |
| [`index.php`](index.php) | `GET` | Public home page and latest shared upload. |
| [`register.php`](register.php) | `GET`, `POST` | Renders registration; accepts `email`, `password`, `confirm`, and `invite` when required. Successful signup signs the user in. |
| [`login.php`](login.php) | `GET`, `POST` | Renders login; accepts `email` and `password` and redirects to **My files** on success. |
| [`logout.php`](logout.php) | `GET` | Ends the session and redirects to the home page. |
| [`profile.php`](profile.php) | `GET` | Signed-in user's upload form and file list. |
| [`file.php?id=N`](file.php) | `GET` | HTML permalink. Returns `404` if the record is missing or not visible to the requester. |
| [`download.php?id=N`](download.php) | `GET` | Sends an attachment. Returns `404` for a missing or inaccessible record, or `410` if an accessible record's file is missing from disk. |
| [`action.php`](action.php) | `POST` | Signed-in file actions; see fields below. |
| [`settings.php`](settings.php) | `GET`, `POST` | Signed-in settings page; `action=delete_account` deletes the account and redirects home. |
| [`privacy.php`](privacy.php), [`terms.php`](terms.php) | `GET` | Public policy and terms pages. |

Registration, login, file actions, and account deletion submit a `csrf` form field from the current session. A missing or invalid token produces `400` when checked. Signed-out visitors to routes that require login are redirected to the login page.

| `action` for `POST action.php` | Additional fields |
| --- | --- |
| `upload` | `file` (one file; send as `multipart/form-data`) |
| `rename` | `id`, `name` |
| `toggle_share` | `id` |
| `delete` | `id` |

File actions normally redirect to **My files** with a success or error message, not a JSON response. An action on a missing file or a file owned by someone else returns `404`.

## Local configuration

Copy [config.local.example.php](config.local.example.php) to `config.local.php` in the project root and uncomment only the settings you want to change. The local file is ignored by Git. Omitted settings, including individual settings under `'mysql'` and `'registration'`, keep their defaults from [config.php](config.php). When set locally, `'invite_codes'` replaces the entire default list; use `[]` to clear it.

`upload_dir` controls where the file contents are stored (default `uploads/`). `data_dir` controls where the JSON store lives (default `data/`). PHP creates these directories as needed; changing `data_dir` does not move the session directory.

## MySQL setup

1. Create the database:

   ```sql
   CREATE DATABASE popcorn_silo CHARACTER SET utf8mb4;
   ```

2. Set `'username'` and `'password'` under `'mysql'` in `config.local.php`. Override the host, port, or database name if they differ from the defaults.
3. Reload the app. The database user must be able to create the `users` and `files` tables on initialization and read and write their records.

If the MySQL username or database name is blank, `pdo_mysql` is missing, or MySQL initialization fails, the app uses the JSON store. The two stores are separate: switching to MySQL or falling back to JSON does not migrate or synchronize records.

## Registration & invites

Two settings you can override in `config.local.php` under `'registration'`:

- `'open' => false` — closes signups entirely; the signup page shows a closed notice and direct POSTs are rejected.
- `'invite_codes' => ['KERNEL', 'BUTTER']` — when registration is open and the list is non-empty, the signup form requires an exact match to one of these codes. Leave it empty to allow signup without an invite.

## Deployment and troubleshooting

- **Uploads fail:** Expand the **debug** panel on the home page or **My files**. It shows whether uploads are enabled, whether the upload directory is writable, and the PHP `upload_max_filesize` and `post_max_size` limits. Both limits matter because `post_max_size` covers the entire form submission. On the public home page, the panel also shows local paths and the PHP version when JSON storage is active.
- **Accounts or uploads seem to disappear:** Check which metadata store the debug panel reports. When MySQL initialization fails, the reason is written to PHP's error log. Back up the active metadata store and `upload_dir` together; either one on its own is incomplete. You can leave `data/sessions/` out of backups: it only holds temporary sign-in state. After a restore, make sure that directory exists and PHP can write to it.
- **Protect storage:** The included Apache rules deny direct access to the default `data/` and `uploads/` directories when `.htaccess` overrides are enabled. For other servers or custom storage paths, place the upload and JSON directories outside the web root or configure equivalent access rules. Always block HTTP access to `data/sessions/` and keep `config.local.php` private.
- **Use HTTPS in production.** Passwords are hashed, and PHP session cookies are HttpOnly and SameSite=Lax. A shared file is public, not a link restricted to selected recipients; making it private again doesn't recall copies already downloaded.

## Project layout

```
config.php                  Default settings
config.local.example.php    Template for local overrides
index.php                   Home and latest shared upload
login.php, register.php     Account forms
logout.php, settings.php    Session and account management
profile.php                 My files
file.php, download.php      Permalink and attachment download
action.php                  File form submissions
lib/                        Bootstrap, storage, authentication, and helpers
assets/                     Styles and favicon
data/                       Default JSON store and local sessions
uploads/                    Default file storage
```

## Possible improvements

These are proposals, not shipped features or release commitments.

- **File management:** Add search, filters, and multi-file uploads so larger collections are easier to manage.
- **Sharing:** Offer revocable or expiring links as an alternative to making a file public and eligible for the home page.
- **Storage reliability:** Make fallback opt-in for MySQL deployments and add a JSON-to-MySQL migration tool that preserves file references.
- **Deployment defaults:** Put diagnostics behind operator access and move logout to a CSRF-protected `POST` form.
- **Automation:** Add a versioned JSON API with scoped tokens for scripts and integrations, without changing the browser forms.

## License

- The Popcorn Silo project is copyright 2026 [Daniel J. McKeown](https://danieljmckeown.com) & licensed under the [ISC License](https://opensource.org/license/ISC)
