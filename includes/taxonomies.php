<?php
defined('ABSPATH') || exit;

function bjdc_register_taxonomies() {
    register_taxonomy('business_category', ['business'], [
        'labels' => [
            'name' => 'Business Categories',
            'singular_name' => 'Business Category',
            'search_items' => 'Search Business Categories',
            'all_items' => 'All Business Categories',
            'edit_item' => 'Edit Business Category',
            'add_new_item' => 'Add New Business Category',
            'menu_name' => 'Categories',
        ],
        'public' => true,
        'show_in_rest' => true,
        'show_admin_column' => true,
        'hierarchical' => true,
        'rewrite' => [
            'slug' => 'business-category',
            'with_front' => false,
            'feeds' => false,
        ],
    ]);

    register_taxonomy('commercial_area', ['business'], [
        'labels' => [
            'name' => 'Commercial Areas',
            'singular_name' => 'Commercial Area',
            'search_items' => 'Search Commercial Areas',
            'all_items' => 'All Commercial Areas',
            'edit_item' => 'Edit Commercial Area',
            'add_new_item' => 'Add New Commercial Area',
            'menu_name' => 'Areas',
        ],
        'public' => true,
        'show_in_rest' => true,
        'show_admin_column' => true,
        'hierarchical' => true,
        'rewrite' => [
            'slug' => 'area',
            'with_front' => false,
            'feeds' => false,
        ],
    ]);
}
add_action('init', 'bjdc_register_taxonomies');

function bjdc_seed_taxonomy_terms() {
    $categories = [
        'Food & Beverage',
        'Beauty & Wellness',
        'Health & Medical',
        'Automotive',
        'Retail',
        'Professional Services',
        'Education',
        'Fitness & Sports',
        'Home & Living',
        'Entertainment',
        'Other',
    ];

    $areas = [
        "D'Bayu",
        "D'Pangkin",
        "D'Vida",
        'Plaza Jelutong',
        'Radia',
        'Trivo',
        'Idaman',
    ];

    foreach ($categories as $term) {
        if (!term_exists($term, 'business_category')) {
            wp_insert_term($term, 'business_category');
        }
    }

    foreach ($areas as $term) {
        if (!term_exists($term, 'commercial_area')) {
            wp_insert_term($term, 'commercial_area');
        }
    }
}
