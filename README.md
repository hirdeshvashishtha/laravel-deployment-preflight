# Laravel Deployment Preflight

A read-only command-line tool for checking common Laravel deployment settings before release. It never prints environment values or connects to your services.

## Requirements

PHP 8.2+ and Composer for development or installation as a package.

## Quick start

Clone this repository, then run:

```bash
composer install
composer test
php bin/preflight --path=/path/to/laravel-app
```

For automation:

```bash
php bin/preflight --path=/path/to/laravel-app --env-file=/path/to/deployment.env --json --strict
```

Exit code 0 means checks passed, or only warnings were found. Exit code 1 means an error was found, or a warning was found with `--strict`. Use `--help` for options.

## Checks

The tool checks the Laravel project files, application key presence, debug setting, environment, HTTPS URL, and database, cache, session and queue drivers. Process environment variables override values from the selected environment file.

The environment reader supports simple assignments and quoted values. It does not expand variables or fully implement dotenv syntax. Run checks against the actual deployment environment. Cached Laravel configuration can differ from the file.

## Scope

This tool does not boot Laravel, check service connectivity, validate the application's encryption key against its cipher, or replace `composer check-platform-reqs`. Verify database connectivity, queues, cache, migrations and HTTP health in staging before deployment. Never commit real environment files.

## Development

Run `composer test` and `composer validate --strict`. CI tests PHP 8.2, 8.3 and 8.4.

## License

MIT
