# Release

This package follows the laranail single moving tag, and is released by the owner.

## Versioning

One tag, `v0.1.0`, moved on each change, with `extra.branch-alias.dev-main` set to `0.1.x-dev`.
Consumers require `laranail/env-kit-webui ^0.1`, which is the only constraint that resolves while the
package is pre-stable.

Requirements: PHP `^8.4.1 || ^8.5`, and `laranail/env-kit ^0.1` plus
`laranail/package-tools ^0.1.10`.

## The cache that makes a moved tag invisible

Composer caches a dist archive per package **reference**, and a moved tag keeps the same name. So
`composer update` can report success, resolve `v0.1.0`, and unpack the archive it cached the first
time — with none of the change in it, and no error.

After a tag move, consumers run:

```bash
composer clear-cache && composer update laranail/env-kit-webui
```

Verify by grepping for something the change added under `vendor/`, not by reading the tag.

## Cutting one

1. Land the change on `main` through a pull request, with CI green.
2. Move `v0.1.0` to the merged commit. **Land the branch first** — a branch ruleset does not cover
   tags, so moving the tag before the merge leaves it on a commit that is on no branch.
3. Check the remote tag dereferences to the new commit:

```bash
git ls-remote origin 'refs/tags/v0.1.0^{}'
```

Ask for `^{}` and fall back to the plain ref: an annotated tag's plain ref returns the tag object,
never a commit, so a naive comparison reports a current tag as stale.

## The gates a release must pass

```bash
composer lint    # laranail-pint --test, then phpstan analyse
composer test    # pest
```

CI runs the same three binaries directly on every pull request. One machine has one PHP, so say
which leg ran: the matrix covers 8.4 and 8.5.

## CHANGELOG

Entries accumulate under `[Unreleased]` and are moved to a version heading when a release is cut.
A release's notes come from its own section, so the section has to exist before the tag moves.

---

[← Docs index](../README.md#documentation)
