<?php
/**
 * UP6 — Category Colour System
 *
 * Deterministic per-category colours with a Theme Options override
 * (slug:hex per line). Emits --up6-cat-{slug} CSS custom properties
 * on wp_head so badges, kickers and pills can share one palette.
 *
 * @package UP6
 * @since   2.8.15
 */

defined( 'ABSPATH' ) || exit;

/* =============================================================
   CATEGORY COLOUR SYSTEM
   Each top-level category gets a distinct accent colour.
   Default: deterministic palette based on term ID.
   Override: Theme Options → General → Category Colours (slug:hex).
   Used by card badges, hero badge, single post badges, archive headers.
   @since 2.8
   ============================================================= */
function up6_category_colours() {
    // Editorial-appropriate palette — 10 distinct hues
    return [
        '#1B3C53', // deep blue (default brand)
        '#2D6A4F', // forest green
        '#B5651D', // burnt orange
        '#7B2D8E', // plum
        '#0077B6', // ocean blue
        '#C0392B', // accent red
        '#1A7A4C', // emerald
        '#A0522D', // sienna
        '#4A5899', // slate blue
        '#B8860B', // dark goldenrod
    ];
}

/**
 * Get the accent colour for a category.
 *
 * @param  int|WP_Term $cat  Category ID or term object.
 * @return string            Hex colour string.
 */
function up6_category_colour( $cat ) {
    if ( is_object( $cat ) ) {
        $slug = $cat->slug;
        $id   = $cat->term_id;
    } else {
        $term = get_term( $cat );
        if ( ! $term || is_wp_error( $term ) ) return '#C0392B';
        $slug = $term->slug;
        $id   = $term->term_id;
    }

    // Check for custom override: "slug:#hex" per line in theme option
    $overrides = up6_opt( 'up6_cat_colours' );
    if ( $overrides ) {
        foreach ( explode( "\n", $overrides ) as $line ) {
            $line = trim( $line );
            if ( ! $line || strpos( $line, ':' ) === false ) continue;
            [ $s, $c ] = array_map( 'trim', explode( ':', $line, 2 ) );
            if ( $s === $slug && preg_match( '/^#[0-9a-fA-F]{3,6}$/', $c ) ) {
                return $c;
            }
        }
    }

    // Default: pick from palette by term ID
    $palette = up6_category_colours();
    return $palette[ $id % count( $palette ) ];
}

/**
 * Output CSS custom properties for all categories used on the current page.
 * Hooked to wp_head so badges can use var(--up6-cat-{slug}).
 */
add_action( 'wp_head', function () {
    $cats = get_categories( [ 'hide_empty' => true, 'number' => 50 ] );
    if ( ! $cats ) return;
    echo "<style id=\"up6-cat-colours\">\n:root {\n";
    foreach ( $cats as $cat ) {
        $colour = up6_category_colour( $cat );
        echo '  --up6-cat-' . esc_attr( $cat->slug ) . ': ' . esc_attr( $colour ) . ";\n";
    }
    echo "}\n</style>\n";
}, 2 );
