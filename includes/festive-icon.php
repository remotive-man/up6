<?php
/**
 * UP6 — Festive Occasion Icon
 *
 * Registry of 17 Malaysian/Islamic occasions and the header icon
 * renderer. Manual dropdown + optional date range from Theme Options.
 * SVGs live in /icons/ and are wp_kses-sanitised on output.
 *
 * @package UP6
 * @since   2.8.15
 */

defined( 'ABSPATH' ) || exit;

/* =============================================================
   FESTIVE OCCASION ICON
   Shows a colourful SVG icon beside the header logo for
   Malaysian public holidays. Controlled from Theme Options →
   General tab. Hybrid: manual selection + optional date range.
   @since 2.6.39
   ============================================================= */

/**
 * Return the full list of available festive occasions.
 * Keyed by SVG filename (without extension), valued by
 * translatable display label.
 */
function up6_festive_occasions() {
    return [
        'aidilfitri'    => __( 'Hari Raya Aidilfitri', 'up6' ),
        'aidiladha'     => __( 'Hari Raya Haji', 'up6' ),
        'ramadan'       => __( 'Ramadan', 'up6' ),
        'maal-hijrah'   => __( 'Maal Hijrah', 'up6' ),
        'israk-mikraj'  => __( 'Israk & Mikraj', 'up6' ),
        'nuzul-quran'   => __( 'Nuzul al-Quran', 'up6' ),
        'mawlid'        => __( 'Maulid Nabi', 'up6' ),
        'merdeka'       => __( 'Hari Kebangsaan', 'up6' ),
        'malaysia-day'  => __( 'Hari Malaysia', 'up6' ),
        'agong-birthday'=> __( 'Hari Keputeraan YDP Agong', 'up6' ),
        'cny'           => __( 'Tahun Baru Cina', 'up6' ),
        'deepavali'     => __( 'Deepavali', 'up6' ),
        'thaipusam'     => __( 'Thaipusam', 'up6' ),
        'wesak'         => __( 'Hari Wesak', 'up6' ),
        'christmas'     => __( 'Krismas', 'up6' ),
        'new-year'      => __( 'Tahun Baharu', 'up6' ),
        'labour-day'    => __( 'Hari Pekerja', 'up6' ),
    ];
}

/**
 * Render the festive icon inside the header .site-branding.
 * Reads from theme_mod, validates slug against whitelist,
 * checks optional date range, loads SVG from /icons/ directory.
 */
function up6_festive_icon() {
    $slug = get_theme_mod( 'up6_festive_occasion', '' );
    if ( ! $slug ) {
        return;
    }

    // Validate slug against known occasions
    $known = up6_festive_occasions();
    if ( ! isset( $known[ $slug ] ) ) {
        return;
    }

    // Check optional date range (site timezone)
    $from  = get_theme_mod( 'up6_festive_from', '' );
    $until = get_theme_mod( 'up6_festive_until', '' );
    $today = wp_date( 'Y-m-d' );

    if ( $from && $today < $from ) {
        return;
    }
    if ( $until && $today > $until ) {
        return;
    }

    // Load SVG file
    $file = get_stylesheet_directory() . '/icons/' . $slug . '.svg';
    if ( ! file_exists( $file ) ) {
        return;
    }

    $svg = file_get_contents( $file );
    if ( ! $svg ) {
        return;
    }

    // Sanitize SVG before output — strip <script>, on* event attributes,
    // javascript: hrefs, and any non-SVG/HTML tags. The allowlist covers all
    // tags and attributes used in the bundled festive icon set.
    $allowed_svg = [
        'svg'      => [ 'xmlns' => true, 'viewbox' => true, 'width' => true, 'height' => true, 'fill' => true, 'role' => true, 'aria-hidden' => true ],
        'g'        => [ 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'transform' => true, 'opacity' => true ],
        'path'     => [ 'd' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true, 'opacity' => true, 'fill-rule' => true, 'clip-rule' => true ],
        'circle'   => [ 'cx' => true, 'cy' => true, 'r' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'opacity' => true ],
        'ellipse'  => [ 'cx' => true, 'cy' => true, 'rx' => true, 'ry' => true, 'fill' => true, 'stroke' => true, 'opacity' => true ],
        'rect'     => [ 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'fill' => true, 'stroke' => true, 'rx' => true, 'ry' => true, 'opacity' => true ],
        'polygon'  => [ 'points' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'opacity' => true ],
        'polyline' => [ 'points' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'opacity' => true ],
        'line'     => [ 'x1' => true, 'y1' => true, 'x2' => true, 'y2' => true, 'stroke' => true, 'stroke-width' => true, 'opacity' => true ],
        'text'     => [ 'x' => true, 'y' => true, 'fill' => true, 'font-size' => true, 'font-family' => true, 'text-anchor' => true ],
        'defs'     => [],
        'clippath' => [ 'id' => true ],
        'use'      => [ 'href' => true, 'xlink:href' => true, 'x' => true, 'y' => true, 'width' => true, 'height' => true ],
        'title'    => [],
        'desc'     => [],
    ];
    $svg = wp_kses( $svg, $allowed_svg );

    echo '<span class="festive-icon" aria-hidden="true" title="' . esc_attr( $known[ $slug ] ) . '">' . $svg . '</span>';
}
