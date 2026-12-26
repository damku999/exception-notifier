# Laravel Exception Notifier

[![Latest Version on Packagist](https://img.shields.io/packagist/v/adaptit-darshan/exception-notifier.svg?style=flat-square)](https://packagist.org/packages/adaptit-darshan/exception-notifier)
[![Total Downloads](https://img.shields.io/packagist/dt/adaptit-darshan/exception-notifier.svg?style=flat-square)](https://packagist.org/packages/adaptit-darshan/exception-notifier)
[![License](https://img.shields.io/packagist/l/adaptit-darshan/exception-notifier.svg?style=flat-square)](https://packagist.org/packages/adaptit-darshan/exception-notifier)

Get an email when your Laravel application throws an exception, with the details you need to fix it.

## Features

- **Useful emails:** exception class, message, file, line and stack trace, plus the request and signed-in user when there is one
- **Rate limiting (v1.3+):** at most 10 emails an hour for the same exception, so one bug does not flood your inbox
- **Filtering:** ignore the exception types you choose, and skip errors caused by crawlers
- **Your own templates:** publish and edit the email and its subject line
- **Normal logging still works:** exceptions are logged as usual, even when no email is sent

## Requirements

- PHP 7.4 or higher
- Laravel 8 to 13 (the test suite is run on Laravel 12)
- A working mail configuration

## Installation

```bash
composer require adaptit-darshan/exception-notifier
```

Publish the config file:

```bash
php artisan vendor:publish --provider="AdaptItDarshan\ExceptionNotifier\Providers\ExceptionNotifierServiceProvider" --tag=config
```

Then set who gets the emails in `.env`:

```env
EXCEPTION_NOTIFIER_EMAIL=dev@example.com
```

From v1.3 you can list several addresses separated by commas. On older versions, use an array in the config file.

The package registers its own exception handler, so there is nothing to add to `bootstrap/app.php`.

## Configuration

Everything is in `config/exception-notifier.php`:

| Option | What it does | Default |
| :--- | :--- | :--- |
| `email` | Who gets the emails | `EXCEPTION_NOTIFIER_EMAIL` |
| `max_emails_per_hour` (v1.3+) | Emails per hour for the same exception. `0` means no limit | `10`, or `EXCEPTION_NOTIFIER_MAX_PER_HOUR` |
| `capture` | Exception classes to email. `*` means all of them. Applied to emails from v1.3 | `['*']` |
| `ignored_exception` | Exception classes that never send an email | `[]` |
| `ignored_bots` | User agents whose errors are skipped | Common search crawlers |

You will probably want to ignore errors that are part of normal use:

```php
'ignored_exception' => [
    \Illuminate\Validation\ValidationException::class,
    \Illuminate\Auth\AuthenticationException::class,
    \Symfony\Component\HttpKernel\Exception\NotFoundHttpException::class,
],
```

Two exceptions count as the same when their class, file and line match. The counters use your default cache store.

## Customizing the email

```bash
php artisan vendor:publish --provider="AdaptItDarshan\ExceptionNotifier\Providers\ExceptionNotifierServiceProvider" --tag=views
```

Edit the files in `resources/views/vendor/exception-notifier/emails`:

- `exception_occurred.blade.php` is the email
- `subject.blade.php` is the subject line

## Trying it out

Add a temporary route, open it in your browser, and check your inbox:

```php
Route::get('/test-exception', function () {
    throw new \RuntimeException('Testing exception emails');
});
```

## Testing

```bash
vendor/bin/phpunit
```

## Contributing

Bug reports and pull requests are welcome. Please add a test for any change in behavior.

## License

MIT. Built by [Darshan Baraiya](https://github.com/damku999) at [WebMonks Technologies](https://webmonks.in).
