# FundiTZ — Skilled Tradesperson Marketplace

A responsive marketplace connecting customers with verified skilled tradespeople (technicians) across Tanzania. Built with HTML, PHP APIs, and MySQL.

## Features

- Technician directory with search, filter and category browsing
- Technician profiles with portfolio galleries and reviews
- Customer and technician registration/login
- Service request creation with category, priority and preferred scheduling
- Admin panel for user management, technician approval, settings and content
- Real-time notifications, activity logging, and rate-limited auth
- Dark/light theme toggle
- Bilingual content support (English + Swahili)
- Responsive Bootstrap 5 design

## Setup

1. Copy this folder into `C:\wamp64\www\FundiTZ`.
2. Create the database `fundi_tz` and import `fundi_tz_schema.sql`:
   ```
   mysql -u root -e "CREATE DATABASE fundi_tz CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   mysql -u root fundi_tz < FundiTZ/fundi_tz_schema.sql
   ```
3. Configure `.env` (copy `.env.example` and set DB credentials).
4. Open http://localhost/FundiTZ/index.html

## Login Credentials

| Role | Email | Password | Notes |
|------|-------|----------|-------|
| Admin | `admin@fundi.local` | `admin123` | Full access to admin panel |
| Technician (demo, approved) | `demo@fundi.local` | `demo123` | Plumber, approved |
| Technician (demo, pending) | `pending@fundi.local` | `demo123` | Electrician, pending approval |

Change all default passwords before production use.

## Structure

```
FundiTZ/
├── *.html                Static pages (index, dashboard, login, etc.)
├── admin/                Admin panel
│   └── index.html        Admin dashboard + settings
├── includes/             PHP includes, helpers, config
├── api/                  REST-like PHP API endpoints
│   ├── admin.php         Admin actions
│   ├── settings.php      Public site settings
│   ├── profile.php       User profile read/write
│   └── technicians.php   Technician listings, portfolio, requests
├── assets/
│   ├── css/              styles.css, fonts.css (local Inter font)
│   ├── js/               scripts.js, lang.js (translations)
│   └── vendor/fontawesome/ Local Font Awesome (no CDN)
├── languages/            translations.json (en + sw)
├── migrations/           Database migration scripts
└── sql/                  Schema + snapshot SQL
```

## Offline Operation

All frontend assets are served locally:
- **Bootstrap CSS/JS** — local `assets/css/` and `assets/js/`
- **Font Awesome** — local `assets/vendor/fontawesome/`
- **Inter font** — local `assets/fonts/inter.woff2` (declared in `assets/css/fonts.css`)
- **Icons** — Bootstrap Icons or Font Awesome classes, no external icon CDNs
- **No external CDN dependencies** — CSP is restricted to `'self'`
