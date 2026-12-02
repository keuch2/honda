# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Commands

```bash
# Development
npm run dev          # Start Vite dev server (asset compilation with HMR)
php artisan serve    # Start Laravel dev server

# Run both concurrently
composer run dev     # Runs artisan serve + queue:listen + pail + npm run dev

# Assets
npm run build        # Production asset build (Vite)

# Tests
composer test        # Clears config cache, then runs PHPUnit
php artisan test     # Run all tests
php artisan test --filter TestName   # Run a single test

# Code style
./vendor/bin/pint    # Laravel Pint (PSR-12 code style fixer)

# Deployment (cloud server via SSH)
bash deploy.sh       # Build assets, push to GitHub, deploy to server via SSH
                     # Requires .deploy.env with SERVER_PASS=<password>
```

## Architecture

### Domain Overview

This is a Honda dealership website for Paraguay, built as a standard Laravel 12 MVC app. It has two main surfaces:

1. **Public site** — vehicle models, used cars, news, landing pages, contact/lead forms
2. **Admin panel** — `/admin/*` routes (auth-gated) managing all content

### Routing

- `routes/web.php` — **all** public, API (`/api` prefix, `api.` names) and admin routes. Admin routes are in the `Route::middleware(['web','auth'])->prefix('admin')->name('admin.')` group near the bottom; controllers live in `app/Http/Controllers/Admin/`.
- `routes/admin.php` — intentionally empty; kept only because `bootstrap/app.php` / `RouteServiceProvider` still load it. Don't add routes there.
- `routes/auth.php` — Breeze auth routes
- All admin routes are explicitly defined (not using `Route::resource`)

### Key Models

| Model | Purpose |
|---|---|
| `Modelo` | Vehicle model (slug as route key, has sections/versions/leads) |
| `ModeloSeccion` / `ModeloSeccionSlide` | Rich content sections for model pages |
| `ModeloVersion` / `ModeloVersionColor` | Trims and color variants |
| `Usado` | Used vehicle inventory (legacy_id as route key) |
| `LandingPage` | Campaign pages (slug as route key, linked to a Modelo) |
| `Lead` | Form submissions from landing pages, with UTM tracking |
| `Ubicacion` | Showrooms and workshops; served via JSON API for map rendering |
| `SiteSetting` | Key-value config store with cached access (`SiteSetting::get('key')`) |

| `HomepageSlide` | Homepage hero carousel slides |
| `Noticia` / `Oferta` | News articles and offers |
| `PlanifyLog` | Log of leads pushed to the Planify CRM |
| `Pagina` | Editable texts/images of institutional pages (Vicar, Contacto). Fields and defaults are declared in `Pagina::definiciones()`; only edited values are stored in the `contenido` JSON. Admin at `/admin/paginas`; views read via `$pagina->valor()/imagenUrl()/parrafos()/lineas()`. To make another page editable, add its definition and pass `Pagina::para($slug)` from its route. |

### Form Submissions

Every public form must log to `mensajes_formulario` (`MensajeFormulario`, admin at `/admin/mensajes`) via `App\Services\FormularioRecorder`: `registrar($formulario, $request, [...])` stores all submitted fields in `datos` (forms are configurable, so don't rely on fixed columns), and `notificar($mensaje, $destino, fn ($destino) => Mail::...)` sends the notification and records `email_enviado` (true / false + `email_error` / null = no recipient). Neither throws.

- `ContactoController` — Contacto page; emails `SiteSetting email_contacto`.
- `ModeloPageController` — landing / test-drive / cotizar; also creates a `Lead` and calls `PlanifyService::sendLead()` (Planify CRM; mapping, URL and per-form flags in `SiteSetting`, results in `PlanifyLog`).
- `UsadoContactController` — used-car inquiries; also creates `UsadoInquiry`; emails `config/usados.php` recipients.

When adding a new form, call the recorder, add its key to `MensajeFormulario::FORMULARIOS`, put `<x-recaptcha action="..." />` inside the `<form>`, and add `->middleware('recaptcha')` to its POST route.

**Anti-spam (Google reCAPTCHA v2/v3)** is configured in Admin > Configuración > Anti-spam (`SiteSetting` group `recaptcha`, secret encrypted) and read via `App\Services\Recaptcha`. The `recaptcha` middleware (`VerifyRecaptcha`) is a no-op while disabled, rejects failed/low-score submissions (JSON 422 for AJAX modals, redirect with `recaptcha` error otherwise), and lets submissions through if Google is unreachable. For v3, `partials/recaptcha-script.blade.php` intercepts the submit of any form containing `input[data-recaptcha-v3]`, fetches a token, then re-submits so the form's own handlers (e.g. AJAX modals in `public/assets/js/script.js`) still run.

### Media URLs

Image paths in the DB are mixed: legacy files under `public/assets/...` and admin uploads on the `public` disk (`storage/app/public`). Models resolve them through the `App\Models\Concerns\ResolvesMediaUrl` trait — use it rather than calling `asset()`/`Storage::url()` directly.

### View Data via ViewComposer

`AppServiceProvider` registers a view composer that injects into all public layout views:
- `$activeModelos` — for nav menus
- `$whatsappNumber`, `$whatsappMessage` — from `SiteSetting`
- `$tracking` — Google Ads / Meta Pixel IDs from `SiteSetting`
- `$formTestdriveFields`, `$formCotizarFields`, `$formLandingFields` — configurable form field JSON from `SiteSetting`

The composer catches exceptions so the site doesn't break before migrations are run.

### Frontend Stack

- **Tailwind CSS 3** with `@tailwindcss/forms` plugin
- **Alpine.js 3** for interactivity
- **TinyMCE 8** for rich text in admin
- **Vite 7** as the asset bundler (`resources/css/app.css`, `resources/js/app.js`). Note `buildDirectory: '../build'`: assets compile to `/build` at the repo root (committed), because production serves the **repo root** as document root (see root `index.php`). `deploy.sh` copies `build/` to `public/build/` on the server so Laravel's manifest lookup matches. Rebuild and commit `build/` after frontend changes.

### Tests

`tests/` is mostly Breeze defaults plus `SmtpSettingsTest`. `phpunit.xml` pins `APP_URL=http://localhost` because the local `.env` uses a sub-path (`http://localhost/honda-laravel`), which makes `route()` URLs 404 in tests. The many `check-*.php`, `debug-*.php`, `test*.php` files in the repo root are one-off server diagnostic scripts, not part of the app or test suite.

### Database

- Default: SQLite (`database/database.sqlite`)
- Tests: in-memory SQLite (configured in `phpunit.xml`)
- Key custom config: `config/usados.php`
- `SiteSetting` model provides a cached key-value store for runtime configuration (WhatsApp numbers, tracking IDs, SEO defaults, form field definitions, email recipients, SMTP account). Settings are edited via tabs in `admin/settings/index.blade.php`, each tab posting to its own `SettingsController::update*` action, which must call `SiteSetting::clearGroupCache($group)`.
- **SMTP**: when `smtp_enabled` is on, `AppServiceProvider::applySmtpSettings()` overrides `mail.default`/`mail.mailers.smtp`/`mail.from` at boot from the `smtp` settings group (password stored with `Crypt::encryptString`). Otherwise the `.env` `MAIL_*` values apply.

### Deployment Target

The project deploys to a **cloud server** (root@168.181.184.99, port 5519). Deploy via:
```bash
bash deploy.sh
```
It requires a clean working tree, pushes `main`, then over SSH runs `git pull`, syncs `build/`, `composer install --no-dev`, `migrate --force`, and rebuilds config/route/view caches. Credentials are stored locally in `.deploy.env` (gitignored). The server runs PHP 8.3 at `/opt/php8-3/bin/php-cli` and the project lives at `/home/honda/public_html`.
