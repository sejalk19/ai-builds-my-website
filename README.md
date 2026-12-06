# AI Builds My Website

An AI assisted website builder for local businesses. Owners submit business details and source material, review extracted facts, edit a structured website draft, and publish it at a public URL. AI content is generated as section data and rendered through Blade; model output is never executed as HTML.

## Features

- Owner accounts and private project workspaces.
- Business profiles, social and listing links, PDF documents, and photos.
- PDF text extraction and optional Gemini fact extraction with source attribution.
- Search API integration for source discovery (configured by the operator).
- Fact review with owner confirmation, unverified/rejected states, and conflict detection.
- Gemini structured JSON website generation and section regeneration.
- Section editing, visibility, ordering, preview, unique slugs, and publish/unpublish.
- Public pages accessible only when published.

## Stack

Laravel 13, PHP 8.3+, MySQL 8, Blade, Bootstrap 5, vanilla JavaScript, Gemini API, Laravel HTTP client, and `smalot/pdfparser`.

## Requirements

- PHP 8.3 or newer with PDO MySQL, fileinfo, mbstring, OpenSSL, tokenizer, XML, cURL, and GD.
- Composer 2.
- MySQL 8+.
- Optional: Node.js for frontend asset tooling (the provided UI uses CDN Bootstrap and does not require a build step).
- Gemini API key for AI extraction/generation.
- Search API endpoint and credentials for web research.

## Install

```sh
composer install
cp .env.example .env
php artisan key:generate
```

In PowerShell, use `Copy-Item .env.example .env` instead of `cp`.

Set `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in `.env` for a MySQL database you have created. Then run:

```sh
php artisan migrate
php artisan storage:link
php artisan serve
```

Visit `http://127.0.0.1:8000`. Register an account, create a business profile, review facts, and generate a draft. Uploaded documents and photos are stored privately. Image routes serve photos to the owner in the editor and to public visitors only while the website is published.

## Docker option

Docker Compose is included for environments where Docker is installed and running:

```sh
docker compose up -d mysql app
docker compose run --rm composer install
```

Create `.env` from `.env.example`, set `DB_HOST=mysql`, `DB_DATABASE=ai_builds_my_website`, `DB_USERNAME=root`, and `DB_PASSWORD=local-root-password`, then run `php artisan key:generate`, `php artisan migrate`, and `php artisan storage:link` in the PHP app container. The Compose app serves `public/` on port 8000.

## Sample environment file

`.env.example` is the safe template for local configuration. Copy it to `.env`, generate a local application key, and enter your own development database values. API key fields are blank placeholders; never commit `.env` or put real credentials in `.env.example`.

## Deployment

See [DEPLOY_RAILWAY.md](DEPLOY_RAILWAY.md) for the Railway deployment steps, including MySQL service variables, a persistent uploads volume, health checks, and the public website URL format. The included `.dockerignore` excludes `.env` and local uploaded files from the Docker build context.

## AI and search configuration

Set `GEMINI_API_KEY` and optionally `GEMINI_MODEL` in `.env`. The key is only read server-side. With no key, fact extraction is skipped and website generation returns a configuration message; the rest of the app remains usable.

The search adapter supports Google Custom Search (`SEARCH_API_DRIVER=google_cse`, `key`/`cx`/`q` parameters), SerpAPI (`SEARCH_API_DRIVER=serpapi`, set `SEARCH_API_URL=https://serpapi.com/search.json`), and custom endpoints (`SEARCH_API_DRIVER=custom`, accepting `key`/`cx`/`q`). Set `SEARCH_API_URL`, `SEARCH_API_KEY`, and `SEARCH_API_ENGINE_ID` as required by the selected provider. Results are saved individually and shown with their links and snippets. Owners can add candidate facts from results, but those remain unverified until accepted.

## Testing

```sh
php artisan test
```

The test suite forces `APP_ENV=testing` and an in-memory SQLite database in `phpunit.xml`; it does not use the database configured in `.env`. PDO SQLite must be enabled. No `.env.testing` file is required.

```sh
composer test
```

Tests are provided for business creation, duplicate detection, uploads/PDF extraction, conflict resolution, search result persistence, fact candidates, Gemini generation/regeneration, editor ownership, publishing, and public visibility. External Gemini and search calls are mocked; no live API calls are required by the tests.

## Security notes

- All editing and publishing routes require authentication and verify project ownership.
- Public routes return only published sites.
- Forms use CSRF protection, validated inputs, strict upload MIME/extensions and size limits.
- PDF and image storage is private. Image routes check ownership or a published site before serving files.
- Website content is escaped Blade data; the app does not render model-generated markup.
- Keep `.env` out of version control and rotate any accidentally exposed API key.

## Current limitations

Public research discovers and displays search result references and snippets but does not fetch destination pages. Social network and Google Business links are saved, but their contents are not retrieved because platform API integrations and credentials are not configured. Search result details are manually entered as unverified candidates and require owner review. Google Maps URLs are not treated as verified listing data. E-mail verification, password reset delivery, billing, custom domains, and asynchronous generation are not configured.
