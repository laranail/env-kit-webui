# Getting started

The panel ships **off**, and a request to it answers `404` until you switch it on. This page is the
shortest safe path from installed to serving, and what each gate in front of it is for.

## It is off, and a 404 is deliberate

`enabled` defaults to `false`, and a disabled panel answers **404 rather than 403**. That is a
decision, not an oversight: a 403 confirms the route exists, which tells an unauthenticated visitor
that this application has an environment editor in it. Nothing is registered until you opt in.

```php
// config/laranail/env-kit-webui.php
'enabled' => env('ENV_KIT_WEBUI_ENABLED', false),
```

## Switch it on for one environment

```bash
php artisan vendor:publish --tag=laranail::env-kit-webui-config
```

```dotenv
ENV_KIT_WEBUI_ENABLED=true
```

Then set the gate, because `enabled` alone is not authorization. **`gate` ships as `null`** — the
package defines no ability for you, so the name is yours to choose and yours to define:

```php
// config/laranail/env-kit-webui.php
'gate'  => 'env-kit.view',   // any ability name you like
'route' => [
    'prefix'         => 'api/v1/env-kit',   // the JSON API
    'middleware'     => ['api', 'auth:sanctum'],
    'web_prefix'     => 'env-kit',          // the HTML panel, a separate group
    'web_middleware' => ['web', 'auth'],
],
```

```php
// a service provider of your own
Gate::define('env-kit.view', fn ($user) => $user->isPlatformOwner());
```

The API and the panel are **two route groups with two prefixes and two middleware stacks**, which is
easy to miss: `prefix`/`middleware` configure the JSON API, and `web_prefix`/`web_middleware`
configure the HTML panel. Setting only the first leaves the panel on its own defaults.

Every key is described in [Configuration](configuration.md).

## What it serves

One HTML panel and five JSON endpoints:

| Method | Path | Name |
|---|---|---|
| `GET` | `/` | `laranail-env-kit-webui.panel` |
| `GET` | `keys` | `…keys.index` |
| `GET` | `keys/{key}` | `…keys.show` |
| `POST` | `keys` | `…keys.store` |
| `PUT` / `PATCH` | `keys/{key}` | `…keys.update` |
| `DELETE` | `keys/{key}` | `…keys.destroy` |

The HTML panel is **read-only** — writes there go through the JSON endpoints. The bundled Livewire
panel is the editable surface: filter by key, edit a value, create a key, delete one behind a
confirmation, reveal a secret where the config permits it, and browse and restore a backup.

Every one of those drives the engine, so each inherits its atomic write, its guards and its audit
entry. The panel holds no copy of the key policy: it offers the control for every key and shows the
engine's refusal inline, because a second copy of "which keys are writable" is one that can
disagree with the copy that decides.

## The gates in front of it

Each is independent, and each fails closed. They are prepended, so host configuration cannot drop
them.

| Gate | What it does |
|---|---|
| `enabled` | Off by default; a disabled panel is a 404 |
| `route.middleware` | Your auth stack decides who is even routed |
| `gate` | A Laravel gate ability, checked per request |
| `access` | An IP allowlist and a time window, both failing closed |
| `throttle` | A named rate limiter |
| `reveal_secrets` | `false` masks secret-shaped values in every response |

An optional shared secret sits alongside them: with one configured, a request must carry the
`X-EnvKit-Token` header, compared in constant time.

**Four** response headers are added on the way out — `X-Frame-Options: DENY`,
`Content-Security-Policy: frame-ancestors 'none'`, `X-Content-Type-Options: nosniff` and
`X-Robots-Tag: noindex, nofollow` — so the panel cannot be framed and will not be indexed.

The engine's own protections still apply underneath: `protected_keys` is refused here exactly as it
is on the CLI, and so is a write in production.

## Verify it

```bash
php artisan route:list --name=laranail-env-kit-webui
php artisan laranail::env-kit.doctor
```

A panel that is on but ungated is the failure worth checking for by hand: sign out and request the
prefix, and confirm you are redirected or refused rather than served.

## Where to go next

- [Installation](installation.md) — requirements, repositories, the publish tag and the gates.
- [API](api.md) — request and response shapes for all five endpoints.
- [Security](security.md) — every layer, in order, and what each refuses.
- [Themes](themes.md) — the bundled adapters and the CSS they expect you to ship.
- [Architecture](architecture.md) — how the surfaces compose, and what this package deliberately does not hold.

---

[← Docs index](../README.md#documentation)
