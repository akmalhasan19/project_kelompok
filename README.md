<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## Technology Stack

The project uses the following technologies:

- PHP 8.2+
- Laravel 12
- Inertia.js 2
- React 18
- Tailwind CSS 3
- Vite 8
- Pest 3 for testing


## Installation

1. Clone the repository.
2. Install PHP dependencies using `composer install`.
3. Copy `.env.example` to `.env`.
4. Generate the application key using `php artisan key:generate`.
5. Run database migrations using `php artisan migrate`.
6. Install frontend dependencies using `npm install`.
7. Build frontend assets using `npm run build`.


## Running Tests

Run the application test suite using `php artisan test`.

Run code style checks using `./vendor/bin/pint --test`.

## Project Structure

- `app/`: Application logic and backend components.
- `database/`: Database migrations, factories, and seeders.
- `resources/`: Frontend resources and views.
- `routes/`: Application route definitions.
- `tests/`: Automated tests.

## Environment Configuration

Create a local environment file by copying `.env.example` to `.env`. Update the environment variables according to your local development setup.

## Database

Run database migrations with `php artisan migrate`. This applies the migration files available in the project.

## Running the Application

Start the Laravel development server with `php artisan serve`. Start the frontend development server with `npm run dev`.

## Frontend Build

Run `npm run build` to compile the frontend assets for production.

## Development Mode

Use `npm run dev` to run the frontend development server with Vite and enable development asset updates.

## Frontend Resources

Frontend source files are maintained in the `resources/` directory. Vite is used to process frontend assets during development and production builds.

## Backend Structure

The `app/` directory contains the Laravel application code, including controllers, models, and other backend components.

## Database Structure

The `database/` directory contains migration files, model factories, and seeders used to manage the application's database.
