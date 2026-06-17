import os
import sys
import json

def validate_run(run_path):
    required_files = ["SPEC.md", "PLAN.md", "NOTES.md", "QA_REPORT.md", "metrics.json"]
    mailbox_tools = ["claude", "gemini", "codex", "cursor"]
    mailbox_files = ["STATUS.md", "HANDOFF.md", "ARTIFACTS.md"]
    
    if not os.path.isdir(run_path):
        print(f"Error: Run folder not found: {run_path}")
        return False
    
    missing = []
    for f in required_files:
        if not os.path.exists(os.path.join(run_path, f)):
            missing.append(f)
    
    for tool in mailbox_tools:
        mailbox_dir = os.path.join(run_path, "mailbox", tool)
        if not os.path.isdir(mailbox_dir):
            missing.append(f"mailbox/{tool}")
            continue
        for f in mailbox_files:
            if not os.path.exists(os.path.join(mailbox_dir, f)):
                missing.append(f"mailbox/{tool}/{f}")
    
    if missing:
        print(f"Validation failed for run: {run_path}")
        print("Missing artifacts:")
        for m in missing:
            print(f"  - {m}")
        return False
    
    print(f"Validation successful for run: {run_path}")
    return True

if __name__ == "__main__":
    if len(sys.argv) < 2:
        print("Usage: python3 sf_validate_run.py <run_path>")
        sys.exit(1)
    
    if validate_run(sys.argv[1]):
        sys.exit(0)
    else:
        sys.exit(1)
