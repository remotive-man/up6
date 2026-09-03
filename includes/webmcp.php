<?php
/**
 * UP6 — WebMCP (agent-ready tools)
 *
 * Exposes read-only site functionality to in-browser AI agents via the
 * W3C WebMCP proposal (webmachinelearning/webmcp, CG-DRAFT).
 *
 *   Declarative — header search <form> gains toolname/tooldescription/
 *                 toolautosubmit so a built-in browser agent can search.
 *   Imperative  — js/webmcp.js registers three read-only tools on
 *                 document.modelContext:
 *                   get-article      (single posts) headline, subtitle,
 *                                    summary, body, author, dates, category, tags
 *                   list-latest      (all pages)    recent posts, optional category
 *                   list-categories  (all pages)    category names + slugs
 *
 * Progressive enhancement only: every tool is feature-detected and
 * nothing here is the sole path to any action. No mutating tools are
 * registered — agents inherit the reader's session and must not vote,
 * comment, or post on their behalf.
 *
 * Browser support (Sep 2026): Chrome 149–156 / Edge 150+ via the
 * origin-trial token below (expires 17 Nov 2026), Brave Leo
 * experimental, ChatGPT Desktop. Requires a secure context.
 * Toggle: Theme Options → General → "Expose WebMCP tools".
 *
 * @package UP6
 * @since   2.8.16
 * @see     https://webmachinelearning.github.io/webmcp/
 */

defined( 'ABSPATH' ) || exit;

/* =============================================================
   IS ENABLED
   ============================================================= */
function up6_webmcp_enabled(): bool {
    return (bool) up6_opt( 'up6_webmcp_enabled' ) && is_ssl();
}

/* =============================================================
   DECLARATIVE — search form attributes
   Called from header.php on the desktop search <form> and its input.
   Only one form per page may carry toolname="search-news"; the mobile
   drawer form is left plain to avoid a duplicate-name rejection.
   ============================================================= */
function up6_webmcp_search_form_attrs(): void {
    if ( ! up6_webmcp_enabled() ) return;
    echo ' toolname="search-news"'
       . ' tooldescription="Search UP6 Suara Semasa news articles by keyword. Navigates to a results page listing matching headlines, excerpts, dates and categories."'
       . ' toolautosubmit';
}
function up6_webmcp_search_input_attrs(): void {
    if ( ! up6_webmcp_enabled() ) return;
    echo ' toolparamdescription="Search keywords, in Malay or English (e.g. ringgit, PRU, Anwar Ibrahim)"';
}

/* =============================================================
   CHROME / EDGE ORIGIN TRIAL TOKEN
   Chrome 149–156 and Edge 150+ expose document.modelContext only to
   origins carrying a valid trial token. Without it the API is
   undefined and js/webmcp.js exits on its first line.

   Token: origin https://up6.org (subdomains included), feature WebMCP,
   EXPIRES 17 NOV 2026. Renew at developer.chrome.com/origintrials
   and replace UP6_WEBMCP_OT_TOKEN. Browsers ignore an expired token
   silently — nothing breaks, the tools just stop appearing.

   Emitted early (priority 0) so it precedes the script that needs it.
   @since 2.8.22
   ============================================================= */
define( 'UP6_WEBMCP_OT_TOKEN', 'Al8ru1PpVeTYyQnlAr9RH80L+jz7IF1iWTZBAill6XHI3LxQdba2cFqjk6rCavL/bGWOhUtBZkJlhgFwJfTHaw4AAABaeyJvcmlnaW4iOiJodHRwczovL3VwNi5vcmc6NDQzIiwiZmVhdHVyZSI6IldlYk1DUCIsImV4cGlyeSI6MTc5NDg3MzYwMCwiaXNTdWJkb21haW4iOnRydWV9' );
define( 'UP6_WEBMCP_OT_EXPIRY', '2026-11-17' );

add_action( 'wp_head', function (): void {
    if ( ! up6_webmcp_enabled() || is_admin() || is_feed() ) return;
    if ( ! defined( 'UP6_WEBMCP_OT_TOKEN' ) || '' === UP6_WEBMCP_OT_TOKEN ) return;
    echo '<meta http-equiv="origin-trial" content="' . esc_attr( UP6_WEBMCP_OT_TOKEN ) . '">' . "\n";
}, 0 );

/* =============================================================
   IMPERATIVE — enqueue + localize
   ============================================================= */
add_action( 'wp_enqueue_scripts', function (): void {
    if ( ! up6_webmcp_enabled() ) return;
    if ( is_admin() || is_feed() || is_404() ) return;

    $ver = wp_get_theme()->get( 'Version' );
    $dir = get_stylesheet_directory_uri();
    $min = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';

    wp_enqueue_script(
        'up6-webmcp',
        $dir . '/js/webmcp' . $min . '.js',
        [],
        $ver,
        [ 'strategy' => 'defer', 'in_footer' => true ]
    );

    // Category map so list-latest can resolve IDs → names without a second REST call
    $cats = [];
    foreach ( get_categories( [ 'hide_empty' => true, 'orderby' => 'name' ] ) as $c ) {
        $cats[] = [
            'id'   => (int) $c->term_id,
            'name' => $c->name,
            'slug' => $c->slug,
            'url'  => get_category_link( $c->term_id ),
        ];
    }

    // wp_add_inline_script + wp_json_encode rather than wp_localize_script:
    // localize casts every scalar to a string, which would put "20" (a string)
    // into the JSON Schema `maximum` and "" / "0" into the booleans.
    $data = [
        'restRoot'   => esc_url_raw( rest_url( 'wp/v2/' ) ),
        'siteName'   => get_bloginfo( 'name' ),
        'siteUrl'    => home_url( '/' ),
        'lang'       => get_bloginfo( 'language' ),
        'isSingle'   => is_singular( 'post' ),
        'postId'     => is_singular( 'post' ) ? (int) get_the_ID() : 0,
        'categories' => $cats,
        'maxPerPage' => 20,
    ];
    wp_add_inline_script(
        'up6-webmcp',
        'var up6WebMCP = ' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . ';',
        'before'
    );
} );

/* =============================================================
   THEME OPTIONS — wire into defaults / sanitisers / checkbox list
   ============================================================= */
add_filter( 'up6_option_defaults',   fn( array $d ) => $d + [ 'up6_webmcp_enabled' => 1 ] );
add_filter( 'up6_option_sanitizers', fn( array $s ) => $s + [ 'up6_webmcp_enabled' => 'absint' ] );
add_filter( 'up6_option_checkboxes', fn( array $c ) => array_merge( $c, [ 'up6_webmcp_enabled' ] ) );
