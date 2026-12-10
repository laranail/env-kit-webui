# Configuration

Every key in `config/laranail/env-kit-webui.php`, what it defaults to, and what it refuses. Publish
the file with:

```bash
php artisan vendor:publish --tag=laranail::env-kit-webui-config
```

The package reads `config('laranail.env-kit-webui.*')`. It registers under that namespace and reads
it there — a package that registers one key and reads another runs on its defaults for ever and
reports nothing, which is a defect this family has shipped before.

## The whole file at a glance

| Key | Default | What it does |
|---|---|---|
| `enabled` | `false` | Nothing is registered until this is on. A disabled panel is a **404** |
| `route.prefix` | `api/v1/env-kit` | The JSON API's prefix |
| `route.middleware` | `['api', 'auth:sanctum']` | The JSON API's stack |
| `route.web_prefix` | `env-kit` | The HTML panel's prefix |
| `route.web_middleware` | `['web', 'auth']` | The HTML panel's stack |
| `gate` | `null` | A Gate ability checked on every surface, in addition to `enabled` |
| `access.allowed_ips` | `[]` | IPv4/IPv6/CIDR allowlist; `[]` allows any address |
| `access.token` | `env('ENV_KIT_WEBUI_TOKEN')` | Shared secret in `X-EnvKit-Token`, compared in constant time (API only) |
| `access.schedule.*` | all empty | A time window; all empty means always open |
| `access.log_channel` | `null` | Where denials are logged; `null` is the default channel |
| `throttle.enabled` | `true` | The named limiter `laranail-env-kit-webui.api` |
| `throttle.per_minute` | `30` | Requests a minute |
| `reveal_secrets` | `false` | Whether a secret-shaped value may ever be unmasked |
| `theme` | `unstyled` | `unstyled`, `tailwind`, `bootstrap`, `filament` or `nova` |
| `dark_mode` | `light` | `light` or `dark`; themes ship both sets of classes |

## `enabled`, and why a disabled panel is a 404

```php
'enabled' => env('ENV_KIT_WEBUI_ENABLED', false),
```

A 403 would tell an unauthenticated visitor that this application has an environment editor in it. A
404 tells them nothing. Nothing is registered while this is off, so there is no route to probe.

## The two route groups

The JSON API and the HTML panel are configured **separately**, and setting only `prefix` and
`middleware` leaves the panel on its own defaults:

```php
'route' => [
    'prefix'         => 'api/v1/env-kit',
    'middleware'     => ['api', 'auth:sanctum'],
    'web_prefix'     => 'env-kit',
    'web_middleware' => ['web', 'auth'],
],
```

The package **prepends** its own access middleware to whichever stack you configure, so replacing
these lists cannot drop the gate, the allowlist or the throttle.

## `gate` ships as `null`

```php
'gate' => null,
```

The package defines no ability, so the name is yours to choose and yours to define. `enabled` is not
authorization — it is a master switch.

```php
Gate::define('env-kit.view', fn ($user) => $user->isPlatformOwner());
```

With `gate` left `null` you are relying entirely on `route.middleware` and
`route.web_middleware`. That is a decision, not a default to inherit by accident.

## `access`: three independent locks, each failing closed

```php
'access' => [
    'allowed_ips' => ['203.0.113.4', '198.51.100.0/24'],
    'token'       => env('ENV_KIT_WEBUI_TOKEN'),
    'schedule'    => ['days' => ['Mon', 'Tue'], 'start' => '09:00', 'end' => '17:00'],
],
```

- **`allowed_ips`** — empty allows any address. **Behind a proxy you must configure Laravel's
  trusted proxies**, or every request appears to come from the proxy and the allowlist matches it
  rather than the visitor.
- **`token`** — required in `X-EnvKit-Token` on the API, compared in constant time. `null` or `''`
  turns the check off.
- **`schedule`** — `days` takes ISO numbers 1–7 or names; `start`/`end` are `HH:MM` and understand
  an overnight window; `from`/`until` are absolute datetimes. **An unparseable window refuses**
  rather than opening, which is the right way round for a lock.

## `reveal_secrets` is the authority on unmasking

```php
'reveal_secrets' => false,
```

False masks secret-shaped values everywhere — API responses, the HTML panel and the Livewire panel —
and the panel's reveal control is absent, not merely disabled.

True does **not** mean "print every secret in the list". It means unmasking is *permitted*: the
Livewire panel still masks by default and reveals one key at a time on request, so a shoulder-read of
an open panel does not hand over every credential at once. Which keys count as secret-shaped comes
from the engine's `hidden_keys`, so the two surfaces mask the same set.

`protected_keys` is a different tier and belongs to the engine: those keys are never writable,
through any surface, and no setting here relaxes that.

## `theme` and `dark_mode`

```php
'theme'     => 'tailwind',
'dark_mode' => 'dark',
```

Adapters emit CSS **class strings** only. The package ships no `package.json` and no build step, so
the host application must already serve the framework those classes belong to — picking `tailwind`
in an application with no Tailwind build renders an unstyled page, correctly.

## Verifying what is live

```bash
php artisan route:list --name=laranail-env-kit-webui
php artisan laranail::env-kit.doctor
```

Read the booted application rather than the file: a published config that the package never reads
looks identical to one it does.

---

[← Docs index](../README.md#documentation)
