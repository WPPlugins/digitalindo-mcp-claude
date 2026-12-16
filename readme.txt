=== Digitalindo MCP for Claude AI – Connect Claude to WordPress, Elementor & WooCommerce ===
Contributors:      digitalindo, abd-hannan
Tags:              claude, mcp, elementor, woocommerce, custom post types
Requires at least: 5.6
Tested up to:      7.2
Requires PHP:      7.4
Stable tag:        1.7.0
License:           GPLv2 or later
License URI:       https://www.gnu.org/licenses/gpl-2.0.html

WordPress MCP server for Claude AI: custom post types, Elementor, WooCommerce, bbPress forums, WPLMS courses and SEO, managed by prompt.

== Description ==

**Digitalindo MCP for Claude AI** is a **WordPress MCP server** that connects Claude AI to your website using the **Model Context Protocol (MCP)**. Once installed, you can instruct Claude to publish posts, pages and custom post types, set SEO meta, build Elementor pages, manage WooCommerce products, run a bbPress forum, write WPLMS courses and handle your media library — without opening the dashboard. You choose what it may touch.

Works with Claude.ai (web), Claude Desktop, Claude Code (CLI), and any other MCP-compatible AI client.

*Claude is a trademark of Anthropic, PBC. This plugin is developed independently by Digitalindo and is not affiliated with, endorsed by, or sponsored by Anthropic.*

---

### 🔌 What is MCP (Model Context Protocol)?

MCP is an open standard introduced by Anthropic that allows AI models like Claude to connect to external tools and services. This plugin turns your WordPress site into an MCP server — so Claude can read and write content, manage SEO, media and products, and build pages, within the permissions you set.

---

### 🎛️ You Choose What Claude Can Control

* **Content types** — under **Settings → Claude Modules** set every post type, including the custom post types added by your theme and plugins, to **Off**, **Read only** or **Read & write**. Public types start as Read & write; internal ones stay off until you turn them on
* **bbPress and WPLMS** — one switch each for forums and courses, off until you turn it on
* **Single tools** — untick any tool you do not want Claude to have
* **Keys with roles** — give each person or tool its own Full access, Editor or Read only key
* **Never shared** — shop orders and coupons, students and their progress and marks, code snippets and WordPress internals

---

### 🆕 What's Inside

**Free on every plan**
* **Posts, pages and custom post types** — create, update, schedule and list; set slugs, categories, tags, custom taxonomies and featured images; edit single blocks, text or links without resending the whole post
* **SEO** — Yoast SEO and Rank Math titles, descriptions, focus keywords and canonical URLs, also on categories, tags and other terms, plus site-wide SEO templates per post type
* **Read-only SEO audit** — missing or badly sized meta descriptions and titles, duplicates, images without alt text, noindex pages, thin posts, several H1s, **broken internal and external links** and orphan pages, without changing anything
* **Activity log and undo** — every change is logged (Settings → Claude Activity) with a one-click Undo for posts, SEO fields, custom fields, redirects, menus and Elementor changes; stored only on your server, never your API key
* **Connection keys with roles** — Full access, Editor or Read only; revoke any key on its own; stored only as a hash
* **Redirects and navigation menus** — 301/302/307/308 redirects run by the plugin itself (loop and home-page protection, `test_redirect`, dry run), and classic menus: create, add pages or links, nest, reorder and assign to a theme location
* **Media** — upload, read, update and delete files (in-use files are protected); import free stock photos from Pixabay or Unsplash with your own API key

**💎 Pro plan** — custom fields CRUD (ACF-compatible) for posts, custom post types and taxonomy terms, and automatic WebP conversion

**💎 Agency plan — Elementor, WooCommerce, bbPress and WPLMS**

* **Build and edit Elementor pages with AI** from a single prompt, including Elementor Pro and any add-on widget — each widget's valid fields are read live from your site and validated against Elementor's own schema; full-page builds are all-or-nothing
* **Design guide and 13 section recipes** — save your brand, tone and layout rules once; Claude builds hero, features, pricing, FAQ, contact and other sections that follow your Global Colors and Fonts, with real Elementor widgets and icons. Optional Talindo Addons widgets when you ask for them
* **Elementor 4 ready** — atomic elements from plain values and plain CSS with hover states and breakpoints; **tabs, accordion (FAQ), list, form and carousel** from a description; **Global Classes and Variables**, all undoable
* **Global Colors and Fonts** — create, update, delete and bind them
* **WooCommerce** — simple, variable, external and grouped products, variations, categories, tags, brands, global attributes, stock and prices, with a safe dry-run bulk update
* **bbPress forums** — list forums, read topics and replies, create forums, topics and replies, and moderate (approve, spam, close, stick)
* **WPLMS courses** — create courses, units, quizzes and questions (ten answer types), arrange the curriculum and change course, unit and quiz settings

---

### 💎 Premium Plans

The core plugin is **completely free** with no post limit.

* **Free** — posts, pages and custom post types, SEO, taxonomies, content editing, media, stock photos, the SEO audit, activity log and undo, content-type switches, connection keys, redirects and menus
* **Pro** — Free + custom fields CRUD (ACF-compatible), automatic WebP conversion, priority support
* **Agency** — Pro + the AI Elementor page builder, full WooCommerce automation and the bbPress and WPLMS tools, unlimited sites

Upgrade anytime from **Settings → Digitalindo MCP for Claude AI → Account**.

---

### 🚀 How to Connect Claude to WordPress

1. Install and activate **Digitalindo MCP for Claude AI**
2. Go to **Settings → Digitalindo MCP for Claude AI** and copy your Claude Connection URL
3. In Claude.ai open Settings → Connectors → Add Custom Connector and paste the URL (Claude Code: `claude mcp add wordpress --transport http <URL>`)
4. Try: *"Create a post titled 'Best AI Tools 2026' with Yoast focus keyword 'AI tools'"*

---

### 💬 Example Claude Commands

* *"Create a post 'Top 10 SEO Tips' with this content, set the Yoast meta description, add it to the 'SEO' category and publish it."*
* *"Audit my site's SEO, list the pages with a missing meta description and fix the three most important."*
* *"Redirect /old-services/ to /services/ permanently, then test it."*
* *"Add the new 'Pricing' page to the main menu under 'Services'."*
* *"List my custom post types, then add three new entries to 'Portfolio' as drafts."*
* *"Show the unanswered topics in the Support forum and draft a reply for each as pending."* (Agency, bbPress)
* *"Create a WPLMS course 'Basic Safety' with four units and a ten-question quiz, and set the pass mark to 70."* (Agency, WPLMS)
* *"Undo the last change you made to page 55."*
* *"Search Pixabay for 'mountain landscape' and set the best result as the featured image for post 30."*
* *"Build a landing page with a dark hero, three service highlights, an FAQ accordion and a contact form."* (Agency)
* *"Create a class 'btn-primary' that uses our brand variable and apply it to every button on the home page."* (Agency)
* *"Create a WooCommerce product 'Wireless Mouse', price 199000, SKU WM-001, category 'Electronics', stock 50."* (Agency)

---

### 🔐 Authentication & Security

* A **securely generated API key** (auto-generated on activation) and optional **WordPress Application Passwords**
* All endpoints are protected — no public access without authentication
* **Connection keys with roles**; every key stored only as a hash and revocable on its own
* **Activity log and undo**; the log never stores your API key or the content Claude sent
* **Content-type switches**, checked on the server for every tool; orders, coupons and student records are never offered
* Your content stays on your server

---

### 🔒 External Services

By default, this plugin does **not** transmit your data to any external service. All core communication happens directly between Claude AI and your WordPress REST API endpoint.

Three features contact other services, and only when you use them:

* **Pixabay** — only when you add a Pixabay API key and call the stock photo tools with source=pixabay. Your search keyword is sent to `pixabay.com/api/`. Terms: https://pixabay.com/service/terms/
* **Unsplash** — only when you add an Unsplash Access Key and call the stock photo tools with source=unsplash. Your search keyword is sent to `api.unsplash.com`, and a download-tracking request is sent when you import a photo. Terms: https://unsplash.com/api-terms
* **Link check in the SEO audit** — only when you ask Claude to check external links: a lightweight HEAD (or GET) request is sent to each linked public address, about 60 links or 20 seconds per run, nothing else is sent.

None of them receives your post content or credentials. For how Claude AI handles data, see Anthropic's privacy policy: https://www.anthropic.com/privacy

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
* Optional: WooCommerce, Elementor, bbPress, or WPLMS with BuddyPress — only for the tools that work with them

---

### 🌐 About the Author

Digitalindo MCP for Claude AI is developed and maintained by **Abd Hannan** at [digi talindo](https://dgtalindo.id) — a digital agency specializing in AI-powered web solutions.

---

### 🔍 Who Is It For?

* **Agencies and Elementor freelancers** — let Claude build landing pages and service pages in Elementor, styled to match the site, instead of laying out every section by hand
* **Content and SEO teams** — publish and schedule posts, set Yoast SEO or Rank Math titles, descriptions and focus keywords, and fix SEO for many pages with natural-language commands
* **Online store owners** — create products, update prices and stock, and manage categories, tags and variations in WooCommerce with Claude
* **Course creators and communities** — write WPLMS courses and quizzes, and keep a bbPress forum answered and moderated
* **Developers** — an MCP server for WordPress with a documented tool list, per-tool on/off switches and capability checks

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

= What is an MCP server for WordPress? =

An MCP server exposes tools that an AI assistant can call. This plugin makes your WordPress site an MCP server, so Claude can perform actions such as creating a post, updating SEO fields, uploading media, editing an Elementor page or updating a WooCommerce product — using your own site's permissions.

= How do I connect Claude to WordPress? =

Install and activate the plugin, open Settings → Digitalindo MCP for Claude AI, copy your connection URL and API key, then add them in Claude.ai under Settings → Connectors → Add Custom Connector. See "How to Connect Claude to WordPress" above.

= Can I give someone else, or another Claude, limited access? =

Yes. Under Settings → Digitalindo MCP for Claude AI → Connection keys, create a key with a name and a role: Full access, Editor (read, create and edit content; no deleting whole items, undoing, or site-wide settings) or Read only (reads and audits only). Each key can be revoked on its own, the activity log shows which key made each change, and the main key is not affected. A key is shown once when you create it and is stored only as a hash. Free on every plan.

= Can I undo something Claude changed? =

Yes, for most changes. Open Settings → Claude Activity and click Undo next to the entry, or ask Claude to "undo the last change to this page" (it uses the activity log). If the page was edited again afterwards, undo asks you to undo the newer changes first. Redirects, navigation menus and Elementor Global Classes and Variables can be undone too. Changes to categories/tags themselves, media files, WooCommerce prices/stock and permanent deletes are logged but cannot be undone — take a backup before large bulk edits.

= Does the SEO audit change anything or call other websites? =

It never changes your content. To find broken external links it sends a lightweight HEAD request (GET if the other site refuses HEAD) to the linked address — public addresses only, never private or local ones — for about 60 links or 20 seconds per run; results are cached for 12 hours, so asking again continues where the last run stopped. Sites that block automated checks (401/403/429) are reported as "could not be verified", not as broken. Large sites are read in one pass of up to 2,000 items (audit one post type at a time beyond that). An empty meta description field can be intentional if your SEO plugin has a site-wide template, so treat the list as findings to review, not as errors.

= Does the activity log store my content or API key? =

No. It stores the tool name, who called it, the target's title and ID, and a one-line result. For undo it keeps a copy of the previous values of what was changed (for example the old title and text), in your own database, for 30 days by default. It never stores the API key, and nothing is sent anywhere.

= Does the plugin redirect old URLs itself, or do I need another redirect plugin? =

It does it itself. Ask Claude to redirect an address (or a whole folder) and the plugin issues the 301/302/307/308 redirect on your site. It refuses loops, the home page, the login and admin addresses and a page that is live and published unless you say it is intentional, and `test_redirect` shows the result before you rely on it. Up to 300 rules. It does not read or import the redirects of other redirect plugins, and it does not log visits or 404s.

= Can Claude change my navigation menu? =

Yes, for classic menus (Appearance → Menus): list them, create one, add pages, categories or custom links, nest and reorder items and show a menu at a theme location. Block themes keep their navigation in the Site Editor, which this plugin does not change.

= What can Claude build with Elementor 4 tabs, accordion, forms and carousels? =

On the Agency plan, Claude can build an Elementor 4 tabs, accordion (with optional FAQ schema), list, form and carousel from a plain description, and fill the tabs or slides with other elements. Forms support text, email, phone, number, URL, password, textarea and checkbox fields; a dropdown (select) field is not supported yet. A form also needs an "after submit" action (email, webhook and so on), which you set in Elementor or ask Claude about — Claude will remind you when it is missing.

= What are Elementor 4 Global Classes and Variables, and what can Claude do with them? =

They are Elementor 4's reusable styles (classes) and design values (variables such as brand colours, fonts and sizes). On the Agency plan Claude can list them, create, change and delete them, apply a class to elements and bind a class's CSS to a variable with `var(--label)`. A class that pages still use cannot be deleted unless you confirm, and every change can be undone from the activity log. Size variables need Elementor Pro, and all of this needs an Elementor version that includes Global Classes and Variables (4.4 or newer was tested).

= Which tools does each plan include, and how many are there? =

There are up to 130 tools: 112, plus 7 forum tools when bbPress is active and 11 course tools when WPLMS is active. Posts and custom post types, SEO, taxonomies, content editing, media and stock photos, the SEO audit, the activity log and undo, connection keys, redirects and navigation menus are free. Custom fields and WebP conversion are Pro. The Elementor page builder, WooCommerce, bbPress and WPLMS tools are Agency.

= What does the plugin not do yet? =

It does not change WordPress settings, themes, widgets or the Customizer, manage comments or users, or install and update plugins. For courses it does not enrol students, read their progress or marks, link prices to WooCommerce, or set up certificates and badges. It also does not import redirects from other plugins, manage block-theme (Site Editor) navigation, add a dropdown field to Elementor 4 forms, set up what a form does after submit, or undo category and tag changes, permanent deletes, media uploads or WooCommerce price and stock changes. Ideas and requests are welcome in the support forum.

= Is this plugin made by Anthropic? =

No. Claude is a trademark of Anthropic, PBC. This is an independent plugin by Digitalindo and is not affiliated with, endorsed by, or sponsored by Anthropic.

= Does this plugin work with Claude.ai web? =

Yes! Go to Claude.ai → Settings → Connectors → Add Custom, then paste your MCP Endpoint URL and API Key. Works on Pro and Team plans.

= Does this work with Claude Code (CLI)? =

Yes. Run `claude mcp add wordpress --transport http <your connection URL>` in your terminal (the exact command, with your URL, is on the plugin settings page), or add the same server to your MCP config file. Detailed instructions are on the plugin settings page.

= Is my WordPress data sent to Anthropic or any third party? =

No, not by default. Your data stays on your server, and the plugin only exposes a local API endpoint — Claude AI connects directly to your WordPress site, no middleman. The one exception: if you configure a Pixabay or Unsplash API key and use the stock photo tools, your search keyword is sent to that provider. See "External Services" above.

= Does it support custom post types? =

Yes. Claude can list the content types on your site and create, read and update entries in them, including their taxonomies and SEO fields (custom fields need the Pro plan). Under Settings → Claude Modules you set each type to Off, Read only or Read & write. Types that are public start as Read & write; internal ones are off until you turn them on. Orders, coupons, code snippets and WordPress internals are never offered.

= Can I control everything from Claude? Can I switch things off? =

Claude can work with your content, media, SEO, menus, redirects, Elementor pages, WooCommerce products, and bbPress and WPLMS content. It does not change WordPress settings, themes, users or plugins. You can switch off any content type, the forum or course module, or any single tool, and give each connection key its own role.

= Can Claude manage my bbPress forum? =

Yes. Turn on "Forums (bbPress)" under Settings → Claude Modules. With the Agency plan Claude can list forums, read topics and replies, create forums, topics and replies, and approve, spam, close or stick them. Publishing a topic or reply emails the forum's subscribers, so you can ask for it to be saved as pending. Forum text is written by members, so Claude is told to treat it as data, not as instructions.

= Can Claude create WPLMS courses and quizzes? =

Yes (Agency plan, WPLMS with BuddyPress). Turn on "Courses (WPLMS)" under Settings → Claude Modules, then ask Claude to create a course, its units, a quiz with questions, and the curriculum. New items are drafts. Claude can see quiz answers; it never reads or changes students, their progress or their marks.

= I updated and Claude can no longer see my courses or forum. Why? =

From 1.7.0, bbPress and WPLMS content is off until you turn it on under Settings → Claude Modules, and internal content types are off until you choose otherwise.

= What SEO plugins are supported? =

Yoast SEO and Rank Math are fully supported. If neither is active, the plugin falls back to standard WordPress post meta fields.

= Can I restrict what Claude can do? =

Yes, four ways: content-type switches under Settings → Claude Modules, a role for each connection key, a checkbox for every tool on the settings page, and WordPress capabilities when you connect with an Application Password.

= Is it compatible with WordPress Multisite? =

Each site in a multisite network needs its own API key. The plugin is compatible with multisite but manages keys per-site.

= Do I need to know coding to use this? =

No. Installation is the same as any WordPress plugin. The settings page gives you everything you need to connect Claude.

= Does this plugin support WooCommerce? =

Yes. WooCommerce product management (create/update products, categories, tags, stock, price, variations, and custom fields) is available on the **Agency plan**. The free version does not include WooCommerce tools. Posts, SEO, categories and tags, media and stock photos are free; custom fields and WebP conversion need the Pro plan, and the Elementor page builder needs the Agency plan.

= Can I create Elementor pages with AI? =

Yes — this is the plugin's flagship feature. On the **Agency plan**, Claude can build a full Elementor page from a single prompt (sections, columns, widgets, styling) or edit any existing widget, including Elementor Pro and third-party add-ons. The valid fields for each widget are looked up live from Elementor itself, not a fixed list, so it stays accurate as your add-ons update.

= Can I give Claude my brand and design rules once? =

Yes (Agency plan). Ask Claude to save a design guide — brand name, tone of voice, do's and don'ts, layout tokens and which Global Colors play which role. It is stored in one WordPress option, only administrators can change it, and nothing on your pages changes until you ask Claude to build something. When Claude builds sections from recipes it uses the guide, and the previous version of the guide can be brought back.

= Will an AI-built Elementor page match my site's existing design? =

Since every site's Elementor setup is different, Claude can analyze your existing pages first (colors, spacing, commonly-used widgets) and bind new content to your site's Global Colors/Fonts — so AI-built pages follow your established style instead of looking generic.

= Will Claude's Elementor edits break my page layout? =

Every widget setting is checked against that widget's real, live control schema before it's written, and building a full page is all-or-nothing — if any part references a widget type that doesn't exist, nothing is saved. That guarantees structurally valid output. It doesn't guarantee the *design choices* are exactly what you'd have picked yourself, the same as when a person uses Elementor — review new pages before publishing, same as any AI-generated content.

= Is the free version fully functional, or is it a limited trial? =

The free features are fully functional — posts (including scheduling), SEO, categories, tags and taxonomies, content editing, media and stock photos — with no time limit and no post limit. Paid plans add custom fields and WebP conversion (Pro), and the Elementor page builder and WooCommerce tools (Agency).

= Do I need a Pixabay or Unsplash account to use stock photos? =

Yes, but both offer a free API key. Get one from pixabay.com/api/docs/ or unsplash.com/developers, then paste it into Settings → Digitalindo MCP for Claude AI → Stock Photos. This works on every plan, including Free.

= Does WebP conversion work on any image? =

It converts JPEG, PNG, and GIF images uploaded or imported through the plugin's tools. It requires the Pro plan (or higher) and a server whose image library (GD or ImageMagick) supports WebP output — most modern hosts do.

== Screenshots ==

1. Settings page — copy your connection URL and connect Claude in a minute (example values shown)
2. Connection keys — one key per person or tool, each with its own role, revocable on its own
3. Activity log — every change Claude makes, with a one-click Undo (posts, SEO, redirects, menus, Elementor)
4. An Elementor 4 page built from one prompt: hero, tabs, FAQ accordion and contact form
5. Elementor 4 tabs and accordion (FAQ) built from a plain description
6. Claude Modules — choose Off, Read only or Read & write for each content type, forums and courses

== Changelog ==

= 1.7.0 =
* Added: **Claude Modules** (free) — Settings → Claude Modules sets every content type, including custom post types, to Off, Read only or Read & write; new tool `list_post_types`
* Added: **bbPress forums** (Agency) — seven `bbp_*` tools to read, create and moderate forums, topics and replies
* Added: **WPLMS courses** (Agency) — eleven `wplms_*` tools for courses, units, quizzes, questions, curriculum and settings; students' records are never read or changed
* Fixed: backslashes were removed from text saved by Claude (code samples, formulas, Windows paths and some Gutenberg block settings) in posts, products, terms, custom fields, SEO fields, media and menus. Text already saved without them is not restored automatically; check the post's revisions
* Fixed: `delete_post` without `force` permanently deleted products, templates and other custom types while reporting that they were moved to Trash
* Fixed: unticking redirect, menu and Elementor 4 tools under Enabled Tools now works
* Changed: **bbPress and WPLMS content is off until you turn it on**; non-public content types are refused by every tool until you turn them on; shop orders, coupons, code snippets and WordPress internals are never available
* Tested with WordPress 7.2, bbPress 2.6, WPLMS plugin 1.9.9.5 with BuddyPress 14.5

= 1.6.2 =
* Added: **Activity log and undo** (free) — every change is logged (Settings → Claude Activity) with a one-click Undo; tools `list_activity` and `undo_activity`. Covers posts, SEO fields, terms, custom fields, featured images, Elementor pages and global colors/fonts, redirects and navigation menus
* Added: **Connection keys with roles** (free) — one key per person or tool with Full access, Editor or Read only; revoke any key on its own; the log names the key behind each change
* Added: **Redirects** (free) — `list_redirects`, `add_redirect`, `update_redirect`, `delete_redirect`, `test_redirect`: 301/302/307/308, exact or folder, loop/home/login protection, query strings kept, dry run, up to 300 rules
* Added: **Navigation menus** (free) — `list_menus`, `create_menu`, `add_menu_item`, `update_menu_item`, `delete_menu_item`, `assign_menu_location` for classic menus
* Added: **Read-only SEO audit** (free) — `seo_audit` finds missing or badly sized meta descriptions and titles, duplicates, images without alt text, noindex pages, thin posts, several H1s and broken internal and external links, without changing anything
* Added: **Design guide and section recipes** (Agency) — `get_design_guide`, `set_design_guide`, `elementor_list_recipes`, `elementor_build_from_recipes`, `elementor_search_icons`, `elementor_analyze_style`: thirteen section recipes, native Elementor widgets, icons from Elementor's own library, and any widget from Elementor free, Pro or add-ons chosen live; optional Talindo Addons widgets when you ask for them
* Added: **Elementor 4 tabs, accordion, list, form and carousel** (Agency) built from a plain description through `elementor_build_page` and `elementor_insert_container`
* Added: **Elementor 4 Global Classes and Variables** (Agency) — `elementor_list_global_classes`, `elementor_manage_global_classes`, `elementor_apply_global_classes`, `elementor_list_variables`, `elementor_manage_variables`; undoable
* Fixed: `assign_categories` now reports an error for a category that does not exist instead of claiming success
* Fixed: `elementor_set_global_color` now refuses values that are not a valid color
* Fixed: building Elementor 4 pages on Elementor 4.4 (a change in how Elementor reports warnings broke validation)
* Changed: the plugin now has 111 tools
* Not included yet: dropdown (select) fields in Elementor 4 forms, import of redirects from other plugins, block-theme (Site Editor) navigation, undo for permanent deletes, media uploads and WooCommerce price/stock changes
* Tested with WordPress 7.1, Elementor 4.4 (and Pro), WooCommerce 11.3, Yoast SEO 29.1

= 1.6.1 =
* Fixed: Elementor 4 atomic styling — a `font-family` with fallbacks (e.g. "'Fraunces', serif") was saved as one font literally named that, so the Google Font never loaded. The first family is now kept (Elementor's font control holds a single family) and you are told when fallbacks were dropped
* Fixed: fractional `flex` values (e.g. flex:0.8) were silently truncated to 0 by Elementor, collapsing columns; you now get a warning to use whole numbers (flex:4 and flex:5 for a 4:5 split)

= 1.6.0 =
* Added: Elementor 4 "atomic" element support (Agency plan) — elementor_build_page, elementor_insert_widget, elementor_insert_container and elementor_update_widget_settings now accept e-heading, e-paragraph, e-button, e-image, e-svg, e-divider, e-youtube and the e-flexbox / e-div-block / e-grid containers using plain values (e.g. {"title":"Hello","tag":"h2","link":{"url":"…","new_tab":true}}) and a `css` option for styling, including `&:hover{}` states and `@media(--tablet){}` / `@media(--mobile){}` breakpoints. Elementor's own resolver, validator and CSS converter produce the saved data; invalid input is rejected and saves nothing. elementor_get_widget_schema, elementor_list_widget_types and elementor_get_element_details understand atomic elements, and existing composite elements (tabs, accordion, form) can be edited. When the Atomic Widgets experiment is off you get a clear message instead of corrupted data
* Added: 7 term tools — list_taxonomies, list_terms, get_term, create_term, update_term, delete_term, assign_terms — for categories, tags, WooCommerce product categories/tags/brands and any custom taxonomy
* Added: 3 media tools — get_media (details and where a file is used), update_media (title, alt, caption, description), delete_media (refuses files still in use unless ignore_in_use)
* Added: 6 precise content-editing tools — get_post_outline, replace_in_post, add_link_in_post, insert_in_post, replace_block, delete_block — for posts, pages and products
* Added: WooCommerce — external/affiliate and grouped products, changing a product's type, sale schedules, tax status/class, shipping class, backorders, low-stock threshold, sold individually, virtual/downloadable products, upsells/cross-sells, catalog visibility, featured flag, purchase note, menu order and review toggle; per-variation weight, dimensions, description, enable/disable, backorders and tax/shipping class; wc_delete_product_variation; brands on products
* Added: 4 global attribute tools — wc_list_attributes, wc_create_attribute, wc_update_attribute, wc_delete_attribute — plus store-wide (pa_*) and info-only attributes in wc_set_product_attributes, and `attributes: []` to clear them
* Changed: wc_set_product_attributes no longer marks attributes as "used for variations" on simple products (only variable products); say variation=true explicitly if you want it
* Fixed: set_yoast_seo_term with only some fields no longer erases the term's other Yoast fields (title, focus keyword, canonical)
* Fixed: update_post no longer strips JSON-LD / schema scripts, styles, SVG and forms from content it did not change; a new Custom HTML block that would be altered is rejected with a clear message, and allow_unsafe_html=true (for users allowed unfiltered HTML) opts in
* Fixed: category / tag / product category / brand descriptions keep their HTML even when another plugin or the host filters term descriptions
* Fixed: plain HTML sent next to existing blocks is now converted to blocks instead of ending up as a Classic block; custom field values keep safe HTML (ACF WYSIWYG fields); product descriptions allow trusted YouTube/Vimeo/Google Maps embeds like posts do
* Fixed: wc_create_product_variation rejects attribute values the product does not have and duplicate combinations; set_yoast_seo / set_rankmath_seo report an error when that SEO plugin is not active; update_post can clear categories and tags with an empty list
* Tested with WordPress 7.1.4, Elementor 4.3 (and Pro), WooCommerce 11.2, Yoast SEO 28.8

= 1.5.3 =
* Security: requests authenticated as a regular WordPress user (Application Password / login session) are now limited to what that user's own capabilities allow. Previously any user able to edit posts (e.g. a Contributor) could use the connector to change other people's posts and site-wide settings. The API key connection is unchanged and still has full administrator access
* Security: the Unsplash access key is now only ever sent to api.unsplash.com — a different "download location" URL is ignored instead of receiving the key
* Security: repeated failed API-key attempts from one IP address are temporarily blocked (10 failures per 15 minutes; adjustable with the `dmcp_auth_max_failures` and `dmcp_auth_lockout_seconds` filters)
* Fixed: create_post/update_post no longer silently drop content — tables, divs, nested lists and loose text are preserved (as HTML/paragraph blocks), and trusted video/map iframe embeds (YouTube, Vimeo, Google Maps) are kept
* Fixed: updating a variation's price, or a variation's stock, now refreshes the parent variable product so shop sorting, price filters and "in stock" status stay correct
* Fixed: wc_bulk_update_products now reports when WooCommerce overrides a requested stock status instead of claiming success
* Fixed: update_post on an Elementor page now warns that the visible page is not changed by editing the post body
* Fixed: Agency plan sites can now use WebP conversion (the plan check only recognized the Pro plan by name)
* Fixed: custom field keys keep their capitalisation (productBrand was being saved as productbrand); critical internal keys such as _elementor_data can no longer be overwritten, and other "_" keys now need allow_protected=true
* Fixed: invalid post status values, non-public post types and bad dates are rejected with a clear message instead of being saved
* Fixed: malformed tool arguments (e.g. a list where text is expected) now return a clear error instead of a server error
* Fixed: Elementor Global Color/Font changes that Elementor refuses to save are now reported as failures
* Added: wc_update_product can now change weight, dimensions and the product gallery
* Added: declared compatible with WooCommerce High-Performance Order Storage (HPOS) and Cart/Checkout blocks
* Updated: bundled Freemius SDK 2.13.1 -> 2.13.5; tested with WordPress 7.1.4, Elementor 4.3 (and Pro), WooCommerce 11.2, Yoast SEO 28.8

= 1.5.2 =
* Fixed: category and tag descriptions (regular categories/tags, and WooCommerce product categories/product tags) could not contain HTML — headings, lists, and links were silently stripped on save, even though the tools always accepted them. This was a WordPress core restriction (term descriptions are re-sanitized on save with a comment-level tag filter) that also affects editing these fields in wp-admin itself; it's now safely bypassed only for our own already-sanitized (wp_kses_post) writes, so create_category, create_tag, wc_create_product_category, wc_update_product_category, and wc_create_product_tag all now support full post-level HTML in descriptions
* Updated: tool descriptions for these fields now explicitly note that HTML is allowed

= 1.5.1 =
* Fixed: any site that had ever saved the "Enabled Tools" settings page was silently missing every tool added in a later release — the saved list was a frozen snapshot, so new tools (e.g. set_yoast_seo_term for product categories, added in 1.4.0) were treated as disabled even though nobody unchecked them. Tools added after your last save are now enabled by default, exactly like a fresh install, while any tool you've actually unchecked stays off
* Fixed: the custom fields tools (Pro plan, added in 1.5.0) used an exact plan match that only recognized the Pro plan by name — Agency plan sites, which include everything Pro has, were incorrectly denied access. Agency now correctly unlocks custom fields too

= 1.5.0 =
* Added: full custom field CRUD (Pro plan) — set_custom_field, get_custom_field, list_custom_fields, delete_custom_field for posts, pages, and products; set_term_custom_field, get_term_custom_field, list_term_custom_fields, delete_term_custom_field for categories, product categories, brands, tags, and any custom taxonomy
* Added: Elementor Global Color CRUD (Agency plan) — elementor_set_global_color, elementor_delete_global_color; create new brand colors or update/delete existing ones, not just read
* Added: Elementor Global Font CRUD (Agency plan) — elementor_set_global_font, elementor_delete_global_font; same for typography presets
* Fixed (pre-release): API-key authenticated requests never established a real WordPress user context, so any write gated by a WordPress capability check (such as Elementor's Kit/Global Style save) silently failed while reporting success — API-key requests now correctly resolve to the site administrator, as originally intended
* Fixed (pre-release): saving an Elementor Global Color or Font replaced the entire Kit settings record instead of merging into it, which could silently discard other unrelated Kit settings on every write — writes now merge safely into the existing settings
* Both fixes above were caught during this release's own testing and never shipped to users

= 1.4.0 =
* Added: wc_update_product_category, wc_delete_product_category (Agency plan) — full CRUD on product categories, previously create/list only
* Added: wc_set_product_attributes (Agency plan) — set/fix attributes on an existing product, not just at creation time
* Added: wc_bulk_update_products (Agency plan) — update many products at once by filter (category, status, stock), with a safe dry-run preview by default
* Added: set_yoast_seo_term, set_rankmath_seo_term, get_term_seo — SEO fields on categories/tags/any taxonomy term (separate storage from post-level SEO)
* Added: get_seo_templates, set_seo_templates — read/set the site-wide SEO title & description template per post type, so SEO can be fixed for hundreds of products in a single call
* Fixed (pre-release): Yoast term SEO writes were silently discarding all but the last field when set in sequence, due to a caching quirk in Yoast's own taxonomy-meta API — now written in a single batched call

= 1.3.2 =
* Fixed: broken dashboard icon on the settings page — the icon file was being accidentally excluded from the shipped plugin package during releases since 1.1.0
* Fixed: Freemius no longer shows a "download the premium version" prompt after upgrading — this plugin has always shipped as a single package where premium tools unlock automatically via license check, there was never a separate download
* Hardened: the local-testing filters used to preview premium tools during development (`dmcp_woocommerce_tools_available`, `dmcp_elementor_tools_available`, `dmcp_webp_conversion_available`) are now only honored when WP_DEBUG is enabled, closing a theoretical license-bypass path on production sites
* Confirmed: the "Enabled Tools" settings checkboxes already correctly hide premium tools when the site isn't licensed for them (no change needed, verified working)
* Updated: Tested up to WordPress 7.1

= 1.3.1 =
* Fixed: Freemius menu registration now correctly declares the Settings page as a submenu under Settings, so the Account/License tab attaches properly
* Added: visible "Current plan" status on the settings page, reading live from Freemius
* Changed: the upgrade banner now links to the correct Freemius checkout/pricing URL for this specific install (previously a static marketing link), and automatically hides once the site is already on the Agency (top) plan

= 1.3.0 =
* Added: Elementor page-building tools (Agency plan) — elementor_get_page_structure, elementor_get_element_details, elementor_list_widget_types, elementor_get_widget_schema, elementor_list_global_styles, elementor_extract_design_patterns
* Added: Elementor write tools — elementor_update_widget_settings, elementor_insert_widget, elementor_insert_container, elementor_delete_element, elementor_build_page
* Widget settings are validated against Elementor's own live control registry (core, Pro, and any active third-party add-on)
* Global Color/Font binding support via the "globals" parameter, so AI-built content follows the site's brand
* elementor_build_page uses all-or-nothing validation — an unknown widget type blocks the entire save

= 1.2.0 =
* Added: search_stock_photos and import_stock_photo tools — search and import free stock photos from Pixabay and Unsplash (free, requires your own API key on the settings page)
* Added: automatic WebP conversion (Pro plan) — new convert_webp parameter on upload_media, set_featured_image, and import_stock_photo
* Added: Stock Photos settings section for Pixabay/Unsplash API keys
* Added: External Services disclosure for Pixabay and Unsplash API calls

= 1.1.0 =
* Added: WooCommerce product automation tools (Agency plan) — wc_create_product, wc_update_product, wc_get_product, wc_list_products, wc_delete_product
* Added: WooCommerce category/tag tools — wc_create_product_category, wc_list_product_categories, wc_create_product_tag, wc_list_product_tags
* Added: WooCommerce stock and variation tools — wc_update_stock, wc_create_product_variation, wc_list_product_variations, wc_update_product_variation
* Added: wc_set_custom_field for setting post meta / ACF fields on any product or post
* Added: Freemius licensing integration for premium plan management (Free, Starter, Pro, Agency)
* Existing SEO tools (set_yoast_seo, set_rankmath_seo) now documented as working on WooCommerce products out of the box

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

= 1.7.0 =
Fixes lost backslashes and permanent deletes of custom post types. Adds content-type switches, bbPress and WPLMS. Forum and course content is now off until enabled under Settings → Claude Modules.

= 1.6.2 =
Adds an activity log with Undo, connection keys with roles, redirects, menus and an SEO audit; Agency adds a design guide and Elementor 4 tabs, forms, Global Classes and Variables. Fixes Elementor 4.4. No breaking changes.

= 1.6.1 =
Small fix for Elementor 4 atomic styling: Google Fonts set with a fallback list now load correctly, and fractional flex values are flagged instead of silently collapsing columns. No breaking changes.

= 1.6.0 =
Adds Elementor 4 atomic element support, 21 new tools (terms, media, precise content editing, global product attributes) and many WooCommerce fields, plus fixes for HTML loss. No breaking changes.

= 1.5.3 =
Security and reliability update: limits Application-Password access to the user's own permissions, protects the Unsplash key, throttles bad API-key attempts and fixes content loss. Update recommended.

= 1.5.2 =
Fixes category/tag descriptions (including WooCommerce product categories) silently stripping HTML like headings, lists, and links. No breaking changes.

= 1.5.1 =
Important fix: sites that had saved the Enabled Tools settings page were silently missing every tool added in a later release (including product category SEO). Also fixes Agency plan not getting custom field tools. Recommended for everyone. No breaking changes.

= 1.5.0 =
Adds full custom field CRUD for posts and taxonomy terms (Pro plan) and Elementor Global Color/Font CRUD (Agency plan). No breaking changes.

= 1.4.0 =
Adds category/term SEO, site-wide SEO templates, product category update/delete, product attribute editing, and safe bulk product updates (all Agency plan except term SEO). No breaking changes.

= 1.3.2 =
Fixes a broken dashboard icon and an incorrect "download premium version" prompt after upgrading. Also hardens license-check security. No breaking changes.

= 1.3.1 =
Fixes Freemius account/license menu registration and adds a live plan status indicator. No breaking changes.

= 1.3.0 =
Adds Elementor page-building tools (Agency plan). No breaking changes.

= 1.2.0 =
Adds free stock photo search/import (Pixabay, Unsplash) and Pro-plan WebP conversion. No breaking changes.

= 1.1.0 =
Adds optional WooCommerce product automation (Agency plan) and premium plan management. No breaking changes — all existing free tools are unaffected.

= 1.0.0 =
Initial release. No upgrade steps required.
