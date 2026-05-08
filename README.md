## Translation Management Service (Laravel)

API-driven service for managing translations across locales with tag-based context, search, and a fast JSON export endpoint (frontend-friendly).

### Requirements covered

- **Multiple locales**: `translations.locale` + unique `locale + key`.
- **Tagging**: many-to-many (`tags`, `translation_tag`).
- **CRUD + search**: endpoints for create/update/view/search by tags/keys/content.
- **JSON export**: streamed response grouped by locale; supports `ETag` / `304`.
- **Scale data**: `translations:seed` command to generate 100k+ records.
- **Auth**: token-based auth using Laravel Sanctum (Bearer tokens).

### Setup (local)

From `d:\Assessment\translation-service`:

```bash
composer install
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan serve
```

Default DB is **SQLite** (`database/database.sqlite`).

Default user created by seeder:

- **email**: `test@example.com`
- **password**: `password`

### Authentication

Issue a token:

```bash
curl -X POST http://127.0.0.1:8000/api/auth/token ^
  -H "Content-Type: application/json" ^
  -d "{\"email\":\"test@example.com\",\"password\":\"password\",\"device_name\":\"local\"}"
```

Use it as:

- `Authorization: Bearer <token>`

### API endpoints

All endpoints below require `auth:sanctum` unless noted.

- **POST** `/api/auth/token` (public)
- **GET** `/api/translations`
  - Query: `locale`, `key` (prefix), `tag`, `search`, `per_page`
- **POST** `/api/translations`
- **GET** `/api/translations/{translation}`
- **PATCH** `/api/translations/{translation}`
- **DELETE** `/api/translations/{translation}`
- **GET** `/api/export`
  - Query: `tag` (optional)
  - Returns: `{ "en": { "home.title": "Home" }, "fr": { ... } }`
  - Supports `ETag` / `If-None-Match`

### Generate 100k+ records

```bash
php artisan translations:seed --count=100000
```

Optional:

```bash
php artisan translations:seed --count=200000 --locales=en,fr,es,de --tags=mobile,desktop,web
```

### Design notes (brief)

- **Fast export**: the export endpoint uses a streamed response (`cursor()`) to avoid loading large datasets into memory.
- **Cache-busting**: a lightweight `translations.export.version` counter is incremented on create/update/delete, producing a new `ETag` so clients can safely cache while still getting up-to-date data.

