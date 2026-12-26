> **Note:** This document describes a planned version 2.0 that has not been released. For the current version, see [README.md](README.md).

# Exception Notifier

Replaces the Laravel exception handler with one that also emails each reported exception.

[![Version](https://img.shields.io/packagist/v/adaptit-darshan/exception-notifier.svg?style=flat-square)](https://packagist.org/packages/adaptit-darshan/exception-notifier)
[![Downloads](https://img.shields.io/packagist/dt/adaptit-darshan/exception-notifier.svg?style=flat-square)](https://packagist.org/packages/adaptit-darshan/exception-notifier)
![Laravel](https://img.shields.io/badge/Laravel-8%20to%2013-ff2d20?style=flat-square)
![PHP](https://img.shields.io/badge/PHP-%5E7.4%7C%5E8.0-777bb4?style=flat-square)

**Interactive guide:** open [`docs/index.html`](docs/index.html) in a browser, pick your Laravel version and copy the matching steps.

![The notification email](docs/email.png)

## Versions

| Laravel | PHP that Laravel supports | This package |
|---|---|---|
| 13 | 8.3 to 8.5 | Tested on PHP 8.5 |
| 12 | 8.2 to 8.5 | Tested on PHP 8.4 |
| 11 | 8.2 to 8.4 | Tested on PHP 8.2 |
| 10 | 8.1 to 8.3 | Tested on PHP 8.1 |
| 9 | 8.0 to 8.2 | Tested on PHP 8.0 |
| 8 | 7.3 to 8.1 | Tested on PHP 7.4 |

Package PHP requirement: `^7.4|^8.0`. One end-to-end test (report an exception, receive the email) passes on every version marked as tested.

## Setup

### 1. Install

```bash
composer require adaptit-darshan/exception-notifier
```

### 2. Publish the config

**This step is required.** The package has no recipient until the config file exists.

```bash
php artisan vendor:publish --provider="AdaptItDarshan\ExceptionNotifier\Providers\ExceptionNotifierServiceProvider" --tag=config
```

### 3. Set the recipient

For several people, set `email` to an array in `config/exception-notifier.php`.

```env
EXCEPTION_NOTIFIER_EMAIL=dev@example.com
```

### 4. Skip everyday exceptions

Nothing is ignored by default, so failed form validation and 404 pages send emails too.

```php
// config/exception-notifier.php
'ignored_exception' => [
    Illuminate\Validation\ValidationException::class,
    Illuminate\Auth\AuthenticationException::class,
    Symfony\Component\HttpKernel\Exception\NotFoundHttpException::class,
],
```

## Usage

<details>
<summary><strong>Change the email</strong></summary>

The views are copied to `resources/views/vendor/exception-notifier`.

```bash
php artisan vendor:publish --provider="AdaptItDarshan\ExceptionNotifier\Providers\ExceptionNotifierServiceProvider" --tag=views
```

</details>

## Good to know

- You do not need to change `bootstrap/app.php` or `Handler.php`. The service provider registers the handler.
- If your app has a custom `App\Exceptions\Handler`, this package replaces it.
- Emails are sent during the request, and there is no rate limit. A busy failing page sends one email per hit.
- If the mail server is down, the mail error is thrown before the original exception is logged.
- Requests from the crawlers listed in `ignored_bots` never send an email.

## About WebMonks Technologies

<a href="https://webmonks.in"><img src="docs/webmonks-technologies.png" alt="WebMonks Technologies" height="48"></a>

[WebMonks Technologies](https://webmonks.in) has built web apps, mobile apps and SaaS products since 2012, from Ahmedabad, India. Need help with a Laravel project? [Get in touch](https://webmonks.in) or email [info@webmonks.in](mailto:info@webmonks.in).

Our other Laravel packages: [Laravel Log Viewer](https://github.com/damku999/LaraLogViewer), [Exception Email](https://github.com/damku999/excptionemail), [Laravel Odoo](https://github.com/damku999/laravelodoo), [Webmonks Support](https://github.com/damku999/support), [Laravel 2FA](https://github.com/webmonks-technologies/laravel-2fa), [Laravel API Modules](https://github.com/damku999/laravel-api-modules).

## License

MIT.
