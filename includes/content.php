<?php
/**
 * UP6 — Content Layer
 *
 * Content-side registrations and front-end filters:
 *   • Homepage fragment cache — transient + invalidation hooks
 *   • FAQ custom post type (up6_faq)
 *   • RSS feed — media:content + category tags
 *   • Search permalink — /carian/{query} rewrite
 *   • Photo caption — featured-image overlay
 *   • Content copy protection (optional)
 *
 * @package UP6
 * @since   2.8.15
 */

defined( 'ABSPATH' ) || exit;

/* =============================================================
   HOMEPAGE FRAGMENT CACHE
   Category grid output is cached in a transient (5-minute TTL).
   Invalidated whenever anything that feeds the cached HTML changes:
   post save/trash/untrash/delete, category rename/colour/delete,
   Customizer save, and Theme Options save (cat count, posts per
   cat, excerpt length, show-empty are all baked into the fragment).
   @since 2.8
   @updated 2.8.14 — added category + untrash + Theme Options hooks
   ============================================================= */
function up6_flush_homepage_cache( $post_id = 0 ) {
    if ( $post_id && get_post_type( $post_id ) !== 'post' ) return;
    delete_transient( 'up6_homepage_cats' );
}
function up6_flush_homepage_cache_unconditional() {
    delete_transient( 'up6_homepage_cats' );
}
add_action( 'save_post',           'up6_flush_homepage_cache' );
add_action( 'deleted_post',        'up6_flush_homepage_cache' );
add_action( 'trashed_post',        'up6_flush_homepage_cache' );
add_action( 'untrashed_post',      'up6_flush_homepage_cache' );
add_action( 'edited_category',     'up6_flush_homepage_cache_unconditional' );
add_action( 'delete_category',     'up6_flush_homepage_cache_unconditional' );
add_action( 'create_category',     'up6_flush_homepage_cache_unconditional' );
add_action( 'customize_save_after','up6_flush_homepage_cache_unconditional' );
add_action( 'up6_theme_options_saved', 'up6_flush_homepage_cache_unconditional' );
/* =============================================================
   CUSTOM POST TYPE: up6_faq
   FAQ items — title = question, content = answer.
   Managed at: Posts → FAQ Items in the admin.
   Displayed via: template-faq.php (assign to any static page)
   ============================================================= */
function up6_register_faq_cpt() {
    register_post_type( 'up6_faq', [
        'labels' => [
            'name'               => __( 'FAQ Items',          'up6' ),
            'singular_name'      => __( 'FAQ Item',           'up6' ),
            'add_new_item'       => __( 'Add New FAQ Item',   'up6' ),
            'edit_item'          => __( 'Edit FAQ Item',      'up6' ),
            'new_item'           => __( 'New FAQ Item',       'up6' ),
            'view_item'          => __( 'View FAQ Item',      'up6' ),
            'search_items'       => __( 'Search FAQ Items',   'up6' ),
            'not_found'          => __( 'No FAQ items found', 'up6' ),
            'not_found_in_trash' => __( 'No FAQ items in trash', 'up6' ),
            'menu_name'          => __( 'FAQ Items',          'up6' ),
        ],
        'public'              => false,
        'show_ui'             => true,
        'show_in_menu'        => true,
        'show_in_rest'        => false,  // public:false — REST endpoint would expose content
        'supports'            => [ 'title', 'editor', 'page-attributes' ],
        'menu_icon'           => 'dashicons-editor-help',
        'rewrite'             => false,
        'has_archive'         => false,
        'hierarchical'        => false,
        'capability_type'     => 'post',
    ] );
}
add_action( 'init', 'up6_register_faq_cpt' );
/* =============================================================
   RSS FEED — media:content (featured image) + category tags
   Adds media namespace to RSS feed and enriches each item with
   a featured image enclosure and WP category links, making the
   feed richer for aggregators and Telegram channels.
   ============================================================= */

// Declare the media namespace on the RSS channel
add_action( 'rss2_ns', function () {
    echo 'xmlns:media="http://search.yahoo.com/mrss/"' . "\n";
} );

// Add media:content and category elements to each RSS item
add_action( 'rss2_item', function () {
    global $post;

    // ── media:content — featured image ────────────────────────
    if ( has_post_thumbnail( $post->ID ) ) {
        $thumb_id  = get_post_thumbnail_id( $post->ID );
        $thumb_url = get_the_post_thumbnail_url( $post->ID, 'ss-hero' );
        $meta      = wp_get_attachment_metadata( $thumb_id );

        if ( $thumb_url ) {
            $width  = ! empty( $meta['width'] )  ? ' width="'  . (int) $meta['width']  . '"' : '';
            $height = ! empty( $meta['height'] ) ? ' height="' . (int) $meta['height'] . '"' : '';
            $alt    = esc_attr( get_post_meta( $thumb_id, '_wp_attachment_image_alt', true ) ?: get_the_title() );

            echo "\t" . '<media:content' . "\n";
            echo "\t\t" . 'url="'    . esc_url( $thumb_url )  . '"' . "\n";
            echo "\t\t" . 'medium="image"' . "\n";
            echo "\t\t" . 'type="image/jpeg"' . $width . $height . ">\n";
            echo "\t\t" . '<media:title><![CDATA[' . esc_html( get_the_title() ) . ']]></media:title>' . "\n";
            if ( $alt ) {
                echo "\t\t" . '<media:description type="plain"><![CDATA[' . $alt . ']]></media:description>' . "\n";
            }
            echo "\t" . '</media:content>' . "\n";
        }
    }

    // ── category — WP categories as RSS category elements ─────
    $cats = get_the_category( $post->ID );
    if ( $cats ) {
        foreach ( $cats as $cat ) {
            echo "\t" . '<category domain="' . esc_url( get_category_link( $cat->term_id ) ) . '">'
                      . esc_html( $cat->name )
                      . '</category>' . "\n";
        }
    }
} );
/* =============================================================
   SEARCH PERMALINK — clean URL rewrite
   Rewrites /?s=query to /carian/query (translatable base).
   Zero-plugin replacement for Pretty Search Permalinks.
   @since 2.6.14
   ============================================================= */
add_action( 'init', function () {
    global $wp_rewrite;
    $wp_rewrite->search_base = __( 'search', 'up6' );
} );

// Flush rewrite rules once on theme activation so WP registers the new search base
add_action( 'after_switch_theme', function () {
    global $wp_rewrite;
    $wp_rewrite->search_base = __( 'search', 'up6' );
    flush_rewrite_rules();
} );

// One-time flush on first load after update (version-keyed)
add_action( 'init', function () {
    $flush_key = 'up6_flush_' . wp_get_theme()->get( 'Version' );
    if ( ! get_option( $flush_key ) ) {
        flush_rewrite_rules();
        update_option( $flush_key, 1, true );
    }
}, 20 );

add_action( 'template_redirect', function () {
    global $wp_rewrite;
    if ( ! isset( $wp_rewrite ) || ! is_object( $wp_rewrite ) || ! $wp_rewrite->using_permalinks() ) {
        return;
    }
    $search_base = $wp_rewrite->search_base;
    if ( empty( $search_base ) ) {
        return;
    }
    $request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
    if ( is_search() && ! is_admin() && strpos( $request_uri, "/{$search_base}/" ) === false ) {
        wp_safe_redirect( home_url( "/{$search_base}/" . urlencode( get_query_var( 's' ) ) ) );
        exit;
    }
} );
/* =============================================================
   PHOTO CAPTION — featured image overlay
   Priority order:
     1. _up6_photo_caption post meta (per-article override)
     2. Attachment alt text (travels with the photo)
     3. Nothing — no overlay rendered
   @since 2.7.19
   ============================================================= */

// Meta box in the editor sidebar
add_action( 'add_meta_boxes', function () {
    add_meta_box(
        'up6_photo_caption_box',
        __( 'Photo Caption', 'up6' ),
        'up6_photo_caption_meta_box',
        'post',
        'side',
        'high'
    );
} );

/**
 * Render the Photo Caption meta box content.
 * Outputs a nonce field and a text input for the featured image overlay caption.
 */
function up6_photo_caption_meta_box( $post ) {
    wp_nonce_field( 'up6_photo_caption_nonce', 'up6_photo_caption_nonce' );
    $caption = get_post_meta( $post->ID, '_up6_photo_caption', true );
    $thumb_id = get_post_thumbnail_id( $post->ID );
    $alt      = $thumb_id ? (string) get_post_meta( $thumb_id, '_wp_attachment_image_alt', true ) : '';
    ?>
    <input type="text" name="up6_photo_caption" id="up6_photo_caption"
           value="<?php echo esc_attr( $caption ); ?>"
           placeholder="<?php echo $alt ? esc_attr( $alt ) : esc_attr__( 'Leave blank to use image alt text', 'up6' ); ?>"
           style="width:100%;padding:6px 8px;font-size:13px;" />
    <p class="description" style="margin-top:6px;">
      <?php esc_html_e( 'Caption shown on the featured image. Leave blank to use the image alt text. Leave both blank to show no caption.', 'up6' ); ?>
    </p>
    <?php if ( $alt ) : ?>
    <p class="description" style="margin-top:4px;color:#999;font-size:11px;">
      <?php echo esc_html__( 'Alt text: ', 'up6' ) . esc_html( $alt ); ?>
    </p>
    <?php endif; ?>
    <?php
}

// Save handler
add_action( 'save_post_post', function ( $post_id ) {
    if ( ! isset( $_POST['up6_photo_caption_nonce'] ) ) return;
    if ( ! wp_verify_nonce( $_POST['up6_photo_caption_nonce'], 'up6_photo_caption_nonce' ) ) return;
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
    if ( ! current_user_can( 'edit_post', $post_id ) ) return;

    $caption = isset( $_POST['up6_photo_caption'] ) ? sanitize_text_field( $_POST['up6_photo_caption'] ) : '';
    update_post_meta( $post_id, '_up6_photo_caption', $caption );
} );

/**
 * Returns the resolved photo caption for a post.
 * Priority: per-article override → attachment alt text → empty string.
 *
 * @param  int|null $post_id  Post ID (defaults to current post).
 * @return string
 */
function up6_get_photo_caption( $post_id = null ) {
    if ( ! $post_id ) $post_id = get_the_ID();

    // 1. Per-article override
    $override = (string) get_post_meta( $post_id, '_up6_photo_caption', true );
    if ( $override !== '' ) {
        return $override;
    }

    // 2. Attachment alt text
    $thumb_id = get_post_thumbnail_id( $post_id );
    if ( $thumb_id ) {
        $alt = (string) get_post_meta( $thumb_id, '_wp_attachment_image_alt', true );
        if ( $alt !== '' ) {
            return $alt;
        }
    }

    // 3. Nothing
    return '';
}
/* =============================================================
   CONTENT COPY PROTECTION (optional)
   Disables right-click, text selection, and copy shortcuts.
   Controlled by Theme Options → General → Copy Protection.
   Off by default. Skips logged-in editors/admins.
   @since 2.6.14
   ============================================================= */
add_action( 'wp_head', function () {
    // Only fire if enabled in Theme Options
    if ( ! (int) up6_opt( 'up6_copy_protect' ) ) {
        return;
    }
    // Skip for editors and admins (they need to select/copy content)
    if ( current_user_can( 'edit_posts' ) ) {
        return;
    }
    // Skip admin pages
    if ( is_admin() ) {
        return;
    }
    ?>
    <style id="up6-copy-protect">
    body {
        -webkit-user-select: none;
        -moz-user-select: none;
        -ms-user-select: none;
        user-select: none;
    }
    /* Allow selection in form inputs */
    input, textarea, select, [contenteditable="true"] {
        -webkit-user-select: text;
        -moz-user-select: text;
        -ms-user-select: text;
        user-select: text;
    }
    </style>
    <script id="up6-copy-protect-js">
    (function(){
        // Disable right-click context menu
        document.addEventListener('contextmenu', function(e){
            if (e.target.closest('input, textarea, select, [contenteditable]')) return;
            e.preventDefault();
        });
        // Disable copy/cut keyboard shortcuts
        document.addEventListener('keydown', function(e){
            if (e.target.closest('input, textarea, select, [contenteditable]')) return;
            if (e.ctrlKey && (e.key === 'c' || e.key === 'C' || e.key === 'a' || e.key === 'A' || e.key === 'u' || e.key === 'U' || e.key === 's' || e.key === 'S')) {
                e.preventDefault();
            }
        });
        // Disable drag
        document.addEventListener('dragstart', function(e){ e.preventDefault(); });
    })();
    </script>
    <?php
}, 99 );

/* =============================================================
   COMMENT FORM — compact textarea
   Core renders the comment textarea at rows="8"; the contained
   comments card (2.8.21) reads better at 6. Filter only touches
   the rows attribute so core keeps ownership of the markup and
   the translated label.
   @since 2.8.21
   ============================================================= */
add_filter( 'comment_form_field_comment', function ( string $field ): string {
    return str_replace( 'rows="8"', 'rows="6"', $field );
} );
