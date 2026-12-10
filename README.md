# laranail/env-kit-webui

[![Tests](https://github.com/laranail/env-kit-webui/actions/workflows/ci.yml/badge.svg)](https://github.com/laranail/env-kit-webui/actions/workflows/ci.yml)
[![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)

`laranail/env-kit-webui` is not published to Packagist, so there is no registry-version badge to show: see [Install](#install).

> A framework-agnostic web companion for [`laranail/env-kit`](https://opensource.simtabi.com/documentation/laranail/env-kit/) — a JSON CRUD API and a themed HTML panel that **drive the engine**, never re-implement it. Disabled by default, auth-gated, and production-write-blocked.

Requires PHP `^8.4.1`, Laravel `^13`, and `laranail/env-kit`.

## Install

```bash
composer require laranail/env-kit-webui
php artisan vendor:publish --tag=laranail::env-kit-webui-config
```

```dotenv
ENV_KIT_WEBUI_ENABLED=true   # turn it on deliberately
```

## Quick start guide and usage

### Getting started

1. The API routes are auth-gated with `['api', 'auth:sanctum']` by default. Adjust
   `route.middleware` in the published config to match your auth stack (Sanctum, session, a
   custom guard).
2. Optionally set a shared secret, which the API then requires in the `X-EnvKit-Token` header:

   ```dotenv
   ENV_KIT_WEBUI_TOKEN=
   ```

### Usage

```bash
# Read one key through the JSON API (secret-shaped values come back masked)
curl -H "Authorization: Bearer $SANCTUM_TOKEN" -H "Accept: application/json" \
     https://acme.test/api/v1/env-kit/keys/APP_NAME

# Write one; the engine commits it atomically, with a backup and an audit entry
curl -X PUT -H "Authorization: Bearer $SANCTUM_TOKEN" -H "Accept: application/json" \
     -H "Content-Type: application/json" -d '{"value":"smtp.acme.test"}' \
     https://acme.test/api/v1/env-kit/keys/MAIL_HOST
```

Route names are `laranail-env-kit-webui.keys.*` and `laranail-env-kit-webui.panel`, the API
limiter is `laranail-env-kit-webui.api`, the Livewire panel is `laranail-env-kit-webui.panel`,
and the Filament page slug is `laranail-env-kit-webui`. The older bare names (`env-kit.*`
routes, the `env-kit` limiter, the `env-kit-panel` component and the `env-kit` page slug) are
deprecated aliases that still work, each announcing its replacement once.

The full walkthrough is in [JSON API](docs/api.md); everything else is in the [documentation index](#documentation).

## <a name="documentation"></a>Documentation

The hosted docs live at <https://opensource.simtabi.com/documentation/laranail/env-kit-webui/>.

### Guides

- [Installation](docs/installation.md) — requirements, the Composer repositories, the publish tag, every config key and the gates.
- [Getting started](docs/getting-started.md) — why it ships off and answers 404, switching it on for one environment, and what it serves.
- [Configuration](docs/configuration.md) — every key, its default, and what each lock refuses.
- [Security](docs/security.md) — every layer in order, and what each one refuses.
- [Architecture](docs/architecture.md) — how the surfaces compose, and what this package deliberately does not hold.
- [Release](docs/release.md) — the single moving tag, the Composer cache that hides a tag move, and the gates.

### Reference

- [API](docs/api.md) — request and response shapes for all five JSON endpoints.
- [Themes](docs/themes.md) — the bundled adapters and the CSS the host must already serve.

## Contributing & security

Issues and PRs are welcome — see [CONTRIBUTING.md](CONTRIBUTING.md); general questions go to
opensource@simtabi.com. Report vulnerabilities per [SECURITY.md](SECURITY.md)
(security@simtabi.com); participation follows the [Code of Conduct](CODE_OF_CONDUCT.md).

## License

MIT © Simtabi LLC. See [LICENSE](LICENSE).
