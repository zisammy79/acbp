#!/bin/bash
# userprompt_context.sh — Inject run context into user prompts if needed

RUN_PATH=$(cat runs/CURRENT_RUN.txt 2>/dev/null)
if [ -z "$RUN_PATH" ]; then
  exit 0
fi

# Example: inject current SPEC and PLAN status
echo "--- CURRENT RUN: $RUN_PATH ---"
echo "SPEC: $(grep '\[ \]' "$RUN_PATH/SPEC.md" | wc -l) tasks remaining"
echo "PLAN: $(grep '\[ \]' "$RUN_PATH/PLAN.md" | wc -l) steps remaining"
