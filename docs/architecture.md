# Architecture

A thin presentation layer over `laranail/env-kit`: it adds surfaces and access control, and holds no
state of its own.

## What this package does not have

No migrations, no models and no tables. Nothing about a key, a value or an edit is stored here — the
engine owns the file, the backups and the audit log. That is why the package can be switched off
with a config flag and leave nothing behind.

It also ships no `package.json` and no build step. Theme adapters emit CSS **class strings** only,
so the host application must already serve the framework those classes belong to.

## The surfaces

| Surface | What it is |
|---|---|
| JSON API | Five endpoints over `EnvController` |
| HTML panel | One read-only page over `PanelController` |
| Livewire panel | `EnvKitPanelComponent`: filter, edit, create, delete, reveal, backups |
| Filament page | A wrapper around the Livewire panel |
| Nova tool | A sidebar link |

All of them resolve the same bound `EnvKit` instance, so a protection configured once holds on every
surface. The Livewire panel is the editable rendered surface; the HTML panel stays read-only on
purpose, so a GET can never mutate.

## Why access control is prepended, not appended

The middleware stack is built by the package and **prepended** to whatever the host configures, so a
host that replaces `route.middleware` cannot accidentally drop the gate, the allowlist or the
throttle. Each layer fails closed: an unparseable time window refuses rather than allows, and an
empty allowlist with allowlisting on refuses every address.

The ordering matters more than the list. `enabled` is checked before routing, so a disabled panel
has no route to probe; the gate is checked before the controller, so an unauthorized request never
reaches code that can read a value; and redaction happens on the way out, so a value the actor may
not see cannot leak through an error path.

`EnvKitSecurityHeaders` then sets four headers — `X-Frame-Options`, `Content-Security-Policy`,
`X-Content-Type-Options` and `X-Robots-Tag` — and `RequireEnvKitWebUIToken` compares an optional
`X-EnvKit-Token` request header in constant time.

## Route names are vendor-scoped, with deprecated aliases

Names are `laranail-env-kit-webui.*`. The bare `env-kit.keys.*` names they replaced still resolve
through `route()` as deprecated aliases, registered by the service provider, so an application built
against the old names keeps working. Prefer the scoped names in new code.

## Why there is no cache

A read goes to the engine, which reads the file. Caching a `.env` would mean serving a value the
file no longer holds — the one thing an environment editor must never do. The file is small and the
audience is one administrator, so there is nothing to win.

---

[← Docs index](../README.md#documentation)
