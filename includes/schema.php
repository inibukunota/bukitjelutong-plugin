<?php
defined('ABSPATH') || exit;

/**
 * Structured data (JSON-LD) generated from saved directory fields.
 * Outputs a single @graph script block per page when multiple entities apply.
 */

function bjdc_schema_clean($data) {
    $cleaned = [];

    foreach ($data as $key => $value) {
        if (is_array($value)) {
            $is_list = array_keys($value) === range(0, count($value) - 1);
            $value = $is_list
                ? array_values(array_filter(array_map(static function ($item) {
                    return is_array($item) ? bjdc_schema_clean($item) : $item;
                }, $value), static function ($item) {
                    return $item !== null && $item !== '' && $item !== [];
                }))
                : bjdc_schema_clean($value);
        }

        if ($value !== null && $value !== '' && $value !== []) {
            $cleaned[$key] = $value;
        }
    }

    return $cleaned;
}

function bjdc_schema_output($data) {
    $data = bjdc_schema_clean($data);

    if (!$data) {
        return;
    }

    $json = wp_json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

    if ($json === false) {
        error_log('BJDC: Unable to encode schema JSON-LD.');
        return;
    }

    // Prevent a stray "</script>" in any field from closing the tag early.
    echo "\n" . '<script type="application/ld+json">' . str_replace('</', '<\/', $json) . '</script>' . "\n";
}

function bjdc_schema_date($value) {
    if (!$value) {
        return null;
    }

    $value = trim((string) $value);
    $tz = wp_timezone();

    // Date-only values stay Y-m-d.
    $date = DateTime::createFromFormat('!Y-m-d', $value, $tz);
    if ($date && $date->format('Y-m-d') === $value) {
        return $date->format('Y-m-d');
    }

    // Common datetime formats stored by HTML5 datetime-local or WP meta.
    foreach (['Y-m-d\TH:i', 'Y-m-d\TH:i:s', 'Y-m-d H:i', 'Y-m-d H:i:s'] as $format) {
        $dt = DateTime::createFromFormat($format, $value, $tz);
        if ($dt) {
            return $dt->format('c');
        }
    }

    // Fallback for already-valid ISO 8601 strings with timezone.
    try {
        $dt = new DateTime($value, $tz);
        return $dt->format('c');
    } catch (Exception $e) {
        return null;
    }
}

function bjdc_schema_opening_hours($raw) {
    if (!$raw) {
        return null;
    }

    $pattern = '/^(?:(?:Mo|Tu|We|Th|Fr|Sa|Su)(?:-(?:Mo|Tu|We|Th|Fr|Sa|Su))?(?:\s*,\s*(?:Mo|Tu|We|Th|Fr|Sa|Su)(?:-(?:Mo|Tu|We|Th|Fr|Sa|Su))?)*)\s+\d{2}:\d{2}-\d{2}:\d{2}$/';
    $lines = preg_split('/[\r\n;]+/', (string) $raw);
    $valid = [];

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line !== '' && preg_match($pattern, $line)) {
            $valid[] = $line;
        }
    }

    if (!$valid) {
        return null;
    }

    return count($valid) === 1 ? $valid[0] : $valid;
}

function bjdc_schema_description($post_id) {
    if (function_exists('bjdc_seo_description')) {
        $description = bjdc_seo_description();
        if ($description) {
            return trim(preg_replace('/\s+/', ' ', wp_strip_all_tags($description)));
        }
    }

    $excerpt = get_the_excerpt($post_id);
    if (!$excerpt) {
        return null;
    }

    return trim(preg_replace('/\s+/', ' ', wp_strip_all_tags($excerpt)));
}

function bjdc_schema_address($street = '') {
    $address = [
        '@type' => 'PostalAddress',
        'addressLocality' => 'Bukit Jelutong, Shah Alam',
        'addressRegion' => 'Selangor',
        'addressCountry' => 'MY',
    ];

    if ($street) {
        $address['streetAddress'] = $street;
    }

    return $address;
}

function bjdc_schema_image($post_id) {
    return has_post_thumbnail($post_id)
        ? get_the_post_thumbnail_url($post_id, 'large')
        : null;
}

function bjdc_schema_breadcrumbs() {
    if (is_front_page() || is_search() || is_404()) {
        return null;
    }

    $items = [
        [
            'name' => 'Home',
            'item' => home_url('/'),
        ],
    ];

    if (get_query_var('bjdc_stories')) {
        $items[] = [
            'name' => 'Stories',
            'item' => home_url('/stories/'),
        ];
    } elseif (is_post_type_archive(['business', 'event', 'offer'])) {
        $post_type = get_query_var('post_type');
        $post_type_obj = get_post_type_object($post_type);
        if ($post_type_obj) {
            $items[] = [
                'name' => $post_type_obj->labels->name,
                'item' => get_post_type_archive_link($post_type),
            ];
        }
    } elseif (is_tax(['business_category', 'commercial_area'])) {
        $term = get_queried_object();
        $items[] = [
            'name' => 'Businesses',
            'item' => get_post_type_archive_link('business') ?: home_url('/business/'),
        ];
        if ($term && !is_wp_error($term)) {
            $term_link = get_term_link($term);
            $items[] = [
                'name' => $term->name,
                'item' => !is_wp_error($term_link) ? $term_link : null,
            ];
        }
    } elseif (is_singular(['business', 'event', 'offer', 'post'])) {
        $post_id = get_queried_object_id();
        $post_type = get_post_type($post_id);

        if ($post_type === 'post') {
            $items[] = [
                'name' => 'Stories',
                'item' => home_url('/stories/'),
            ];
        } else {
            $post_type_obj = get_post_type_object($post_type);
            if ($post_type_obj) {
                $items[] = [
                    'name' => $post_type_obj->labels->name,
                    'item' => get_post_type_archive_link($post_type),
                ];
            }
        }

        $items[] = [
            'name' => get_the_title($post_id),
            'item' => get_permalink($post_id),
        ];
    } else {
        return null;
    }

    if (count($items) < 2) {
        return null;
    }

    $list = [];
    foreach ($items as $index => $entry) {
        $node = [
            '@type' => 'ListItem',
            'position' => $index + 1,
            'name' => wp_strip_all_tags($entry['name']),
        ];
        if (!empty($entry['item'])) {
            $node['item'] = $entry['item'];
        }
        $list[] = $node;
    }

    return [
        '@type' => 'BreadcrumbList',
        'itemListElement' => $list,
    ];
}

function bjdc_schema_head() {
    if (is_search() || is_404()) {
        return;
    }

    if (is_front_page()) {
        bjdc_schema_output([
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => get_bloginfo('name'),
            'url' => home_url('/'),
        ]);
        return;
    }

    $graph = [];

    if (is_singular(['business', 'event', 'offer', 'post'])) {
        $post_id = get_queried_object_id();
        $post_type = get_post_type($post_id);

        if ($post_type === 'business') {
            $graph[] = bjdc_schema_business($post_id);
        } elseif ($post_type === 'event') {
            $graph[] = bjdc_schema_event($post_id);
        } elseif ($post_type === 'offer') {
            $graph[] = bjdc_schema_offer($post_id);
        } elseif ($post_type === 'post') {
            $graph[] = bjdc_schema_article($post_id);
        }
    }

    $breadcrumbs = bjdc_schema_breadcrumbs();
    if ($breadcrumbs) {
        $graph[] = $breadcrumbs;
    }

    $graph = array_values(array_filter($graph));
    if (!$graph) {
        return;
    }

    if (count($graph) === 1) {
        bjdc_schema_output(array_merge(['@context' => 'https://schema.org'], $graph[0]));
        return;
    }

    bjdc_schema_output([
        '@context' => 'https://schema.org',
        '@graph' => $graph,
    ]);
}
add_action('wp_head', 'bjdc_schema_head', 5);

function bjdc_schema_business($post_id) {
    $latitude = get_post_meta($post_id, '_bjdc_latitude', true);
    $longitude = get_post_meta($post_id, '_bjdc_longitude', true);
    $has_geo = is_numeric($latitude) && is_numeric($longitude);

    $address = get_post_meta($post_id, '_bjdc_address', true);
    $website = get_post_meta($post_id, '_bjdc_website', true);

    return [
        '@type' => 'LocalBusiness',
        'name' => get_the_title($post_id),
        'description' => bjdc_schema_description($post_id),
        'url' => get_permalink($post_id),
        'image' => bjdc_schema_image($post_id),
        'telephone' => get_post_meta($post_id, '_bjdc_phone', true),
        'address' => bjdc_schema_address($address),
        'geo' => $has_geo ? [
            '@type' => 'GeoCoordinates',
            'latitude' => (float) $latitude,
            'longitude' => (float) $longitude,
        ] : null,
        'openingHours' => bjdc_schema_opening_hours(get_post_meta($post_id, '_bjdc_opening_hours', true)),
        'sameAs' => $website ? [esc_url_raw($website)] : null,
    ];
}

function bjdc_schema_event($post_id) {
    $start = get_post_meta($post_id, '_bjdc_event_start', true);
    $end = get_post_meta($post_id, '_bjdc_event_end', true);
    $location = get_post_meta($post_id, '_bjdc_event_location', true);

    return [
        '@type' => 'Event',
        'name' => get_the_title($post_id),
        'description' => bjdc_schema_description($post_id),
        'url' => get_permalink($post_id),
        'image' => bjdc_schema_image($post_id),
        'startDate' => bjdc_schema_date($start),
        'endDate' => bjdc_schema_date($end),
        'eventStatus' => 'https://schema.org/EventScheduled',
        'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
        'location' => $location ? [
            '@type' => 'Place',
            'name' => $location,
            'address' => bjdc_schema_address(),
        ] : null,
    ];
}

function bjdc_schema_offer($post_id) {
    $start = get_post_meta($post_id, '_bjdc_offer_start', true);
    $end = get_post_meta($post_id, '_bjdc_offer_end', true);
    $business = bjdc_get_offer_business($post_id);

    return [
        '@type' => 'Offer',
        'name' => get_the_title($post_id),
        'description' => bjdc_schema_description($post_id),
        'url' => get_permalink($post_id),
        'image' => bjdc_schema_image($post_id),
        'validFrom' => bjdc_schema_date($start),
        'validThrough' => bjdc_schema_date($end),
        'seller' => $business ? [
            '@type' => 'LocalBusiness',
            'name' => get_the_title($business),
            'url' => get_permalink($business),
        ] : null,
    ];
}

function bjdc_schema_article($post_id) {
    $permalink = get_permalink($post_id);
    $author_id = (int) get_post_field('post_author', $post_id);
    $author_name = $author_id ? get_the_author_meta('display_name', $author_id) : '';

    return [
        '@type' => 'Article',
        'headline' => get_the_title($post_id),
        'description' => bjdc_schema_description($post_id),
        'url' => $permalink,
        'mainEntityOfPage' => [
            '@type' => 'WebPage',
            '@id' => $permalink,
        ],
        'image' => bjdc_schema_image($post_id),
        'datePublished' => get_post_time('c', true, $post_id),
        'dateModified' => get_post_modified_time('c', true, $post_id),
        'author' => $author_name ? [
            '@type' => 'Person',
            'name' => $author_name,
        ] : null,
        'publisher' => [
            '@type' => 'Organization',
            'name' => get_bloginfo('name'),
            'url' => home_url('/'),
        ],
    ];
}
