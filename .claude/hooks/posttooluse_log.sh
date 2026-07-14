#!/bin/bash
# posttooluse_log.sh — Log tool output and exit codes

RUN_PATH=$(cat runs/CURRENT_RUN.txt 2>/dev/null)
if [ -z "$RUN_PATH" ]; then
  exit 0
fi

LOG_FILE="$RUN_PATH/logs/tool_history.log"
echo "[$(date)] Tool used: $1 (Exit Code: $2)" >> "$LOG_FILE"
