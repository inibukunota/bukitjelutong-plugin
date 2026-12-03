<?php
defined('ABSPATH') || exit;

function bjdc_register_post_types() {
    register_post_type('business', [
        'labels' => [
            'name' => 'Businesses',
            'singular_name' => 'Business',
            'add_new' => 'Add Business',
            'add_new_item' => 'Add New Business',
            'edit_item' => 'Edit Business',
            'new_item' => 'New Business',
            'view_item' => 'View Business',
            'search_items' => 'Search Businesses',
            'not_found' => 'No businesses found.',
            'menu_name' => 'Businesses',
        ],
        'public' => true,
        'publicly_queryable' => true,
        'show_ui' => true,
        'show_in_rest' => true,
        'show_in_nav_menus' => true,
        'exclude_from_search' => false,
        'rest_base' => 'businesses',
        'has_archive' => 'business',
        'rewrite' => [
            'slug' => 'business',
            'with_front' => false,
            'feeds' => false,
        ],
        'menu_icon' => 'dashicons-store',
        'supports' => ['title', 'editor', 'thumbnail', 'excerpt'],
    ]);

    register_post_type('event', [
        'labels' => [
            'name' => 'Events',
            'singular_name' => 'Event',
            'add_new' => 'Add Event',
            'add_new_item' => 'Add New Event',
            'edit_item' => 'Edit Event',
            'new_item' => 'New Event',
            'view_item' => 'View Event',
            'search_items' => 'Search Events',
            'not_found' => 'No events found.',
            'menu_name' => 'Events',
        ],
        'public' => true,
        'publicly_queryable' => true,
        'show_ui' => true,
        'show_in_rest' => true,
        'show_in_nav_menus' => true,
        'exclude_from_search' => false,
        'has_archive' => 'event',
        'rewrite' => [
            'slug' => 'event',
            'with_front' => false,
            'feeds' => false,
        ],
        'menu_icon' => 'dashicons-calendar-alt',
        'supports' => ['title', 'editor', 'thumbnail', 'excerpt'],
    ]);

    register_post_type('offer', [
        'labels' => [
            'name' => 'Offers',
            'singular_name' => 'Offer',
            'add_new' => 'Add Offer',
            'add_new_item' => 'Add New Offer',
            'edit_item' => 'Edit Offer',
            'new_item' => 'New Offer',
            'view_item' => 'View Offer',
            'search_items' => 'Search Offers',
            'not_found' => 'No offers found.',
            'menu_name' => 'Offers',
        ],
        'public' => true,
        'publicly_queryable' => true,
        'show_ui' => true,
        'show_in_rest' => true,
        'show_in_nav_menus' => true,
        'exclude_from_search' => false,
        'has_archive' => 'offer',
        'rewrite' => [
            'slug' => 'offer',
            'with_front' => false,
            'feeds' => false,
        ],
        'menu_icon' => 'dashicons-tag',
        'supports' => ['title', 'editor', 'thumbnail', 'excerpt'],
    ]);
}
add_action('init', 'bjdc_register_post_types');
