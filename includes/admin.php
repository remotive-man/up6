<?php
/**
 * UP6 — Admin
 *
 * Everything that only runs in wp-admin:
 *   • Subtitle / dek meta box
 *   • Pin to Homepage (sticky) meta box
 *   • Site Editor disable + redirect to Customizer
 *   • Page-template registry (single source: up6_page_templates())
 *     + block-editor dropdown filter + selector meta box + save handler
 *   • ss-mobile image-crop backfill (runs once per theme version)
 *   • Custom author avatar field on the user profile screen
 *
 * @package UP6
 * @since   2.8
 * @updated 2.8.15 — absorbed avatar field + crop backfill; registry deduped
 */

defined( 'ABSPATH' ) || exit;

/* =============================================================
   SECONDARY TITLE (SUBTITLE / DEK)
   Stores a subtitle in _up6_subtitle post meta.
   Displayed below the headline on single posts.
   @since 2.6.14
   ============================================================= */

// Meta box in the editor sidebar
add_action( 'add_meta_boxes', function () {
    add_meta_box(
        'up6_subtitle_box',
        __( 'Subtitle', 'up6' ),
        'up6_subtitle_meta_box',
        'post',
        'side',
        'high'
    );
} );

/**
 * Render the Subtitle/Dek meta box content.
 *
 * Outputs a nonce, a text input for _up6_subtitle post meta, and a
 * help description. Shown in the editor sidebar on all posts.
 */
function up6_subtitle_meta_box( $post ) {
    wp_nonce_field( 'up6_subtitle_nonce', 'up6_subtitle_nonce' );
    $subtitle = get_post_meta( $post->ID, '_up6_subtitle', true );
    ?>
    <input type="text" name="up6_subtitle" id="up6_subtitle"
           value="<?php echo esc_attr( $subtitle ); ?>"
           placeholder="<?php esc_attr_e( 'Enter subtitle / dek line…', 'up6' ); ?>"
           style="width:100%;padding:6px 8px;font-size:13px;" />
    <p class="description" style="margin-top:6px;">
      <?php esc_html_e( 'Short explanatory line shown below the headline. Leave blank to omit.', 'up6' ); ?>
    </p>
    <?php
}

// Save handler
add_action( 'save_post_post', function ( $post_id ) {
    if ( ! isset( $_POST['up6_subtitle_nonce'] ) ) return;
    if ( ! wp_verify_nonce( $_POST['up6_subtitle_nonce'], 'up6_subtitle_nonce' ) ) return;
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
    if ( ! current_user_can( 'edit_post', $post_id ) ) return;

    $subtitle = isset( $_POST['up6_subtitle'] ) ? sanitize_text_field( $_POST['up6_subtitle'] ) : '';
    update_post_meta( $post_id, '_up6_subtitle', $subtitle );
} );

/**
 * Returns the subtitle for a post, or empty string if not set.
 *
 * @param  int|null $post_id  Post ID (defaults to current post).
 * @return string
 */
function up6_get_subtitle( $post_id = null ) {
    if ( ! $post_id ) $post_id = get_the_ID();
    return (string) get_post_meta( $post_id, '_up6_subtitle', true );
}

/* =============================================================
   PIN TO HOMEPAGE — sticky post management
   Adds a visible "Pin to Homepage" checkbox meta box in the
   editor sidebar. Uses native WP stick_post() / unstick_post()
   so the hero section and all sticky queries work automatically.
   Also adds a 📌 column in the admin posts list.
   @since 2.6.81
   ============================================================= */

// Meta box in the editor sidebar
add_action( 'add_meta_boxes', function () {
    add_meta_box(
        'up6_pin_homepage_box',
        __( 'Pin to Homepage', 'up6' ),
        'up6_pin_homepage_meta_box',
        'post',
        'side',
        'high'
    );
} );

/**
 * Render the Pin to Homepage meta box content.
 *
 * Checkbox that wraps native WordPress stick_post()/unstick_post().
 * When checked, the post becomes the hero card on the homepage.
 * Shows a red "Sedang disemat" indicator when currently pinned.
 */
function up6_pin_homepage_meta_box( $post ) {
    wp_nonce_field( 'up6_pin_homepage_nonce', 'up6_pin_homepage_nonce' );
    $is_sticky = is_sticky( $post->ID );
    ?>
    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
        <input type="checkbox" name="up6_pin_homepage" value="1" <?php checked( $is_sticky ); ?> />
        <span style="font-size:13px;">
            <?php esc_html_e( 'Pin this post to the homepage hero', 'up6' ); ?>
        </span>
    </label>
    <p class="description" style="margin-top:8px;">
        <?php esc_html_e( 'Pinned posts appear as the hero card at the top of the homepage. If multiple posts are pinned, the most recent one is shown.', 'up6' ); ?>
    </p>
    <?php if ( $is_sticky ) : ?>
    <p style="margin-top:6px;padding:4px 8px;background:rgba(192,57,43,.08);border-radius:4px;font-size:12px;color:#C0392B;font-weight:600;">
        📌 <?php esc_html_e( 'Currently pinned', 'up6' ); ?>
    </p>
    <?php endif; ?>
    <?php
}

// Save handler — uses native WP sticky functions
add_action( 'save_post_post', function ( $post_id ) {
    if ( ! isset( $_POST['up6_pin_homepage_nonce'] ) ) return;
    if ( ! wp_verify_nonce( $_POST['up6_pin_homepage_nonce'], 'up6_pin_homepage_nonce' ) ) return;
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
    if ( ! current_user_can( 'edit_post', $post_id ) ) return;

    if ( ! empty( $_POST['up6_pin_homepage'] ) ) {
        stick_post( $post_id );
    } else {
        unstick_post( $post_id );
    }
}, 20 );

// Admin posts list: add 📌 column
add_filter( 'manage_posts_columns', function ( $columns ) {
    $new = [];
    foreach ( $columns as $key => $label ) {
        $new[ $key ] = $label;
        if ( $key === 'cb' ) {
            $new['up6_pinned'] = '<span title="' . esc_attr__( 'Pinned to Homepage', 'up6' ) . '">📌</span>';
        }
    }
    return $new;
} );

add_action( 'manage_posts_custom_column', function ( $column, $post_id ) {
    if ( $column === 'up6_pinned' && is_sticky( $post_id ) ) {
        echo '<span style="color:#C0392B;font-size:16px;" title="' . esc_attr__( 'Pinned to Homepage', 'up6' ) . '">📌</span>';
    }
}, 10, 2 );

// Narrow the pin column
add_action( 'admin_head', function () {
    $screen = get_current_screen();
    if ( $screen && $screen->id === 'edit-post' ) {
        echo '<style>.column-up6_pinned { width: 2.5em; text-align: center; }</style>';
    }
} );
/* =============================================================
   SITE EDITOR — disable & redirect
   UP6 uses classic PHP templates (single.php, index.php, etc.)
   and has no block templates/ directory. The FSE site editor is
   inherited from the TT25 parent but is not applicable here.
   We remove it from the menu and redirect direct URL access to
   the Customizer, with an admin notice explaining why.
   ============================================================= */

// Remove "Editor" (site editor) from Appearance menu
add_action( 'admin_menu', function () {
    remove_submenu_page( 'themes.php', 'site-editor.php' );
}, 999 );

// Redirect site-editor.php to the Customizer with a notice flag
add_action( 'current_screen', function ( $screen ) {
    if ( ! is_admin() ) return;
    // site-editor screen id is 'site-editor'
    if ( $screen->id !== 'site-editor' ) return;
    if ( ! current_user_can( 'edit_theme_options' ) ) return;

    wp_safe_redirect( add_query_arg(
        [ 'up6_editor_notice' => '1' ],
        admin_url( 'customize.php' )
    ) );
    exit;
} );

// Admin notice on the Customizer explaining the redirect
add_action( 'admin_notices', function () {
    if ( empty( $_GET['up6_editor_notice'] ) ) return;
    if ( ! current_user_can( 'edit_theme_options' ) ) return;
    echo '<div class="notice notice-info is-dismissible">'
       . '<p><strong>' . esc_html__( 'Site Editor not available', 'up6' ) . '</strong> — '
       . esc_html__( 'UP6 uses classic PHP templates and does not use the block-based Site Editor. Use the Customizer (here) to edit site identity, colours, menus, and footer details. To edit page content, use the standard post/page editor.', 'up6' )
       . '</p></div>';
} );

/* =============================================================
   PAGE TEMPLATE REGISTRATION
   Force PHP page templates to appear in the block editor
   template dropdown. Required because TT25 is a block theme
   and the block editor otherwise surfaces only .html templates.
   ============================================================= */
/**
 * Single source of truth for the theme's PHP page templates.
 * Keys are the filenames stored in _wp_page_template post meta —
 * do not rename without a data migration.
 *
 * @since 2.8.15
 * @return array<string,string> file => label
 */
function up6_page_templates() {
    return [
        'template-faq.php'              => __( 'FAQ',              'up6' ),
        'template-about.php'            => __( 'About',            'up6' ),
        'template-meaning-of-6.php'     => __( 'The Meaning of 6', 'up6' ),
        'template-editorial-policy.php' => __( 'Editorial Policy', 'up6' ),
        'template-privacy-policy.php'   => __( 'Privacy Policy',   'up6' ),
        'template-disclaimer.php'       => __( 'Disclaimer',       'up6' ),
        'template-contact.php'          => __( 'Contact',          'up6' ),
        'template-corrections.php'      => __( 'Corrections',      'up6' ),
        'template-advertise.php'        => __( 'Advertise',        'up6' ),
    ];
}

add_filter( 'theme_page_templates', function ( $templates ) {
    return array_merge( $templates, up6_page_templates() );
} );

/* =============================================================
   PHP TEMPLATE SELECTOR META BOX
   The block editor's "Change template" UI in a block theme only
   lists .html block templates — it ignores theme_page_templates.
   This meta box writes directly to _wp_page_template post meta,
   which is what WordPress uses at template_include time.
   Shows in both the classic editor and the block editor sidebar.
   ============================================================= */
add_action( 'admin_enqueue_scripts', function ( $hook ) {
    if ( in_array( $hook, [ 'post.php', 'post-new.php' ], true ) ) {
        $min = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';
        wp_enqueue_style(
            'up6-metabox',
            get_stylesheet_directory_uri() . '/css/admin-options' . $min . '.css',
            [],
            wp_get_theme()->get( 'Version' )
        );
    }
} );

add_action( 'add_meta_boxes', function () {
    add_meta_box(
        'up6_page_template',
        __( 'Page Template', 'up6' ),
        'up6_page_template_meta_box',
        'page',
        'side',
        'high'
    );
} );

/**
 * Render the Page Template selector meta box.
 *
 * Dropdown of all registered UP6 page templates. Writes to the native
 * _wp_page_template post meta so WordPress loads the correct template
 * at template_include time. Shown on Page edit screens only.
 */
function up6_page_template_meta_box( $post ) {
    $current  = get_post_meta( $post->ID, '_wp_page_template', true ) ?: 'default';
    $templates = [ 'default' => __( 'Default', 'up6' ) ] + up6_page_templates();
    wp_nonce_field( 'up6_page_template_nonce', 'up6_page_template_nonce' );
    echo '<div class="up6-tmpl-list">';
    foreach ( $templates as $file => $label ) {
        $id      = 'up6_tmpl_' . sanitize_key( $file );
        $checked = checked( $current, $file, false );
        printf(
            '<label class="up6-tmpl-option%s" for="%s">'
            . '<input type="radio" id="%s" name="up6_page_template" value="%s"%s>'
            . '<span>%s</span>'
            . '</label>',
            ( $current === $file ? ' up6-tmpl-active' : '' ),
            esc_attr( $id ),
            esc_attr( $id ),
            esc_attr( $file ),
            $checked,
            esc_html( $label )
        );
    }
    echo '</div>';
}

add_action( 'save_post_page', function ( $post_id ) {
    if ( ! isset( $_POST['up6_page_template_nonce'] ) ) return;
    if ( ! wp_verify_nonce( $_POST['up6_page_template_nonce'], 'up6_page_template_nonce' ) ) return;
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
    if ( ! current_user_can( 'edit_post', $post_id ) ) return;

    $template = sanitize_text_field( $_POST['up6_page_template'] ?? 'default' );
    $allowed  = array_merge( [ 'default' ], array_keys( up6_page_templates() ) );
    if ( in_array( $template, $allowed, true ) ) {
        update_post_meta( $post_id, '_wp_page_template', $template );
    }
} );

/* =============================================================
   SS-MOBILE CROP BACKFILL
   Generates the ss-mobile (480x270) crop for all existing image
   attachments that are missing it. Triggered once per theme
   version so it re-runs automatically after each upgrade that
   changes the version string.
   Processes 20 images per admin page load to avoid timeouts.
   Progress stored in up6_ss_mobile_offset; completion flagged
   in up6_ss_mobile_done_{version}.
   @since 2.7.30
   ============================================================= */
add_action( 'admin_init', function () {
    $version  = wp_get_theme()->get( 'Version' );
    $done_key = 'up6_ss_mobile_done_' . sanitize_key( $version );

    if ( get_option( $done_key ) ) return;

    $offset    = (int) get_option( 'up6_ss_mobile_offset', 0 );
    $batch     = 20;
    $upload_dir = wp_upload_dir();

    $attachments = get_posts( [
        'post_type'      => 'attachment',
        'post_mime_type' => 'image',
        'post_status'    => 'inherit',
        'posts_per_page' => $batch,
        'offset'         => $offset,
        'fields'         => 'ids',
        'orderby'        => 'ID',
        'order'          => 'ASC',
    ] );

    if ( empty( $attachments ) ) {
        // All done — mark complete, clear offset
        update_option( $done_key, 1, true );
        delete_option( 'up6_ss_mobile_offset' );
        return;
    }

    foreach ( $attachments as $att_id ) {
        $file = get_attached_file( $att_id );
        if ( ! $file || ! file_exists( $file ) ) continue;

        $meta = wp_get_attachment_metadata( $att_id );
        if ( ! $meta ) continue;

        // Check if ss-mobile crop already exists
        $sizes = isset( $meta['sizes'] ) ? $meta['sizes'] : [];
        if ( isset( $sizes['ss-mobile'] ) ) {
            $crop_file = path_join( dirname( $file ), $sizes['ss-mobile']['file'] );
            if ( file_exists( $crop_file ) ) continue;
        }

        // Generate missing crop
        $new_meta = wp_generate_attachment_metadata( $att_id, $file );
        if ( $new_meta && ! is_wp_error( $new_meta ) ) {
            wp_update_attachment_metadata( $att_id, $new_meta );
        }
    }

    update_option( 'up6_ss_mobile_offset', $offset + count( $attachments ), true );
} );

/**
 * One-time backfill: store Hijri dates for all existing published
 * posts that lack the _up6_hijri_formatted meta. Runs once on
 * admin_init, keyed by version so it triggers on upgrade.
 *
 * @since 2.7.8
 */
add_action( 'admin_init', function () {
    $backfill_key = 'up6_hijri_backfill_done';
    if ( get_option( $backfill_key ) ) return;

    $posts = get_posts( [
        'post_type'      => 'post',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'fields'         => 'ids',
        'meta_query'     => [
            [
                'key'     => '_up6_hijri_formatted',
                'compare' => 'NOT EXISTS',
            ],
        ],
    ] );

    foreach ( $posts as $pid ) {
        $pub_time = get_post_time( 'U', false, $pid );
        if ( ! $pub_time ) continue;
        $hijri = up6_hijri_date( $pub_time );
        update_post_meta( $pid, '_up6_hijri_formatted', $hijri['formatted'] );
    }

    update_option( $backfill_key, 1, true );
} );
/* =============================================================
   USER PROFILE — custom author avatar field
   Saves URL to user meta key: up6_avatar
   ============================================================= */
function up6_avatar_profile_field( $user ) {
    if ( ! current_user_can( 'edit_user', $user->ID ) ) return;
    $current = esc_url( get_user_meta( $user->ID, 'up6_avatar', true ) );
    $has     = ! empty( $current );
    ?>
    <h2><?php esc_html_e( 'UP6 Author Avatar', 'up6' ); ?></h2>
    <table class="form-table" role="presentation">
      <tr class="user-up6-avatar-wrap">
        <th><label for="up6_avatar"><?php esc_html_e( 'Profile Photo', 'up6' ); ?></label></th>
        <td>
          <div id="up6-avatar-wrap" style="display:flex;align-items:center;gap:1.25rem;flex-wrap:wrap;margin-bottom:0.75rem;">

            <?php /* Preview circle — matches WP's own gravatar display size */ ?>
            <div id="up6-avatar-frame" style="
              width:96px;height:96px;border-radius:50%;overflow:hidden;flex-shrink:0;
              background:#ddd;border:3px solid #c3c4c7;
              display:flex;align-items:center;justify-content:center;">
              <img id="up6-avatar-preview"
                   src="<?php echo $current; ?>"
                   alt=""
                   style="width:100%;height:100%;object-fit:cover;<?php echo $has ? '' : 'display:none;'; ?>">
              <?php /* Placeholder icon shown when no image set */ ?>
              <span id="up6-avatar-placeholder" style="<?php echo $has ? 'display:none;' : ''; ?>line-height:0;">
                <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24"
                     fill="none" stroke="#aaa" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                  <circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/>
                </svg>
              </span>
            </div>

            <div style="display:flex;flex-direction:column;gap:0.5rem;">
              <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
                <button type="button" class="button button-primary" id="up6-avatar-upload">
                  <?php $has ? esc_html_e( 'Change Photo', 'up6' ) : esc_html_e( 'Upload Photo', 'up6' ); ?>
                </button>
                <button type="button" class="button button-link-delete" id="up6-avatar-remove"
                        style="<?php echo $has ? '' : 'display:none;'; ?>">
                  <?php esc_html_e( 'Remove', 'up6' ); ?>
                </button>
              </div>
              <p class="description" style="margin:0;">
                <?php esc_html_e( 'Square image, at least 200×200 px. Falls back to Gravatar, then initials if not set.', 'up6' ); ?>
              </p>
            </div>

          </div>
          <input type="hidden" name="up6_avatar" id="up6_avatar" value="<?php echo $current; ?>">
          <?php wp_nonce_field( 'up6_avatar_update', 'up6_avatar_nonce' ); ?>
        </td>
      </tr>
    </table>
    <script>
    jQuery(function($){
      var frame;
      $('#up6-avatar-upload').on('click', function(e){
        e.preventDefault();
        if ( frame ) { frame.open(); return; }
        frame = wp.media({
          title    : '<?php echo esc_js( __( 'Select Profile Photo', 'up6' ) ); ?>',
          button   : { text: '<?php echo esc_js( __( 'Use as profile photo', 'up6' ) ); ?>' },
          multiple : false,
          library  : { type: 'image' }
        });
        frame.on('select', function(){
          var url = frame.state().get('selection').first().toJSON().url;
          $('#up6_avatar').val(url);
          $('#up6-avatar-preview').attr('src', url).show();
          $('#up6-avatar-placeholder').hide();
          $('#up6-avatar-frame').css('border-color', '#2271b1');
          $('#up6-avatar-upload').text('<?php echo esc_js( __( 'Change Photo', 'up6' ) ); ?>');
          $('#up6-avatar-remove').show();
        });
        frame.open();
      });
      $('#up6-avatar-remove').on('click', function(e){
        e.preventDefault();
        $('#up6_avatar').val('');
        $('#up6-avatar-preview').attr('src','').hide();
        $('#up6-avatar-placeholder').show();
        $('#up6-avatar-frame').css('border-color','#c3c4c7');
        $('#up6-avatar-upload').text('<?php echo esc_js( __( 'Upload Photo', 'up6' ) ); ?>');
        $(this).hide();
      });
    });
    </script>
    <?php
}
add_action( 'show_user_profile', 'up6_avatar_profile_field' );
add_action( 'edit_user_profile', 'up6_avatar_profile_field' );

/**
 * Enqueue the WP media uploader on profile pages for the custom avatar field.
 */
function up6_avatar_profile_field_enqueue( $hook ) {
    if ( ! in_array( $hook, [ 'profile.php', 'user-edit.php' ] ) ) return;
    wp_enqueue_media();
}
add_action( 'admin_enqueue_scripts', 'up6_avatar_profile_field_enqueue' );

/**
 * Save the custom avatar URL from the profile page to user meta.
 */
function up6_avatar_profile_save( $user_id ) {
    if ( ! current_user_can( 'edit_user', $user_id ) ) return;
    if ( ! isset( $_POST['up6_avatar_nonce'] ) ) return;
    if ( ! wp_verify_nonce( $_POST['up6_avatar_nonce'], 'up6_avatar_update' ) ) return;
    if ( ! isset( $_POST['up6_avatar'] ) ) return;
    update_user_meta( $user_id, 'up6_avatar', esc_url_raw( $_POST['up6_avatar'] ) );
}
add_action( 'personal_options_update',  'up6_avatar_profile_save' );
add_action( 'edit_user_profile_update', 'up6_avatar_profile_save' );
