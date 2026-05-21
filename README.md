# School Management System

A Laravel-based School Management System for managing students, parents, enrollments, fees, payments, announcements, and school users.

## Key Features

- Student and parent management
- Enrollment tracking and fee management
- Payment processing and installment support
- Announcements, comments, and likes
- Authentication and role-based access
- AdminLTE dashboard interface

## Tech Stack

- PHP 8+ with Laravel framework
- MySQL / MariaDB (configured via Laravel database settings)
- Bootstrap and AdminLTE for UI
- Composer for dependency management

## Installation

1. Clone the repository:

```bash
git clone <repository-url> "School Management System"
cd "School Management System"
```

2. Install dependencies:

```bash
composer install
```

3. Copy the environment file:

```bash
cp .env.example .env
```

4. Configure database credentials in `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_database
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

5. Generate the application key:

```bash
php artisan key:generate
```

6. Run database migrations and seeders:

```bash
php artisan migrate --seed
```

7. Start the development server:

```bash
php artisan serve
```

8. Open the application in your browser:

```text
http://127.0.0.1:8000
```

## Project Structure

- `app/Http/Controllers` — request handling and business logic
- `app/Models` — Eloquent models for database entities
- `app/Http/Requests` — validation logic for incoming requests
- `app/Http/Middleware` — request filtering and authorization
- `database/migrations` — schema definitions and migrations
- `database/seeders` — initial data seeding
- `resources/views` — Blade templates and UI views
- `routes/web.php` — web routes
- `routes/api.php` — API routes

## Common Commands

- Install dependencies: `composer install`
- Run migrations: `php artisan migrate`
- Run seeders: `php artisan db:seed`
- Clear caches:
    - `php artisan route:cache`
    - `php artisan config:cache`
    - `php artisan view:clear`
- Run tests: `php artisan test`

## Notes

- Ensure `.env` is configured correctly before running migrations.
- If you add or update packages, run `composer dump-autoload`.
- If CORS or configuration caching issues occur, use `php artisan config:clear` and `php artisan route:clear`.

## License

This project is provided as-is for educational and development use.
