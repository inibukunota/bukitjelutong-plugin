<?php
defined('ABSPATH') || exit;

function bjdc_get_related_businesses($post_id, $limit = 12) {
    $ids = array_map('absint', (array) get_post_meta($post_id, '_bjdc_related_businesses', true));
    $ids = array_values(array_unique(array_filter($ids)));
    $limit = max(1, min(50, absint($limit)));

    if (!$ids) {
        return [];
    }

    return get_posts([
        'post_type' => 'business',
        'post__in' => $ids,
        'post_status' => 'publish',
        'posts_per_page' => $limit,
        'orderby' => 'post__in',
        'no_found_rows' => true,
    ]);
}

function bjdc_get_offer_business($offer_id) {
    $id = absint(get_post_meta($offer_id, '_bjdc_offer_business', true));

    if (!$id || get_post_type($id) !== 'business' || get_post_status($id) !== 'publish') {
        return null;
    }

    return get_post($id);
}

function bjdc_get_business_events($business_id, $limit = 6) {
    $business_id = absint($business_id);
    $limit = max(1, min(50, absint($limit)));

    if (!$business_id) {
        return [];
    }

    return get_posts([
        'post_type' => 'event',
        'post_status' => 'publish',
        'posts_per_page' => $limit,
        'meta_query' => [
            'relation' => 'AND',
            [
                'key' => '_bjdc_related_businesses',
            'value' => 'i:' . $business_id . ';',
                'compare' => 'LIKE',
            ],
            [
                'key' => '_bjdc_event_start',
                'value' => current_time('Y-m-d H:i:s'),
                'compare' => '>=',
                'type' => 'DATETIME',
            ],
        ],
        'meta_key' => '_bjdc_event_start',
        'orderby' => 'meta_value',
        'order' => 'ASC',
        'no_found_rows' => true,
    ]);
}

function bjdc_get_business_offers($business_id, $limit = 6) {
    $business_id = absint($business_id);
    $limit = max(1, min(50, absint($limit)));

    if (!$business_id) {
        return [];
    }

    return get_posts([
        'post_type' => 'offer',
        'post_status' => 'publish',
        'posts_per_page' => $limit,
        'meta_key' => '_bjdc_offer_business',
        'meta_value' => $business_id,
        'meta_query' => [
            'relation' => 'OR',
            [
                'key' => '_bjdc_offer_end',
                'compare' => 'NOT EXISTS',
            ],
            [
                'key' => '_bjdc_offer_end',
                'value' => current_time('Y-m-d H:i:s'),
                'compare' => '>=',
                'type' => 'DATETIME',
            ],
        ],
        'orderby' => 'date',
        'order' => 'DESC',
        'no_found_rows' => true,
    ]);
}
