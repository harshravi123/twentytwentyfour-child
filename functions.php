<?php
/**
 * Twenty Twenty-Four Child functions and definitions
 *
 * @package TwentyTwentyFourChild
 */

/**
 * Task 1: Enqueue custom JavaScript file.
 */
function twentytwentyfour_child_enqueue_scripts() {
    // Custom JS file
    wp_enqueue_script(
        'twentytwentyfour-child-js',
        get_stylesheet_directory_uri() . '/custom.js',
        array( 'jquery' ),
        '1.0.0',
        true
    );

    // Pass AJAX URL and Nonce to our JS for filtering
    wp_localize_script(
        'twentytwentyfour-child-js',
        'projectAjax',
        array(
            'ajaxurl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'project_filter_nonce' ),
        )
    );
}
add_action( 'wp_enqueue_scripts', 'twentytwentyfour_child_enqueue_scripts' );

/**
 * Task 3: Register Custom Taxonomy 'Project Type' for 'Projects' CPT.
 */
function twentytwentyfour_child_register_project_taxonomy() {
    $labels = array(
        'name'              => _x( 'Project Types', 'taxonomy general name', 'twentytwentyfour-child' ),
        'singular_name'     => _x( 'Project Type', 'taxonomy singular name', 'twentytwentyfour-child' ),
        'search_items'      => __( 'Search Project Types', 'twentytwentyfour-child' ),
        'all_items'         => __( 'All Project Types', 'twentytwentyfour-child' ),
        'parent_item'       => __( 'Parent Project Type', 'twentytwentyfour-child' ),
        'parent_item_colon' => __( 'Parent Project Type:', 'twentytwentyfour-child' ),
        'edit_item'         => __( 'Edit Project Type', 'twentytwentyfour-child' ),
        'update_item'       => __( 'Update Project Type', 'twentytwentyfour-child' ),
        'add_new_item'      => __( 'Add New Project Type', 'twentytwentyfour-child' ),
        'new_item_name'     => __( 'New Project Type Name', 'twentytwentyfour-child' ),
        'menu_name'         => __( 'Project Types', 'twentytwentyfour-child' ),
    );

    $args = array(
        'hierarchical'      => true,
        'labels'            => $labels,
        'show_ui'           => true,
        'show_admin_column' => true,
        'query_var'         => true,
        'rewrite'           => array( 'slug' => 'project-type' ),
        'show_in_rest'      => true,
    );

    register_taxonomy( 'project_type', array( 'project' ), $args );
}
add_action( 'init', 'twentytwentyfour_child_register_project_taxonomy' );

/**
 * Task 3: AJAX Handler for Project Filtering.
 */
function twentytwentyfour_child_filter_projects() {
    check_ajax_referer( 'project_filter_nonce', 'security' );

    $term_slug = isset( $_POST['project_type'] ) ? sanitize_text_field( wp_unslash( $_POST['project_type'] ) ) : '';

    $args = array(
        'post_type'      => 'project',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
    );

    if ( ! empty( $term_slug ) ) {
        $args['tax_query'] = array(
            array(
                'taxonomy' => 'project_type',
                'field'    => 'slug',
                'terms'    => $term_slug,
            ),
        );
    }

    $project_query = new WP_Query( $args );
    ob_start();

    if ( $project_query->have_posts() ) {
        while ( $project_query->have_posts() ) {
            $project_query->the_post();
            $terms = get_the_terms( get_the_ID(), 'project_type' );
            $term_names = '';
            if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
                $term_names = join( ', ', wp_list_pluck( $terms, 'name' ) );
            }
            ?>
            <div class="project-item">
                <h3><?php echo esc_html( get_the_title() ); ?></h3>
                <div class="project-excerpt"><?php echo wp_kses_post( get_the_excerpt() ); ?></div>
                <small>Type: <?php echo esc_html( $term_names ); ?></small>
            </div>
            <?php
        }
    } else {
        echo '<p class="no-results">No projects found for the selected type.</p>';
    }

    $output = ob_get_clean();
    wp_reset_postdata();
    wp_send_json_success( $output );
}
add_action( 'wp_ajax_filter_projects', 'twentytwentyfour_child_filter_projects' );
add_action( 'wp_ajax_nopriv_filter_projects', 'twentytwentyfour_child_filter_projects' );

/**
 * Task 4: Fix ACF Plugin Conflict / Incorrect Saving.
 * Use acf/save_post so custom logic runs after ACF saves.
 */
function twentytwentyfour_child_safe_acf_dependent_save( $post_id ) {
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }
    if ( wp_is_post_revision( $post_id ) ) {
        return;
    }

    if ( ! empty( $_POST['acf'] ) ) {
        update_post_meta( $post_id, '_last_acf_save_timestamp', current_time( 'mysql' ) );
    }
}
add_action( 'acf/save_post', 'twentytwentyfour_child_safe_acf_dependent_save' );

/**
 * Task 5: Team Members Shortcode with Caching.
 * Usage: [team_members role="designers" sort="title" order="ASC" limit="6"]
 */
function twentytwentyfour_child_team_shortcode( $atts ) {
    $atts = shortcode_atts(
        array(
            'role'  => '',
            'sort'  => 'date',
            'order' => 'DESC',
            'limit' => 6,
        ),
        $atts,
        'team_members'
    );

    $cache_key = 'team_members_cache_' . md5( serialize( $atts ) );
    $output = get_transient( $cache_key );

    if ( false !== $output ) {
        return $output;
    }

    $args = array(
        'post_type'      => 'team_member',
        'posts_per_page' => absint( $atts['limit'] ),
        'orderby'        => sanitize_key( $atts['sort'] ),
        'order'          => sanitize_key( $atts['order'] ),
        'post_status'    => 'publish',
        'suppress_filters' => false,
    );

    if ( ! empty( $atts['role'] ) ) {
        $args['tax_query'] = array(
            array(
                'taxonomy' => 'team_role',
                'field'    => 'slug',
                'terms'    => sanitize_text_field( $atts['role'] ),
            ),
        );
    }

    $team_query = new WP_Query( $args );
    ob_start();

    if ( $team_query->have_posts() ) {
        echo '<div class="team-members-grid team-filter-' . esc_attr( $atts['role'] ) . '">';
        while ( $team_query->have_posts() ) {
            $team_query->the_post();
            $image_url = get_the_post_thumbnail_url( get_the_ID(), 'medium' );
            $role_terms = get_the_terms( get_the_ID(), 'team_role' );
            $role_display = ! is_wp_error( $role_terms ) && ! empty( $role_terms ) ? esc_html( $role_terms[0]->name ) : '';
            ?>
            <div class="team-member-card">
                <?php if ( $image_url ) : ?>
                    <img src="<?php echo esc_url( $image_url ); ?>" alt="<?php echo esc_attr( get_the_title() ); ?>" />
                <?php endif; ?>
                <h4><?php echo esc_html( get_the_title() ); ?></h4>
                <p class="team-role"><?php echo $role_display; ?></p>
                <div class="team-bio"><?php the_excerpt(); ?></div>
            </div>
            <?php
        }
        echo '</div>';
        wp_reset_postdata();
    } else {
        echo '<p class="no-members">No team members found.</p>';
    }

    $output = ob_get_clean();
    set_transient( $cache_key, $output, 1 * HOUR_IN_SECONDS );
    return $output;
}
add_shortcode( 'team_members', 'twentytwentyfour_child_team_shortcode' );

/**
 * Clear Team Member cache when team_member post type is saved.
 */
function twentytwentyfour_child_clear_team_member_cache( $post_id ) {
    if ( get_post_type( $post_id ) !== 'team_member' ) {
        return;
    }

    global $wpdb;
    $wpdb->query(
        $wpdb->prepare(
            "DELETE FROM $wpdb->options WHERE option_name LIKE %s OR option_name LIKE %s",
            $wpdb->esc_like( '_transient_team_members_cache_' ) . '%',
            $wpdb->esc_like( '_transient_timeout_team_members_cache_' ) . '%'
        )
    );
}
add_action( 'save_post', 'twentytwentyfour_child_clear_team_member_cache' );

/**
 * WooCommerce Checkout Improvement
 * Adds "How did you hear about us?" dropdown to checkout
 * Saves it to the order and displays it in admin.
 */

// Add the field to checkout (under order / additional information)
add_filter( 'woocommerce_checkout_fields', 'twentytwentyfour_child_add_hear_about_us_field' );
function twentytwentyfour_child_add_hear_about_us_field( $fields ) {
    $fields['order']['hear_about_us'] = array(
        'type'        => 'select',
        'label'       => __( 'How did you hear about us?', 'twentytwentyfour-child' ),
        'required'    => false,
        'class'       => array( 'form-row-wide' ),
        'priority'    => 999,
        'options'     => array(
            ''              => __( 'Select an option', 'twentytwentyfour-child' ),
            'google'        => __( 'Google Search', 'twentytwentyfour-child' ),
            'facebook'      => __( 'Facebook', 'twentytwentyfour-child' ),
            'instagram'     => __( 'Instagram', 'twentytwentyfour-child' ),
            'friend'        => __( 'Friend / Family', 'twentytwentyfour-child' ),
            'advertisement' => __( 'Advertisement', 'twentytwentyfour-child' ),
            'other'         => __( 'Other', 'twentytwentyfour-child' ),
        ),
    );

    return $fields;
}

// Save field value to order meta
add_action( 'woocommerce_checkout_update_order_meta', 'twentytwentyfour_child_save_hear_about_us_field' );
function twentytwentyfour_child_save_hear_about_us_field( $order_id ) {
    if ( ! empty( $_POST['hear_about_us'] ) ) {
        update_post_meta( $order_id, '_hear_about_us', sanitize_text_field( wp_unslash( $_POST['hear_about_us'] ) ) );
    }
}

// Display in admin order page
add_action( 'woocommerce_admin_order_data_after_billing_address', 'twentytwentyfour_child_display_hear_about_us_admin', 10, 1 );
function twentytwentyfour_child_display_hear_about_us_admin( $order ) {
    $value = get_post_meta( $order->get_id(), '_hear_about_us', true );
    if ( $value ) {
        echo '<p><strong>' . esc_html__( 'How did you hear about us?', 'twentytwentyfour-child' ) . ':</strong> ' . esc_html( ucfirst( $value ) ) . '</p>';
    }
}

/**
 * Task 7: WP Cron Review
 */
function twentytwentyfour_child_add_cron_intervals( $schedules ) {
    $schedules['six_hours'] = array(
        'interval' => 21600,
        'display'  => __( 'Every Six Hours', 'twentytwentyfour-child' ),
    );
    return $schedules;
}
add_filter( 'cron_schedules', 'twentytwentyfour_child_add_cron_intervals' );

function twentytwentyfour_child_schedule_expiration_check() {
    $event_hook = 'twentytwentyfour_child_expire_posts_daily';
    if ( ! wp_next_scheduled( $event_hook ) ) {
        wp_schedule_event( time(), 'daily', $event_hook );
    }
}
add_action( 'wp', 'twentytwentyfour_child_schedule_expiration_check' );

function twentytwentyfour_child_expire_posts_to_draft() {
    $today = date( 'Y-m-d H:i:s', current_time( 'timestamp', 0 ) );

    $args = array(
        'post_type'      => 'post',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'meta_query'     => array(
            array(
                'key'     => '_expiration_date',
                'value'   => $today,
                'compare' => '<=',
                'type'    => 'DATETIME',
            ),
        ),
        'fields'         => 'ids',
    );

    $expired_posts = new WP_Query( $args );

    if ( $expired_posts->have_posts() ) {
        foreach ( $expired_posts->posts as $post_id ) {
            // Prevent cache hook interference during bulk update
            remove_action( 'save_post', 'twentytwentyfour_child_clear_team_member_cache' );

            wp_update_post(
                array(
                    'ID'          => $post_id,
                    'post_status' => 'draft',
                )
            );

            add_action( 'save_post', 'twentytwentyfour_child_clear_team_member_cache' );
        }
    }
    wp_reset_postdata();
}
add_action( 'twentytwentyfour_child_expire_posts_daily', 'twentytwentyfour_child_expire_posts_to_draft' );

/**
 * Task 8: Security Hardening
 */

// Define limits if not already defined
if ( ! defined( 'TTC_MAX_LOGIN_ATTEMPTS' ) ) {
    define( 'TTC_MAX_LOGIN_ATTEMPTS', 5 );
}
if ( ! defined( 'TTC_LOCKOUT_TIME' ) ) {
    define( 'TTC_LOCKOUT_TIME', 600 ); // seconds
}

// Remove X-Pingback header
function twentytwentyfour_child_remove_xmlrpc_header( $headers ) {
    if ( isset( $headers['X-Pingback'] ) ) {
        unset( $headers['X-Pingback'] );
    }
    return $headers;
}
add_filter( 'wp_headers', 'twentytwentyfour_child_remove_xmlrpc_header' );

// Disable XML-RPC
add_filter( 'xmlrpc_enabled', '__return_false' );

// Disable file editing from admin (prevents editing PHP via Appearance > Theme File Editor)
if ( ! defined( 'DISALLOW_FILE_EDIT' ) ) {
    define( 'DISALLOW_FILE_EDIT', true );
}

// Hide WordPress version
remove_action( 'wp_head', 'wp_generator' );

// Prevent directory listing in uploads (attempts to create .htaccess if not present)
add_action( 'init', function() {
    $uploads = wp_upload_dir();
    $htaccess = $uploads['basedir'] . '/.htaccess';
    if ( ! file_exists( $htaccess ) ) {
        @file_put_contents( $htaccess, "Options -Indexes\n" );
    }
}, 1 );

/**
 * Working login attempt limiter
 *
 * Tracks by IP using transients.
 */

// Limit Login Attempts by IP
function limit_login_attempts_by_ip( $user, $username, $password ) {
    // Skip empty usernames
    if ( empty( $username ) ) {
        return $user;
    }

    $ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
    if ( empty( $ip ) ) {
        return $user; // can't track without IP
    }

    $attempts_key = 'login_attempts_' . $ip;
    $lock_key     = 'login_lock_' . $ip;

    // If locked, return error
    if ( get_transient( $lock_key ) ) {
        return new WP_Error(
            'too_many_attempts',
            __( '<strong>Error:</strong> Too many failed login attempts. Try again after 15 minutes.', 'twentytwentyfour-child' )
        );
    }

    $attempts = (int) get_transient( $attempts_key );

    // When login fails
    if ( is_wp_error( $user ) ) {
        $attempts++;
        set_transient( $attempts_key, $attempts, TTC_LOCKOUT_TIME );

        if ( $attempts >= TTC_MAX_LOGIN_ATTEMPTS ) {
            // Lock for configured duration. Store expiry timestamp for human_time_diff usage if needed.
            set_transient( $lock_key, time() + TTC_LOCKOUT_TIME, TTC_LOCKOUT_TIME );
            delete_transient( $attempts_key );

            return new WP_Error(
                'too_many_attempts',
                sprintf( __( '<strong>Error:</strong> You have reached the maximum login attempts. You are locked out for %d minutes.', 'twentytwentyfour-child' ), ( TTC_LOCKOUT_TIME / 60 ) )
            );
        } else {
            // Optional: return message with remaining attempts
            $remaining = TTC_MAX_LOGIN_ATTEMPTS - $attempts;
            return new WP_Error(
                'login_failed',
                sprintf( __( '<strong>Error:</strong> Incorrect credentials. %d attempt(s) left.', 'twentytwentyfour-child' ), $remaining )
            );
        }
    }

    // Successful login — reset counters
    delete_transient( $attempts_key );
    delete_transient( $lock_key );

    return $user;
}
add_filter( 'authenticate', 'limit_login_attempts_by_ip', 30, 3 );

/**
 * Safe example: processing a custom form (no direct echo).
 * Moved into init to avoid printing during file load.
 */
function twentytwentyfour_child_handle_custom_form() {
    // Only process on front-end and non-AJAX POSTs
    if ( is_admin() || defined( 'DOING_AJAX' ) && DOING_AJAX ) {
        return;
    }

    if ( ! empty( $_POST['user_message'] ) ) {
        $clean_message = sanitize_textarea_field( wp_unslash( $_POST['user_message'] ) );
        update_option( 'custom_user_message', $clean_message );
        // Do NOT echo here — if you want to show a confirmation, render it in template or redirect with a query var.
    }
}
add_action( 'init', 'twentytwentyfour_child_handle_custom_form', 20 );

/**
 * Gutenberg block registration for child theme.
 * Ensure block folder exists at: /wp-content/themes/your-child-theme/blocks/custom-section/
 */
function custom_box_block_init() {
    $block_dir = get_stylesheet_directory() . '/blocks/custom-section';
    if ( is_dir( $block_dir ) ) {
        register_block_type( $block_dir );
    }
}
add_action( 'init', 'custom_box_block_init' );
