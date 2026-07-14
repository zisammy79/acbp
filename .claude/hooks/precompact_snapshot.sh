#!/bin/bash
# precompact_snapshot.sh — Create a snapshot of modified files before compacting

RUN_PATH=$(cat runs/CURRENT_RUN.txt 2>/dev/null)
if [ -z "$RUN_PATH" ]; then
  exit 0
fi

SNAPSHOT_DIR="$RUN_PATH/snapshots/$(date +%H%M%S)"
mkdir -p "$SNAPSHOT_DIR"

# Copy modified files (using git status as a proxy for 'modified')
MODIFIED_FILES=$(git status --porcelain | awk '{print $2}')

for file in $MODIFIED_FILES; do
  if [ -f "$file" ]; then
    mkdir -p "$SNAPSHOT_DIR/$(dirname "$file")"
    cp "$file" "$SNAPSHOT_DIR/$file"
  fi
done

echo "Snapshot created at $SNAPSHOT_DIR"
