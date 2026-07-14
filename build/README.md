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
- **Out**: `scripts/` (ops + dev/test harnesses), `runs/`, `tools/`, `docs/`,
  factory policy files, agent configs, deploy scripts, debug/minimal
  activation-troubleshooting variants (`autonomous-content-bot-debug.php`,
  `autonomous-content-bot-minimal.php`, `acb-error-detector.php`,
  `check-requirements.php`, `publish_content.php`), `.env*`, `.qa/`,
  `.wp-env.json`, release zips/checksums.

### Recorded exception (deferred to the de-Fresco slice)

The following customer-flavored **classes remain in the manifests**.
Independent verification (ACBP-S1 V4/D1) established their exact load
status — corrected here from the original over-broad "all unconditionally
required" claim:

- hard loader requires (removal breaks activation):
  `includes/customers/class-acb-fresco-month1-content.php`
  (`autonomous-content-bot.php:270`) and
  `acb-site-connector/includes/class-fresco-articles-presentation.php`
  (`acb-site-connector.php:24`);
- soft dependency via `class_exists()`
  (`class-acb-customer-article-generator.php:50-52`):
  `includes/customers/class-acb-fresco-premium-content-method.php`;
- shipped but referenced by NO shipped file:
  `includes/customers/class-acb-fresco-premium-quality-gate.php` —
  first candidate to leave the manifest in the de-Fresco slice.
All four are scheduled for extraction/config-driven replacement in the
de-Fresco slice.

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
