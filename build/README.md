# Release build tooling

Product-owned, self-contained release tooling for the two shipped plugins:

| Artifact | Manifest | Source of version |
|---|---|---|
| `autonomous-content-bot-<ver>.zip` (parent plugin) | `build/manifest-parent.txt` | `Version:` header of `autonomous-content-bot.php` |
| `acb-site-connector-<ver>.zip` (customer-site connector) | `build/manifest-connector.txt` | `Version:` header of `acb-site-connector/acb-site-connector.php` |

## Usage

```sh
build/build-release.sh            # refuses on a dirty working tree
build/build-release.sh --allow-dirty-audited "<reason>"   # audited override
build/verify-release.sh           # full verification incl. double-build reproducibility
```

Output goes to `build/dist/` (gitignored): both zips plus `.sha256` sidecars.

## Guarantees

- Content comes exclusively from the **committed** tree (`git archive HEAD`)
  and exclusively from the manifests. `.env*`, credentials, and any
  non-manifest file can never enter an artifact.
- Byte-reproducible: normalized mtimes (HEAD commit timestamp), sorted
  entries, `zip -X`, `TZ=UTC`. Two consecutive builds are byte-identical;
  `verify-release.sh` enforces this.
- `verify-release.sh` asserts exact bidirectional zip↔manifest match, zero
  factory/ops/debug/customer-ops paths, zero secret-shaped strings, and
  lints every shipped `.php` when `php` is available.

## Manifest policy

Manifests list repo-relative paths, one per line, sorted (`LC_ALL=C`).
Product runtime code only:

- **In**: plugin loader(s), `includes/**`, `assets/**`, connector plugin tree.
- **Out**: `scripts/` (ops + dev/test harnesses), `tests/` (product php-cli
  compat harness), `runs/`, `tools/`, `docs/`,
  factory policy files, agent configs, deploy scripts, debug/minimal
  activation-troubleshooting variants (`autonomous-content-bot-debug.php`,
  `autonomous-content-bot-minimal.php`,
  `check-requirements.php`, `publish_content.php`), `.env*`, `.qa/`,
  `.wp-env.json`, release zips/checksums.
- Correction (ACBP-S2b, per ACBP-S2 verification W4): `acb-error-detector.php`
  is **In** — the S1 manifest miscategorized it as a debug variant, but the
  main loader hard-requires it (`autonomous-content-bot.php:160`); it is
  loader-required product runtime code, and its omission made the S1/S2
  parent zips fatal on install. `verify-release.sh` now enforces runtime
  require resolution to prevent recurrence.

### Recorded exception (updated by the de-Fresco load-path slice, ACBP-S2)

Three customer-flavored classes still ship, but are now **load-gated by
the customer-module registry** (no unconditional customer requires remain
in either loader):

- `includes/customers/class-acb-fresco-month1-content.php` — loads only
  when the `fresco` module is enabled in the `acb_customer_modules`
  option (registry: `includes/class-acb-customer-modules.php`,
  definitions: `includes/customers/customer-module-definitions.php`);
- `acb-site-connector/includes/class-fresco-articles-presentation.php` —
  loads only when enabled in `acb_connector_customer_modules`
  (registry: `class-acb-connector-customer-modules.php`);
- `includes/customers/class-acb-fresco-premium-content-method.php` —
  optional class, loaded on demand through the registry only when the
  module is enabled; `class_exists()` remains the guard at the call site
  (`class-acb-customer-article-generator.php`).

A one-time idempotent migration (audit options
`acb_customer_modules_migrated` / `acb_connector_customer_modules_migrated`)
auto-enables the module set on installs where current Fresco usage is
detected (parent: customer record 6 with site_url host `fresco.cafe`;
connector: `home_url()` host is `fresco.cafe`/`www.fresco.cafe`) and seeds
the site-guard pins option `acb_customer_site_pins`. Fresh installs get no
modules enabled and ship zero active customer configuration.

`includes/customers/class-acb-fresco-premium-quality-gate.php` (referenced
by no shipped file, per ACBP-S1 V4/D1) has been **removed from the parent
manifest** and no longer ships. Physical extraction of the remaining gated
classes to a separate customer-pack artifact is ACBP-S3. Customer-name
strings inside gated class bodies and generated-content classes
(`includes/content/class-acb-premium-content-method.php`,
`class-acb-premium-content-quality-gate.php`, admin portal heading) remain
pending the content-sweep slice.

## OPEN_QUESTIONS

Ambiguous items excluded from the manifests pending an operator/product
decision:

1. `CHANGELOG.md`, `INSTALLATION_GUIDE.md`, `UPGRADE_GUIDE.md`,
   `TROUBLESHOOTING.md` — customarily shipped in plugin zips, but all are
   stale (v1.x/2.1.0 era) and would misdescribe the artifact. Excluded
   until the documentation refresh slice; revisit then.
2. No `readme.txt` (WordPress.org convention) exists; whether to add one is
   a product decision outside this slice (no content edits allowed here).
3. `uninstall.php` does not exist; packaging cannot invent it (same rule).
4. `scripts/build-connector-wp-zip.sh` is the legacy connector zip builder,
   superseded by `build/build-release.sh`; it remains in the repo (this
   slice deletes nothing) but should be retired when deploy flow moves to
   the canonical artifacts.
5. Plugin `Version:` headers are frozen at 2.1.0 / 1.2.1 while substantial
   code has landed since; artifact names inherit those versions until a
   version-bump slice is authorized (no content edits allowed here).
