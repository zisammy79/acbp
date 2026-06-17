#!/bin/bash
# scripts/sf_collect_context.sh — Collect project context for the current run.

if [ ! -f "runs/CURRENT_RUN.txt" ]; then
  echo "No current run set."
  exit 1
fi

RUN_FOLDER=$(cat runs/CURRENT_RUN.txt)
echo "Collecting context for run: $RUN_FOLDER"

# Save structure
find . -maxdepth 3 -not -path '*/.*' > "$RUN_FOLDER/context_structure.txt"

# Save recent diff if in git
if [ -d ".git" ]; then
  git diff HEAD > "$RUN_FOLDER/context_diff.patch"
fi

# Save environment info
php -v > "$RUN_FOLDER/context_env.txt"
if [ -f ".qa/docker-compose.yml" ]; then
  docker compose -f .qa/docker-compose.yml version >> "$RUN_FOLDER/context_env.txt"
fi

echo "Context collected in $RUN_FOLDER"
