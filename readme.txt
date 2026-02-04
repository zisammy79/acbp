=== Autonomous Content Bot ===
Contributors: autonomouscontentbot
Tags: ai, content generation, automation, llm, openai, anthropic, claude, gemini, dall-e, seo
Requires at least: 5.8
Tested up to: 6.4
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

An AI-powered, SEO-optimized content generation plugin that analyzes existing content, generates new articles using LLMs, creates images, and publishes drafts automatically.

== Description ==

Autonomous Content Bot is a sophisticated WordPress plugin that handles the entire content creation lifecycle internally. It analyzes your existing site content for inspiration, uses Large Language Models (LLMs) to generate new high-quality, SEO-optimized articles and image prompts, calls image generation AI, and publishes the final articles directly to WordPress as drafts.

**The primary goal is to significantly improve your website's search engine ranking** on platforms like Google, Gemini, and ChatGPT through a robust, SEO-first content strategy.

= Key Features =

* **SEO-First Content Strategy** - Built-in SEO analysis generates keywords and user questions for optimized content
* **Multi-Provider LLM Support** - Works with OpenAI (GPT-4o, o1), Anthropic (Claude Opus 4, Sonnet 4), and Google AI (Gemini 2.5 Pro)
* **Smart Model Selection** - Uses "Power Models" for quality article generation and "Speed Models" for faster, cheaper tasks
* **Token Efficiency** - Minimizes API costs by summarizing long content and using local logic where possible
* **Image Generation** - Automatically creates images using DALL-E or Stability AI
* **Gutenberg Compatible** - Generates proper WordPress block editor format
* **Content Type Selection** - Generate content as Posts or Pages
* **Scheduled Generation** - Set up automatic content creation on your schedule
* **Dry Run Mode** - Test topic generation without creating full articles

= SEO Optimization =

Each generated article is optimized for search engines:

* **Keyword Integration** - SEO keywords are naturally incorporated throughout the content
* **User Questions** - Common user questions are answered within the article (great for featured snippets)
* **Semantic Relevance** - LSI keywords improve topical authority
* **Structured Content** - Clear headings and sections for better readability and SEO
* **AI Search Ready** - Optimized for both traditional search and AI platforms (Google, Gemini, ChatGPT)

= How It Works =

1. **Content Analysis** - Analyzes a random published post from your site
2. **Topic Brainstorming** - Generates 10 related but unique topic ideas
3. **Topic Selection** - Filters topics against existing content to avoid duplicates
4. **SEO Analysis** - Generates relevant keywords and user questions for the chosen topic
5. **Article Generation** - Writes a full, SEO-optimized article incorporating keywords and answering questions
6. **Image Creation** - Generates relevant images for the article
7. **Publishing** - Creates a draft post/page with images and featured image set

= Architecture =

The plugin uses an agent-based design with specialized PHP classes:

* `Content_Analysis_Agent` - Summarizes and brainstorms topics
* `Topic_Selection_Agent` - Filters and selects the best topic
* `SEO_Analysis_Agent` - Generates SEO keywords and user questions
* `Article_Generation_Agent` - Writes the full SEO-optimized article
* `Image_Prompt_Agent` - Creates image generation prompts
* `Image_Generation_Agent` - Calls image APIs
* `WordPress_Publisher_Agent` - Handles post/page creation

== Installation ==

1. Upload the `autonomous-content-bot` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to 'Content Bot' in the admin menu
4. Configure your API keys and settings
5. Run manually or enable scheduled generation

= Minimum Requirements =

* WordPress 5.8 or higher
* PHP 7.4 or higher
* At least one LLM API key (OpenAI, Anthropic, or Google)
* Image API key (optional, for image generation)

== Configuration ==

= API Keys =

You need at least one LLM provider API key:

* **OpenAI** - Get your key at https://platform.openai.com/api-keys
* **Anthropic** - Get your key at https://console.anthropic.com/
* **Google AI** - Get your key at https://makersuite.google.com/app/apikey

For image generation (optional):

* **OpenAI DALL-E** - Uses same OpenAI API key
* **Stability AI** - Get your key at https://platform.stability.ai/

= Model Selection =

* **Power Model** - Used for article generation. Choose higher quality models like GPT-4o, Claude Opus 4, or Gemini 2.5 Pro
* **Speed Model** - Used for brainstorming, SEO analysis, and simple tasks. Choose faster/cheaper models like GPT-4o Mini, Claude 3.5 Haiku, or Gemini 2.0 Flash

= Scheduling =

* Enable/disable automatic generation
* Set frequency: Hourly, Twice Daily, Daily, or Weekly
* Configure posts per run (1-10)

= Dry Run Mode =

When enabled, the plugin will:
1. Analyze content and generate topics
2. Email the approved topics to the admin
3. NOT generate full articles or images

This is useful for testing and reviewing topics before committing to full generation.

== Frequently Asked Questions ==

= How much does it cost to run? =

Costs depend on your chosen models and generation frequency. Typical costs per article:

* Speed Model tasks: $0.01 - $0.05
* Power Model (article): $0.10 - $0.50
* Image generation: $0.02 - $0.12 per image

Total per article: approximately $0.15 - $0.75

= Can I use multiple LLM providers? =

Currently, the plugin uses one provider at a time for text generation. You can switch providers in settings at any time.

= Are generated articles published immediately? =

No, all articles are created as drafts. You can review and edit them before publishing.

= How does it avoid duplicate content? =

The Topic Selection Agent uses local PHP similarity checking to compare generated topics against your existing post titles. Topics that are too similar are filtered out.

= What if no unique topics are found? =

The generation cycle stops gracefully and logs the result. No article is created for that cycle.

= Can I customize the article length? =

Yes, you can set minimum and maximum word counts in the settings (default: 800-1500 words).

== Screenshots ==

1. Main settings page with API configuration
2. Model selection for Power and Speed models
3. Scheduling options
4. Logs viewer

== Changelog ==

= 1.0.0 =
* Initial release
* SEO-first content strategy with keyword and question optimization
* SEO Analysis Agent for keyword research and user question generation
* Multi-provider LLM support (OpenAI, Anthropic, Google)
* Updated model support (GPT-4o, Claude Opus 4, Gemini 2.5 Pro, and more)
* Power/Speed model strategy
* Content type selection (Post or Page)
* Image generation with DALL-E and Stability AI
* Gutenberg block format output
* Scheduled generation with WP-Cron
* Dry run mode
* Comprehensive logging

== Upgrade Notice ==

= 1.0.0 =
Initial release of Autonomous Content Bot.

== Privacy ==

This plugin sends data to third-party AI services:

* **Text content** is sent to your configured LLM provider (OpenAI, Anthropic, or Google) for analysis and generation
* **Image prompts** are sent to your configured image provider (OpenAI or Stability AI)

No data is sent to the plugin developers. Please review the privacy policies of your chosen AI providers:

* OpenAI: https://openai.com/privacy
* Anthropic: https://www.anthropic.com/privacy
* Google: https://policies.google.com/privacy
* Stability AI: https://stability.ai/privacy-policy

== Support ==

For support, feature requests, or bug reports, please visit the plugin's support forum or GitHub repository.

== Credits ==

Built with the power of:

* OpenAI GPT models
* Anthropic Claude models
* Google Gemini models
* DALL-E image generation
* Stability AI image generation
