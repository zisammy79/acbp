#!/usr/bin/env python3
"""Detect missing operator inputs and generate MISSING_OPERATOR_INPUTS.md."""

from __future__ import annotations

import os
from dataclasses import dataclass
from pathlib import Path
from typing import Any

ENV_TEMPLATE = """PROD_SITE_URL=https://fresco.cafe

# WordPress admin REST credentials
# Required only if WP-CLI/SSH is unavailable and REST write path is used.
WP_ADMIN_USER=
WP_APP_PASSWORD=

# ShipOS / carrier configuration
SHIPOS_LICENSE_KEY=
CHEETAH_CUSTOMER_NUMBER=
CHEETAH_TOKEN=

# Optional; required only if ShipOS pickup map/list uses Google Maps.
GOOGLE_MAPS_API_KEY=

# Approval gates. Keep false unless explicitly approved.
MANUAL_BACKUP_CONFIRMED=false
WRITE_APPROVED=false
INSTALL_PLUGIN_APPROVED=false
CONFIGURE_PLUGIN_APPROVED=false
UPDATE_PLUGIN_APPROVED=false
DEACTIVATE_PLUGIN_APPROVED=false
DELETE_PLUGIN_APPROVED=false
SHIPOS_LIVE_TEST_APPROVED=false
"""

RERUN_COMMAND = """python3 tools/acbp_wp_site_ops/acbp_wp_site_ops.py check-inputs \\
  --site fresco \\
  --run-dir runs/2026-06-25__fresco-cheetah-shipos-rest-cutover \\
  --env-file .env.production
"""

SAFETY_REMINDER = (
    "Do not paste secret values into Cursor chat, markdown reports, Git commits, "
    "screenshots, or terminal output.\n"
    "Store real values only in gitignored `.env.production` or `.secrets/` (`chmod 600`)."
)


@dataclass(frozen=True)
class InputSpec:
    name: str
    why: str
    where_file: str = ".env.production"
    line_template: str = ""
    kind: str = "secret"  # secret | approval | optional

    def __post_init__(self) -> None:
        if not self.line_template:
            object.__setattr__(self, "line_template", f"{self.name}=<paste value here>")


SPECS: dict[str, InputSpec] = {
    "WP_ADMIN_USER": InputSpec(
        "WP_ADMIN_USER",
        "WordPress admin REST authentication when WP-CLI/SSH is unavailable.",
        line_template="WP_ADMIN_USER=<wordpress admin username>",
    ),
    "WP_APP_PASSWORD": InputSpec(
        "WP_APP_PASSWORD",
        "Application Password for WordPress admin REST write path.",
        line_template="WP_APP_PASSWORD=<application password>",
    ),
    "SHIPOS_LICENSE_KEY": InputSpec(
        "SHIPOS_LICENSE_KEY",
        "ShipOS plugin license activation before carrier configuration.",
    ),
    "CHEETAH_CUSTOMER_NUMBER": InputSpec(
        "CHEETAH_CUSTOMER_NUMBER",
        "Cheetah carrier customer number in ShipOS connected shipping company setup.",
    ),
    "CHEETAH_TOKEN": InputSpec(
        "CHEETAH_TOKEN",
        "Cheetah API token — mandatory for Cheetah carrier connection.",
    ),
    "GOOGLE_MAPS_API_KEY": InputSpec(
        "GOOGLE_MAPS_API_KEY",
        "Google Maps API key for ShipOS pickup map/list UI at checkout.",
        kind="optional",
    ),
    "MANUAL_BACKUP_CONFIRMED": InputSpec(
        "MANUAL_BACKUP_CONFIRMED",
        "Confirms a full site backup exists before any production write.",
        line_template="MANUAL_BACKUP_CONFIRMED=true",
        kind="approval",
    ),
    "WRITE_APPROVED": InputSpec(
        "WRITE_APPROVED",
        "Master gate for any production WordPress write.",
        line_template="WRITE_APPROVED=true",
        kind="approval",
    ),
    "INSTALL_PLUGIN_APPROVED": InputSpec(
        "INSTALL_PLUGIN_APPROVED",
        "Allows ShipOS plugin install/activate via REST or wp-admin.",
        line_template="INSTALL_PLUGIN_APPROVED=true",
        kind="approval",
    ),
    "CONFIGURE_PLUGIN_APPROVED": InputSpec(
        "CONFIGURE_PLUGIN_APPROVED",
        "Allows ShipOS license and Cheetah carrier configuration.",
        line_template="CONFIGURE_PLUGIN_APPROVED=true",
        kind="approval",
    ),
    "DEACTIVATE_PLUGIN_APPROVED": InputSpec(
        "DEACTIVATE_PLUGIN_APPROVED",
        "Allows deactivating old Cheetah plugin after ShipOS verified.",
        line_template="DEACTIVATE_PLUGIN_APPROVED=true",
        kind="approval",
    ),
    "SHIPOS_LIVE_TEST_APPROVED": InputSpec(
        "SHIPOS_LIVE_TEST_APPROVED",
        "Allows creating a live Cheetah/ShipOS shipment (not just config).",
        line_template="SHIPOS_LIVE_TEST_APPROVED=true",
        kind="approval",
    ),
}

# Inputs required before REST install + configure phases (not deactivate/live shipment).
INSTALL_PHASE_REQUIRED = [
    "WP_ADMIN_USER",
    "WP_APP_PASSWORD",
    "SHIPOS_LICENSE_KEY",
    "CHEETAH_CUSTOMER_NUMBER",
    "CHEETAH_TOKEN",
    "MANUAL_BACKUP_CONFIRMED",
    "WRITE_APPROVED",
    "INSTALL_PLUGIN_APPROVED",
    "CONFIGURE_PLUGIN_APPROVED",
]


def _parse_env_file(path: Path) -> dict[str, str]:
    if not path.is_file():
        return {}
    data: dict[str, str] = {}
    for raw in path.read_text(encoding="utf-8").splitlines():
        line = raw.strip()
        if not line or line.startswith("#") or "=" not in line:
            continue
        key, _, val = line.partition("=")
        data[key.strip()] = val.strip()
    return data


def _is_truthy(val: str | None) -> bool:
    return (val or "").lower() in ("1", "true", "yes", "on")


def _is_present(name: str, val: str | None) -> bool:
    spec = SPECS[name]
    if spec.kind == "approval":
        return _is_truthy(val)
    return bool((val or "").strip())


def required_for_phase(phase: str, *, require_rest: bool, require_pickup_map: bool) -> list[str]:
    names = list(INSTALL_PHASE_REQUIRED)
    if not require_rest:
        names = [n for n in names if n not in ("WP_ADMIN_USER", "WP_APP_PASSWORD")]
    if phase == "deactivate":
        names.append("DEACTIVATE_PLUGIN_APPROVED")
    if phase == "live_shipment":
        names.append("SHIPOS_LIVE_TEST_APPROVED")
    if require_pickup_map:
        names.append("GOOGLE_MAPS_API_KEY")
    return names


def find_missing(
    merged: dict[str, str],
    required_names: list[str],
) -> list[InputSpec]:
    missing: list[InputSpec] = []
    for name in required_names:
        spec = SPECS[name]
        if not _is_present(name, merged.get(name)):
            missing.append(spec)
    return missing


def check_inputs(
    env_file: Path,
    *,
    site: str = "fresco",
    run_dir: Path | None = None,
    phase: str = "install",
    require_rest: bool = True,
    require_pickup_map: bool = False,
    write_prompt: bool = True,
    include_process_env: bool = False,
) -> dict[str, Any]:
    env_exists = env_file.is_file()
    env_data = _parse_env_file(env_file) if env_exists else {}
    merged = dict(env_data)
    if include_process_env:
        merged.update({k: os.environ.get(k, "") for k in SPECS if os.environ.get(k)})

    required_names = required_for_phase(phase, require_rest=require_rest, require_pickup_map=require_pickup_map)

    if not env_exists:
        missing = [SPECS[n] for n in required_names]
        status = "BLOCKED_NEEDS_OPERATOR_INPUTS"
    else:
        missing = find_missing(merged, required_names)
        if any(s.kind == "secret" for s in missing):
            status = "BLOCKED_NEEDS_SECRETS"
        elif missing:
            status = "BLOCKED_NEEDS_OPERATOR_INPUTS"
        else:
            status = "INPUT_CHECK_PASS"

    result: dict[str, Any] = {
        "status": status,
        "site": site,
        "env_file": str(env_file),
        "env_file_exists": env_exists,
        "missing_names": [s.name for s in missing],
        "missing_count": len(missing),
        "pass": status == "INPUT_CHECK_PASS",
    }

    if write_prompt and run_dir is not None:
        run_dir.mkdir(parents=True, exist_ok=True)
        prompt_path = run_dir / "MISSING_OPERATOR_INPUTS.md"
        prompt_path.write_text(
            render_prompt(status, missing, env_exists, env_file),
            encoding="utf-8",
        )
        result["prompt_path"] = str(prompt_path)

    return result


def render_prompt(
    status: str,
    missing: list[InputSpec],
    env_exists: bool,
    env_path: Path,
) -> str:
    lines = [
        "# MISSING_OPERATOR_INPUTS",
        "",
        f"**Status:** `{status}`",
        "",
        "## Current blocked status",
        "",
        f"This cutover cannot proceed past preflight until the items below are resolved. "
        f"Blocked state: **{status}**.",
        "",
    ]

    if not env_exists:
        lines += [
            "## Environment file missing",
            "",
            "Copy the committed template to a local gitignored file:",
            "",
            "```bash",
            "cp .env.production.example .env.production",
            "chmod 600 .env.production",
            "```",
            "",
        ]

    if status == "INPUT_CHECK_PASS":
        lines += ["All required inputs are present. Proceed to the next gated phase.", ""]
        return "\n".join(lines)

    lines += ["## Missing values", ""]
    for spec in missing:
        lines += _prompt_block(spec)

    lines += [
        "## Copy/paste-safe `.env.production` template",
        "",
        "Fill real values only in your local gitignored `.env.production` — not in reports or chat.",
        "",
        "```env",
        ENV_TEMPLATE.rstrip(),
        "```",
        "",
        "## Next command after filling values",
        "",
        "```bash",
        RERUN_COMMAND.rstrip(),
        "```",
        "",
        "Expected when ready: stdout prints `INPUT_CHECK_PASS` only.",
        "",
        "## Safety reminder",
        "",
        SAFETY_REMINDER,
        "",
        "## Policy",
        "",
        "If credentials or approvals are missing, fill `.env.production` locally. "
        "The system will not request secret values in reports, chat, or git.",
        "",
    ]
    return "\n".join(lines)


def _prompt_block(spec: InputSpec) -> list[str]:
    return [
        f"### Missing: `{spec.name}`",
        "",
        f"**Why needed:** {spec.why}",
        "",
        "Please insert the value into:",
        "",
        f"`{spec.where_file}`",
        "",
        "Line:",
        "",
        "```text",
        spec.line_template,
        "```",
        "",
        SAFETY_REMINDER,
        "",
    ]
