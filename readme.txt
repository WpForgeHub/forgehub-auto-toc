=== ForgeHub Auto TOC ===
Contributors: wpforgehub
Tags: table of contents, toc, headings, smooth scroll, seo
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Automatic Table of Contents from H2-H4 headings with smooth scroll, WCAG 2.1 AA collapsible UI, and [forgehub_toc] shortcode.

== Description ==

**ForgeHub Auto TOC** automatically generates a clean, semantic, WCAG 2.1 AA accessible Table of Contents from your post and page headings (H2 to H4) with zero bloat, zero external dependencies, and zero intrusive upgrade banners.

Long-form guides and tutorials perform better in search engines and keep readers engaged when they can jump straight to the exact section they need. ForgeHub Auto TOC parses headings automatically, injects unique anchor IDs without breaking existing markup, and inserts a collapsible navigation box right before the first H2 heading—or anywhere you place `[forgehub_toc]`.

### Key Features (Free Version)
* **Automatic Heading Parsing (H2-H4)**: Automatically scans H2, H3, and H4 headings, preserves existing anchor IDs, and generates clean unique slugs for every heading.
* **Flexible Auto-Insert Positions**: Insert automatically before the first H2 heading, at the top of content, after the first paragraph, or switch to manual shortcode mode.
* **`[forgehub_toc]` Shortcode**: Place a custom Table of Contents anywhere with optional `title`, `levels`, `collapsed`, and `min_headings` attributes.
* **Collapsible WCAG 2.1 AA Design**: Semantic `<nav>` landmark, keyboard-accessible expand/collapse button with `aria-expanded`, and high-contrast default palette.
* **Smooth Scroll & Header Offset**: Smooth anchor scrolling with configurable top pixel offset so sticky site headers never cover your headings.
* **Per-Post Override & Zero Bloat**: Disable TOC on individual posts via a lightweight sidebar metabox. Frontend CSS/JS only loads on singular entries where TOC is active.

### Pro Features (Separate Commercial Plugin)
Need sticky sidebar navigation, scroll-spy highlighting, reading progress tracking, and custom post types? The separate commercial Pro edition is available at [WPForgeHub](https://wpforgehub.com/product/auto-toc/#pricing) and is not bundled in this free plugin:
* **Sticky / Floating Sidebar & Mobile TOC**: Keeps a floating Table of Contents visible beside long-form articles on desktop screens (left or right side, configurable offset) plus a floating mobile TOC button and drawer on small screens.
* **Estimated Reading Time Indicator**: Displays an automatic reading time badge calculated from post word count with configurable words-per-minute speed.
* **Scroll-Spy Active Heading Highlight**: Highlights the currently visible section heading in real time with `aria-current="location"` as readers scroll.
* **Reading Progress Bar**: Displays a customizable top or bottom reading progress indicator across the viewport.
* **Custom Post Types (CPT)**: Enable automatic TOC on any public custom post type such as documentation, products, or tutorials.
* **Hierarchical Numbering & Icon Themes**: Choose from Hierarchical Decimal (`1`, `1.1`, `1.1.1`), Chevron Icons, Left Accent Bar, Dark Slate (WCAG AA), or Minimal Clean.

== Installation ==

1. Upload the `forgehub-auto-toc` folder to the `/wp-content/plugins/` directory.
2. Activate the plugin through the **Plugins** menu.
3. Navigate to **Settings > Auto TOC** to configure heading levels, insert position, and appearance.

== Frequently Asked Questions ==

= Does this plugin slow down pages that do not have a Table of Contents? =
No. Frontend CSS and JavaScript are registered and enqueued on demand only on singular entries where the Table of Contents actually renders.

= Will it overwrite heading IDs I already added manually? =
No. If a heading already has an `id` attribute, ForgeHub Auto TOC preserves it and links directly to your existing anchor.

= Can I place the Table of Contents manually in a specific spot? =
Yes. Insert `[forgehub_toc]` anywhere in your post or page. When the shortcode is present, automatic insertion is skipped so no duplicate TOC appears.

= How does the Pro sticky sidebar and scroll-spy work? =
In the separate Pro edition, a lightweight floating sidebar TOC and reading progress bar appear on active articles and highlight the current heading via scroll-spy with zero external libraries.

== Screenshots ==

1. ForgeHub Auto TOC settings page with heading level selection, insert position, collapsible options, and shortcode reference.

== Changelog ==

= 1.1.0 =
* Feature (Pro): Added floating mobile Table of Contents button and accessible slide-up drawer for screens under 1200px.
* Feature (Pro): Added estimated reading time indicator badge in the inline, sticky sidebar, and mobile TOC headers with configurable words-per-minute setting.

= 1.0.0 =
* Initial stable release with automatic H2-H4 heading parsing, before-first-H2 auto-insert, `[forgehub_toc]` shortcode, smooth scroll with offset, WCAG 2.1 AA collapsible UI, per-post disable metabox, and Pro sticky sidebar TOC, scroll-spy, reading progress bar, custom post types, and hierarchical/icon themes.
