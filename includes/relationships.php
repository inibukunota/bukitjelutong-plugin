<?php
defined('ABSPATH') || exit;

function bjdc_normalize_relationship_ids($values) {
    $ids = [];

    foreach ((array) $values as $value) {
        if (is_array($value)) {
            $ids = array_merge($ids, bjdc_normalize_relationship_ids($value));
            continue;
        }

        $id = absint($value);

        if ($id) {
            $ids[] = $id;
        }
    }

    return array_values(array_unique($ids));
}

function bjdc_get_related_businesses($post_id, $limit = 12) {
    $ids = bjdc_normalize_relationship_ids(
        get_post_meta($post_id, '_bjdc_related_businesses', false)
    );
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

    if (!$id) {
        return null;
    }

    $business = get_post($id);

    return $business && $business->post_type === 'business' && $business->post_status === 'publish'
        ? $business
        : null;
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
                'value' => $business_id,
                'compare' => '=',
                'type' => 'NUMERIC',
            ],
            [
                'key' => '_bjdc_event_start',
                'value' => current_time('Y-m-d'),
                'compare' => '>=',
                'type' => 'DATE',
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
                'value' => current_time('Y-m-d'),
                'compare' => '>=',
                'type' => 'DATE',
            ],
        ],
        'orderby' => 'date',
        'order' => 'DESC',
        'no_found_rows' => true,
    ]);
}
