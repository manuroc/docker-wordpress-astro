<?php
/*
Plugin Name: Force WPGraphQL
Description: Automatically loads WPGraphQL, making the headless API available out of the box without manual activation.
Author: Gemini
Version: 1.1
*/

// Prevent loading before WordPress is fully installed to avoid DB errors
if (defined('WP_SETUP_CONFIG') || defined('WP_INSTALLING')) {
    return;
}

$wpgraphql_path = WP_CONTENT_DIR . '/plugins/wp-graphql/wp-graphql.php';
if (file_exists($wpgraphql_path)) {
    require_once $wpgraphql_path;
}
