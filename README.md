# CropWise DSS

Smart Crop Rotation & Soil Health Decision Support System built with Laravel 13.

## Requirements

- PHP 8.3+
- Composer
- Node.js 20+ and npm (for rebuilding frontend assets)
- SQLite or MySQL
- PHP extensions required by Laravel, including `ctype`, `curl`, `dom`, `fileinfo`, `mbstring`, `openssl`, `pdo`, `tokenizer`, and the PDO driver for your database.

## Installation

1. Copy `.env.example` to `.env`.
2. Install PHP dependencies with `composer install`.
3. Set `APP_URL` and configure the database in `.env`.
4. Generate the application key: `php artisan key:generate`.
5. Run migrations: `php artisan migrate`.
6. For a brand-new empty database only, seed the demo data: `php artisan db:seed`.
7. Install/build frontend assets if needed: `npm install` then `npm run build`.
8. Configure a real mail transport before enabling password reset in production.

The included SQLite database already contains the original CropWise sample records. When using that database, run `php artisan migrate` only; do not run the seeder again because the current seeder is intended for a fresh database.

### MySQL / XAMPP

Create an empty database in phpMyAdmin, then set the following values in `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cropwise
DB_USERNAME=root
DB_PASSWORD=
```

Then run `php artisan migrate`. Keep the database credentials private and use a dedicated database user with a strong password outside local development.

## Authentication and access control

- Login supports Farmer and Admin portals. Super Administrators, Administrators, and Staff use the Admin portal.
- Public registration creates a Farmer account in `pending` status. A municipal administrator must activate it before sign-in.
- Passwords are hashed by Laravel's hashed password cast. Login, registration, password reset, and change-password endpoints are rate-limited or validated as appropriate.
- Password reset uses Laravel's password broker and the `password_reset_tokens` table. Configure SMTP or another real mail transport; `.env.example` defaults to the `log` mailer for local development, which writes reset links to application logs instead of delivering email.
- Sessions use the database driver and expire after the configured idle lifetime (`SESSION_LIFETIME`, default 120 minutes). Session cookies are HTTP-only and SameSite=Lax. Set `SESSION_SECURE_COOKIE=true` when deployed over HTTPS.
- A migration adds per-account `module_access` permissions. Existing administrators are assigned all modules, and the first existing administrator is bootstrapped as the initial Super Administrator if one does not already exist.
- Super Administrators bypass module restrictions. Administrators and Staff can access only the modules listed on their account. The overview dashboard requires the Farmer, Crop, Engine Rules, and Audit Logs modules because it aggregates information from those modules.
- Account status must be `active` to use protected pages. Deactivating an account prevents access on its next request.

## Management modules

- Farmer Registry: create, view, search/filter/sort, edit, activate/deactivate, and delete farmer records; export CSV.
- Crop Dictionary: create, view, search/filter/sort, edit, and delete crop records.
- Engine Rules: create, view, edit, enable/disable, and delete optimizer rules.
- Audit Logs: searchable/filterable/paginated immutable activity history with CSV export. Logs are intentionally append-only to preserve audit integrity.
- User Accounts: create and manage Staff and Administrator accounts, assign module permissions, change account status, and remove accounts. Only Super Administrators can create or manage Administrator/Super Administrator roles.
- Farm Plots: farmers can create, view, search/filter, edit, and delete only their own plots.
- Account Settings: update profile information and change password.

## Security notes

- Keep `.env` out of version control and never distribute production `APP_KEY`, mail credentials, or database credentials.
- Change all demo account passwords before deployment and remove any sample accounts not needed.
- Use HTTPS in production, set `APP_DEBUG=false`, and configure backups and database access controls.
- Audit logs are deliberately not editable/deletable through the UI.
