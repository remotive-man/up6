<?php
/**
 * UP6 — regenerate languages/*.l10n.php from the compiled .mo files
 * using WordPress's own exporter, so the format is exactly what core expects.
 *
 * Run from the theme directory, with WordPress available:
 *
 *   wp eval-file bin/make-l10n-php.php            (WP-CLI, preferred)
 *   php bin/make-l10n-php.php /path/to/wp-load.php (plain PHP)
 *
 * Why this exists: 2.8.15–2.8.16 shipped a hand-built .l10n.php that stored
 * plural forms as PHP arrays. WordPress explode()s each entry and expects a
 * string, so every _n() call was a TypeError. Never hand-build this file.
 *
 * @package UP6
 * @since   2.8.18
 */

if ( ! defined( 'ABSPATH' ) ) {
    $wp_load = $argv[1] ?? dirname( __DIR__, 4 ) . '/wp-load.php';
    if ( ! is_file( $wp_load ) ) {
        fwrite( STDERR, "wp-load.php not found. Pass its path as the first argument.\n" );
        exit( 1 );
    }
    require_once $wp_load;
}

if ( ! class_exists( 'WP_Translation_File' ) ) {
    fwrite( STDERR, "WordPress 6.5+ required (WP_Translation_File missing).\n" );
    exit( 1 );
}

$dir = dirname( __DIR__ ) . '/languages';
foreach ( glob( $dir . '/*.mo' ) as $mo ) {
    $php = WP_Translation_File::transform( $mo, 'php' );
    if ( false === $php ) {
        fwrite( STDERR, "Failed to transform " . basename( $mo ) . "\n" );
        exit( 1 );
    }
    $out = substr( $mo, 0, -3 ) . '.l10n.php';
    file_put_contents( $out, $php );
    $n = count( ( include $out )['messages'] ?? [] );
    echo basename( $out ), ": ", $n, " messages\n";
}
