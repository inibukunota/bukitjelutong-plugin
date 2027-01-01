<?php
defined('ABSPATH') || exit;

function bjdc_business_fields() {
    return [
        'address' => 'Address',
        'maps_url' => 'Google Maps URL',
        'latitude' => 'Latitude',
        'longitude' => 'Longitude',
        'phone' => 'Phone',
        'website' => 'Website',
        'opening_hours' => 'Opening Hours',
    ];
}

function bjdc_event_fields() {
    return [
        'event_start' => 'Start date',
        'event_end' => 'End date',
        'event_location' => 'Location',
    ];
}

function bjdc_offer_fields() {
    return [
        'offer_start' => 'Valid from',
        'offer_end' => 'Valid until',
    ];
}

/**
 * Expose the existing Business custom fields through the REST API.
 *
 * The stored meta keys are kept unchanged so existing Business records
 * and the admin editing workflow are unaffected.
 */
function bjdc_register_rest_meta() {
    $fields = [
        'address' => 'sanitize_textarea_field',
        'maps_url' => 'esc_url_raw',
        'latitude' => 'sanitize_text_field',
        'longitude' => 'sanitize_text_field',
        'phone' => 'sanitize_text_field',
        'website' => 'esc_url_raw',
        'opening_hours' => 'sanitize_textarea_field',
    ];

    foreach ($fields as $key => $sanitize_callback) {
        register_post_meta('business', '_bjdc_' . $key, [
            'single' => true,
            'type' => 'string',
            'show_in_rest' => true,
            'sanitize_callback' => $sanitize_callback,
            'auth_callback' => static function ($allowed, $meta_key, $post_id) {
                return current_user_can('edit_post', $post_id);
            },
        ]);
    }
}
add_action('init', 'bjdc_register_rest_meta', 20);

function bjdc_seo_post_types() {
    return ['post', 'page', 'business', 'event', 'offer'];
}

function bjdc_add_meta_boxes() {
    add_meta_box('bjdc_seo', 'SEO', 'bjdc_seo_meta_box', bjdc_seo_post_types(), 'normal', 'default');
    add_meta_box('bjdc_business_details', 'Business Details', 'bjdc_business_meta_box', 'business', 'normal', 'high');
    add_meta_box('bjdc_event_details', 'Event Details', 'bjdc_event_meta_box', 'event', 'normal', 'high');
    add_meta_box('bjdc_offer_details', 'Offer Details', 'bjdc_offer_meta_box', 'offer', 'normal', 'high');
    add_meta_box('bjdc_related_businesses', 'Related Businesses', 'bjdc_related_businesses_meta_box', ['post', 'event'], 'side', 'default');
    add_meta_box('bjdc_offer_business', 'Business', 'bjdc_offer_business_meta_box', 'offer', 'side', 'high');
}
add_action('add_meta_boxes', 'bjdc_add_meta_boxes');

function bjdc_seo_meta_box($post) {
    wp_nonce_field('bjdc_save_meta', 'bjdc_meta_nonce');
    $value = get_post_meta($post->ID, '_bjdc_seo_description', true);

    printf(
        '<p><label for="bjdc_seo_description"><strong>Meta description</strong></label></p><textarea class="widefat" id="bjdc_seo_description" name="bjdc_seo_description" rows="3" maxlength="160">%s</textarea><p class="description">Write a clear, useful description for search results. Aim for around 120–160 characters. This is also used for social sharing descriptions.</p><p><span id="bjdc-seo-description-count">0</span> / 160 characters</p>',
        esc_textarea($value)
    );
}


function bjdc_business_meta_box($post) {
    wp_nonce_field('bjdc_save_meta', 'bjdc_meta_nonce');

    foreach (bjdc_business_fields() as $key => $label) {
        $value = get_post_meta($post->ID, '_bjdc_' . $key, true);

        printf(
            '<p><label for="bjdc_%1$s"><strong>%2$s</strong></label><br>',
            esc_attr($key),
            esc_html($label)
        );

        if ($key === 'opening_hours' || $key === 'address') {
            printf(
                '<textarea class="widefat" id="bjdc_%1$s" name="bjdc_%1$s" rows="3">%2$s</textarea>',
                esc_attr($key),
                esc_textarea($value)
            );
        } else {
            $type = in_array($key, ['website', 'maps_url'], true) ? 'url' : 'text';
            $step = in_array($key, ['latitude', 'longitude'], true) ? ' step="any" inputmode="decimal"' : '';

            printf(
                '<input class="widefat" type="%3$s" id="bjdc_%1$s" name="bjdc_%1$s" value="%2$s"%4$s>',
                esc_attr($key),
                esc_attr($value),
                esc_attr($type),
                $step
            );
        }

        echo '</p>';
    }
}

function bjdc_event_meta_box($post) {
    wp_nonce_field('bjdc_save_meta', 'bjdc_meta_nonce');

    foreach (bjdc_event_fields() as $key => $label) {
        $value = get_post_meta($post->ID, '_bjdc_' . $key, true);
        $type = in_array($key, ['event_start', 'event_end'], true) ? 'date' : 'text';

        printf(
            '<p><label for="bjdc_%1$s"><strong>%2$s</strong></label><br><input class="widefat" type="%4$s" id="bjdc_%1$s" name="bjdc_%1$s" value="%3$s"></p>',
            esc_attr($key),
            esc_html($label),
            esc_attr($value),
            esc_attr($type)
        );
    }
}

function bjdc_offer_meta_box($post) {
    wp_nonce_field('bjdc_save_meta', 'bjdc_meta_nonce');

    foreach (bjdc_offer_fields() as $key => $label) {
        $value = get_post_meta($post->ID, '_bjdc_' . $key, true);

        printf(
            '<p><label for="bjdc_%1$s"><strong>%2$s</strong></label><br><input class="widefat" type="date" id="bjdc_%1$s" name="bjdc_%1$s" value="%3$s"></p>',
            esc_attr($key),
            esc_html($label),
            esc_attr($value)
        );
    }

    echo '<p class="description">Use the main title field for the offer name and the editor for the offer details.</p>';
}

function bjdc_business_search_field($name, $selected = 0, $multiple = false, $label = '') {
    $selected_ids = array_values(array_unique(array_filter(
        array_map('absint', (array) $selected)
    )));
    $values = [];

    if ($selected_ids) {
        $businesses = get_posts([
            'post_type' => 'business',
            'post_status' => 'any',
            'post__in' => $selected_ids,
            'posts_per_page' => count($selected_ids),
            'orderby' => 'post__in',
            'no_found_rows' => true,
        ]);

        $titles = [];

        foreach ($businesses as $business) {
            $titles[$business->ID] = $business->post_title;
        }

        foreach ($selected_ids as $id) {
            if (isset($titles[$id])) {
                $values[] = ['id' => $id, 'title' => $titles[$id]];
            }
        }
    }

    if ($label) {
        echo '<p class="description">' . esc_html($label) . '</p>';
    }

    printf('<div class="bjdc-business-picker" data-multiple="%1$s">', $multiple ? '1' : '0');
    echo '<input type="search" class="widefat bjdc-business-search" placeholder="Search businesses..." autocomplete="off">';
    echo '<div class="bjdc-business-results" hidden></div><div class="bjdc-business-selected">';

    foreach ($values as $value) {
        printf(
            '<span class="bjdc-business-chip" data-id="%1$d">%2$s <button type="button" class="bjdc-business-remove" aria-label="Remove %2$s">&times;</button><input type="hidden" name="%3$s" value="%1$d"></span>',
            $value['id'],
            esc_html($value['title']),
            esc_attr($name)
        );
    }

    echo '</div></div>';
}

function bjdc_related_businesses_meta_box($post) {
    wp_nonce_field('bjdc_save_meta', 'bjdc_meta_nonce');
    $selected = bjdc_normalize_relationship_ids(
        get_post_meta($post->ID, '_bjdc_related_businesses', false)
    );

    bjdc_business_search_field(
        'bjdc_related_businesses[]',
        $selected,
        true,
        'Search and add one or more businesses.'
    );
}

function bjdc_offer_business_meta_box($post) {
    wp_nonce_field('bjdc_save_meta', 'bjdc_meta_nonce');
    $selected = (int) get_post_meta($post->ID, '_bjdc_offer_business', true);

    bjdc_business_search_field(
        'bjdc_offer_business',
        $selected,
        false,
        'Every offer must be linked to one business.'
    );
}

function bjdc_normalize_date($value) {
    $value = sanitize_text_field(wp_unslash($value));

    if (!$value) {
        return '';
    }

    $timestamp = strtotime($value);

    return $timestamp ? date('Y-m-d', $timestamp) : '';
}

function bjdc_migrate_event_offer_dates() {
    if (get_option('bjdc_date_fields_migrated') === '1') {
        return;
    }

    $fields = [
        'event' => ['event_start', 'event_end'],
        'offer' => ['offer_start', 'offer_end'],
    ];

    $page = max(1, (int) get_option('bjdc_date_fields_migration_page', 1));
    $posts = get_posts([
        'post_type' => ['event', 'offer'],
        'post_status' => 'any',
        'posts_per_page' => 100,
        'paged' => $page,
        'fields' => 'ids',
        'no_found_rows' => true,
    ]);

    update_post_caches($posts, 'any', false, true);

    foreach ($posts as $post_id) {
        $post_type = get_post_type($post_id);

        foreach ($fields[$post_type] ?? [] as $key) {
            $meta_key = '_bjdc_' . $key;
            $value = get_post_meta($post_id, $meta_key, true);

            if (!$value || preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $value)) {
                continue;
            }

            $timestamp = strtotime($value);

            if ($timestamp) {
                update_post_meta($post_id, $meta_key, wp_date('Y-m-d', $timestamp));
            }
        }
    }

    if (count($posts) < 100) {
        update_option('bjdc_date_fields_migrated', '1', false);
        delete_option('bjdc_date_fields_migration_page');
    } else {
        update_option('bjdc_date_fields_migration_page', $page + 1, false);
    }
}
add_action('init', 'bjdc_migrate_event_offer_dates', 30);

function bjdc_store_related_businesses($post_id, $ids) {
    $ids = bjdc_normalize_relationship_ids($ids);

    delete_post_meta($post_id, '_bjdc_related_businesses');

    foreach ($ids as $id) {
        add_post_meta($post_id, '_bjdc_related_businesses', $id, false);
    }
}

function bjdc_migrate_relationship_meta() {
    if (get_option('bjdc_relationship_meta_migrated') === '1') {
        return;
    }

    $page = max(1, (int) get_option('bjdc_relationship_meta_migration_page', 1));
    $posts = get_posts([
        'post_type' => ['post', 'event'],
        'post_status' => 'any',
        'posts_per_page' => 100,
        'paged' => $page,
        'fields' => 'ids',
        'meta_key' => '_bjdc_related_businesses',
        'no_found_rows' => true,
    ]);

    update_post_caches($posts, 'any', false, true);

    $business_ids = [];

    foreach ($posts as $post_id) {
        $business_ids = array_merge(
            $business_ids,
            bjdc_normalize_relationship_ids(
                get_post_meta($post_id, '_bjdc_related_businesses', false)
            )
        );
    }

    $business_ids = array_values(array_unique($business_ids));
    update_post_caches($business_ids, 'business', false, true);

    foreach ($posts as $post_id) {
        $ids = bjdc_normalize_relationship_ids(
            get_post_meta($post_id, '_bjdc_related_businesses', false)
        );
        $ids = array_values(array_filter($ids, static function ($id) {
            return get_post_type($id) === 'business';
        }));

        bjdc_store_related_businesses($post_id, $ids);
    }

    if (count($posts) < 100) {
        update_option('bjdc_relationship_meta_migrated', '1', false);
        delete_option('bjdc_relationship_meta_migration_page');
    } else {
        update_option('bjdc_relationship_meta_migration_page', $page + 1, false);
    }
}
add_action('init', 'bjdc_migrate_relationship_meta', 30);

function bjdc_validate_before_publish($new_status, $old_status, $post) {
    if (!$post instanceof WP_Post || $new_status !== 'publish') {
        return;
    }

    if (!in_array($post->post_type, ['offer', 'event'], true)) {
        return;
    }

    $errors = [];

    if ($post->post_type === 'offer') {
        $business_id = absint(get_post_meta($post->ID, '_bjdc_offer_business', true));

        if (
            !$business_id ||
            get_post_type($business_id) !== 'business' ||
            get_post_status($business_id) !== 'publish'
        ) {
            $errors[] = 'Every offer must be linked to a business before it can be published.';
        }

        $start = get_post_meta($post->ID, '_bjdc_offer_start', true);
        $end = get_post_meta($post->ID, '_bjdc_offer_end', true);

        if ($start && $end && strtotime($end) < strtotime($start)) {
            $errors[] = 'Offer Valid until must be later than Valid from.';
        }
    }

    if ($post->post_type === 'event') {
        $start = get_post_meta($post->ID, '_bjdc_event_start', true);
        $end = get_post_meta($post->ID, '_bjdc_event_end', true);

        if ($start && $end && strtotime($end) < strtotime($start)) {
            $errors[] = 'Event end date must be on or after the start date.';
        }
    }

    if ($errors) {
        update_post_meta($post->ID, '_bjdc_validation_errors', $errors);
        remove_action('transition_post_status', 'bjdc_validate_before_publish', 10);
        wp_update_post([
            'ID' => $post->ID,
            'post_status' => 'draft',
        ]);
        add_action('transition_post_status', 'bjdc_validate_before_publish', 10, 3);
    } else {
        delete_post_meta($post->ID, '_bjdc_validation_errors');
    }
}
add_action('transition_post_status', 'bjdc_validate_before_publish', 10, 3);

function bjdc_save_meta($post_id) {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (wp_is_post_revision($post_id)) {
        return;
    }

    if (
        !isset($_POST['bjdc_meta_nonce']) ||
        !wp_verify_nonce(
            sanitize_text_field(wp_unslash($_POST['bjdc_meta_nonce'])),
            'bjdc_save_meta'
        )
    ) {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $post_type = get_post_type($post_id);

    if (in_array($post_type, bjdc_seo_post_types(), true) && isset($_POST['bjdc_seo_description'])) {
        $seo_description = sanitize_textarea_field(wp_unslash($_POST['bjdc_seo_description']));

        if ($seo_description !== '') {
            update_post_meta($post_id, '_bjdc_seo_description', $seo_description);
        } else {
            delete_post_meta($post_id, '_bjdc_seo_description');
        }
    }

    if ($post_type === 'business') {
        foreach (array_keys(bjdc_business_fields()) as $key) {
            if (!isset($_POST['bjdc_' . $key])) {
                continue;
            }

            $value = wp_unslash($_POST['bjdc_' . $key]);

            if ($key === 'website' || $key === 'maps_url') {
                $value = esc_url_raw($value);
            } elseif ($key === 'latitude' || $key === 'longitude') {
                $value = is_numeric($value) ? (string) $value : '';
            } elseif ($key === 'phone') {
                $value = sanitize_text_field($value);
            } else {
                $value = sanitize_textarea_field($value);
            }

            update_post_meta($post_id, '_bjdc_' . $key, $value);
        }
    }

    if ($post_type === 'event') {
        foreach (array_keys(bjdc_event_fields()) as $key) {
            if (isset($_POST['bjdc_' . $key])) {
                $value = wp_unslash($_POST['bjdc_' . $key]);

                if (in_array($key, ['event_start', 'event_end'], true)) {
                    $value = bjdc_normalize_date($value);
                } else {
                    $value = sanitize_text_field($value);
                }

                update_post_meta($post_id, '_bjdc_' . $key, $value);
            }
        }
    }

    if ($post_type === 'offer') {
        foreach (array_keys(bjdc_offer_fields()) as $key) {
            if (isset($_POST['bjdc_' . $key])) {
                update_post_meta(
                    $post_id,
                    '_bjdc_' . $key,
                    bjdc_normalize_date(wp_unslash($_POST['bjdc_' . $key]))
                );
            }
        }

        $business_id = isset($_POST['bjdc_offer_business'])
            ? absint($_POST['bjdc_offer_business'])
            : 0;

        if ($business_id && get_post_type($business_id) === 'business') {
            update_post_meta($post_id, '_bjdc_offer_business', $business_id);
        } else {
            delete_post_meta($post_id, '_bjdc_offer_business');
        }
    }

    if (in_array($post_type, ['post', 'event'], true)) {
        $ids = isset($_POST['bjdc_related_businesses'])
            ? array_map('absint', (array) $_POST['bjdc_related_businesses'])
            : [];

        $ids = array_values(array_unique(array_filter($ids)));
        $ids = array_slice($ids, 0, 50);

        if ($ids) {
            $businesses = get_posts([
                'post_type' => 'business',
                'post_status' => 'any',
                'post__in' => $ids,
                'posts_per_page' => count($ids),
                'fields' => 'ids',
                'orderby' => 'post__in',
                'no_found_rows' => true,
            ]);

            $valid_ids = array_fill_keys($businesses, true);
            $ids = array_values(array_filter($ids, static function ($id) use ($valid_ids) {
                return isset($valid_ids[$id]);
            }));
        }

        bjdc_store_related_businesses($post_id, $ids);
    }
}
add_action('save_post', 'bjdc_save_meta');

function bjdc_business_search_ajax() {
    check_ajax_referer('bjdc_business_search', 'nonce');

    if (!current_user_can('edit_posts')) {
        wp_send_json_error(['message' => 'Permission denied.'], 403);
    }

    $search = isset($_GET['q'])
        ? sanitize_text_field(wp_unslash($_GET['q']))
        : '';

    if (mb_strlen($search) < 2) {
        wp_send_json_success([]);
    }

    $businesses = get_posts([
        'post_type' => 'business',
        'post_status' => ['publish', 'draft', 'pending', 'private'],
        'posts_per_page' => 20,
        's' => $search,
        'search_columns' => ['post_title'],
        'orderby' => 'title',
        'order' => 'ASC',
    ]);

    $results = [];

    foreach ($businesses as $business) {
        if (!current_user_can('edit_post', $business->ID)) {
            continue;
        }

        $results[] = [
            'id' => $business->ID,
            'title' => $business->post_title,
        ];
    }

    wp_send_json_success($results);
}
add_action('wp_ajax_bjdc_business_search', 'bjdc_business_search_ajax');

function bjdc_admin_assets($hook) {
    if (!in_array($hook, ['post.php', 'post-new.php'], true)) {
        return;
    }

    $screen = get_current_screen();

    if (!$screen || !in_array($screen->post_type, bjdc_seo_post_types(), true)) {
        return;
    }

    wp_enqueue_script(
        'bjdc-admin',
        BJDC_PLUGIN_URL . 'assets/admin.js',
        ['jquery'],
        BJDC_VERSION,
        true
    );

    wp_localize_script('bjdc-admin', 'bjdcAdmin', [
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('bjdc_business_search'),
    ]);

    wp_enqueue_style(
        'bjdc-admin',
        BJDC_PLUGIN_URL . 'assets/admin.css',
        [],
        BJDC_VERSION
    );
}
add_action('admin_enqueue_scripts', 'bjdc_admin_assets');
