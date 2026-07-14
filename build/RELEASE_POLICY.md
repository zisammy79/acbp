# Release versioning policy

Semantic versioning (`MAJOR.MINOR.PATCH`) applies independently to each of
the four shipped artifacts, with one cross-artifact coupling rule and one
compatibility-declaration rule.

## The four artifacts

| Artifact | Plugin header | Role |
|---|---|---|
| Autonomous Content Bot (parent) | `autonomous-content-bot.php` | PRODUCT — customer-site parent plugin |
| ACB Site Connector | `acb-site-connector/acb-site-connector.php` | PRODUCT — customer-site connector plugin |
| ACB Customer Pack — Fresco | `acb-customer-pack-fresco/acb-customer-pack-fresco.php` | CUSTOMER PACK — parent-side |
| ACB Connector Pack — Fresco | `acb-connector-pack-fresco/acb-connector-pack-fresco.php` | CUSTOMER PACK — connector-side |

## Rule 1 — parent + connector move together on shared-contract changes

The parent plugin and the Site Connector communicate over a shared
contract: the customer-module registry filters
(`acb_customer_module_definitions` / `acb_connector_customer_module_definitions`),
the pairing/API-key REST surface, and the minimum-connector-version gate
(`ACB_Remote_Connector::MIN_CONNECTOR_VERSION`, enforced by the parent
against the connector's self-reported `ACB_CONNECTOR_VERSION`).

Whenever a change alters that shared contract — a new registry filter
shape, a new REST field, a new pairing/version-gate rule — **both** the
parent and the connector bump together in the same release, even if only
one of the two files changed in that specific commit. This keeps the pair
readable as "these two versions were released, and are known to work
together" rather than requiring an operator to cross-reference commit
history to find a compatible connector for a given parent (or vice
versa).

Independent, contract-neutral changes (a UI-only fix, an admin-screen
addition, a bugfix confined to one artifact) do **not** require bumping
the other artifact — only shared-contract changes trigger the paired
bump.

Bump size (both artifacts, same cycle):

- **MAJOR**: the shared contract breaks backward compatibility — an
  older connector talking to a newer parent (or vice versa) would fail
  or behave incorrectly, with no migration path.
- **MINOR**: the shared contract gains capability but stays backward
  compatible — an older connector still works against a newer parent
  (graceful degradation is acceptable, e.g. a module reporting
  "unavailable" rather than fataling), or a migration absorbs the
  change transparently.
- **PATCH**: no contract change; internal fix or non-functional change
  confined to one artifact still gets a patch bump on that artifact
  alone (no pairing requirement).

### Rule 1a — before ANY connector version change, re-check the parent's floor

The parent hardcodes a **separate, second** version gate that Rule 1's
paired-bump discipline does not by itself protect:
`ACB_Remote_Connector::MIN_CONNECTOR_VERSION`
(`includes/customers/class-acb-remote-connector.php`). The parent
refuses to scan or publish through any connector whose self-reported
`ACB_CONNECTOR_VERSION` falls below this constant (HTTP 426). This is
independent of the pack-vs-product compatibility floors in Rule 2 below
— it is a **parent-vs-connector** check, hardcoded as a PHP constant,
not a declared header.

**Before setting a new connector `Version:`, always confirm:**
`new_connector_version >= ACB_Remote_Connector::MIN_CONNECTOR_VERSION`.
If a change intentionally *raises* `MIN_CONNECTOR_VERSION` itself (a
genuine Rule-1 shared-contract break), that is a MAJOR paired bump and
the new parent must ship together with a connector already at or above
the new floor — never raise the floor above the connector version being
released in the same cycle.

This is now machine-enforced: `build/verify-release.sh` check 9
compares the built `Version:` of `acb-site-connector.php` against
`MIN_CONNECTOR_VERSION` and **fails the build** (not a warning — unlike
Rule 2's pack floors, a connector build the parent would refuse to pair
with is a real defect, not an authoring hint) if the built connector
version is below the parent's own floor. This closes the gap identified
in ACBP-REL1 independent verification (finding Z2): a future connector
bump can no longer silently regress below the parent's hardcoded
minimum without the build itself catching it.

## Rule 2 — packs are independent, but each declares a floor

Customer pack versions (`acb-customer-pack-fresco`,
`acb-connector-pack-fresco`) are versioned independently of each other
and of the product artifact they attach to. A pack is customer-specific
integration content (module definitions, data-only filter payloads); its
release cadence has nothing to do with the parent/connector release
cadence.

Each pack **must** declare, in its own plugin header, the minimum
product-side version it is known to work with:

- `acb-customer-pack-fresco.php` declares `Requires Product Version:`
  — the minimum `autonomous-content-bot.php` (parent) version.
- `acb-connector-pack-fresco.php` declares `Requires Connector Version:`
  — the minimum `acb-site-connector.php` (connector) version.

This is a **declared floor**, not an automated dependency resolver: it
tells an operator (and `build/verify-release.sh`, see Rule 3) which
product/connector release a given pack build assumes exists, so the pair
can be sanity-checked before shipping. A pack does not need to bump its
own version just because the product bumped past its declared floor —
only the declaration is expected to move forward when the pack starts
depending on newer product-side capability it did not previously use.

## Rule 3 — compatibility is machine-checkable, not machine-enforced

`build/verify-release.sh` reads each pack's declared floor and the
actually-built product/connector version, and prints a **warning** (not
a failure) if the pack's floor is higher than the version currently
being built — i.e. the pack claims to need product capability that this
build doesn't have. This is new release discipline surfaced at build
time, not a shipping gate: unlike the customer-string hard gate (a
data-leak safety property that must never regress), an inconsistent
compatibility floor is an authoring mistake to catch early, not a
security or provenance property, so it does not block the build. See
`build/RELEASE_PROCESS.md` for the exact check.

## Current versions (this policy's initial application)

See `CHANGELOG.md` for the full rationale. Summary at the time this
policy was written:

| Artifact | Version | Note |
|---|---|---|
| Parent | `2.2.0` | Minor: customer/pipeline architecture, de-Fresco load path, and customer-pack extraction landed since `2.1.0`; all backward-compatible by migration (a fresco-configured install without the pack degrades to "module unavailable", never fatals) — no breaking change to any existing install. |
| Connector | `1.3.0` | Minor, paired with the parent bump under Rule 1: the connector implements the same customer-module registry contract change and pack extraction; still `>= ACB_Remote_Connector::MIN_CONNECTOR_VERSION` (`1.1.0`), so the parent's existing hard version gate keeps passing unchanged. |
| Customer Pack — Fresco | `1.0.0` | Unchanged: genuinely the first release of this artifact (new in ACBP-S3); declares `Requires Product Version: 2.2.0`. |
| Connector Pack — Fresco | `1.0.0` | Unchanged: genuinely the first release of this artifact (new in ACBP-S3); declares `Requires Connector Version: 1.3.0`. |
