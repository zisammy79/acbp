# Archived - canonical: COPY_AUDIT_v2.md
# This file is kept for history only.

# Copy Audit

This document audits user-facing strings for typos, clarity, and consistency.

## 1. Onboarding Wizard (`includes/admin/class-acb-onboarding-wizard.php`)

### Strings
- "Welcome to Autonomous Content Bot!" / "Welcome to Content Bot!"
- "Complete the quick setup wizard to start generating AI-powered content."
- "Start Setup"
- "Connect your AI provider (OpenAI, Anthropic, or Google)"
- "Select your preferred models"
- "Generate your first test article"
- "Connect Your AI Provider"
- "Enter at least one API key. You can add more later in Settings."
- "Used for article generation (higher quality)"
- "Used for analysis tasks (faster, lower cost)"
- "Generate Your First Draft"
- "Dry Run Mode: This will analyze your content and generate topic suggestions without creating a post. It's a safe way to test your API connection."
- "API connection successful! Topic suggestions generated:"
- "Connection failed." / "Request failed. Please try again."

### Recommendations
- **Consistency:** Use the full name "Autonomous Content Bot" consistently instead of shortening it to "Content Bot".
- **Clarity:** "Generate your first test article" is used in the welcome step, while "Generate Your First Draft" is used on the button in step 4. "Draft" is more accurate since it's a dry run. Suggest standardizing to "Generate a Sample Draft".
- **Clarity:** Model names like `claude-3-5-sonnet-20241022` are not user-friendly. While they are technically correct, providing simpler names (e.g., "Claude 3.5 Sonnet") as the label is better. The code already does this, which is good.

## 2. Content Cockpit (`includes/admin/class-acb-content-cockpit.php`)

### Strings
- "Content AI"
- Workflow: "Discover", "Plan", "Generate", "Optimize", "Promote"
- Impact Panels: "Schema Coverage", "Content Freshness", "Internal Links", "Avg Quality Score"
- "Generate an article instantly from a topic."
- "Running content pipeline..."
- "No active generation. Ready to create content."
- "No generated articles yet. Use Quick Generate to create your first!"
- "Scan existing content or analyze competitors to find keyword gaps and new topic ideas."
- "Find Keyword Gaps"

### Recommendations
- **Clarity:** The copy is generally clear and professional.
- **Clarity:** "Running content pipeline..." is a bit technical. A simpler phrase like "Generating article..." would be more user-friendly.

## 3. Content Planner (`includes/admin/class-content-planner-page.php`)

### Strings
- "Content Planner"
- Tooltips: "Enter the main topic...", "When should this content be generated?...", "Add keywords to target..."
- Statuses: "Pending", "Generated", "Overdue"
- "No planned content items. Click 'Add New' to create one."
- Notices: "Content item added successfully.", "Generation failed: [message]"
- JS `confirm()`: "Delete this item?"

### Recommendations
- The copy here is excellent. The use of tooltips, clear status labels (with emojis), and informative notices is very effective. No major changes are needed.

## 4. Admin JavaScript (`assets/js/*.js`)

### Strings
- **`admin.js`:**
    - Tooltips: "Verifies claims in generated content...", "Automatically adds relevant internal links..."
    - "Hide" / "Show"
    - "Testing...", "Scanning...", "Analyzing..."
    - "Connection successful!", "Connection failed"
    - "Please enter a competitor URL."
    - "No gaps identified."
- **`aeo-admin.js`:**
    - "(aim for 40-70 words)"
    - "This will use AI to generate FAQs based on your post content. Do you want to proceed?"
    - "No FAQs found. Generate with AI or add manually."

### Recommendations
- **Internationalization (i18n):** Many strings in `admin.js` are hardcoded in English (e.g., "Testing...", "Scanning..."). These should be moved into the `acbAdmin.strings` object passed via `wp_localize_script` to allow for translation. `aeo-admin.js` follows this pattern well with its `acbAeoFaq.i18n` object.
- **Clarity:** The prompts and status messages are generally clear and helpful. The word count hint for the TL;DR field is a great example of proactive guidance.
