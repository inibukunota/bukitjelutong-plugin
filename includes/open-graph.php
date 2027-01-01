<?php
defined('ABSPATH') || exit;

/**
 * Open Graph and social metadata.
 *
 * Uses the page's featured image when available and falls back to the
 * site's default BJDC social image when it is not.
 */

function bjdc_og_default_image() {
    return home_url('/wp-content/uploads/2026/12/261227-bjdc-default-image.webp');
}

function bjdc_og_image($post_id = 0) {
    $post_id = $post_id ?: get_queried_object_id();

    if ($post_id && has_post_thumbnail($post_id)) {
        $thumbnail_id = get_post_thumbnail_id($post_id);
        $image = wp_get_attachment_image_src($thumbnail_id, 'full');

        if ($image) {
            return [
                'url' => $image[0],
                'width' => (int) $image[1],
                'height' => (int) $image[2],
                'type' => get_post_mime_type($thumbnail_id),
                'alt' => get_post_meta($thumbnail_id, '_wp_attachment_image_alt', true)
                    ?: get_the_title($post_id),
            ];
        }
    }

    return [
        'url' => bjdc_og_default_image(),
        'width' => 1200,
        'height' => 630,
        'type' => 'image/webp',
        'alt' => get_bloginfo('name'),
    ];
}

function bjdc_og_description() {
    if (function_exists('bjdc_seo_description')) {
        $description = bjdc_seo_description();

        if ($description) {
            return wp_strip_all_tags($description);
        }
    }

    if (is_singular()) {
        $description = get_the_excerpt();

        if (!$description) {
            $description = wp_trim_words(
                wp_strip_all_tags(strip_shortcodes(get_the_content())),
                28,
                '...'
            );
        }

        if ($description) {
            return $description;
        }
    }

    return 'A local guide to Bukit Jelutong businesses, events, offers and stories.';
}

function bjdc_output_open_graph() {
    if (is_search() || is_404()) {
        return;
    }

    if (!apply_filters('bjdc_og_enabled', true)) {
        return;
    }

    $post_id = is_singular() ? get_queried_object_id() : 0;
    $is_singular = (bool) $post_id;

    if ($is_singular) {
        $title = get_the_title($post_id);
        $url = wp_get_canonical_url($post_id) ?: get_permalink($post_id);
    } elseif (is_front_page()) {
        $title = get_bloginfo('name');
        $url = home_url('/');
    } else {
        $title = wp_get_document_title();
        if (function_exists('bjdc_canonical_url')) {
            $url = bjdc_canonical_url();
        } else {
            $url = '';
        }
        if (!$url) {
            if (get_query_var('bjdc_stories')) {
                $paged = max(1, (int) (get_query_var('paged') ?: get_query_var('page')));
                $url = $paged > 1
                    ? home_url('/stories/page/' . $paged . '/')
                    : home_url('/stories/');
            } elseif (is_post_type_archive()) {
                $url = get_post_type_archive_link(get_query_var('post_type')) ?: home_url('/');
            } elseif (is_tax() || is_category() || is_tag()) {
                $term_link = get_term_link(get_queried_object());
                $url = !is_wp_error($term_link) ? $term_link : home_url('/');
            } else {
                $url = home_url('/');
            }
        }
    }

    $type = ($is_singular && get_post_type($post_id) === 'post')
        ? 'article'
        : 'website';

    $image = bjdc_og_image($post_id);
    $description = bjdc_og_description();

    echo '<meta property="og:locale" content="' . esc_attr(get_locale()) . '">' . PHP_EOL;
    echo '<meta property="og:site_name" content="' . esc_attr(get_bloginfo('name')) . '">' . PHP_EOL;
    echo '<meta property="og:title" content="' . esc_attr(wp_strip_all_tags($title)) . '">' . PHP_EOL;
    echo '<meta property="og:description" content="' . esc_attr($description) . '">' . PHP_EOL;
    echo '<meta property="og:url" content="' . esc_url($url) . '">' . PHP_EOL;
    echo '<meta property="og:type" content="' . esc_attr($type) . '">' . PHP_EOL;

    if (!empty($image['url'])) {
        echo '<meta property="og:image" content="' . esc_url($image['url']) . '">' . PHP_EOL;
        echo '<meta property="og:image:width" content="' . esc_attr($image['width']) . '">' . PHP_EOL;
        echo '<meta property="og:image:height" content="' . esc_attr($image['height']) . '">' . PHP_EOL;

        if (!empty($image['type'])) {
            echo '<meta property="og:image:type" content="' . esc_attr($image['type']) . '">' . PHP_EOL;
        }

        if (!empty($image['alt'])) {
            echo '<meta property="og:image:alt" content="' . esc_attr(wp_strip_all_tags($image['alt'])) . '">' . PHP_EOL;
        }

        if (is_ssl()) {
            echo '<meta property="og:image:secure_url" content="' . esc_url($image['url']) . '">' . PHP_EOL;
        }
    }

    if ($is_singular && get_post_type($post_id) === 'post') {
        $published = get_post_time('c', true, $post_id);
        $modified = get_post_modified_time('c', true, $post_id);

        if ($published) {
            echo '<meta property="article:published_time" content="' . esc_attr($published) . '">' . PHP_EOL;
        }

        if ($modified) {
            echo '<meta property="article:modified_time" content="' . esc_attr($modified) . '">' . PHP_EOL;
        }
    }

    echo '<meta name="twitter:card" content="summary_large_image">' . PHP_EOL;
    echo '<meta name="twitter:title" content="' . esc_attr(wp_strip_all_tags($title)) . '">' . PHP_EOL;
    echo '<meta name="twitter:description" content="' . esc_attr($description) . '">' . PHP_EOL;

    if (!empty($image['url'])) {
        echo '<meta name="twitter:image" content="' . esc_url($image['url']) . '">' . PHP_EOL;

        if (!empty($image['alt'])) {
            echo '<meta name="twitter:image:alt" content="' . esc_attr(wp_strip_all_tags($image['alt'])) . '">' . PHP_EOL;
        }
    }
}
add_action('wp_head', 'bjdc_output_open_graph', 2);
