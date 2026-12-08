# Job Portal Backend API

Laravel REST API for the Job Portal System. It serves the React frontend with job and company data, authentication, applications, profiles, and role-based employer and administrator tools.

## Features

- Public job listings, job search, company profiles, site settings, and contact form submissions.
- Registration and sign-in, including Google authentication support.
- Token-based API authentication with Laravel Sanctum.
- Job seeker profile and resume management, job applications, and saved jobs.
- Employer company profiles, job posting management, and application review.
- Administrator tools for managing users, companies, departments, job approvals, site settings, and contact messages.
- Database migrations and automated tests.

## Technology

- PHP 8.3+
- Laravel 13
- Laravel Sanctum 4
- Laravel Socialite 5
- PostgreSql by default in `.env.example` (other Laravel-supported databases can be configured)

## Local setup

### Requirements

- PHP 8.3 or later with the extensions required by Laravel
- Composer
- A database supported by Laravel

### Install and configure

From the repository root, run these commands in PowerShell:

```powershell
cd Job_Portal-Back-end
composer install
Copy-Item .env.example .env
```

The example environment uses SQLite. Create the database file if it is not already present:

```powershell
if (-not (Test-Path 'database\database.sqlite')) {
    New-Item -ItemType File -Path 'database\database.sqlite'
}
```

Review `.env` and configure the database and any integrations you use. Then initialize and run the API:

```powershell
php artisan key:generate
php artisan migrate
php artisan storage:link
php artisan serve --host=127.0.0.1 --port=8000
```

The API is available at `http://127.0.0.1:8000/api`.

To run the React client, follow the setup instructions in [`../job_portal_front-end/README.md`](../job_portal_front-end/README.md). Its local API URL should be configured as `http://localhost:8000/api`.

## Environment configuration

The safe starting template is `.env.example`. Common settings include:

| Variable | Purpose |
| --- | --- |
| `APP_KEY` | Laravel application encryption key; generate with `php artisan key:generate`. |
| `DB_*` | Database connection settings. SQLite is the example default. |
| `FRONTEND_URL` | Frontend origin used by browser-based authentication flows. |
| `GOOGLE_CLIENT_ID` | Google OAuth client ID; use the same client ID as the frontend. |
| `GOOGLE_CLIENT_SECRET` | Google OAuth client secret for the backend callback flow. |
| `GOOGLE_REDIRECT_URI` | Google OAuth callback URL; the local example uses `http://localhost:8000/api/auth/google/callback`. |
| `MAIL_*` | SMTP configuration for outgoing email. |
| `CONTACT_MAIL_TO` | Destination inbox for contact form messages. |

Set real credentials only in your local or deployment environment. Do not commit `.env` or other secrets.

## API routes

Routes are defined in `routes/api.php` and use Laravel's `/api` prefix.

### Public

| Method | Path | Purpose |
| --- | --- | --- |
| `POST` | `/api/register` | Register an account |
| `POST` | `/api/login` | Sign in |
| `GET` | `/api/auth/google/redirect` | Start Google OAuth redirect flow |
| `GET` | `/api/auth/google/callback` | Handle Google OAuth callback |
| `POST` | `/api/auth/google` | Sign in with a Google credential |
| `GET` | `/api/job-posts` | Browse public job posts |
| `GET` | `/api/job-posts/search` | Search public job posts |
| `GET` | `/api/job-posts/{id}` | View a job post |
| `GET` | `/api/companies` | Browse companies |
| `GET` | `/api/companies/{id}` | View a company |
| `GET` | `/api/settings` | Read public site settings |
| `POST` | `/api/contact` | Submit a contact message |

### Authenticated

Protected routes require a valid Sanctum bearer token. Role middleware further restricts employer, job seeker, and administrator operations.

- Shared account routes: logout, dashboard, and application viewing.
- Job seeker routes: profile and resume management, applications, and saved jobs.
- Employer routes: company profile, job posts, departments, and application management.
- Administrator routes: user and company management, departments, job post approvals, site settings, and contact messages.

To inspect the complete route list in a running local environment:

```powershell
php artisan route:list --path=api
```

## Tests

Run the backend test suite:

```powershell
composer test
```

The PHPUnit configuration uses an in-memory SQLite database for tests.

## Related project

The React frontend is in [`../job_portal_front-end/`](../job_portal_front-end/).
