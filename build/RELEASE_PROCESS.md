# Release process

The actual, repeatable steps for shipping the four artifacts, using the
tooling that exists in this repo today. See `build/RELEASE_POLICY.md`
for the versioning rules referenced below and `build/README.md` for the
tooling's guarantees (manifest match, secret scan, reproducibility,
customer-string hard gate, require-resolution).

## Steps

1. **Decide the version bump(s)**, per `build/RELEASE_POLICY.md`
   (Rule 1: parent+connector move together on shared-contract changes;
   Rule 2: packs are independent but declare a product/connector floor).

2. **Bump `Version:` headers** in the plugin(s) being released:
   - `autonomous-content-bot.php` (`ACB_VERSION` constant on the same
     line as the header).
   - `acb-site-connector/acb-site-connector.php` (`ACB_CONNECTOR_VERSION`
     constant on the same line as the header).
   - `acb-customer-pack-fresco/acb-customer-pack-fresco.php` and/or
     `acb-connector-pack-fresco/acb-connector-pack-fresco.php`, if the
     pack itself is the thing being released. If a pack's declared
     `Requires Product Version:` / `Requires Connector Version:` floor
     needs to move forward (Rule 2), bump it in the same commit.
   This is metadata only — confirm before bumping that nothing in the
   codebase reads its own `Version:`/`ACB_VERSION`/`ACB_CONNECTOR_VERSION`
   for conditional/functional branching (asset cache-busting via
   `wp_enqueue_style`/`wp_enqueue_script` is fine; branching on "my own
   version" is not, and would make a bump a behavior change requiring
   its own review).

3. **Update `CHANGELOG.md`**: add a new dated section above the previous
   top entry, in the existing format (`## Version X.Y.Z - YYYY-MM-DD`),
   describing what actually shipped. Derive entries from git history —
   no invented dates or claims.

4. **Build**: `build/build-release.sh`. Refuses to run on a dirty
   working tree (produces artifacts strictly from the committed `HEAD`
   tree via `git archive`); use `--allow-dirty-audited "<reason>"` only
   for an explicitly audited exception, never for a real release. Output
   lands in `build/dist/` (gitignored): four version-named zips plus
   `.sha256` sidecars.

5. **Verify**: `build/verify-release.sh`. All gates must pass:
   zip↔manifest exact match, zero factory/ops/debug/customer-ops paths,
   zero secret-shaped strings, `php -l` on every shipped file, the
   PRODUCT-zip customer-string hard gate, runtime require-resolution,
   the pack compatibility-floor warning check (see below — warns, does
   not fail), and double-build byte-reproducibility (two independent
   rebuilds plus the `build/dist/` copy all hash-identical). A `VERIFY
   FAILED` here means the release is not shippable; a `WARN` line from
   the compatibility check is an authoring signal, not a blocker — read
   it, and fix the declared floor if it's wrong, but it does not stop
   the process by itself.

6. **Tag**: once verify is green, tag the commit. This slice documents
   the step; it does not execute it — tagging is a
   `push_authorization`/`deployment_authorization` decision reserved for
   the operator (`governance/policies/approval_policy.json` in the
   factory harness), out of scope for a builder session. The convention
   already in use in this repo's tag history (`v2.1.0`, `v2.1.1`,
   `fresco-lighthouse-v1.1`) is a `v<parent-version>` tag for
   parent-plugin releases; extend the same convention per-artifact if
   the connector or a pack is tagged independently
   (e.g. `connector-v1.3.0`, `pack-fresco-v1.0.0`).

7. **Publish**: the artifact set for a release is the `build/dist/`
   zip(s) plus their `.sha256` sidecar(s) — that pairing *is* the
   provenance record (byte-identical rebuild from a known commit,
   content restricted to the manifest, secret-scanned, customer-string
   gated for the product zips). Publish exactly those files; do not
   hand-edit or repackage them.

## Superseded artifact conventions (historical — not deleted)

Four ad hoc conventions predate `build/build-release.sh` (landed
ACBP-S1, commit `30e4581`) and are **superseded, not authoritative**.
Nothing in these locations is deleted by this slice or should be treated
as a current release; they remain in the repo/history as-is for
provenance/archaeology:

1. **Root zips/patches** committed directly at the repo root during
   earlier ad hoc releases (see `ba5d32d`: "checksum records of
   previously shipped artifacts (root 2.1.0 SHA256, ...)"). Superseded
   by `build/dist/*.zip` + `.sha256`.
2. **`releases/`** — an earlier ad hoc release-staging directory
   convention. Superseded by `build/dist/`.
3. **`dist/`** (repo-root, distinct from `build/dist/`) — another
   earlier ad hoc output location. Superseded by `build/dist/`.
4. **Per-commit `build/*.tar.gz` / `build/*.sha256` via deploy scripts**
   — visible today as the `acbp-parent-<sha>.tar.gz` /
   `acbp-connector-<sha>.tar.gz` files already sitting in `build/`
   (commit-addressed tarballs produced by ad hoc deploy scripts, not by
   `build-release.sh`). Superseded by the version-addressed
   `build/dist/*.zip` produced from the manifests. The legacy
   `scripts/build-connector-wp-zip.sh` builder (noted as OPEN_QUESTION 4
   in `build/README.md`) falls in the same category: superseded, not
   deleted.

The only current, authoritative release process is steps 1-7 above.

## Compatibility-floor check (new in this slice)

`build/verify-release.sh` reads each pack's declared
`Requires Product Version:` (customer pack) or
`Requires Connector Version:` (connector pack) header line and compares
it against the actually-built parent/connector version using the same
`version_compare()` semantics as the rest of the codebase (see
`includes/customers/class-acb-remote-connector.php`). If a pack's
declared floor is *higher* than the product version in this build, the
check prints:

```
WARN [<pack label>] declared floor <X.Y.Z> is above the built <product|connector> version <A.B.C>
```

and does **not** fail the build. This is deliberately non-hard-fail
(per `build/RELEASE_POLICY.md` Rule 3): it is new authoring discipline,
not a safety/provenance gate like the customer-string check.
