<?php
defined('ABSPATH') || exit;

/**
 * Structured data (JSON-LD) generated from saved directory fields.
 * Nothing extra is entered by hand: each page reads the fields that already exist.
 */

function bjdc_schema_output($data) {
    $data = array_filter($data, static function ($value) {
        return $value !== null && $value !== '' && $value !== [];
    });

    $json = wp_json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

    // Prevent a stray "</script>" in any field from closing the tag early.
    echo "\n" . '<script type="application/ld+json">' . str_replace('</', '<\/', $json) . '</script>' . "\n";
}

function bjdc_schema_site_name() {
    return get_bloginfo('name');
}

function bjdc_schema_datetime($value) {
    if (!$value) {
        return null;
    }

    $date = DateTime::createFromFormat('Y-m-d H:i:s', $value, wp_timezone());

    return $date ? $date->format(DateTime::ATOM) : null;
}

function bjdc_schema_head() {
    if (is_front_page()) {
        bjdc_schema_output([
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => bjdc_schema_site_name(),
            'url' => home_url('/'),
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => home_url('/?s={search_term_string}'),
                'query-input' => 'required name=search_term_string',
            ],
        ]);
        return;
    }

    if (!is_singular(['business', 'event', 'offer'])) {
        return;
    }

    $post_id = get_queried_object_id();
    $post_type = get_post_type($post_id);

    if ($post_type === 'business') {
        bjdc_schema_business($post_id);
    } elseif ($post_type === 'event') {
        bjdc_schema_event($post_id);
    } elseif ($post_type === 'offer') {
        bjdc_schema_offer($post_id);
    }
}
add_action('wp_head', 'bjdc_schema_head', 5);

function bjdc_schema_image($post_id) {
    return has_post_thumbnail($post_id)
        ? get_the_post_thumbnail_url($post_id, 'large')
        : null;
}

function bjdc_schema_business($post_id) {
    $latitude = get_post_meta($post_id, '_bjdc_latitude', true);
    $longitude = get_post_meta($post_id, '_bjdc_longitude', true);
    $has_geo = is_numeric($latitude) && is_numeric($longitude);

    $address = get_post_meta($post_id, '_bjdc_address', true);
    $website = get_post_meta($post_id, '_bjdc_website', true);

    bjdc_schema_output([
        '@context' => 'https://schema.org',
        '@type' => 'LocalBusiness',
        'name' => get_the_title($post_id),
        'description' => wp_strip_all_tags(get_the_excerpt($post_id)),
        'url' => get_permalink($post_id),
        'image' => bjdc_schema_image($post_id),
        'telephone' => get_post_meta($post_id, '_bjdc_phone', true),
        'address' => $address ? [
            '@type' => 'PostalAddress',
            'streetAddress' => $address,
            'addressCountry' => 'MY',
        ] : null,
        'geo' => $has_geo ? [
            '@type' => 'GeoCoordinates',
            'latitude' => (float) $latitude,
            'longitude' => (float) $longitude,
        ] : null,
        'openingHours' => get_post_meta($post_id, '_bjdc_opening_hours', true),
        'sameAs' => $website ? [esc_url_raw($website)] : null,
    ]);
}

function bjdc_schema_event($post_id) {
    $start = get_post_meta($post_id, '_bjdc_event_start', true);
    $end = get_post_meta($post_id, '_bjdc_event_end', true);
    $location = get_post_meta($post_id, '_bjdc_event_location', true);

    bjdc_schema_output([
        '@context' => 'https://schema.org',
        '@type' => 'Event',
        'name' => get_the_title($post_id),
        'description' => wp_strip_all_tags(get_the_excerpt($post_id)),
        'url' => get_permalink($post_id),
        'image' => bjdc_schema_image($post_id),
        'startDate' => bjdc_schema_datetime($start),
        'endDate' => bjdc_schema_datetime($end),
        'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
        'eventStatus' => 'https://schema.org/EventScheduled',
        'location' => $location ? [
            '@type' => 'Place',
            'name' => $location,
            'address' => [
                '@type' => 'PostalAddress',
                'addressLocality' => 'Bukit Jelutong',
                'addressRegion' => 'Selangor',
                'addressCountry' => 'MY',
            ],
        ] : null,
        'organizer' => [
            '@type' => 'Organization',
            'name' => bjdc_schema_site_name(),
            'url' => home_url('/'),
        ],
    ]);
}

function bjdc_schema_offer($post_id) {
    $start = get_post_meta($post_id, '_bjdc_offer_start', true);
    $end = get_post_meta($post_id, '_bjdc_offer_end', true);
    $business = function_exists('bjdc_get_offer_business') ? bjdc_get_offer_business($post_id) : null;

    bjdc_schema_output([
        '@context' => 'https://schema.org',
        '@type' => 'Offer',
        'name' => get_the_title($post_id),
        'description' => wp_strip_all_tags(get_the_excerpt($post_id)),
        'url' => get_permalink($post_id),
        'image' => bjdc_schema_image($post_id),
        'validFrom' => bjdc_schema_datetime($start),
        'validThrough' => bjdc_schema_datetime($end),
        'availability' => 'https://schema.org/InStock',
        'seller' => $business ? [
            '@type' => 'LocalBusiness',
            'name' => get_the_title($business),
            'url' => get_permalink($business),
        ] : null,
    ]);
}
