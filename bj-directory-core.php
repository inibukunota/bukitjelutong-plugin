<?php
/**
 * Plugin Name: BJ Directory Core
 * Description: Core content model and relationships for Bukit Jelutong Digital Community.
 * Version: 0.2.2
 */

defined('ABSPATH') || exit;

define('BJDC_VERSION', '0.2.2');
define('BJDC_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('BJDC_PLUGIN_URL', plugin_dir_url(__FILE__));

require_once BJDC_PLUGIN_DIR . 'includes/post-types.php';
require_once BJDC_PLUGIN_DIR . 'includes/taxonomies.php';
require_once BJDC_PLUGIN_DIR . 'includes/meta.php';
require_once BJDC_PLUGIN_DIR . 'includes/relationships.php';
require_once BJDC_PLUGIN_DIR . 'includes/schema.php';
require_once BJDC_PLUGIN_DIR . 'includes/open-graph.php';

register_activation_hook(__FILE__, 'bjdc_activate');
register_deactivation_hook(__FILE__, 'bjdc_deactivate');

function bjdc_activate() {
    bjdc_register_post_types();
    bjdc_register_taxonomies();
    bjdc_seed_taxonomy_terms();
    flush_rewrite_rules();
}

function bjdc_deactivate() {
    flush_rewrite_rules();
}
