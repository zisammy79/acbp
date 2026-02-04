# Autonomous Content Bot - Project Overview

This document provides a comprehensive overview of the "Autonomous Content Bot" WordPress plugin, designed to aid in understanding its purpose, architecture, development practices, and operational procedures.

## 🚀 Project Overview

The Autonomous Content Bot is an AI-powered WordPress plugin that automates the entire content creation lifecycle. It leverages Large Language Models (LLMs) and image generation AI to produce high-quality, SEO-optimized articles and publishes them directly to WordPress as drafts. The primary goal is to significantly improve website search engine ranking through an SEO-first content strategy.

**Key Features:**

*   **SEO-First Content Strategy:** Built-in SEO analysis generates keywords and user questions.
*   **Content Planning:** Tools for structuring and organizing content ideas.
*   **Multi-Provider LLM Support:** Integrates with OpenAI (GPT-4o, o1), Anthropic (Claude Opus 4, Sonnet 4), and Google AI (Gemini 2.5 Pro).
*   **Smart Model Selection:** Differentiates between "Power Models" for article generation and "Speed Models" for faster, cheaper tasks.
*   **Image Generation:** Automatically creates images using DALL-E, Stability AI, or Google Gemini Imagen, with fallbacks to Pexels/Unsplash.
*   **Gutenberg Compatible:** Generates content in WordPress block editor format.
*   **Advanced Features:** Includes Google Analytics integration for data-driven strategy, content refresh queuing, smart internal linking, automated SEO optimization, fact-checking, and social media promotion (Twitter/X, LinkedIn).
*   **Scheduled Generation & Dry Run Mode:** Offers automation via WP-Cron and a testing mode.

**Core Technologies:**

*   **PHP:** The plugin is developed using PHP, adhering to WordPress plugin development standards.
*   **WordPress API:** Utilizes WordPress hooks, settings API, cron system, and AJAX for integration.
*   **External AI Services:** Relies heavily on APIs from OpenAI, Anthropic, Google AI (Gemini), Stability AI, Pexels, and Unsplash.

**Architecture:**

The plugin employs an **agent-based pipeline architecture**. An `Orchestrator` class manages the execution of specialized agents, each responsible for a specific task in the content generation flow.

**Pipeline Flow:**

`Content Planning` → `Source Post` → `Content Analysis` → `Topic Selection` → `SEO Analysis` → `Article Generation` → `Fact Checking` → `Image Generation` → `Internal Linking` → `WordPress Publishing` → `Social Promotion`

**Key Components:**

*   **Orchestrator:** Central controller managing agent execution.
*   **Specialized Agents:** Fifteen distinct classes (e.g., `Content_Analysis_Agent`, `Article_Generation_Agent`, `WordPress_Publisher_Agent`) handling specific tasks.
*   **LLM Providers:** Implemented using a Strategy pattern (`interface-llm-provider.php`, `class-base-llm-provider.php`, and specific client classes like `class-google-client.php`) for flexible integration with different AI models.
*   **Social Providers:** Similar strategy pattern for integrating with social media platforms.
*   **Content State:** A data container (`class-content-state.php`) passed through the pipeline.

## 🛠️ Building and Running

As a WordPress plugin, there isn't a traditional "build" process involving compilation. The "building" aspect involves packaging the PHP files into a `.zip` archive for distribution.

### Installation

The plugin can be installed via three methods:

1.  **WordPress Admin Upload (Recommended):**
    *   Navigate to `Plugins` → `Add New` in your WordPress dashboard.
    *   Click `Upload Plugin`, select `autonomous-content-bot-v10-fixed.zip`, and click `Install Now`.
    *   Activate the plugin.
2.  **FTP/Manual Upload:**
    *   Extract `autonomous-content-bot-v10-fixed.zip`.
    *   Upload the resulting `acbp2` folder to `/wp-content/plugins/` via FTP.
    *   Activate the plugin from the WordPress `Plugins` menu.
3.  **WP-CLI:**
    ```bash
    wp plugin install /path/to/autonomous-content-bot.zip --activate
    ```

### Configuration

After installation, the plugin requires configuration through its dedicated admin settings page:

1.  Go to `Content Bot` → `Settings` in the WordPress admin menu.
2.  **API Keys:** Provide API keys for at least one LLM provider (OpenAI, Anthropic, or Google AI). Optional keys for image generation (Stability AI, Pexels, Unsplash) and social media (Twitter/X, LinkedIn) can also be configured.
3.  **Model Selection:** Choose "Power Models" for article generation (e.g., GPT-4o, Claude Opus 4, Gemini 2.5 Pro) and "Speed Models" for faster tasks (e.g., GPT-4o Mini, Claude 3.5 Haiku, Gemini 2.0 Flash).
4.  **Scheduling:** Enable and configure automatic content generation frequency (Hourly, Twice Daily, Daily, Weekly) and posts per run.
5.  **Generation Settings:** Adjust minimum/maximum word counts and select post type (Post or Page).
6.  **Advanced Features:** Configure Google Analytics integration, content refresh queue, smart internal linking, and social media promotion settings if desired.
7.  Save all changes.

### Running Content Generation

*   **Manual Run:** A "Run Now" button is available on the plugin's settings page for immediate content generation.
*   **Scheduled Run:** If enabled in settings, content generation will occur automatically based on the configured frequency via WP-Cron.

## 📝 Development Conventions

### Coding Standards

*   **PHP:** The plugin adheres to object-oriented programming (OOP) principles, utilizing classes and interfaces extensively. WordPress coding standards are implicitly followed given its nature as a plugin.
*   **File Naming:** Classes are named with `class-` prefix (e.g., `class-orchestrator.php`), and interfaces with `interface-` prefix (e.g., `interface-llm-provider.php`), following common WordPress conventions.
*   **Namespace/Prefixing:** Most core classes and functions are prefixed with `ACB_` (e.g., `ACB_Orchestrator`, `ACB_LLM_Client`) to prevent naming collisions within the WordPress environment. The main plugin class `Autonomous_Content_Bot` is an exception to this prefixing rule.
*   **DocBlocks:** Code includes DocBlocks for classes, methods, and functions, providing clear documentation.

### Architectural Patterns

*   **Singleton Pattern:** The main `Autonomous_Content_Bot` class implements a singleton pattern (`get_instance()`) to ensure only one instance of the plugin runs.
*   **Strategy Pattern:** Extensively used for integrating with different LLM and social media providers. An `interface-llm-provider.php` defines the contract, and concrete implementations (e.g., `class-openai-client.php`, `class-google-client.php`) provide specific API interactions.
*   **Factory Pattern:** The `class-llm-client.php` likely acts as a factory, creating instances of the appropriate LLM provider based on user settings.
*   **Agent-Based Design:** The core logic is modularized into specialized "agents," promoting separation of concerns and reusability.

### Plugin Activation/Deactivation

*   **Activation (`activate()` method):**
    *   Creates a log directory (`wp-content/acb-logs/`) and protects it with an `.htaccess` file.
    *   Sets default plugin options if they don't already exist.
    *   Flushes WordPress rewrite rules.
*   **Deactivation (`deactivate()` method):**
    *   Clears any scheduled WP-Cron events registered by the plugin to prevent orphaned cron jobs.

### Logging

The plugin includes a robust logging mechanism, writing messages to `wp-content/acb-logs/acb.log`. Logging can be enabled/disabled and its level configured (`debug`, `info`, `warning`, `error`) via the admin settings.

### Internationalization (i18n)

The use of `__` and `_e` WordPress internationalization functions (`__( 'Text', 'autonomous-content-bot' )`) indicates that the plugin is built to be translatable.

## 🧪 Testing

The plugin settings page includes functionality to "Test Connection" for API providers and a "Run Now" button for manual content generation, which can be used for testing. The `readme.txt` and `INSTALLATION_GUIDE.md` also provide guidance on testing the installation and generated content.

## 📁 File Structure

The project maintains a well-organized file structure:

```
acbp2/
├── autonomous-content-bot.php         # Main plugin file, entry point
├── readme.txt                          # WordPress.org compatible readme
├── publish_content.php                 # Helper script
├── assets/
│   ├── css/
│   │   ├── admin.css                  # Admin styles
│   │   └── frontend.css               # Frontend styles
│   └── js/
│       └── admin.js                   # Admin JavaScript for settings page
└── includes/
    ├── class-orchestrator.php          # Pipeline controller
    ├── class-llm-client.php            # LLM factory/facade
    ├── class-base-agent.php            # Base class for all agents
    ├── class-content-state.php         # Data container for pipeline state
    ├── class-content-planner.php
    ├── class-schema-generator.php
    ├── admin/
    │   └── class-content-planner-page.php
    ├── aeo/
    │   ├── class-aeo-admin.php
    │   ├── class-aeo-faq.php
    │   ├── class-aeo-humans-txt.php
    │   ├── class-aeo-llms-txt.php
    │   ├── class-aeo-module.php
    │   ├── class-aeo-multilingual.php
    │   ├── class-aeo-schema.php
    │   ├── class-aeo-sources.php
    │   ├── class-content-gap-analyzer.php
    │   ├── class-content-refresh-manager.php
    │   ├── class-originality-checker.php
    │   ├── class-pipeline-config.php
    │   ├── class-readability-checker.php
    │   ├── class-review-workflow.php
    │   └── class-value-gate.php
    ├── llm-providers/
    │   ├── interface-llm-provider.php  # Interface for LLM clients
    │   ├── class-base-llm-provider.php # Base class for LLM clients
    │   ├── class-openai-client.php     # OpenAI integration
    │   ├── class-anthropic-client.php  # Anthropic integration
    │   └── class-google-client.php     # Google AI integration (Gemini)
    ├── agents/                         # Directory for specialized agent classes
    │   ├── class-analytics-agent.php
    │   ├── class-article-generation-agent.php
    │   ├── class-competitor-analysis-agent.php
    │   ├── class-content-analysis-agent.php
    │   ├── class-content-brief-agent.php
    │   ├── class-content-refresh-agent.php
    │   ├── class-fact-checking-agent.php
    │   ├── class-image-generation-agent.php
    │   ├── class-image-prompt-agent.php
    │   ├── class-internal-linking-agent.php
    │   ├── class-seo-analysis-agent.php
    │   ├── class-serp-strategy-agent.php
    │   ├── class-social-promotion-agent.php
    │   ├── class-topic-selection-agent.php
    │   └── class-wordpress-publisher-agent.php
    └── social-providers/               # Directory for social media provider classes
        ├── interface-social-provider.php
        ├── class-twitter-provider.php
        └── class-linkedin-provider.php
```
