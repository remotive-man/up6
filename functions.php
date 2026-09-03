<?php
/**
 * UP6 — Child Theme Bootstrap
 *
 * Thin entry point for the UP6 editorial news theme (child of Twenty
 * Twenty-Five). This file only loads includes, registers theme
 * support, enqueues assets, and declares widget areas. Everything
 * else lives in /includes/, one file per concern.
 *
 * Load order (top → bottom) — theme-options must be first because it
 * defines up6_opt(), which nearly every other file reads.
 *
 *   includes/theme-options.php          tabbed settings page, up6_opt(), defaults
 *   includes/webmcp.php                 WebMCP agent tools (declarative search + 3 read-only JS tools)
 *   includes/helpers.php                logo, reading time, Hijri, breadcrumb, avatar, brand
 *   includes/customizer.php             Site Identity fields (mirrors Theme Options)
 *   includes/category-colours.php       per-category palette + CSS custom properties
 *   includes/content.php                homepage cache, FAQ CPT, RSS, search permalink,
 *                                       photo caption, copy protection
 *   includes/festive-icon.php           header occasion icon (17 SVGs)
 *   includes/voting.php                 thumbs up / down on posts
 *   includes/hidden-tags.php            tag-based content exclusion
 *   includes/theme-security-scanner.php malicious-theme detection (18 patterns)
 *   includes/schema.php                 JSON-LD, Open Graph, Twitter Card, canonical
 *   includes/view-stats.php             view counter + View Stats admin page
 *   includes/admin.php                  meta boxes, page-template registry, avatar
 *                                       profile field, image-crop backfill, editor redirect
 *
 * No plugins required. All sidebar widgets use WordPress core.
 *
 * @package    UP6
 * @subpackage Functions
 * @since      2.0
 * @updated    2.8.15 — split into per-concern includes
 * @requires   PHP 8.2+, WordPress 6.4+, parent theme Twenty Twenty-Five
 */

defined( 'ABSPATH' ) || exit;

/* =============================================================
   INCLUDES
   ============================================================= */
$up6_inc = get_stylesheet_directory() . '/includes/';
require_once $up6_inc . 'theme-options.php';          // must be first: up6_opt()
require_once $up6_inc . 'webmcp.php';                 // registers its option via up6_option_* filters
require_once $up6_inc . 'helpers.php';
require_once $up6_inc . 'customizer.php';
require_once $up6_inc . 'category-colours.php';
require_once $up6_inc . 'content.php';
require_once $up6_inc . 'festive-icon.php';
require_once $up6_inc . 'voting.php';
require_once $up6_inc . 'hidden-tags.php';
require_once $up6_inc . 'theme-security-scanner.php';
require_once $up6_inc . 'schema.php';
require_once $up6_inc . 'view-stats.php';
require_once $up6_inc . 'admin.php';
unset( $up6_inc );

/* =============================================================
   ENQUEUE STYLES
   ============================================================= */
function up6_enqueue_styles() {
    $ver = wp_get_theme()->get( 'Version' );
    $dir = get_stylesheet_directory_uri();
    $min = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';

    // Parent theme stylesheet
    wp_enqueue_style(
        'parent-style',
        get_template_directory_uri() . '/style.css',
        [],
        wp_get_theme( 'twentytwentyfive' )->get( 'Version' )
    );

    // Child theme stylesheet
    wp_enqueue_style(
        'up6-style',
        $min ? $dir . '/style' . $min . '.css' : get_stylesheet_uri(),
        [ 'parent-style' ],
        $ver
    );

    // Print stylesheet — loaded with media="print", zero screen cost
    wp_enqueue_style(
        'up6-print',
        $dir . '/css/print' . $min . '.css',
        [ 'up6-style' ],
        $ver,
        'print'
    );

    // Mobile-first patch — scoped responsive fixes (loaded after main stylesheet)
    wp_enqueue_style(
        'up6-mobile-patch',
        $dir . '/css/mobile-patch' . $min . '.css',
        [ 'up6-style' ],
        $ver
    );

    // Self-hosted fonts — DM Sans + Source Serif 4 (no third-party request)
    wp_enqueue_style(
        'up6-fonts',
        $dir . '/css/fonts.css',
        [],
        $ver
    );
}
add_action( 'wp_enqueue_scripts', 'up6_enqueue_styles' );

/* =============================================================
   ENQUEUE SCRIPTS
   ============================================================= */
function up6_enqueue_scripts() {
    $ver = wp_get_theme()->get( 'Version' );
    $dir = get_stylesheet_directory_uri();
    $min = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';

    // Navigation (all pages)
    wp_enqueue_script(
        'up6-navigation',
        $dir . '/js/navigation' . $min . '.js',
        [],
        $ver,
        true
    );

    // Load More pagination — archive and search only
    // (Masonry/imagesLoaded dropped in 2.8.14; related grid is pure CSS grid)
    if ( is_archive() || is_search() ) {

        wp_enqueue_script(
            'up6-grid',
            $dir . '/js/up6-grid' . $min . '.js',
            [ 'jquery' ],
            $ver,
            true
        );

        wp_localize_script( 'up6-grid', 'up6Grid', [
            'i18n' => [
                'loadMore' => __( 'Load More', 'up6' ),
                'loading'  => __( 'Loading…',  'up6' ),
                'noMore'   => __( 'All caught up!', 'up6' ),
                'error'    => __( 'Failed to load. Try again.', 'up6' ),
            ],
        ] );
    }
}
add_action( 'wp_enqueue_scripts', 'up6_enqueue_scripts' );

/* =============================================================
   EDITOR STYLESHEET
   ============================================================= */
function up6_editor_styles() {
    $min = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';
    add_editor_style( 'css/editor-style' . $min . '.css' );
}
add_action( 'after_setup_theme', 'up6_editor_styles' );

/* =============================================================
   THEME SETUP
   ============================================================= */
function up6_setup() {
    // Load text domain for translations
    load_theme_textdomain( 'up6', get_stylesheet_directory() . '/languages' );

    // Custom logo support (editable via Appearance → Customize → Site Identity)
    add_theme_support( 'custom-logo', [
        'height'      => 48,
        'width'       => 200,
        'flex-width'  => true,
        'flex-height' => true,
    ] );

    // Post thumbnails
    add_theme_support( 'post-thumbnails' );
    add_image_size( 'ss-card',     640, 360, true );
    add_image_size( 'ss-mobile',   480, 270, true );  // srcset candidate for mobile hero/single
    add_image_size( 'ss-hero',    1200, 675, true );
    add_image_size( 'ss-single',  1200, 560, true );

    // HTML5 markup
    add_theme_support( 'html5', [
        'search-form', 'comment-form', 'comment-list', 'gallery', 'caption',
    ] );

    // Title tag
    add_theme_support( 'title-tag' );

    // Navigation menus
    register_nav_menus( [
        'primary'   => __( 'Primary Navigation',   'up6' ),
        'secondary' => __( 'Secondary (Footer Bar)', 'up6' ),
    ] );
}
add_action( 'after_setup_theme', 'up6_setup' );

/* =============================================================
   WIDGET AREAS (sidebar + footer)
   All widgets are native WP core — no plugins required.
   Recommended widgets:
     - Recent Posts      → wp-includes/widgets/class-wp-widget-recent-posts.php
     - Categories        → wp-includes/widgets/class-wp-widget-categories.php
     - Tag Cloud         → wp-includes/widgets/class-wp-widget-tag-cloud.php
     - Search            → wp-includes/widgets/class-wp-widget-search.php
     - Recent Comments   → wp-includes/widgets/class-wp-widget-recent-comments.php
   ============================================================= */
function up6_widgets_init() {
    // Main sidebar
    register_sidebar( [
        'name'          => __( 'Main Sidebar', 'up6' ),
        'id'            => 'sidebar-main',
        'description'   => __( 'Widgets here appear on posts and archives. Uses only core WordPress widgets — no plugins needed.', 'up6' ),
        'before_widget' => '<div id="%1$s" class="widget %2$s">',
        'after_widget'  => '</div>',
        'before_title'  => '<h3 class="widget-title">',
        'after_title'   => '</h3>',
    ] );
}
add_action( 'widgets_init', 'up6_widgets_init' );

/* =============================================================
   BODY CLASS — add 'has-sidebar' when sidebar is active
   ============================================================= */
function up6_body_classes( $classes ) {
    if ( is_active_sidebar( 'sidebar-main' ) && ( is_archive() || is_home() ) ) {
        $classes[] = 'has-sidebar';
    }
    return $classes;
}
add_filter( 'body_class', 'up6_body_classes' );

/* =============================================================
   EXCERPT LENGTH
   ============================================================= */
add_filter( 'excerpt_length', function () {
    $len = absint( up6_opt( 'up6_excerpt_length' ) );
    return $len ? $len : 35;
} );
add_filter( 'excerpt_more', function() { return ''; } );
