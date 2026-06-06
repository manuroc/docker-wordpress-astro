<?php
/*
Plugin Name: Headless Debloat (Aggressive)
Description: Strips out frontend WordPress bloat (emojis, XML-RPC, RSS, oEmbeds, block CSS) for a pure headless experience.
Author: Gemini
Version: 1.1
*/

// ==============================================================================
// 1. Disable Emojis
// ==============================================================================
remove_action('wp_head', 'print_emoji_detection_script', 7);
remove_action('wp_print_styles', 'print_emoji_styles');
remove_action('admin_print_scripts', 'print_emoji_detection_script');
remove_action('admin_print_styles', 'print_emoji_styles');
remove_filter('the_content_feed', 'wp_staticize_emoji');
remove_filter('comment_text_rss', 'wp_staticize_emoji');
remove_filter('wp_mail', 'wp_staticize_emoji_for_email');

add_filter('tiny_mce_plugins', function($plugins) {
    return is_array($plugins) ? array_diff($plugins, array('wpemoji')) : array();
});

add_filter('wp_resource_hints', function($urls, $relation_type) {
    if ('dns-prefetch' === $relation_type) {
        $urls = array_filter($urls, function($url) {
            return strpos($url, 's.w.org/images/core/emoji') === false;
        });
    }
    return $urls;
}, 10, 2);

// ==============================================================================
// 2. Disable XML-RPC completely
// ==============================================================================
add_filter('xmlrpc_enabled', '__return_false');
add_filter('pings_open', '__return_false', 10, 2);

// ==============================================================================
// 3. Disable RSS Feeds
// ==============================================================================
function headless_disable_feeds() {
    wp_die('No feeds available, please visit our <a href="' . get_bloginfo('url') . '">homepage</a>!');
}
add_action('do_feed', 'headless_disable_feeds', 1);
add_action('do_feed_rdf', 'headless_disable_feeds', 1);
add_action('do_feed_rss', 'headless_disable_feeds', 1);
add_action('do_feed_rss2', 'headless_disable_feeds', 1);
add_action('do_feed_atom', 'headless_disable_feeds', 1);
add_action('do_feed_rss2_comments', 'headless_disable_feeds', 1);
add_action('do_feed_atom_comments', 'headless_disable_feeds', 1);
remove_action('wp_head', 'feed_links_extra', 3);
remove_action('wp_head', 'feed_links', 2);

// ==============================================================================
// 4. Clean up <head> (even though we redirect, this cleans up API responses too)
// ==============================================================================
remove_action('wp_head', 'wp_generator'); // Remove WP version
remove_action('wp_head', 'rsd_link');     // Remove RSD link
remove_action('wp_head', 'wlwmanifest_link'); // Remove WLW manifest
remove_action('wp_head', 'wp_shortlink_wp_head', 10, 0); // Remove shortlink
remove_action('wp_head', 'rest_output_link_wp_head', 10); // Remove REST API link
remove_action('template_redirect', 'rest_output_link_header', 11, 0); // Remove REST API header

// ==============================================================================
// 5. Disable oEmbeds
// ==============================================================================
remove_action('wp_head', 'wp_oembed_add_discovery_links', 10);
remove_action('wp_head', 'wp_oembed_add_host_js');
remove_action('rest_api_init', 'wp_oembed_register_route');
add_filter('embed_oembed_discover', '__return_false');
remove_filter('oembed_dataparse', 'wp_filter_oembed_result', 10);

// ==============================================================================
// 6. Disable Gutenberg/Block Frontend Assets
// ==============================================================================
add_action('wp_enqueue_scripts', function() {
    wp_dequeue_style('wp-block-library');
    wp_dequeue_style('wp-block-library-theme');
    wp_dequeue_style('wc-blocks-style'); // WooCommerce block CSS (just in case)
    wp_dequeue_style('global-styles'); // Theme.json global styles
}, 100);

// ==============================================================================
// 7. Disable Dashicons on Frontend (if not logged in)
// ==============================================================================
add_action('wp_enqueue_scripts', function() {
    if (!is_user_logged_in()) {
        wp_deregister_style('dashicons');
    }
}, 100);
