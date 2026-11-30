# Instawebs Help Centre

A small Laravel help centre that replaces hardcoded YouTube links with database-backed tutorials. Administrators manage videos once; the help page, onboarding links, and mobile apps use the same catalogue.

## Features and stack

- Session-based admin login, rate limiting, and protected add/edit forms.
- YouTube title and thumbnail preview, with server-side verification when saving a new or changed video.
- Draft/published workflow, feature categories, screen keys, platforms, and language codes.
- Searchable responsive help page with thumbnail-first, keyboard-accessible playback.
- Public mobile JSON API and stable tutorial links with replacement-chain redirects.
- Daily batched availability checks, recovery detection, and admin health indicators.

Laravel 13, PHP 8.4, MySQL 8.4, Eloquent, Blade, Bootstrap 5 via CDN, vanilla JavaScript, Laravel HTTP Client/Scheduler, and PHPUnit. No npm build, queue worker, or API authentication package is required.

## Prerequisites

- PHP 8.4 with Laravel's standard extensions, including curl, mbstring, openssl, PDO, pdo_mysql, fileinfo, DOM/XML, and tokenizer. Install pdo_sqlite for tests.
- Composer 2 and a running MySQL server.
- An existing empty database and a MySQL user allowed to migrate it. The application never creates the development database for you.
- A YouTube Data API v3 key with the API enabled.
- An administrator email and a password of at least 12 characters.

On Windows, ensure PHP, Composer, and MySQL are on PATH and reopen your terminal after changing PATH. Run commands from the repository root.

## Configure and set up

For a new checkout, copy `.env.example` to `.env` (PowerShell: `Copy-Item .env.example .env`). Do not replace an existing `.env`.

Set these values locally:

| Setting | Purpose |
| --- | --- |
| APP_URL | Public application origin; locally `http://localhost:8000` |
| DB_CONNECTION | `mysql` |
| DB_HOST / DB_PORT | Usually `127.0.0.1` / `3306` |
| DB_DATABASE | `instawebs_help_centre`, created beforehand |
| DB_USERNAME / DB_PASSWORD | Your MySQL credentials |
| YOUTUBE_API_KEY | Your private YouTube Data API key |
| ADMIN_NAME | Administrator display name |
| ADMIN_EMAIL | Administrator login email |
| ADMIN_PASSWORD | Your private password, at least 12 characters |

Then run the one-command setup:

```sh
composer setup
```

This installs locked Composer dependencies, copies the example environment only if missing, clears cached configuration, generates an application key only if absent, runs pending migrations, and seeds the configured administrator. If admin settings are missing, it tells you to configure them and rerun. It cannot supply database or YouTube credentials.

Setup is safe to rerun: it does not reset tables, rotate an existing key, replace an existing environment file, or change an existing administrator's password. Changing ADMIN_PASSWORD later does **not** reset an existing user's password. All provisioned users are administrators; there is no registration or role system. No demonstration data is inserted into your database.

To seed only an additional configured administrator:

```sh
php artisan config:clear
php artisan db:seed --class=AdminSeeder
```

Keep `.env` private. For a hosted deployment, set APP_DEBUG=false and serve over HTTPS with SESSION_SECURE_COOKIE=true.

## Run

```sh
php artisan serve
```

Open [the help centre](http://localhost:8000) or [admin login](http://localhost:8000/login). `composer dev` starts the same server.

In the admin, paste a YouTube video URL, wait for the metadata preview, enter its category/screen/platform/language, and save as a draft or publish it. Publication is changed through Edit. Titles and thumbnails come from YouTube and are not editable browser metadata. Records cannot be deleted through the application.

Share `/tutorials/{id}` in emails and dashboard buttons. Use the same feature spelling and lowercase screen/language codes for linked videos.

## Mobile API

```http
GET /api/tutorials?screen=add_product&platform=app&language=en
Accept: application/json
```

`screen` is required and accepts lowercase letters, digits, and underscores, starting with a letter. `platform` defaults to `app`; allowed values are `app` and `web`. Omit `language` to receive all available languages. Codes are lowercase, for example `en`, `hi`, `mr`, or `en-us`; a supplied empty language is invalid.

Illustrative response (IDs and content depend on your database):

```json
{
  "data": [
    {
      "id": 1,
      "title": "Add your first product",
      "feature": "Products",
      "screen_key": "add_product",
      "platform": "app",
      "language": "en",
      "youtube_video_id": "dQw4w9WgXcQ",
      "thumbnail_url": "https://i.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg",
      "watch_url": "https://www.youtube.com/watch?v=dQw4w9WgXcQ",
      "embed_url": "https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ",
      "tutorial_url": "http://localhost:8000/tutorials/1"
    }
  ]
}
```

No matches returns HTTP 200 with `{"data":[]}`. Invalid input returns HTTP 422 with Laravel's `message` and field-keyed `errors` object, even without an Accept header. API requests and public browsing use stored metadata and never call YouTube. The response omits administrator and internal health/publication fields.

## Replacement policy

The model centralizes visibility and replacement rules.

- Each tutorial may have one direct successor. Linked records must share feature, screen, platform, and language. Self-links and cycles are rejected, including draft cycles.
- Published successors activate redirects. A published chain 1 → 2 → 3 redirects `/tutorials/1` directly to `/tutorials/3` with HTTP 302.
- A draft successor pauses traversal. If a middle record is unpublished, earlier links stop before it. A later published record can still appear independently in the catalogue.
- Draft direct URLs return 404. Missing IDs and corrupt legacy loops return 404.
- Published predecessors with a published direct successor disappear from public/API listings. Confirmed unavailable records also disappear; records with unknown health remain eligible.
- An unavailable published successor still supersedes its predecessor. Old links reach its clear unavailable page, rather than silently playing an older, unrelated, or draft video.
- Unpublishing or detaching a successor can reactivate its predecessor. Edit linked context only after intentionally detaching the relevant links.

Previously distributed direct youtube.com links **cannot** be redirected by Laravel. Instawebs must first migrate existing hardcoded links to the stable application URLs. Later replacements are managed in the admin panel. Mobile apps should refresh API data and use tutorial_url for durable links.

## Health checks and scheduling

Run manually:

```sh
php artisan tutorials:check-videos
```

All records, including drafts and history, are checked in batches of at most 50 video IDs. Missing, private, non-embeddable, and failed/deleted uploads become unavailable. Healthy videos can recover. Publication status is preserved. Successful checks update last_checked_at even when the result is unavailable. Failed requests preserve prior health and timestamps, continue with later batches, and return a nonzero exit code.

The command is scheduled daily at **02:00 UTC** using Laravel's default application timezone, with an overlap lock. Inspect it with:

```sh
php artisan schedule:list
```

For local development, keep `php artisan schedule:work` running in another terminal. For Linux hosting, configure this cron entry (replace the path):

```cron
* * * * * cd /path/to/instawebs-help-centre && php artisan schedule:run >> /dev/null 2>&1
```

On Windows, create a Task Scheduler task that runs every minute, with the full path to php.exe as the program, `artisan schedule:run` as arguments, and the project root as “Start in”. The web server alone does not run scheduled commands.

## Tests and formatting

```sh
composer test
php vendor/bin/pint --test
```

PHPUnit uses SQLite in-memory, forces its database settings, and refuses to boot tests against another database. HTTP fakes block accidental real YouTube requests. No real API key or internet access is needed. To call PHPUnit directly: `php vendor/bin/phpunit`.

Tests cover login/logout/rate limiting, metadata parsing and failures, CRUD, public/API filtering, replacement chains and invalid links, batch health checks and recovery. Browser behavior should also be checked on desktop and mobile widths: before interaction there are no video iframes; clicking or keyboard-activating a thumbnail adds one.

Optional MySQL constraint and setup verification:

```sh
php scripts/verify-mysql.php --allow-temporary-database
```

This requires a MySQL account with CREATE DATABASE and DROP DATABASE permissions. It creates a randomly named `instawebs_verify_*` scratch database, runs the actual migrations, verifies unique/foreign-key/enum constraints, runs `composer setup` twice using process-local verification credentials, and removes **only that newly created scratch database**. It does not reset or seed your development database or write credentials to disk. Composer may require network access if dependencies are missing. Do not point PHPUnit at your development MySQL database.

## Limitations and submission

- YouTube API availability and embedding flags do not guarantee playback for every viewer, age restriction, region, or device.
- Metadata is refreshed when adding/changing a video, not continuously after title changes on YouTube.
- Bootstrap needs CDN access; thumbnails and playback require YouTube access. The privacy-enhanced player is created only after interaction.
- Health checks are daily, so changes are not detected instantly. Errors preserve the last known result.
- This is a small assignment catalogue, with no analytics, transcript search, queues, or deletion workflow.
- The repository and demo must be submitted by the applicant. Nothing here automatically pushes or publishes the project.

Read [DECISIONS.md](DECISIONS.md) for implementation choices and AI disclosure, and [IMPROVEMENTS.md](IMPROVEMENTS.md) for the preliminary proposal. Refine the proposal personally and record an unscripted demo of no more than five minutes.

Implementation references: [Laravel routing](https://laravel.com/framework/docs/13.x/routing), [YouTube videos.list](https://developers.google.com/youtube/data/reference/rest/v3/videos/list), and [YouTube video status fields](https://developers.google.com/youtube/data/reference/rest/v3/videos).
