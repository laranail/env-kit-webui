# Installation

## Requirements

- PHP 8.4.1+ and Laravel 13
- [`laranail/env-kit`](https://github.com/laranail/env-kit) (the engine)

## Install

```bash
composer require laranail/env-kit-webui
```

The service provider auto-registers. Publish the config:

```bash
php artisan vendor:publish --tag=laranail::env-kit-webui-config
```

## Enable it

The surface is **disabled by default**. Turn it on deliberately:

```dotenv
ENV_KIT_WEBUI_ENABLED=true
```

While disabled, every route returns `404`.

## Configure routes & auth

```php
// config/laranail/env-kit-webui.php
'route' => [
    'prefix'         => 'api/v1/env-kit',
    'middleware'     => ['api', 'auth:sanctum'], // auth-gated by default
    'web_prefix'     => 'env-kit',
    'web_middleware' => ['web', 'auth'],
],
'reveal_secrets' => false, // mask secret-shaped values in responses
'theme'          => 'unstyled',
```

Adjust the middleware to match your auth stack (Sanctum, session, a custom guard).
The engine's own production-write guard still applies on top of this.

## Local development

This package depends on `laranail/env-kit`, which is not on Packagist. `composer.json` declares
**VCS** repositories for it and for `laranail/console` and `laranail/package-tools`, and switches
Packagist off for `laranail/*`, so those three always resolve from git rather than from a stale
Packagist copy:

```json
"repositories": [
    { "type": "vcs", "url": "https://github.com/laranail/console" },
    { "type": "vcs", "url": "https://github.com/laranail/package-tools" },
    { "type": "vcs", "url": "https://github.com/laranail/env-kit" },
    { "type": "composer", "url": "https://repo.packagist.org", "exclude": ["laranail/*"] },
    { "packagist.org": false }
]
```

To work against a local checkout of the engine instead, add a `path` repository **above** the VCS
one in your own copy, and do not commit it:

```bash
composer config repositories.env-kit-local '{"type":"path","url":"../env-kit"}' --file composer.json
```

Because the family ships a single moving `v0.1.0` tag, Composer can serve a cached archive for a
tag that has since moved. If an update does not bring in a change you know landed, run
`composer clear-cache` and update again.

### Running the gates

The three gates CI runs are reachable as scripts:

```bash
composer lint    # laranail-pint --test, then phpstan analyse
composer test    # pest
```

CI runs the same three binaries directly (`vendor/bin/laranail-pint --test`,
`vendor/bin/phpstan analyse`, `vendor/bin/pest`).

---

[← Docs index](../README.md#documentation)
