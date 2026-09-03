<?php
/**
 * UP6 — Template Helpers
 *
 * Pure/template helper functions used across templates and includes.
 * No side effects at load time — only function definitions and the
 * hooks that keep Hijri post meta in sync.
 *
 *   up6_logo()               — site logo (image or text fallback)
 *   up6_reading_time()       — words / 200 wpm
 *   up6_hijri_date()         — Gregorian → Hijri (astronomical, ±1 day offset)
 *   up6_get_hijri()          — stored Hijri meta for a post
 *   up6_get_editor_picks()   — top recent post per unique category
 *   up6_breadcrumb()         — native breadcrumb trail
 *   up6_author_avatar()      — custom avatar or initial fallback
 *   up6_social_url()         — social URL from Theme Options
 *   up6_brand_inline()       — inline brand colouring for the site name
 *
 * @package UP6
 * @since   2.8.15
 */

defined( 'ABSPATH' ) || exit;

/* =============================================================
   HELPER: render site logo (image or text fallback)
   ============================================================= */
function up6_logo() {
    $name    = get_bloginfo( 'name' );
    $escaped = esc_html( $name );
    // Split into first word (e.g. "UP6") and remainder (e.g. "SUARA SEMASA")
    $parts   = preg_split( '/\s+/', $escaped, 2 );
    $first   = isset( $parts[0] ) ? $parts[0] : $escaped;
    $rest    = isset( $parts[1] ) ? $parts[1] : '';
    // Wrap trailing digits in the first word with accent span
    $first   = preg_replace( '/(\d+)$/', '<span class="site-title-accent">$1</span>', $first );
    // Wrap remainder in subtitle span
    $output  = $rest !== '' ? $first . ' <span class="site-title-sub">' . $rest . '</span>' : $first;
    echo '<a href="' . esc_url( home_url( '/' ) ) . '" rel="home" class="site-title-link">';
    echo '<span class="site-title">' . $output . '</span>';
    echo '</a>';
}
/* =============================================================
   HELPER: reading time estimator
   Average adult reading speed: 200 words per minute (Malay/EN)
   ============================================================= */
function up6_reading_time( $post_id = null ) {
    $content    = get_post_field( 'post_content', $post_id ?: get_the_ID() );
    $word_count = str_word_count( wp_strip_all_tags( $content ) );
    $minutes    = max( 1, (int) round( $word_count / 200 ) );
    return $minutes;
}
/* =============================================================
   HELPER: Gregorian → Hijri date conversion (no plugin required)
   Uses the standard astronomical algorithm accurate for modern dates.
   Malaysia follows moon sighting declarations that may differ by +-1 day
   from the astronomical result. Use Theme Options -> General ->
   Hijri Date Offset to correct if needed (-1, 0, or +1).
   ============================================================= */
function up6_hijri_date( $timestamp = null ) {
    // Apply configurable day offset (corrects for moon-sighting vs astronomical)
    $offset = (int) up6_opt( 'up6_hijri_offset' );

    if ( ! $timestamp ) {
        // Nav bar: today in the site's timezone (avoids deprecated current_time('timestamp'))
        $now = new DateTimeImmutable( 'now', wp_timezone() );
        if ( $offset ) {
            $now = $now->modify( $offset . ' days' );
        }
        $day   = (int) $now->format( 'j' );
        $month = (int) $now->format( 'n' );
        $year  = (int) $now->format( 'Y' );
    } else {
        // Post timestamp: get_post_time('U', false) returns a *local-epoch*
        // value already shifted into the site timezone. Read it with gmdate()
        // (UTC clock) so the server's own TZ setting cannot shift the day.
        $timestamp = $timestamp + ( $offset * DAY_IN_SECONDS );
        $day   = (int) gmdate( 'j', $timestamp );
        $month = (int) gmdate( 'n', $timestamp );
        $year  = (int) gmdate( 'Y', $timestamp );
    }

    // Convert Gregorian to Julian Day Number
    $jd = gregoriantojd( $month, $day, $year );

    // Julian Day to Hijri
    $l  = $jd - 1948440 + 10632;
    $n  = (int) ( ( $l - 1 ) / 10631 );
    $l  = $l - 10631 * $n + 354;
    $j  = (int) ( ( 10985 - $l ) / 5316 ) * (int) ( ( 50 * $l ) / 17719 )
        + (int) ( $l / 5670 ) * (int) ( ( 43 * $l ) / 15238 );
    $l  = $l - (int) ( ( 30 - $j ) / 15 ) * (int) ( ( 17719 * $j ) / 50 )
        - (int) ( $j / 16 ) * (int) ( ( 15238 * $j ) / 43 ) + 29;
    $hm = (int) ( ( 24 * $l ) / 709 );
    $hd = $l - (int) ( ( 709 * $hm ) / 24 );
    $hy = 30 * $n + $j - 30;

    $months_ms = [
        1  => 'Muharram',   2  => 'Safar',        3  => 'Rabiulawal',
        4  => 'Rabiulakhir',5  => 'Jamadilawal',  6  => 'Jamadilakhir',
        7  => 'Rejab',      8  => 'Syaaban',       9  => 'Ramadan',
        10 => 'Syawal',     11 => 'Zulkaedah',    12 => 'Zulhijjah',
    ];

    $month_name = isset( $months_ms[ $hm ] ) ? $months_ms[ $hm ] : '';

    return [
        'day'        => $hd,
        'month'      => $hm,
        'month_name' => $month_name,
        'year'       => $hy,
        'formatted'  => $hd . ' ' . $month_name . ' ' . $hy . 'H',
    ];
}

/**
 * Store the Hijri date as post meta when a post is published.
 * This locks the date so future offset changes don't retroactively
 * alter historical articles.
 *
 * @since 2.7.7
 */
add_action( 'transition_post_status', function ( $new, $old, $post ) {
    if ( $post->post_type !== 'post' ) return;
    // Only store on first publish, or if no stored date exists yet
    if ( $new === 'publish' && ! get_post_meta( $post->ID, '_up6_hijri_formatted', true ) ) {
        $hijri = up6_hijri_date( get_post_time( 'U', false, $post->ID ) );
        update_post_meta( $post->ID, '_up6_hijri_formatted', $hijri['formatted'] );
    }
}, 10, 3 );

/**
 * Returns the Hijri date string for a post.
 * Reads from stored meta first (locked at publish time).
 * Falls back to live computation for older posts that predate
 * the storage feature.
 *
 * @param  int|null $post_id  Post ID (defaults to current post).
 * @return string             Formatted Hijri date (e.g. "2 Syawal 1447H").
 * @since  2.7.7
 */
function up6_get_hijri( $post_id = null ) {
    if ( ! $post_id ) $post_id = get_the_ID();
    $stored = get_post_meta( $post_id, '_up6_hijri_formatted', true );
    if ( $stored ) return $stored;
    // Fallback: compute from publication date (for pre-2.7.7 posts)
    $hijri = up6_hijri_date( get_post_time( 'U', false, $post_id ) );
    return $hijri['formatted'];
}
/* =============================================================
   HELPER: Pilihan Editor — top recent post per unique category
   Returns an array of WP_Post objects (max 5), each from a
   different category, ordered by publish date DESC.
   Static-cached so both index.php and sidebar.php can call it
   without running the query twice.
   @since 2.6.80
   ============================================================= */
function up6_get_editor_picks( $count = 5 ) {
    static $cached = null;
    if ( $cached !== null ) return $cached;

    $cached = [];
    $seen_cats = [];

    // Fetch a generous pool of recent posts
    $pool = get_posts( [
        'posts_per_page'      => $count * 6,
        'post_status'         => 'publish',
        'ignore_sticky_posts' => true,
        'orderby'             => 'date',
        'order'               => 'DESC',
    ] );

    foreach ( $pool as $p ) {
        if ( count( $cached ) >= $count ) break;
        $cats = get_the_category( $p->ID );
        if ( ! $cats ) continue;
        $primary_cat_id = $cats[0]->term_id;
        if ( isset( $seen_cats[ $primary_cat_id ] ) ) continue;
        $seen_cats[ $primary_cat_id ] = true;
        $cached[] = $p;
    }

    return $cached;
}

/**
 * Returns just the post IDs from the editor picks.
 */
function up6_get_editor_pick_ids( $count = 5 ) {
    return wp_list_pluck( up6_get_editor_picks( $count ), 'ID' );
}
/* =============================================================
   HELPER: minimal breadcrumb — native WP only, no plugin
   ============================================================= */
function up6_breadcrumb() {
    if ( is_front_page() ) return;

    global $post;

    echo '<nav class="breadcrumb" aria-label="' . esc_attr__( 'Breadcrumb', 'up6' ) . '">';
    echo '<a href="' . esc_url( home_url() ) . '">' . esc_html__( 'Home', 'up6' ) . '</a>';
    echo '<span class="breadcrumb-sep" aria-hidden="true">›</span>';
    if ( is_category() ) {
        echo '<span class="current">' . esc_html( single_cat_title( '', false ) ) . '</span>';
    } elseif ( is_tag() ) {
        echo '<span class="current">' . esc_html( single_tag_title( '', false ) ) . '</span>';
    } elseif ( is_single() ) {
        $cats = get_the_category();
        if ( $cats ) {
            echo '<a href="' . esc_url( get_category_link( $cats[0]->term_id ) ) . '">' . esc_html( $cats[0]->name ) . '</a>';
            echo '<span class="breadcrumb-sep" aria-hidden="true">›</span>';
        }
        echo '<span class="current">' . esc_html( get_the_title() ) . '</span>';
    } elseif ( is_page() ) {
        if ( $post && $post->post_parent ) {
            echo '<a href="' . esc_url( get_permalink( $post->post_parent ) ) . '">' . esc_html( get_the_title( $post->post_parent ) ) . '</a>';
            echo '<span class="breadcrumb-sep" aria-hidden="true">›</span>';
        }
        echo '<span class="current">' . esc_html( get_the_title() ) . '</span>';
    } elseif ( is_search() ) {
        echo '<span class="current">' . sprintf( __( 'Search: %s', 'up6' ), esc_html( get_search_query() ) ) . '</span>';
    }
    echo '</nav>';
}
/* =============================================================
   HELPER: author avatar
   Priority: 1) custom uploaded image (user meta up6_avatar)
             2) Gravatar (d=404 with onerror swap to initials)
             3) initials span (always generated as fallback)
   ============================================================= */
function up6_author_avatar( $author_id = null ) {
    if ( ! $author_id ) $author_id = (int) get_the_author_meta( 'ID' );

    $name    = get_the_author_meta( 'display_name', $author_id );
    $initial = strtoupper( mb_substr( $name, 0, 1 ) );

    // ── 1. Custom uploaded avatar ──────────────────────────────
    $custom = get_user_meta( $author_id, 'up6_avatar', true );
    if ( $custom ) {
        return '<img class="entry-author-avatar entry-author-avatar--img"'
             . ' src="' . esc_url( $custom ) . '"'
             . ' alt="' . esc_attr( $name ) . '"'
             . ' width="40" height="40" loading="lazy">';
    }

    // ── 2. Gravatar with initials onerror fallback ─────────────
    $email = get_the_author_meta( 'user_email', $author_id );
    if ( $email ) {
        $hash     = md5( strtolower( trim( $email ) ) );
        $gravatar = 'https://www.gravatar.com/avatar/' . $hash . '?s=80&d=404&r=pg';
        // onerror: hide the broken image, reveal the sibling initials span
        return '<img class="entry-author-avatar entry-author-avatar--img"'
             . ' src="' . esc_url( $gravatar ) . '"'
             . ' alt="' . esc_attr( $name ) . '"'
             . ' width="40" height="40" loading="lazy"'
             . ' onerror="this.style.display=\'none\';this.nextElementSibling.style.removeProperty(\'display\')">'
             . '<span class="entry-author-avatar entry-author-avatar--initials" style="display:none" aria-hidden="true">'
             . esc_html( $initial ) . '</span>';
    }

    // ── 3. Initials only ───────────────────────────────────────
    return '<span class="entry-author-avatar entry-author-avatar--initials" aria-hidden="true">'
         . esc_html( $initial ) . '</span>';
}
/* =============================================================
   HELPER: get social link (returns URL or empty string)
   ============================================================= */
function up6_social_url( $key ) {
    return esc_url( get_theme_mod( $key, '' ) );
}
/* =============================================================
   INLINE BRAND STYLISATION
   Replaces every occurrence of "UP6 Suara Semasa" (any case)
   in post/page content with a branded inline chip that mirrors
   the header logo exactly: dark-blue pill, UP white, 6 beige,
   SUARA SEMASA salmon-red.
   Applied to: the_content, the_excerpt, widget_text_content.
   ============================================================= */
function up6_brand_inline( $content ) {
    if ( is_admin() ) return $content;

    // Pattern: "UP6" followed by optional space/nbsp and "Suara Semasa" (case-insensitive)
    // Negative lookbehind prevents re-processing already-wrapped instances
    $pattern = '/(?<!up6-brand-inline">)\bUP6[\s\xc2\xa0]+Suara[\s\xc2\xa0]+Semasa\b/iu';

    $replacement =
        '<span class="up6-brand-inline" aria-label="UP6 Suara Semasa">'
        . 'UP<span class="up6-brand-accent">6</span>'
        . '&nbsp;<span class="up6-brand-sub">SUARA SEMASA</span>'
        . '</span>';

    return preg_replace( $pattern, $replacement, $content );
}
add_filter( 'the_content',          'up6_brand_inline' );
add_filter( 'the_excerpt',          'up6_brand_inline' );
add_filter( 'widget_text_content',  'up6_brand_inline' );
