=== Digitalindo MCP for Claude AI – Connect Claude to WordPress, Elementor & WooCommerce ===
Contributors:      digitalindo, abd-hannan
Tags:              claude, mcp, elementor, woocommerce, ai page builder
Requires at least: 5.6
Tested up to:      7.1
Requires PHP:      7.4
Stable tag:        1.6.1
License:           GPLv2 or later
License URI:       https://www.gnu.org/licenses/gpl-2.0.html

WordPress MCP server for Claude AI: build Elementor pages and manage WooCommerce, posts, SEO (Yoast, Rank Math) and media with plain-language prompts.

== Description ==

**Digitalindo MCP for Claude AI** is a **WordPress MCP server** that connects Claude AI to your website using the **Model Context Protocol (MCP)**. Once installed, you can instruct Claude to publish content, set SEO meta, build Elementor pages, manage WooCommerce products and handle your media library — without opening the dashboard.

Works with Claude.ai (web), Claude Desktop, Claude Code (CLI), and any other MCP-compatible AI client.

*Claude is a trademark of Anthropic, PBC. This plugin is developed independently by Digitalindo and is not affiliated with, endorsed by, or sponsored by Anthropic.*

---

### 🔌 What is MCP (Model Context Protocol)?

MCP is an open standard introduced by Anthropic that allows AI models like Claude to connect to external tools and services. This plugin turns your WordPress site into an MCP server — so Claude can read and write content, manage SEO, media and products, and build pages, within the permissions you set.

---

### 🚀 AI Elementor Page Builder — Create Pages with AI, Not Just Posts

**Most AI-WordPress connectors stop at blog posts. This one builds real Elementor pages.**

Ask Claude to design a landing page, and it builds it directly inside Elementor — sections, columns, widgets, and styling — not a plain-text draft you still have to lay out by hand.

* **Create Elementor pages with AI** from a single prompt: hero sections, service grids, testimonials, calls to action
* **Edit any existing Elementor widget** — headings, icon boxes, buttons, and everything else — content and style, safely
* **Works with Elementor Pro and third-party add-ons** (Essential Addons, Happy Addons, and more) — every widget's valid fields are read live from your site, never a fixed hardcoded list, so it stays accurate as your add-ons update
* **Follows your site's own design**, not a generic template — Claude can analyze your existing pages first (colors, spacing, commonly-used widgets) and bind new content to your Global Colors/Fonts, so AI-built pages match your brand
* **Structurally safe by design** — every widget setting is checked against Elementor's own live control schema before it's written, and full-page builds are all-or-nothing (an unknown widget type blocks the save, nothing gets partially written)
* **Elementor 4 ready** — builds and edits the new atomic elements (Heading, Paragraph, Button, Image, Flexbox, Div block, Grid and more) from plain values and plain CSS, including hover states and tablet/mobile breakpoints; Elementor's own engine converts and validates everything, so what Claude saves is exactly what the editor would write

*This AI Elementor page builder is available on the Agency plan — see "Premium Plans" below.*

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
* Set SEO title/description on categories, tags, and any taxonomy term (Yoast and Rank Math)
* Set a site-wide SEO title/description template per post type — fixes SEO for hundreds of products in one call, no need to edit each one individually

**Content Organization**
* Create and assign categories
* Create and assign tags
* Manage custom taxonomies
* Read, create, update and delete terms of any taxonomy — categories, tags, product categories, brands and custom taxonomies — including HTML descriptions, parents and images
* Set featured images from URL or media library

**Precise Content Editing**
* Read a post's block outline (numbered blocks, headings) before editing
* Replace text, add an internal link, insert content after a heading, replace or delete a single block — without resending the whole post
* Works on posts, pages and products; untouched content (including schema/JSON-LD blocks) is preserved byte-for-byte

**Media Management**
* Upload images to the media library
* List media files, read a file's details (and where it is used), update its title/alt/caption, or delete it (in-use files are protected)
* Set featured images on posts
* Search and import free stock photos from Pixabay and Unsplash (bring your own free API key)
* 💎 Automatic WebP conversion on upload/import (Pro plan)

**Slug & Permalink Control**
* Set custom slugs on any post or page
* Auto-suggest SEO-friendly slugs based on title

**💎 WooCommerce Product Automation (Agency plan)**
* Create, update, and delete WooCommerce products — simple, variable, external/affiliate or grouped — with Claude, and change a product's type later
* Set product price, sale price (with schedule), SKU, weight, dimensions, tax class, shipping class, backorders, upsells and cross-sells
* Full stock management: update stock quantity and stock status per product or variation
* Create, update, and delete WooCommerce product categories and product tags
* Manage product variations and attributes (e.g. Color, Size) for variable products — including per-variation weight/dimensions/enable-disable, adding/fixing attributes on products that already exist, and deleting a variation
* Manage store-wide (global) product attributes and info-only attributes, and assign products to brands
* Bulk-update many products at once by filter (category, status, stock status) — with a safe dry-run preview before anything is changed
* Set custom fields / meta (ACF-compatible) on any product or post
* Works alongside the existing Yoast SEO and Rank Math tools (including their term/category-level and site-wide template variants) for full WooCommerce SEO coverage
* *Requires WooCommerce installed and an active Agency plan license — see "Premium Plans" below*

**💎 AI Elementor Page Builder (Agency plan)** — see the full pitch above
* Tools: read page structure, inspect/edit any widget, insert widgets and sections, build a full page in one call, extract style patterns from existing pages
* Elementor 4 atomic elements: build and edit e-heading, e-paragraph, e-button, e-image and the e-flexbox / e-div-block / e-grid containers with plain values and CSS (`&:hover{}` and `@media(--tablet){}` supported); existing composite elements such as tabs and accordions can be edited
* Live widget introspection covers Elementor core, Pro, and any installed third-party add-on
* Full Global Color and Global Font CRUD — create new brand colors/typography, update or delete existing ones, not just read/bind — with automatic CSS cache clearing on every change
* *Requires Elementor installed and an active Agency plan license — see "Premium Plans" below*

**💎 Custom Fields (Pro plan)**
* Full CRUD (read, create, update, delete) on custom fields / post meta for any post, page, or product
* Full CRUD on custom fields / term meta for categories, product categories, brands, tags, and any custom taxonomy
* ACF-compatible — works with values already saved by Advanced Custom Fields
* *Requires an active Pro plan license (included in Agency) — see "Premium Plans" below*

---

### 💎 Premium Plans

The core plugin — post management (including scheduled posts), SEO automation, categories, tags and taxonomies, precise content editing, media tools and stock photos — is **completely free**, with no post limit and no purchase required.

Paid plans add advanced automation — including the **AI Elementor page builder** and full WooCommerce product automation on the Agency plan:

* **Free** — Posts and scheduled posts, SEO tools (Yoast SEO and Rank Math), categories, tags and custom taxonomies, content editing, media and featured images, stock photo import
* **Pro** — Everything in Free + full custom fields CRUD (ACF-compatible, posts and taxonomy terms alike), automatic WebP image conversion, priority support
* **Agency** — Everything in Pro + 🚀 **AI Elementor page builder** (create and edit real Elementor pages with AI), full WooCommerce product automation, unlimited sites

Upgrade anytime from **Settings → Digitalindo MCP for Claude AI → Account**.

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
* *"Search Pixabay for 'mountain landscape' and set the best result as the featured image for post ID 30."*
* *"Import this Unsplash photo and convert it to WebP."* (Pro plan)
* *"Create a WooCommerce product called 'Wireless Mouse', price 199000, SKU WM-001, add it to the 'Electronics' category, and set stock to 50 units."* (Agency plan)
* *"Update stock for product ID 87 to out of stock."* (Agency plan)
* *"Look at how my other service pages are styled, then build a new 'Jasa Desain Grafis' page with a hero section, three service highlights, and a call to action."* (Agency plan)
* *"Change the heading on page ID 55 to say 'Welcome to Our Studio' and use our brand's primary color."* (Agency plan)
* *"Add a custom field 'ingredients' to product ID 87, and the same field to every product in the 'Snacks' category."* (Pro plan)
* *"Build a landing page with Elementor 4 flexbox containers: a dark hero with a big heading, a short paragraph and an orange button, stacked on mobile."* (Agency plan)
* *"Update our Elementor brand colors: change the primary color to #1A73E8 and add a new accent color called 'Sale Red'."* (Agency plan)

---

### 🔐 Authentication & Security

* Uses a **securely generated API key** (auto-generated on activation)
* Optional **WordPress Application Passwords** support
* All API endpoints are protected — no public access without authentication
* Your content stays on your server — no data is sent to third parties

---

---

### 🔒 External Services

By default, this plugin does **not** transmit your data to any external service. All core communication happens directly between Claude AI and your WordPress REST API endpoint. Your credentials and content stay on your server.

Two features connect to third-party services, and only run when you explicitly configure and use them:

* **Pixabay** — used only when you add a Pixabay API key on the settings page and call the `search_stock_photos` or `import_stock_photo` tools with source=pixabay. Your search keyword is sent to `pixabay.com/api/`. See Pixabay's Terms of Service: https://pixabay.com/service/terms/
* **Unsplash** — used only when you add an Unsplash Access Key on the settings page and call the same tools with source=unsplash. Your search keyword is sent to `api.unsplash.com`, and (per Unsplash's API guidelines) a download-tracking request is sent when you import a photo. See Unsplash's API Guidelines and Terms: https://unsplash.com/api-terms

Neither service receives your post content, credentials, or any data beyond the search keyword you provide.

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
* WooCommerce (optional — only required for the premium WooCommerce product automation tools)

---

### 🌐 About the Author

Digitalindo MCP for Claude AI is developed and maintained by **Abd Hannan** at [digi talindo](https://dgtalindo.id) — a digital agency specializing in AI-powered web solutions.

---

### 🔍 Who Is It For?

* **Agencies and Elementor freelancers** — let Claude build landing pages and service pages in Elementor, styled to match the site, instead of laying out every section by hand
* **Content and SEO teams** — publish and schedule posts, set Yoast SEO or Rank Math titles, descriptions and focus keywords, and fix SEO for many pages with natural-language commands
* **Online store owners** — create products, update prices and stock, and manage categories, tags and variations in WooCommerce with Claude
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

= Is this plugin made by Anthropic? =

No. Claude is a trademark of Anthropic, PBC. This is an independent plugin by Digitalindo and is not affiliated with, endorsed by, or sponsored by Anthropic.

= Does this plugin work with Claude.ai web? =

Yes! Go to Claude.ai → Settings → Connectors → Add Custom, then paste your MCP Endpoint URL and API Key. Works on Pro and Team plans.

= Does this work with Claude Code (CLI)? =

Yes. Add the MCP server config to your `~/.claude/claude_desktop_config.json` file. Detailed instructions are on the plugin settings page.

= Is my WordPress data sent to Anthropic or any third party? =

No, not by default. Your data stays on your server, and the plugin only exposes a local API endpoint — Claude AI connects directly to your WordPress site, no middleman. The one exception: if you configure a Pixabay or Unsplash API key and use the stock photo tools, your search keyword is sent to that provider. See "External Services" above.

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

= Does this plugin support WooCommerce? =

Yes. WooCommerce product management (create/update products, categories, tags, stock, price, variations, and custom fields) is available on the **Agency plan**. The free version does not include WooCommerce tools. Posts, SEO, categories and tags, media and stock photos are free; custom fields and WebP conversion need the Pro plan, and the Elementor page builder needs the Agency plan.

= Can I create Elementor pages with AI? =

Yes — this is the plugin's flagship feature. On the **Agency plan**, Claude can build a full Elementor page from a single prompt (sections, columns, widgets, styling) or edit any existing widget, including Elementor Pro and third-party add-ons. The valid fields for each widget are looked up live from Elementor itself, not a fixed list, so it stays accurate as your add-ons update.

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

1. Settings page — copy your MCP endpoint URL and API key
2. Claude.ai connector setup — paste the endpoint and key
3. Example Claude command creating a post with Yoast SEO
4. Post created in WordPress dashboard with all fields populated

== Changelog ==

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

= 1.6.1 =
Small fix for Elementor 4 atomic styling: Google Fonts set with a fallback list now load correctly, and fractional flex values are flagged instead of silently collapsing columns. No breaking changes.

= 1.6.0 =
Adds Elementor 4 atomic element support, 21 new tools (terms, media, precise content editing, global product attributes, variation delete) and many WooCommerce product fields, plus fixes for HTML loss in schema blocks and category descriptions and for Yoast term fields being erased. One behaviour change: attributes on simple products are no longer flagged "used for variations" by default. Recommended for everyone.

= 1.5.3 =
Security and reliability update. Limits Application-Password/login-session access to the user's own permissions, protects the Unsplash key, throttles bad API-key attempts, and fixes content loss and stale variable-product prices. Recommended for everyone. No breaking changes for API-key connections.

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
