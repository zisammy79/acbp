import os
import sys

def merge_status(run_path):
    mailbox_tools = ["claude", "gemini", "codex", "cursor"]
    combined_status = f"# Combined Status for {run_path}\n\n"
    
    for tool in mailbox_tools:
        status_file = os.path.join(run_path, "mailbox", tool, "STATUS.md")
        if os.path.exists(status_file):
            with open(status_file, "r") as f:
                content = f.read().strip()
                combined_status += f"## {tool.capitalize()}\n{content}\n\n"
        else:
            combined_status += f"## {tool.capitalize()}\nNo status found.\n\n"
            
    with open(os.path.join(run_path, "MERGED_STATUS.md"), "w") as f:
        f.write(combined_status)
    
    print(f"Merged status written to: {os.path.join(run_path, 'MERGED_STATUS.md')}")

if __name__ == "__main__":
    if len(sys.argv) < 2:
        print("Usage: python3 sf_merge_status.py <run_path>")
        sys.exit(1)
    
    merge_status(sys.argv[1])
