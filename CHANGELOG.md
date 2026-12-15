# Changelog

All notable changes to `laranail/env-kit-webui` are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.2.0] - 2026-12-15

### Changed -- `laravel/framework` floor raised to 13.46

- `laravel/framework` now requires `^13.46`. Releases from 13.0.0 to 13.45.x are named by security
  advisories published on 2026-11-17, 2026-11-24, 2026-12-02 and 2026-12-09, and Composer's security
  blocking refuses them, so no installation could resolve to them anyway; the constraint now says so.

### Added

- **The Livewire panel is now an editable surface rather than an edit-one-value one.** It gained a
  key filter, key creation, deletion behind a confirmation, per-key secret reveal where the config
  permits it, and backup browse and restore. Every one of them drives the headless engine, so each
  inherits its atomic write, its guards and its audit entry.
- **`docs/configuration.md`** — every config key, its shipped default, and what each lock refuses,
  read off the config file and the middleware rather than off its comments.
- **A guard for the publish tag the docs print.** `laranail::env-kit-webui-config` was asserted
  nowhere, and a tag that is not registered publishes nothing while reporting success. The test
  drives a control tag that cannot exist, so a passing assertion means something.

- **`composer test` and `composer analyse`, and `composer lint` now runs both Pint and PHPStan.**
  CI already ran `laranail-pint --test`, `phpstan analyse` and `pest` as three direct binary calls,
  but only Pint was reachable through a script — so `composer lint` passed locally while saying
  nothing about static analysis, and there was no way to run the suite through Composer at all. The
  local gates now match what CI runs. PHPStan was already clean when wired in (`[OK] No errors`),
  and the suite is 77 passed / 1 skipped.
- **`docs/getting-started.md`, `docs/architecture.md` and `docs/release.md`**, three of the four
  pages the docs standard requires as a minimum. Getting started leads with the fact that the panel
  ships off and answers 404 rather than 403, and that `gate` ships as `null` so the ability is the
  host's to name and define.
- **The README's `Documentation` section is now grouped `### Guides` / `### Reference` lists**, as
  the laranail standard requires, in place of a single hosted-docs link.

- `Support\RegisteredNames`, holding the vendor-scoped route-name prefix and limiter name, and
  `tests/Feature/NamingConventionTest.php`, which reads the live router, `RateLimiter`, Artisan
  kernel and middleware-alias map and fails on any bare route name, limiter, command or alias this
  package owns.
- `Support\DeprecationNotices`, which announces a deprecated Livewire name or Filament slug once
  per process with `E_USER_DEPRECATED`, and `Adapters\Filament\RedirectLegacySlug`, which answers
  the page's old URL.
- `RegisteredNames` constants for the view and translation namespaces, the Livewire panel name and
  the Filament slug, with their deprecated predecessors.

### Changed

- **The panel masks a secret even when `reveal_secrets` is on, and reveals one key at a time.**
  Previously that setting printed every secret in the list at once. The setting still decides
  whether unmasking is possible at all — with it off there is no reveal control, not a disabled one —
  but an open panel no longer hands over every credential in one glance. This is a behaviour change
  to the Livewire panel only; the API is untouched.
- **The key filter matches keys and never values**, so the box cannot be used to confirm a masked
  secret one guess at a time. There is a test that fails if it ever matches a value.
- Delete and restore are two-step, and act only on the exact key or backup that was confirmed, so a
  stale or forged click cannot remove a different one.

- **Test credentials are generated at run time.** Secrets and tokens in the tests come from
  `TestCredentials` instead of literals, which secret scanning reported as leaks. A guard test
  fails on any literal left behind. The `laranail/package-tools` floor is now `^0.1.10`, which
  adds a second check: every purpose passed to `TestCredentials` must be a single plain lowercase
  word, because secret scanning reads a compound purpose as the password itself.
- `laravel/framework ^13.0` is now declared in `require`. `src/` uses `FormRequest` from `Illuminate\Foundation`, which no `illuminate/*` component ships, so the dependency only arrived through the host application.
- **Route names are vendor-scoped.** `env-kit.keys.{index,show,store,update,destroy}` and
  `env-kit.panel` are now registered as `laranail-env-kit-webui.keys.*` and
  `laranail-env-kit-webui.panel`. `env-kit.*` is also the engine's (`laranail/env-kit`) own
  namespace, so the bare names were a collision waiting to happen.
- **The API rate limiter is vendor-scoped.** The routes now use `throttle:laranail-env-kit-webui.api`
  instead of `throttle:env-kit`. The limit and its bucket key are unchanged.
- The deprecated bare route names are served by `laranail/package-tools`' shared
  `BareRouteNameAliases` (declared with `$package->hasDeprecatedRouteNames()`), replacing the
  provider's own resolver. Behaviour is unchanged: one logged warning per name, chained to any
  resolver registered earlier, never shadowing a host route. The warning now reads "the route name
  [...] is deprecated and will stop resolving no earlier than the next minor after 0.1; use
  [...]". Requires `laranail/package-tools ^0.1.3`.
- **The Livewire panel is vendor-scoped:** `laranail-env-kit-webui.panel`, which the Filament page
  now embeds.
- **The Filament page slug is vendor-scoped:** `laranail-env-kit-webui`, so the page is served at
  `{panel}/laranail-env-kit-webui` under the route name
  `filament.{panel}.pages.laranail-env-kit-webui`.
- Views and translations are registered under `laranail/env-kit-webui::` as well as
  `laranail-env-kit-webui::`, over the same paths. The package's own view calls use the slash
  form; its translation calls stay on the hyphen form, which is where a host's overrides in
  `lang/vendor/laranail-env-kit-webui/` are read from.
- `NamingConventionTest` runs on package-tools' `AssertsRegisteredNames`, and also covers the
  Livewire component, the view and translation namespaces and the Filament slug.

### Deprecated

- The bare route names `env-kit.keys.*` and `env-kit.panel`. They still resolve through `route()`
  via `URL::resolveMissingNamedRoutesUsing()` (chained to any resolver already registered) and log
  a warning naming the replacement. `Route::has()` and `routeIs()` do not consult that hook; use
  the scoped names there. Earliest removal: the next minor after 0.1.
- The bare `env-kit` rate limiter. It is still registered, delegates to the same limit, and logs a
  warning naming `laranail-env-kit-webui.api`. Earliest removal: the next minor after 0.1.
- The Livewire name `env-kit-panel`. It is still registered for the same component; mounting it
  raises one `E_USER_DEPRECATED` naming `laranail-env-kit-webui.panel`. Earliest removal: the
  next minor after 0.1.
- The Filament page slug `env-kit`. `{panel}/env-kit` redirects to the page, keeping the query
  string, under the page's old route name `filament.{panel}.pages.env-kit`, and raises one
  `E_USER_DEPRECATED`. Earliest removal: the next minor after 0.1.

### Fixed

- **`docs/getting-started.md` conflated the two route groups.** `prefix`/`middleware` configure the
  JSON API and `web_prefix`/`web_middleware` configure the HTML panel; the example mixed the API
  prefix with the panel's middleware, which would have left the panel on its defaults.
- Two statements written for the previous release became false with this one and are corrected:
  getting-started said the panel "edits one existing value" and that adding and deleting from a
  rendered UI "is not implemented", and architecture said no surface could add or delete from a
  rendered UI.

- **`docs/installation.md` described a Composer layout this package does not use.** It said
  `composer.json` declares a `path` repository to `../headless`; it declares **VCS** repositories
  for `laranail/env-kit`, `laranail/console` and `laranail/package-tools` and switches Packagist off
  for `laranail/*`. The page now shows the real block, gives the `composer config` line for working
  against a local checkout, and warns that a moved `v0.1.0` can be served from the Composer cache.
- **Two measurements in the new pages corrected against the source rather than against notes.** The
  response headers are **four** (`X-Frame-Options`, `Content-Security-Policy`,
  `X-Content-Type-Options`, `X-Robots-Tag`), not six; and the default route prefix is
  `api/v1/env-kit`, not `env-kit`.

- The deprecated-name warnings fired on every resolution, so a page with N links to a bare
  `env-kit.*` route name logged N lines per request, and the bare `env-kit` limiter logged once per
  throttled request for the life of an Octane or queue worker. Each deprecated name now warns once
  for the life of the booted application.
- The suite configured the engine through the bare `env-kit.*` keys (`path`, `backup_path`,
  `audit.enabled`, `auto_backup`, `hidden_keys`, `editable_keys`, `schema`,
  `limits.max_value_length`). `laranail/env-kit` now reads its configuration only at
  `laranail.env-kit.*`, so against a fresh resolve every one of those overrides was ignored and 13
  tests ran against the defaults: no temp `.env`, no schema, no allowlist. The tests, and the
  `docs/api.md` mention of the schema key, now use `laranail.env-kit.*`. No runtime code read the
  bare keys.

## [0.1.0] - 2026-07-11

### Fixed

- **The shipped configuration was inert, so the Web UI could never be switched on.**
  The provider registers the block at `laranail.env-kit-webui` (`->name('laranail/env-kit-webui')`
  plus `->hasConfigFile('env-kit-webui')`), but all eighteen read sites asked for the bare
  `env-kit-webui.*`. In an application every one of them resolved to nothing and fell back to its
  inline default.

  The panel is gated by `abort_unless(PanelAccess::enabled(), 404)`, and `enabled()` read the inert
  key with a `false` default — so every route answered 404 no matter what was configured. This
  fails closed, so it was an outage rather than an exposure, but the lockdown controls beside it
  were equally inert: `access.token`, `access.allowed_ips`, `access.schedule`, `gate` and
  `throttle`. `RequireEnvKitWebUIToken` no-ops when it reads no token, so a configured shared
  secret was not merely ignored — the gate was off.

  The `ConfigPresentCheck` in `Doctor\Checks` — the one thing positioned to catch this — was itself
  asserting the bare key, and is corrected to the registered one.

  Nothing errored, and the suite could not see it: the test harness sets the bare keys itself, which
  created the very tree the package was reading, so both sides moved together and stayed green.

  **Breaking for anyone who worked around this by setting the bare key.** Configuration now reads
  from `laranail.env-kit-webui.*`; the file publishes to `config/laranail/env-kit-webui.php`.
  `hasConfigFile('env-kit-webui')` is an id, not a key, and is unchanged.

### Added

- `tests/Feature/ConfigContractTest.php` — asserts every shipped key resolves under the registered
  name, that no source file reads a bare one again, and behaviourally that the panel can be enabled
  through configuration and that a configured shared-secret token is actually enforced.

Initial public release.

[Unreleased]: https://github.com/laranail/env-kit-webui/compare/v0.2.0...HEAD
[0.2.0]: https://github.com/laranail/env-kit-webui/compare/v0.1.0...v0.2.0
