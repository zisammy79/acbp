#!/usr/bin/env python3
"""Plugin lifecycle scan, recommendations, and gated dry-run executor."""

from __future__ import annotations

import json
import os
from dataclasses import asdict, dataclass, field
from enum import Enum
from typing import Any


class ActionType(str, Enum):
    INSTALL = "install_plugin"
    ACTIVATE = "activate_plugin"
    CONFIGURE = "configure_plugin"
    UPDATE = "update_plugin"
    DEACTIVATE = "deactivate_plugin"
    DELETE = "delete_plugin"
    RETAIN = "retain_for_rollback"
    MANUAL = "manual_review_required"
    BLOCKED = "blocked"


APPROVAL_ENV = {
    ActionType.INSTALL: "INSTALL_PLUGIN_APPROVED",
    ActionType.ACTIVATE: "INSTALL_PLUGIN_APPROVED",
    ActionType.CONFIGURE: "CONFIGURE_PLUGIN_APPROVED",
    ActionType.UPDATE: "UPDATE_PLUGIN_APPROVED",
    ActionType.DEACTIVATE: "DEACTIVATE_PLUGIN_APPROVED",
    ActionType.DELETE: "DELETE_PLUGIN_APPROVED",
}

CRITICAL_PATTERNS = (
    "woocommerce",
    "cheetah",
    "shipos",
    "dvsfw",
    "shipping",
    "gateway",
    "payment",
    "caspit",
    "tranzila",
    "gobit",
    "yoast",
    "elementor",
    "cache",
    "litespeed",
    "wordfence",
    "ssl",
)


@dataclass
class Recommendation:
    action_id: str
    client: str
    site_url: str
    plugin_slug: str
    current_state: str
    target_state: str
    reason: str
    business_goal: str
    security_risk: str
    compatibility_risk: str
    business_criticality: str
    revenue_path_impact: str
    rollback_complexity: str
    maintenance_cadence: str
    required_access: str
    required_secrets: list[str] = field(default_factory=list)
    backup_required: bool = True
    rollback_step: str = ""
    auto_apply_eligible: bool = False
    status: str = "pending"
    action_type: str = ""

    def to_dict(self) -> dict[str, Any]:
        return asdict(self)


def classify_plugin(plugin: dict[str, Any]) -> str:
    slug = (plugin.get("slug") or plugin.get("plugin") or "").lower()
    if any(x in slug for x in ("cheetah", "chita", "rgb")):
        return "deprecated_shipping_provider"
    if any(x in slug for x in ("shipos", "dvsfw")):
        return "shipping_provider"
    if "woocommerce" in slug or slug.startswith("woo-"):
        return "woocommerce"
    if any(x in slug for x in ("yoast", "seo")):
        return "seo"
    if any(x in slug for x in ("cache", "litespeed", "optimize")):
        return "caching"
    if any(x in slug for x in ("wordfence", "ssl", "captcha", "recaptcha")):
        return "security"
    if "elementor" in slug:
        return "page_builder"
    return "unknown"


def is_business_critical(plugin: dict[str, Any]) -> bool:
    slug = (plugin.get("slug") or plugin.get("plugin") or "").lower()
    return any(p in slug for p in CRITICAL_PATTERNS) or plugin.get("status") == "active"


def scan_plugins(manifest: dict[str, Any]) -> dict[str, Any]:
    plugins = manifest.get("plugins", [])
    scanned = []
    for p in plugins:
        slug = p.get("slug") or p.get("plugin", "")
        scanned.append(
            {
                "slug": slug,
                "status": p.get("status", "unknown"),
                "version": p.get("version", ""),
                "classification": classify_plugin(p),
                "business_critical": is_business_critical(p),
            }
        )
    return {
        "client": manifest.get("client", ""),
        "site_url": manifest.get("site_url", ""),
        "plugin_count": len(scanned),
        "plugins": scanned,
    }


def recommend_migration(manifest: dict[str, Any]) -> list[Recommendation]:
    client = manifest.get("client", "unknown")
    site = manifest.get("site_url", "")
    migration = manifest.get("migration", {})
    old_slug = migration.get("old_plugin_slug", "")
    new_slug = migration.get("new_plugin_slug", "")
    plugins = { (p.get("slug") or p.get("plugin", "")): p for p in manifest.get("plugins", []) }
    recs: list[Recommendation] = []

    old = plugins.get(old_slug, {"status": "unknown"})
    new = plugins.get(new_slug)

    if not new or new.get("status") != "active":
        recs.append(
            Recommendation(
                action_id=f"{client}:install:{new_slug}",
                client=client,
                site_url=site,
                plugin_slug=new_slug,
                current_state="absent",
                target_state="active",
                reason="Target shipping provider plugin required for cutover",
                business_goal="Restore fulfillment integration",
                security_risk="medium",
                compatibility_risk="medium",
                business_criticality="critical",
                revenue_path_impact="high",
                rollback_complexity="low",
                maintenance_cadence="on_cutover",
                required_access="wp_cli_or_wp_admin_rest",
                required_secrets=["SHIPOS_LICENSE_KEY", "CHEETAH_CUSTOMER_NUMBER", "CHEETAH_TOKEN"],
                rollback_step="Deactivate new plugin; reactivate old plugin",
                auto_apply_eligible=False,
                action_type=ActionType.INSTALL.value,
            )
        )

    if old.get("status") == "active":
        recs.append(
            Recommendation(
                action_id=f"{client}:configure:{new_slug}",
                client=client,
                site_url=site,
                plugin_slug=new_slug,
                current_state="not_configured",
                target_state="configured",
                reason="Migrate carrier credentials and shipping settings",
                business_goal="Preserve checkout shipping rates and pickup UX",
                security_risk="medium",
                compatibility_risk="high",
                business_criticality="critical",
                revenue_path_impact="high",
                rollback_complexity="medium",
                maintenance_cadence="once_per_cutover",
                required_access="wp_admin_or_wp_cli",
                required_secrets=["SHIPOS_LICENSE_KEY", "CHEETAH_CUSTOMER_NUMBER", "CHEETAH_TOKEN"],
                rollback_step="Restore backed-up options; disable new methods",
                auto_apply_eligible=False,
                action_type=ActionType.CONFIGURE.value,
            )
        )
        recs.append(
            Recommendation(
                action_id=f"{client}:deactivate:{old_slug}",
                client=client,
                site_url=site,
                plugin_slug=old_slug,
                current_state="active",
                target_state="inactive",
                reason="Cut over after ShipOS verified",
                business_goal="Remove obsolete provider hooks",
                security_risk="low",
                compatibility_risk="medium",
                business_criticality="critical",
                revenue_path_impact="high",
                rollback_complexity="low",
                maintenance_cadence="post_verification",
                required_access="wp_cli_or_wp_admin_rest",
                rollback_step="Reactivate old plugin; re-enable old shipping methods",
                auto_apply_eligible=False,
                action_type=ActionType.DEACTIVATE.value,
            )
        )
        recs.append(
            Recommendation(
                action_id=f"{client}:retain:{old_slug}",
                client=client,
                site_url=site,
                plugin_slug=old_slug,
                current_state="inactive",
                target_state="retained",
                reason="Rollback window — do not delete immediately",
                business_goal="Fast rollback if checkout breaks",
                security_risk="low",
                compatibility_risk="low",
                business_criticality="medium",
                revenue_path_impact="medium",
                rollback_complexity="low",
                maintenance_cadence="14d_monitoring",
                required_access="none",
                backup_required=False,
                rollback_step="N/A",
                auto_apply_eligible=True,
                action_type=ActionType.RETAIN.value,
            )
        )
        recs.append(
            Recommendation(
                action_id=f"{client}:delete:{old_slug}",
                client=client,
                site_url=site,
                plugin_slug=old_slug,
                current_state="inactive",
                target_state="deleted",
                reason="Cleanup after monitoring window",
                business_goal="Reduce attack surface",
                security_risk="medium",
                compatibility_risk="low",
                business_criticality="low",
                revenue_path_impact="low",
                rollback_complexity="high",
                maintenance_cadence="after_retention",
                required_access="wp_cli_or_wp_admin_rest",
                rollback_step="Restore from plugin backup archive",
                auto_apply_eligible=False,
                action_type=ActionType.DELETE.value,
            )
        )

    return recs


def _approved(action: ActionType) -> bool:
    env_key = APPROVAL_ENV.get(action)
    if not env_key:
        return False
    return os.environ.get(env_key, "false").lower() == "true"


def execute_recommendations(recs: list[Recommendation], dry_run: bool = True) -> list[dict[str, Any]]:
    write_ok = os.environ.get("WRITE_APPROVED", "false").lower() == "true"
    backup_ok = os.environ.get("MANUAL_BACKUP_CONFIRMED", "false").lower() == "true"
    results = []

    for rec in recs:
        action = ActionType(rec.action_type) if rec.action_type in ActionType._value2member_map_ else None
        blocked_reason = None
        if dry_run:
            blocked_reason = "dry_run_default"
        elif not write_ok:
            blocked_reason = "WRITE_APPROVED=false"
        elif action in (ActionType.INSTALL, ActionType.CONFIGURE, ActionType.UPDATE, ActionType.DEACTIVATE, ActionType.DELETE) and not backup_ok:
            blocked_reason = "MANUAL_BACKUP_CONFIRMED=false"
        elif action in APPROVAL_ENV and not _approved(action):
            blocked_reason = f"{APPROVAL_ENV[action]}=false"
        elif action == ActionType.DELETE and os.environ.get("DELETE_PLUGIN_APPROVED", "false").lower() != "true":
            blocked_reason = "DELETE_PLUGIN_APPROVED=false"

        results.append(
            {
                "action_id": rec.action_id,
                "action_type": rec.action_type,
                "dry_run": dry_run,
                "executed": False,
                "blocked_reason": blocked_reason or "would_execute_if_approved",
                "plugin_slug": rec.plugin_slug,
            }
        )
    return results


def map_migration_fields(manifest: dict[str, Any]) -> dict[str, Any]:
    mapping = manifest.get("field_mapping", {})
    return {
        "source_plugin": manifest.get("migration", {}).get("old_plugin_slug"),
        "target_plugin": manifest.get("migration", {}).get("new_plugin_slug"),
        "fields": mapping,
        "manual_only": manifest.get("manual_only_fields", []),
    }
