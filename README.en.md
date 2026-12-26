<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="assets/images/logo/begonia-dark.svg">
    <img src="assets/images/logo/begonia.svg" alt="Begonia" width="360">
  </picture>
</p>

<p align="center"><strong>A simple yet powerful card-style theme for Typecho</strong></p>

<p align="center">
  <img alt="Version 1.0.0" src="https://img.shields.io/badge/version-1.0.0-FA5D19?style=flat-square">
  <img alt="Typecho 1.3+" src="https://img.shields.io/badge/Typecho-1.3%2B-FA5D19?style=flat-square">
  <img alt="PHP 8.0+" src="https://img.shields.io/badge/PHP-8.0%2B-FA5D19?style=flat-square">
  <img alt="MIT License" src="https://img.shields.io/badge/License-MIT-FA5D19?style=flat-square">
</p>

<p align="center"><a href="README.md">简体中文</a> | English</p>

![Begonia theme preview](docs/imgs/screenshot-home-mockup-branded.jpg)

## Overview

Begonia is a card-style theme built for Typecho 1.3, ported from the author's Hugo theme `inaline-theme`. It ships with a typewriter hero quote, multi-image cover background, card-based post lists and sidebar, light/dark mode, and page transitions without full reloads—plus an enhanced Markdown reading experience. Comments, search, statistics, Sitemap, Robots.txt and admin settings are all built in; no plugins are required.

## Features

### Interface & experience

- **Card-style UI**: frosted-glass hero card, post cards and sidebar cards, responsive on desktop and mobile
- **Full-page cover background**: multiple covers shown at random, switchable with the arrows on the hero card (cross-fade)
- **Typewriter hero quote**: types out one of your quotes, rotates randomly, pauses on hover
- **Home carousel**: manage posts or external links visually in admin; autoplay and touch swipe supported
- **Light / dark mode**: follows the system and can be toggled manually
- **Swup page transitions**: smooth navigation without full page reloads, respecting `prefers-reduced-motion`
- **Sidebar**: profile card with social links, table of contents, latest posts, recent comments, multi-level categories (collapsible) and tags

### Content & Markdown

- **Markdown extensions**: GFM Alerts (`> [!NOTE]` and four more types), task lists, tables
- **Code highlighting**: server-side highlighting with code windows featuring line numbers, copy, collapse and wrap toggle
- **Math**: `$...$` and `$$...$$` rendered to MathML on the server, no client-side script needed
- **Shortcodes**: `checkbox`, `bilibili`, `tabs`, `notice`, insertable from an editor toolbar dialog
- **Table of contents**: heading anchors and sidebar TOC generated automatically
- **Moments (micro-posts)**: no plugin needed; multi-image grid (2 / 3 per row), moments list page and configurable detail link styles
- **Page templates**: custom pages with or without a hero image, moments list, archives (with posting heatmap), tag index, category index and search page
- **Friend links page**: maintain links in a visual list; cards show domain, rotating cover and RSS entry

### Features

- **Server-side search**: fullscreen search overlay + paginated search page, no client-side index; multi-keyword search and result highlighting
- **Native comments**: server-rendered first paint with sorting, pagination, replies, refresh and Markdown preview
- **Comment enhancements**: device info and IP location, commenter role labels, configurable avatar service (WeAvatar by default) and QQ email avatars
- **Statistics**: visits / unique visitors (cookie-deduplicated) and post views; an admin dashboard for visit, publishing and comment trends
- **SEO**: per-page meta / Open Graph / JSON-LD, per-post and per-page SEO fields, configurable Sitemap / Sitemap.txt / Robots.txt

### Admin

- **Begonia menu**: Theme Settings, Feature Settings and Statistics pages
- **Visual editors**: navigation menu, carousel, social links, friend links, moment images, category icon and description
- **Editor enhancements**: line numbers, wrap / horizontal scroll toggle, shortcode insertion dialogs and an icon picker

## Requirements

- Typecho 1.3.0 or later
- PHP 8.0 or later (developed and tested on PHP 8.4) with the `mbstring` extension; the `curl` extension is optional and used for comment IP location lookup
- A modern browser (CSS variables and ES6 support)

## Installation

1. Put the theme into Typecho's `usr/themes/` directory, **keeping the folder name `begonia`**:

   ```bash
   cd usr/themes
   git clone https://github.com/Inaline/typecho-theme-begonia.git begonia
   ```

   You can also download a release archive and extract it to `usr/themes/begonia`.

2. Log in to the Typecho admin, go to **Appearance**, find **Begonia** and click **Enable**.
3. It is recommended to choose a clean permalink structure under **Settings → Permalinks** (the theme works with any Typecho permalink setting).
4. Open the **Begonia** menu at the top of the admin and adjust Theme Settings and Feature Settings as needed.

> To update, simply overwrite the files in the theme directory (back up your own modifications first). `mode` in the root `config.php` defaults to `release`; switch it to `debug` while developing.

## Page templates

When creating a standalone page, pick one of the following under **Custom Template**:

| Template name | File | Purpose |
| --- | --- | --- |
| 带顶部大图的自定义页 (custom page with hero image) | `page-hero.php` | Pages with a hero image, e.g. "About" |
| 无顶部大图的自定义页 (custom page without hero image) | `page-plain.php` | Regular pages and the friend links page (adds a friend links panel) |
| 动态列表页 (moments list) | `page-moments.php` | Moments feed with configurable cover, avatar, name and bio |
| 归档页 (archives) | `page-archives.php` | Browse posts by year with a posting heatmap |
| 标签索引页 (tag index) | `page-tags.php` | All tags at a glance |
| 分类索引页 (category index) | `page-categories.php` | Multi-level category index |
| 搜索页 (search) | `page-search.php` | Search results page; you may create several and pick one in Feature Settings |
| Default | `page.php` | Regular standalone page |

- **Search**: works without creating a search page—the theme serves a default search page at `/search/`. If you create pages using the search template, choose which one to use and the results per page under **Begonia → Feature Settings → Search**.
- **Moments**: when writing a post, set its **Post Type** to "动态" (moment); the title and link are generated automatically and it will not appear in the home post list. Create a standalone page with the "动态列表页" template for the moments feed; detail link styles are configured under **Begonia → Feature Settings → Permalinks**.
- **Friend links**: create a standalone page with the "无顶部大图的自定义页" template; a "友链设置" (friend links) panel appears below the editor where you can add each site's icon, name, URL, description, screenshot and RSS. Use `{{links}}` in the content to control where the card grid is placed; without it the grid is shown at the top of the content.
- **Archives / tags / categories**: create a standalone page for each and select the corresponding template.

## Markdown & shortcodes

Post content supports Markdown with these extensions:

- GFM Alerts: `> [!NOTE]` / `> [!TIP]` / `> [!IMPORTANT]` / `> [!WARNING]` / `> [!CAUTION]`
- Task lists: `- [x] done` / `- [ ] todo`
- Tables, strikethrough and other common syntax
- Code blocks: server-side syntax highlighting rendered as code windows with line numbers, copy, collapse and wrap toggle
- Math: inline `$...$` and block `$$...$$` (TeX syntax, converted to MathML on the server)
- Table of contents: heading anchors generated automatically and collected into the sidebar

Shortcodes use Hugo-style syntax `{{< name params >}}`:

| Shortcode | Purpose | Example |
| --- | --- | --- |
| `checkbox` | Read-only checkbox | `{{< checkbox checked label="Done" >}}` |
| `bilibili` | Embed a Bilibili video (`bvid` or `aid`) | `{{< bilibili bvid="BV1oK411q7mp" page="1" >}}` |
| `tabs` / `tab` | Tabbed panels | See example below |
| `notice` | Notice box (same style as GFM Alerts) | `{{< notice tip title="Tip" >}}Body{{< /notice >}}` |

Tabs example:

```markdown
{{< tabs >}}
{{< tab name="Tab one" >}}
Panel content
{{< /tab >}}
{{< tab name="Tab two" icon="fa-solid fa-code" >}}
Panel content
{{< /tab >}}
{{< /tabs >}}
```

> When editing a post or page in the admin, the Markdown toolbar shows shortcode buttons; click one to fill in a dialog and insert the shortcode without writing it by hand.

## Admin settings

After enabling the theme, a **Begonia** menu appears at the top of the admin:

- **Theme Settings**: Site info, Header (logo and navigation menu), Home hero (avatar, covers, quotes), Home carousel, Post, Sidebar, Footer, Custom HTML, About
- **Feature Settings**: Permalinks (moment detail link style, RSS / Sitemap / Robots.txt URLs), Sitemap, Robots.txt, Search, Avatar, Comments
- **Statistics**: Site overview, visits, publishing and comments

## Configuration

The root `config.php` of the theme provides a few local settings:

```php
return [
    'mode' => 'release', // runtime mode: release / debug
    'begonia_url' => 'https://inaline.net', // reserved: source for announcements and release info
];
```

- `mode`: defaults to `release`, which hides error details; set it to `debug` during development to show detailed errors and a debug panel.
- Icons and the admin statistics charts are loaded from BootCDN (Font Awesome 6 and Chart.js); if that CDN is unreachable, icons or charts will not display.

## More screenshots

| Desktop | Mobile |
| --- | --- |
| <img src="docs/imgs/screenshot-home.jpg" width="540" alt="Desktop home screenshot"> | <img src="docs/imgs/screenshot-home-mobile.jpg" width="200" alt="Mobile home screenshot"> |

## Changelog

### v1.0.0 (2026-12-26)

First stable release:

- Card-style UI: frosted-glass hero card, post cards, sidebar cards, light / dark mode and responsive layout
- Typewriter hero quotes, multi-image cover background switching and a visual home carousel
- Markdown extensions: GFM Alerts, task lists, tables, server-side code highlighting with code windows, and math (MathML)
- Built-in shortcodes `checkbox`, `bilibili`, `tabs` and `notice`, insertable from an admin toolbar dialog
- Moments: post type toggle, multi-image grid, moments list page and configurable detail link styles
- Standalone page templates: custom pages, moments list, archives (with heatmap), tag index, category index, search page and friend links page
- Server-side search (fullscreen overlay + paginated search page) and native Typecho comment enhancements (device info and IP location, role labels, configurable avatar service)
- Visit statistics, post views and the admin Statistics dashboard (visit / publishing / comment trends)
- SEO: meta / Open Graph / JSON-LD, per-post and per-page SEO fields, Sitemap / Sitemap.txt / Robots.txt
- Admin "Begonia" menu: Theme Settings, Feature Settings, Statistics, plus editor enhancements (line numbers, wrap toggle, shortcode dialogs, icon picker)

## Project structure

```
begonia/
├── index.php / post.php / page-*.php   Root templates
├── components/    Page components
├── core/          Core logic (queries, config, routing, render pipeline, ...)
├── shortcodes/    Built-in shortcodes
├── admin/         Admin settings pages and editor enhancement scripts
├── library/       Third-party PHP libraries (highlight.php, phactorial)
├── assets/        Styles, scripts, fonts and images
├── docs/          Documentation and screenshots
└── DESIGN.md      Design and migration notes (Chinese)
```

## License & credits

This theme is released under the [MIT License](LICENSE).

- The Begonia logo artwork under `assets/images/logo/` is copyright Inaline Studio and is not covered by the MIT license.
- Third-party libraries and resources:
  - [Typecho](https://typecho.org/) — blogging platform (bundled Markdown parser HyperDown)
  - [highlight.php](https://github.com/scrivo/highlight.php) (BSD-3-Clause) — server-side code highlighting
  - [phactorial](https://github.com/One-Learning-Community/phactorial) (MIT) — TeX → MathML math rendering
  - [Swup](https://swup.js.org/) (MIT) — page transition animations
  - [Font Awesome Free](https://fontawesome.com/) (CC BY 4.0 / SIL OFL 1.1 / MIT) — icons
  - [Chart.js](https://www.chartjs.org/) (MIT) — admin statistics charts
  - Fonts: HYTangMeiRen, JetBrains Mono / LXGW WenKai (JetBrainsLxgwNerdMono) — copyright of their respective authors

The interface design originates from the author's Hugo theme `inaline-theme`. Thanks to Typecho for a clean and friendly blogging platform.
