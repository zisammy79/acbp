#!/usr/bin/env python3
"""ACBP WordPress client-site operations CLI (dry-run by default)."""

from __future__ import annotations

import argparse
import json
import os
import sys
from pathlib import Path

from operator_inputs import check_inputs
from plugin_lifecycle import (
    execute_recommendations,
    map_migration_fields,
    recommend_migration,
    scan_plugins,
)

ROOT = Path(__file__).resolve().parent


def cmd_init(args: argparse.Namespace) -> int:
    run_dir = Path(args.run_dir)
    run_dir.mkdir(parents=True, exist_ok=True)
    state = {
        "run_id": run_dir.name,
        "client": args.client,
        "site_url": args.site_url,
        "objective": args.objective,
        "status": "INIT",
        "write_mode": False,
        "live_shipment_allowed": False,
        "install_plugin_allowed": False,
        "configure_plugin_allowed": False,
        "deactivate_plugin_allowed": False,
        "delete_plugin_allowed": False,
        "access_modes_available": {
            "wc_rest": args.wc_rest,
            "wp_admin_rest": args.wp_admin_rest,
            "wp_cli": args.wp_cli,
            "wp_admin_manual": True,
            "db_panel_manual": True,
        },
        "blockers": [],
        "evidence_files": [],
    }
    (run_dir / "RUN_STATE.json").write_text(json.dumps(state, indent=2) + "\n", encoding="utf-8")
    print(json.dumps({"status": "ok", "run_dir": str(run_dir)}, indent=2))
    return 0


def cmd_scan(args: argparse.Namespace) -> int:
    manifest = json.loads(Path(args.fixture).read_text(encoding="utf-8"))
    report = scan_plugins(manifest)
    out = Path(args.output) if args.output else None
    text = json.dumps(report, indent=2, ensure_ascii=False) + "\n"
    if out:
        out.write_text(text, encoding="utf-8")
    else:
        sys.stdout.write(text)
    return 0


def cmd_recommend(args: argparse.Namespace) -> int:
    manifest = json.loads(Path(args.fixture).read_text(encoding="utf-8"))
    recs = [r.to_dict() for r in recommend_migration(manifest)]
    payload = {"recommendations": recs, "count": len(recs)}
    text = json.dumps(payload, indent=2, ensure_ascii=False) + "\n"
    if args.output:
        Path(args.output).write_text(text, encoding="utf-8")
    else:
        sys.stdout.write(text)
    return 0


def cmd_execute(args: argparse.Namespace) -> int:
    manifest = json.loads(Path(args.fixture).read_text(encoding="utf-8"))
    recs = recommend_migration(manifest)
    dry_run = not args.apply
    results = execute_recommendations(recs, dry_run=dry_run)
    payload = {"dry_run": dry_run, "results": results}
    text = json.dumps(payload, indent=2) + "\n"
    if args.output:
        Path(args.output).write_text(text, encoding="utf-8")
    else:
        sys.stdout.write(text)
    return 0


def cmd_map_migration(args: argparse.Namespace) -> int:
    manifest = json.loads(Path(args.fixture).read_text(encoding="utf-8"))
    mapped = map_migration_fields(manifest)
    text = json.dumps(mapped, indent=2, ensure_ascii=False) + "\n"
    if args.output:
        Path(args.output).write_text(text, encoding="utf-8")
    else:
        sys.stdout.write(text)
    return 0


ROOT = Path(__file__).resolve().parent
REPO_ROOT_DEFAULT = ROOT.parent.parent


def cmd_check_inputs(args: argparse.Namespace) -> int:
    repo_root = Path(args.repo_root).resolve() if args.repo_root else REPO_ROOT_DEFAULT
    env_file = Path(args.env_file)
    if not env_file.is_absolute():
        env_file = repo_root / env_file
    run_dir = Path(args.run_dir)
    if not run_dir.is_absolute():
        run_dir = repo_root / run_dir

    result = check_inputs(
        env_file,
        site=args.site,
        run_dir=run_dir,
        phase=args.phase,
        require_rest=not args.no_rest,
        require_pickup_map=args.pickup_map,
        write_prompt=True,
        include_process_env=args.include_process_env,
    )

    if args.json:
        sys.stdout.write(json.dumps(result, indent=2) + "\n")
    elif result["pass"]:
        sys.stdout.write("INPUT_CHECK_PASS\n")
    else:
        sys.stdout.write(f"{result['status']}\n")
        sys.stdout.write(f"missing_count={result['missing_count']}\n")
        for name in result["missing_names"]:
            sys.stdout.write(f"missing={name}\n")
        if "prompt_path" in result:
            sys.stdout.write(f"prompt={result['prompt_path']}\n")

    return 0 if result["pass"] else 2


def main() -> int:
    parser = argparse.ArgumentParser(description="ACBP WP site operations")
    sub = parser.add_subparsers(dest="command", required=True)

    p_init = sub.add_parser("init", help="Initialize run folder RUN_STATE.json")
    p_init.add_argument("--run-dir", required=True)
    p_init.add_argument("--client", default="Fresco")
    p_init.add_argument("--site-url", default="https://fresco.cafe")
    p_init.add_argument("--objective", default="plugin lifecycle operation")
    p_init.add_argument("--wc-rest", action="store_true")
    p_init.add_argument("--wp-admin-rest", action="store_true")
    p_init.add_argument("--wp-cli", action="store_true")
    p_init.set_defaults(func=cmd_init)

    for name, func in (
        ("scan", cmd_scan),
        ("recommend", cmd_recommend),
        ("execute", cmd_execute),
        ("map-migration", cmd_map_migration),
    ):
        p = sub.add_parser(name)
        p.add_argument("--fixture", required=True)
        p.add_argument("--output")
        if name == "execute":
            p.add_argument("--apply", action="store_true", help="Apply mode (requires approval env vars)")
        p.set_defaults(func=func)

    p_check = sub.add_parser("check-inputs", help="Verify operator env inputs; write MISSING_OPERATOR_INPUTS.md")
    p_check.add_argument("--site", default="fresco")
    p_check.add_argument("--run-dir", required=True)
    p_check.add_argument("--env-file", default=".env.production")
    p_check.add_argument("--repo-root", default=None, help="Repository root (default: cwd)")
    p_check.add_argument("--phase", default="install", choices=["install", "deactivate", "live_shipment"])
    p_check.add_argument("--no-rest", action="store_true", help="Do not require WP admin REST credentials")
    p_check.add_argument("--pickup-map", action="store_true", help="Require GOOGLE_MAPS_API_KEY")
    p_check.add_argument("--include-process-env", action="store_true", help="Also read SPECS from process environment")
    p_check.add_argument("--json", action="store_true", help="Emit machine-readable JSON")
    p_check.set_defaults(func=cmd_check_inputs)

    args = parser.parse_args()
    return args.func(args)


if __name__ == "__main__":
    os.chdir(ROOT)
    raise SystemExit(main())
