# UP6 — Enhancement Roadmap & Future Planning

This document captures planned improvements, open architectural decisions, and the upgrade procedure.

---

## Roadmap

### Near-term (next minor version)

**WebMCP: declarative comment form (no autosubmit)**
`comment_form()` could carry `toolname="post-comment"` *without* `toolautosubmit`, so an agent can draft a comment for the reader to review and submit manually — the spec's intended pattern for user-authored content. Needs a `comment_form_defaults` filter to inject the attributes and a `:tool-form-active` style so the reader sees the agent-filled state. Deferred until the declarative response-delivery mechanism settles upstream.

**WebMCP: renew the origin-trial token before 17 Nov 2026**
The Chrome/Edge token in `includes/webmcp.php` expires then. Re-register at developer.chrome.com/origintrials (origin `https://up6.org`, subdomains on) and replace `UP6_WEBMCP_OT_TOKEN` / `UP6_WEBMCP_OT_EXPIRY`. If the trial has ended and the API shipped unflagged, delete the constant and the `wp_head` emitter instead.

**Font preload hints**
The two most-used font files (`dm-sans-700.woff2`, `source-serif-4-400.woff2`) should get `<link rel="preload" as="font" type="font/woff2" crossorigin>` in `wp_head`. Fonts are already self-hosted with `font-display: swap`; preloading the primary weights would move first text render forward by roughly 100ms.

**Dark-mode CSS via custom-property swaps**
`style.css` carries ~135 `html.up6-dark …` selector overrides. Refactoring the palette so dark mode only re-assigns `--up6-*` tokens on `html.up6-dark` (and components read tokens rather than literals) would remove most of those overrides and cut roughly 15–20KB from the stylesheet.

**Drop jQuery entirely**
`up6-grid.js` is the last jQuery consumer (Load More via `$.get()`). Rewriting it with `fetch()` + `DOMParser` removes jQuery from archive/search pages; single posts already load none.

### Medium-term

**CSP nonce on dark mode script**
The flash-prevention `<script>` in `header.php` (applies `up6-dark` class before first paint) has no `nonce` attribute. This is benign today — there is no Content Security Policy deployed. When a CSP is introduced, this script would be blocked and dark mode would flash on every load. The fix is to generate a nonce via WordPress and pass it to the script at the same time as the CSP header is set up.

**Author archive template (author.php)**
Author archives currently fall through to `archive.php`, rendering a generic article grid with no author identity. A dedicated `author.php` could display the author's avatar, bio, article count, and a filtered article grid. The custom avatar system (`up6_avatar`, `up6_author_avatar()`) and author URL in JSON-LD schema are already in place — the template is the missing piece.

---

### Long-term / exploratory

**Search within categories**
The current search is site-wide. A category-scoped search (passed as a hidden field on archive pages) would improve navigation for readers browsing a specific topic.

**Reading history / saved articles**
A `localStorage`-based read/saved list would give returning readers a lightweight personalisation layer without requiring login. Zero server-side storage — fully client-side.

**Automated Hijri date range for festive icons**
The festive icon system currently requires manual date entry. An annually-maintained mapping of Hijri dates to Gregorian ranges (accounting for Malaysia's moon-sighting calendar) could populate the Show From / Show Until fields automatically, with the editor only needing to select the occasion.

**Related News by tag**
The current related news query matches by category only. Adding a weighted tag-match fallback (posts sharing the most tags with the current article) would surface more semantically relevant suggestions, especially for articles that span multiple categories.

---

## Architecture notes and known trade-offs

**Customizer sections removed (v2.6.24)**
The Customizer's Footer Identity and Social Media sections were removed because they used `sanitize_text_field` on fields that Theme Options correctly treats with `wp_kses_post`. Any save from the Customizer would silently strip HTML. All footer and social configuration now lives exclusively in Theme Options. The Customizer retains only WordPress's native Site Identity section (logo, title, tagline).

**static $cache vs module-level globals in hidden-tags.php**
The two cache helpers (`up6_hidden_tag_ids()`, `up6_hidden_tag_slugs()`) use `static $cache`. The cache bust in `up6_save_hidden_tag_ids()` targets the correct variables. In practice, saves happen in admin requests where the cache has not yet been populated by a read — the bust is defensive rather than corrective. If save and read ever occur in the same request (e.g. a future REST endpoint), the static approach would be revisited in favour of module-level globals.

**wp_robots compatibility**
The `noindex` robots filter uses `add_filter('wp_robots', ...)` which was introduced in WordPress 5.7. The theme requires WordPress 6.4, so this is always available. The filter is wrapped in a Yoast/RankMath detection guard — if either plugin is active, the theme's noindex logic stands down entirely to avoid conflict.

**jQuery dependency**
`up6-grid.js` (Load More only — Masonry was removed in 2.8.14) depends on jQuery and is enqueued on archive and search pages only. Single posts load no jQuery. `navigation.js` (drawer, dropdowns, dark mode, scroll progress, copy link, voting) is vanilla JS with no dependencies and loads on all pages. See Near-term for the plan to remove jQuery entirely.

**Page-template filenames are a stored contract**
The nine `template-*.php` files must stay at the theme root under their current names. WordPress persists the filename in `_wp_page_template` post meta for every page that uses one; moving them to a sub-directory or renaming them would silently break those assignments until a migration rewrote the meta. `up6_page_templates()` in `includes/admin.php` is the single registry — add new templates there, never in three places.

---

## Recently Completed

Items from previous roadmap versions that have been implemented:

| Item | Version | Notes |
|---|---|---|
| WebMCP agent tools | v2.8.16 | Declarative search form + `get-article` / `list-latest` / `list-categories`; read-only; Theme Option toggle; `up6_option_*` filters |
| functions.php split by responsibility | v2.8.15 | 1,394 → ~240 lines. New: `helpers.php`, `customizer.php`, `category-colours.php`, `content.php`, `festive-icon.php`, `voting.php`; `admin.php` absorbs avatar field + crop backfill |
| Page-template registry deduped | v2.8.15 | Three hardcoded lists → one `up6_page_templates()` |
| Masonry + imagesLoaded removed | v2.8.14 | Related grid is pure CSS grid; ~30KB dropped; single posts load no jQuery |
| View counter atomic increment | v2.8.14 | `UPDATE … +1` replaces read-modify-write |
| `prefers-reduced-motion` | v2.8.14 | WCAG 2.1 SC 2.3.3 |
| Homepage fragment caching | v2.8 | `up6_homepage_cats` transient, 5-min TTL, invalidated on post/category/options changes |
| template-parts/card.php | v2.8 | Single card partial replaces four duplicated markups |
| template-advertise.php | v2.8 | Completes the secondary-nav template set |
| Homepage intro CSS redesign | v2.8.3 | Editorial masthead strip: red H1 badge + CSS chevron + dark navy description band. Replaces plain flex layout with bottom border |
| Homepage H1 brand anchoring | v2.8.3 | H1 always leads with sr-only `{site_name} — {tagline}` prefix; custom heading field is the visible editorial label that enriches, not replaces, the brand identity |
| Site tagline in body | v2.8.3 | `get_bloginfo('description')` rendered as visible `<p class="up6-homepage-tagline">` inside description band — crawlable in-body text, not just `<head>` meta |
| Homepage intro microdata | v2.8.3 | `<header>` carries `itemscope itemtype="https://schema.org/WebSite"`; `<h1>` gets `itemprop="name"` (brand + custom heading), description div gets `itemprop="description"` (tagline + 100-word intro) |
| Homepage intro 100-word minimum | v2.8.3 | Theme Options textarea rows increased to 6; hint text updated to specify 100-word minimum with coverage guidance |
| View counter deduplication | v2.7.15 | Cookie-based (`up6_viewed_{post_id}`, 24h TTL) |
| Article voting | v2.7.9–v2.7.10 | Thumbs up/down, AJAX, configurable threshold/label |
| Theme security scanner | v2.7.1–v2.7.2 | 18 patterns, SHA-256 integrity, email alerts, admin dashboard |
| Hijri date immutability | v2.7.7–v2.7.8 | Locked at publish time + one-time backfill |
| LCP hero optimisation | v2.7.16 | `<img>` with `fetchpriority="high"` replaces CSS `background-image` |
| Asset minification | v2.7.18 | 8 `.min` files, 33% front-end reduction |
| Print stylesheet rewrite | v2.7.13 | Aligned to v2.7 markup, all interactive elements hidden |
| Deprecated `current_time('timestamp')` | v2.7.15 | Replaced with `DateTimeImmutable` + `wp_timezone()` |
| Hardcoded URLs | v2.7.15 | Dynamic `get_category_by_slug()` in template-about.php |

---

## Pre-release verification (mandatory since 2.8.17)

Render the theme in a throwaway WordPress before packaging. The 2.8.14 fatal (`mb_strtoupper` on a host without mbstring) shipped because the code was never executed.

1. WordPress core + [`sqlite-database-integration`](https://github.com/WordPress/sqlite-database-integration) drop-in (`db.copy` → `wp-content/db.php`).
2. `wp-config.php` with `WP_DEBUG`, `WP_DEBUG_LOG`, `WP_DEBUG_DISPLAY` all `true`.
3. `php -S 127.0.0.1:8088 -t . router.php` where `router.php` sets `$_SERVER['HTTPS']='on'` and routes non-files to `index.php`.
4. Activate the theme, create a few posts across categories, set a `/%postname%/` permalink structure.
5. `curl` the homepage, a category, a single post, search, a 404, `/feed/`, and the admin screens the release touched. Assert `debug.log` is empty and no page contains `critical error`, `Fatal error`, `Warning:`, or `Notice:`.
6. If the release touches a save handler, post to it with a same-session nonce and assert the theme_mod changed.

Production **does** have `php-mbstring` (verified from the Sep 2026 error log); keep the sandbox without it anyway so any `mb_*` call core does not polyfill is caught.

**Set `WPLANG` in the sandbox `wp-config.php`** (`define('WPLANG','ms_MY');`) and make sure no empty `WPLANG` option row exists — `sanitize_option('WPLANG')` rejects locales without a core language pack, and an empty row overrides the constant. Without this the site renders in English and the Malay translation file is never exercised. This is exactly how the 2.8.15 `.l10n.php` fatal slipped through.

The sandbox also needs at least one **subcategory** and a post with `_up6_views` meta, or the sidebar's Most Viewed panel — and its `_n()` call — never renders.

## Upgrade procedure

All UP6 versions share the same settings storage format (WordPress theme mods). There are no database migrations between any versions.

1. **Back up** your database and theme files before upgrading.
2. Go to **Appearance → Themes**.
3. Click **Add New → Upload Theme**.
4. Upload the new zip file and click **Install Now**.
5. When prompted, choose **Replace active with uploaded**.
6. **Purge** any caching plugin or CDN cache.
7. **Verify** your settings are intact at **Appearance → Theme Options**.

---

## Version history of this document

| Version | Change |
|---|---|
| 2.8.18 | Sandbox must run in ms_MY with a subcategory and view data; mbstring note corrected |
| 2.8.22 | Origin-trial token shipped; near-term item changed to renewal reminder |
| 2.8.17 | Added mandatory pre-release sandbox verification procedure |
| 2.8.16 | Added WebMCP to Recently Completed; added declarative comment form and Origin Trial token to Near-term |
| 2.8.15 | Cleared shipped roadmap items (card partial, advertise template, fragment cache, functions.php split); added font-preload, dark-mode token refactor, and jQuery removal to Near-term; added page-template-filename contract note; updated jQuery note |
| 2.8.3 | Added homepage intro CSS redesign and microdata to Recently Completed; updated document version |
| 2.7.32 | Added Recently Completed table; updated functions.php line count (2,167); marked view counter dedup as done; added homepage fragment caching to near-term; updated jQuery dependency note |
| 2.7.0 | Repurposed from breaking-changes log to enhancement roadmap and planning document |
| 2.6.24 | Customizer removal noted; first formal roadmap entries added |
| 2.5.x | Original breaking-changes log format (archived) |
