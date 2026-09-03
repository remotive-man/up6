<?php
/**
 * UP6 — Customizer
 *
 * Site Identity fields mirrored from Theme Options so the Customizer
 * and the tabbed options page stay in sync (both write theme_mods).
 *
 * @package UP6
 * @since   2.8.15
 */

defined( 'ABSPATH' ) || exit;

/* =============================================================
   CUSTOMIZER — Site Identity fields
   (Logo and footer info editable here, no page builder needed)
   ============================================================= */
function up6_customize_register( $wp_customize ) {
    // Site title and tagline are controlled via Settings → General (native WordPress).
    // To upload an image logo: Appearance → Customize → Site Identity → Logo.

    // --- Footer identity ---
    $wp_customize->add_section( 'ss_footer', [
        'title'    => __( 'Footer Identity', 'up6' ),
        'priority' => 120,
    ] );
    $wp_customize->add_setting( 'ss_footer_description', [
        'default'           => '',
        'sanitize_callback' => 'sanitize_textarea_field',
    ] );
    $wp_customize->add_control( 'ss_footer_description', [
        'label'   => __( 'Footer Tagline / Description', 'up6' ),
        'section' => 'ss_footer',
        'type'    => 'textarea',
    ] );
    $wp_customize->add_setting( 'ss_contact_address', [
        'default'           => '123 Newsroom Plaza, Media District, Kuala Lumpur, 50000',
        'sanitize_callback' => 'sanitize_textarea_field',
    ] );
    $wp_customize->add_control( 'ss_contact_address', [
        'label'   => __( 'Contact Address', 'up6' ),
        'section' => 'ss_footer',
        'type'    => 'textarea',
    ] );
    $wp_customize->add_setting( 'ss_contact_phone', [
        'default'           => '+60 3 1234 5678',
        'sanitize_callback' => 'sanitize_text_field',
    ] );
    $wp_customize->add_control( 'ss_contact_phone', [
        'label'   => __( 'Contact Phone', 'up6' ),
        'section' => 'ss_footer',
        'type'    => 'text',
    ] );
    $wp_customize->add_setting( 'ss_contact_email', [
        'default'           => 'contact@up6.org',
        'sanitize_callback' => 'sanitize_email',
    ] );
    $wp_customize->add_control( 'ss_contact_email', [
        'label'   => __( 'Contact Email', 'up6' ),
        'section' => 'ss_footer',
        'type'    => 'email',
    ] );
    $wp_customize->add_setting( 'ss_copyright', [
        'default'           => '',
        'sanitize_callback' => 'sanitize_text_field',
    ] );
    $wp_customize->add_control( 'ss_copyright', [
        'label'   => __( 'Copyright Line', 'up6' ),
        'section' => 'ss_footer',
        'type'    => 'text',
    ] );

    // --- Social media URLs ---
    $wp_customize->add_section( 'ss_social', [
        'title'    => __( 'Social Media Links', 'up6' ),
        'priority' => 121,
    ] );

    $social_fields = [
        'ss_social_facebook' => [ 'label' => __( 'Facebook URL', 'up6' ), 'default' => '' ],
        'ss_social_x'        => [ 'label' => __( 'X (Twitter) URL', 'up6' ), 'default' => '' ],
        'ss_social_telegram'  => [ 'label' => __( 'Telegram URL', 'up6' ), 'default' => '' ],
    ];

    foreach ( $social_fields as $key => $args ) {
        $wp_customize->add_setting( $key, [
            'default'           => $args['default'],
            'sanitize_callback' => 'esc_url_raw',
        ] );
        $wp_customize->add_control( $key, [
            'label'   => $args['label'],
            'section' => 'ss_social',
            'type'    => 'url',
        ] );
    }
}
add_action( 'customize_register', 'up6_customize_register' );
