# COPY_STRING_REPORT.md

This report identifies minimal copy fixes (typos/clarity) found in the plugin's user-facing strings.

| Exact String                                                                     | File                                                               | Line | Recommended Tweak                                                                                                |
| :------------------------------------------------------------------------------- | :----------------------------------------------------------------- | :--- | :--------------------------------------------------------------------------------------------------------------- |
| `LLM Priority Keywords`                                                          | `autonomous-content-bot.php`                                       | 1215 | `Targeted LLM Keywords` (Consistency with section title and description)                                         |
| `Auto-append FAQ to generated posts (uses first available FAQ set)`              | `includes/aeo/class-aeo-admin.php`                                 | 3971 | `Auto-append FAQ to generated posts (uses an available FAQ set)` (`first` might be too restrictive or imply an order not guaranteed) |
| `Search Console Site URL`                                                        | `autonomous-content-bot.php`                                       | 942  | `Google Search Console Site URL` (To clarify which Search Console)                                               |
| `AIza...` (placeholder for Google API Key)                                       | `includes/admin/class-acb-onboarding-wizard.php`                   | 274  | `AIza... (e.g., AIzaSyC-...)` (Provide a more complete example of the key format)                               |
| `Human review workflow is currently disabled. Enable it below to require approval for AI-generated content.` | `includes/aeo/class-aeo-admin.php`                                 | 5440 | `Human review workflow is currently disabled. Enable it below to require approval for AI-generated content before publishing.` (Add "before publishing" for clarity on when approval is needed) |
