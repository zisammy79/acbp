# Release build tooling

Product-owned, self-contained release tooling for the four shipped plugins
(two PRODUCT artifacts, two Fresco CUSTOMER PACK artifacts):

| Artifact | Manifest | Source of version |
|---|---|---|
| `autonomous-content-bot-<ver>.zip` (parent plugin, PRODUCT) | `build/manifest-parent.txt` | `Version:` header of `autonomous-content-bot.php` |
| `acb-site-connector-<ver>.zip` (customer-site connector, PRODUCT) | `build/manifest-connector.txt` | `Version:` header of `acb-site-connector/acb-site-connector.php` |
| `acb-customer-pack-fresco-<ver>.zip` (parent-side Fresco pack) | `build/manifest-pack-fresco.txt` | `Version:` header of `acb-customer-pack-fresco/acb-customer-pack-fresco.php` |
| `acb-connector-pack-fresco-<ver>.zip` (connector-side Fresco pack) | `build/manifest-connector-pack-fresco.txt` | `Version:` header of `acb-connector-pack-fresco/acb-connector-pack-fresco.php` |

## Usage

```sh
build/build-release.sh            # refuses on a dirty working tree
build/build-release.sh --allow-dirty-audited "<reason>"   # audited override
build/verify-release.sh           # full verification incl. double-build reproducibility
```

Output goes to `build/dist/` (gitignored): all four zips plus `.sha256` sidecars.

## Guarantees

- Content comes exclusively from the **committed** tree (`git archive HEAD`)
  and exclusively from the manifests. `.env*`, credentials, and any
  non-manifest file can never enter an artifact.
- Byte-reproducible: normalized mtimes (HEAD commit timestamp), sorted
  entries, `zip -X`, `TZ=UTC`. Two consecutive builds are byte-identical;
  `verify-release.sh` enforces this.
- `verify-release.sh` asserts, for all four artifacts: exact bidirectional
  zip↔manifest match, zero factory/ops/debug/customer-ops paths, zero
  secret-shaped strings, runtime require-resolution, reproducibility, and
  lints every shipped `.php` when `php` is available.
- **Customer-string hard gate (ACBP-S3)**: the two PRODUCT zips must
  contain zero case-insensitive `fresco`/`fresco.cafe` matches in entry
  names or file contents. The former allowlist exception is deleted. The
  pack zips are exempt from this single check only.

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

### Customer pack extraction (ACBP-S3) — no product exceptions remain

The ACBP-S2 "recorded exception" (three gated Fresco classes still
shipping inside the product zips) is resolved: all Fresco-specific code
and strings now live exclusively in the two customer pack artifacts.

- Parent pack `acb-customer-pack-fresco/`: month1 content, premium
  content method, premium quality gate (previously unshipped), research
  packet and section plan sources, campaign knowledge (data-only filter
  payloads), and the fresco module definitions. Registers itself purely
  through the `acb_customer_module_definitions` registry filter
  (`base_dir` + `files`/`optional_classes`/`provides`).
- Connector pack `acb-connector-pack-fresco/`: articles presentation +
  fresco module definitions, registered through
  `acb_connector_customer_module_definitions`.

The one-time idempotent migration lives in the pack DEFINITIONS now:
with the pack installed, detection/auto-enable/pin-seeding behave exactly
as in ACBP-S2 (parent: customer record 6 with site_url host fresco.cafe;
connector: `home_url()` host fresco.cafe/www.fresco.cafe; seeds
`acb_customer_site_pins`). A fresco-configured install WITHOUT the pack
surfaces the module as unavailable (options
`acb_customer_modules_unavailable` / `acb_connector_customer_modules_unavailable`)
and never fatals. Fresh installs get no modules enabled and ship zero
active customer configuration.

The PRODUCT zips are enforced customer-string-free by the hard gate in
`verify-release.sh` (check 7).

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
