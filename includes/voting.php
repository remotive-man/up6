<?php
/**
 * UP6 — Article Voting
 *
 * Thumbs up / thumbs down on single posts. AJAX endpoint, nonce,
 * cookie dedup, inline JS/CSS. Enabled from Theme Options → General.
 *
 * @package UP6
 * @since   2.8.15
 */

defined( 'ABSPATH' ) || exit;

/* =============================================================
   ARTICLE VOTING — thumbs up / thumbs down
   Uses post meta (_up6_votes_up, _up6_votes_down). No custom
   tables. AJAX via wp_ajax_ hooks with nonce verification.
   Cookie-based dedup for guests (24h), user ID dedup for
   logged-in users. Vote counts visible only above threshold.
   @since 2.7.9
   ============================================================= */

/**
 * Get vote counts for a post.
 *
 * @param  int|null $post_id
 * @return array    [ 'up' => int, 'down' => int, 'total' => int ]
 */
function up6_get_votes( $post_id = null ) {
    if ( ! $post_id ) $post_id = get_the_ID();
    $up   = (int) get_post_meta( $post_id, '_up6_votes_up', true );
    $down = (int) get_post_meta( $post_id, '_up6_votes_down', true );
    return [ 'up' => $up, 'down' => $down, 'total' => $up - $down ];
}

/**
 * Check if the current visitor has already voted on a post.
 *
 * @param  int $post_id
 * @return string|false  'up', 'down', or false
 */
function up6_user_has_voted( $post_id ) {
    // Logged-in users: check user meta
    if ( is_user_logged_in() ) {
        $voted = get_user_meta( get_current_user_id(), '_up6_voted_' . $post_id, true );
        return $voted ?: false;
    }
    // Guests: check cookie
    $cookie_key = 'up6_vote_' . $post_id;
    if ( isset( $_COOKIE[ $cookie_key ] ) ) {
        return sanitize_key( $_COOKIE[ $cookie_key ] );
    }
    return false;
}

// Localize vote data for JS on single posts
add_action( 'wp_enqueue_scripts', function () {
    if ( ! is_singular( 'post' ) ) return;
    $post_id = get_queried_object_id();
    wp_localize_script( 'up6-navigation', 'up6Vote', [
        'ajaxUrl' => admin_url( 'admin-ajax.php' ),
        'nonce'   => wp_create_nonce( 'up6_vote_nonce' ),
        'postId'  => $post_id,
        'voted'   => up6_user_has_voted( $post_id ) ?: '',
    ] );
}, 20 );

// AJAX handler — logged-in users
add_action( 'wp_ajax_up6_vote', 'up6_handle_vote' );
// AJAX handler — guests
add_action( 'wp_ajax_nopriv_up6_vote', 'up6_handle_vote' );

/**
 * AJAX handler for article voting.
 *
 * Validates nonce, checks dedup (user meta for logged-in, cookie for guests),
 * increments _up6_votes_up or _up6_votes_down post meta, sets dedup marker,
 * and returns updated vote counts as JSON.
 */
function up6_handle_vote() {
    check_ajax_referer( 'up6_vote_nonce', 'nonce' );

    $post_id = absint( $_POST['post_id'] ?? 0 );
    $type    = sanitize_key( $_POST['type'] ?? '' );

    if ( ! $post_id || ! in_array( $type, [ 'up', 'down' ], true ) ) {
        wp_send_json_error( [ 'message' => __( 'Invalid request.', 'up6' ) ] );
    }

    if ( ! get_post( $post_id ) ) {
        wp_send_json_error( [ 'message' => 'Post not found.' ] );
    }

    // Check for duplicate vote
    $already = up6_user_has_voted( $post_id );
    if ( $already ) {
        $votes = up6_get_votes( $post_id );
        wp_send_json_success( [
            'up'    => $votes['up'],
            'down'  => $votes['down'],
            'voted' => $already,
            'dup'   => true,
        ] );
    }

    // Record the vote
    $meta_key = '_up6_votes_' . $type;
    $current  = (int) get_post_meta( $post_id, $meta_key, true );
    update_post_meta( $post_id, $meta_key, $current + 1 );

    // Store dedup marker
    if ( is_user_logged_in() ) {
        update_user_meta( get_current_user_id(), '_up6_voted_' . $post_id, $type );
    } else {
        // Set cookie for 24 hours
        setcookie( 'up6_vote_' . $post_id, $type, time() + DAY_IN_SECONDS, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true );
    }

    $votes = up6_get_votes( $post_id );
    wp_send_json_success( [
        'up'    => $votes['up'],
        'down'  => $votes['down'],
        'voted' => $type,
        'dup'   => false,
    ] );
}
