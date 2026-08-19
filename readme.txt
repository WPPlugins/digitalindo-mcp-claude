=== Digitalindo MCP for Claude AI ===
Contributors:      abdhannan, digitalindo
Tags:              claude, ai, mcp, rest api, content management
Requires at least: 5.6
Tested up to:      7.0
Requires PHP:      7.4
Stable tag:        1.0.0
License:           GPLv2 or later
License URI:       https://www.gnu.org/licenses/gpl-2.0.html

Connect Claude AI to your WordPress site via MCP. Manage posts, categories, tags, media, and SEO — all from Claude AI.

== Description ==

**Digitalindo MCP for Claude AI** connects Claude AI to your WordPress website using the **Model Context Protocol (MCP)**. Once installed, you can instruct Claude to publish content, set SEO meta, and manage your site — without opening the dashboard.

Works with Claude.ai (web), Claude Code (CLI), and any MCP-compatible AI client.

---

### 🔌 What is MCP (Model Context Protocol)?

MCP is an open standard by Anthropic that allows AI models like Claude to connect to external tools and services. Claude AI Connector exposes your WordPress site as an MCP server — so Claude can read and write content just like a human would.

---

### ⚡ Key Features

**Post Management**
* Create new posts with title, content, excerpt, and status
* Update existing posts by ID
* Get post details and list all posts
* Set post status: draft, publish, pending, private
* Set custom post types

**SEO Automation (WordPress SEO AI)**
* Set Yoast SEO meta title and meta description
* Set Yoast focus keyword and canonical URL
* Set Rank Math SEO title, description, and focus keyword
* Auto-generate SEO-friendly slugs

**Content Organization**
* Create and assign categories
* Create and assign tags
* Manage custom taxonomies
* Set featured images from URL or media library

**Media Management**
* Upload images to the media library
* List media files
* Set featured images on posts

**Slug & Permalink Control**
* Set custom slugs on any post or page
* Auto-suggest SEO-friendly slugs based on title

---

### 🚀 How to Connect Claude to WordPress

1. Install and activate **Digitalindo MCP for Claude AI**
2. Go to **Settings → Digitalindo MCP for Claude AI** and copy your Claude Connection URL
3. Open Claude.ai → Settings → Connectors → Add Custom Connector
4. Paste the MCP Endpoint URL and API Key
5. Start giving Claude commands like: *"Create a new post titled 'Best AI Tools 2025' with Yoast focus keyword 'AI tools'"*

---

### 💬 Example Claude Commands

After connecting, you can tell Claude:

* *"Create a WordPress post titled 'Top 10 SEO Tips' with the content [...], set the Yoast meta description to [...], add it to the 'SEO' category, and publish it."*
* *"Update post ID 42: change the slug to 'top-10-seo-tips-2025' and set the focus keyword to 'SEO tips'."*
* *"List all draft posts and set their status to 'pending review'."*
* *"Upload this image and set it as the featured image for post ID 12."*

---

### 🔐 Authentication & Security

* Uses a **securely generated API key** (auto-generated on activation)
* Optional **WordPress Application Passwords** support
* All API endpoints are protected — no public access without authentication
* Your content stays on your server — no data is sent to third parties

---

---

### 🔒 External Services

This plugin does **not** transmit your data to any external service. All communication happens directly between Claude AI and your WordPress REST API endpoint. Your credentials and content stay on your server.

For information about how Claude AI handles data, see Anthropic's privacy policy at https://www.anthropic.com/privacy

---

### 🔧 Compatible SEO Plugins

* **Yoast SEO** (free and premium)
* **Rank Math SEO** (free and premium)
* Fallback to standard WordPress meta fields if no SEO plugin is active

---

### 📋 Requirements

* WordPress 5.6 or higher (Application Passwords required)
* PHP 7.4 or higher
* WordPress REST API must be enabled (default)
* Claude.ai Pro/Team account, or Claude Code CLI

---

### 🌐 About the Author

Digitalindo MCP for Claude AI is developed and maintained by **Abd Hannan** at [digi talindo](https://dgtalindo.id) — a digital agency specializing in AI-powered web solutions.

---

### 🔍 Target Use Cases

* WordPress AI integration for content teams
* Automated WordPress publishing via Claude AI
* SEO meta management through natural language commands
* MCP server for WordPress developers
* Content workflow automation for agencies

== Installation ==

= Automatic Installation =

1. Log in to your WordPress admin panel
2. Go to **Plugins → Add New**
3. Search for **"Digitalindo MCP"**
4. Click **Install Now**, then **Activate**

= Manual Installation =

1. Download the plugin ZIP file
2. Go to **Plugins → Add New → Upload Plugin**
3. Upload the ZIP and click **Install Now**
4. Activate the plugin

= After Activation =

1. Navigate to **Settings → Digitalindo MCP for Claude AI**
2. Copy the **Claude Connection URL**
3. Add it to Claude.ai or Claude Code as a custom connector
4. Start managing your WordPress content with AI!

== Frequently Asked Questions ==

= Does this plugin work with Claude.ai web? =

Yes! Go to Claude.ai → Settings → Connectors → Add Custom, then paste your MCP Endpoint URL and API Key. Works on Pro and Team plans.

= Does this work with Claude Code (CLI)? =

Yes. Add the MCP server config to your `~/.claude/claude_desktop_config.json` file. Detailed instructions are on the plugin settings page.

= Is my WordPress data sent to Anthropic or any third party? =

No. Your data stays on your server. The plugin only exposes a local API endpoint. Claude AI connects directly to your WordPress site — no middleman.

= Does it support custom post types? =

Yes! You can specify any registered post type when creating or updating posts via Claude.

= What SEO plugins are supported? =

Yoast SEO and Rank Math are fully supported. If neither is active, the plugin falls back to standard WordPress post meta fields.

= Can I restrict what Claude can do? =

Yes. On the settings page, you can enable or disable individual tools (e.g., disable post deletion, restrict to draft-only).

= Is it compatible with WordPress Multisite? =

Each site in a multisite network needs its own API key. The plugin is compatible with multisite but manages keys per-site.

= Do I need to know coding to use this? =

No. Installation is the same as any WordPress plugin. The settings page gives you everything you need to connect Claude.

== Screenshots ==

1. Settings page — copy your MCP endpoint URL and API key
2. Claude.ai connector setup — paste the endpoint and key
3. Example Claude command creating a post with Yoast SEO
4. Post created in WordPress dashboard with all fields populated

== Changelog ==

= 1.0.0 =
* Initial release
* MCP server with JSON-RPC 2.0 over HTTP
* Tools: create_post, update_post, get_post, list_posts, delete_post
* Tools: set_yoast_seo, set_rankmath_seo
* Tools: create_category, list_categories, create_tag, list_tags
* Tools: upload_media, list_media, set_featured_image
* Admin settings page with API key management
* Application Passwords support
* Compatible with Yoast SEO and Rank Math

== Upgrade Notice ==

= 1.0.0 =
Initial release. No upgrade steps required.
