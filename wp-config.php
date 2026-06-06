<?php

define('WP_CONTENT_DIR', '/var/www/wp-content');
define('DB_DIR', '/var/www/database/');
define('WP_AUTO_UPDATE_CORE', false);

// Hardcode the URLs so the admin dashboard doesn't redirect to Astro
define('WP_HOME', 'http://localhost:8123');
define('WP_SITEURL', 'http://localhost:8123');

// Required for WPGraphQL JWT Authentication plugin
define('GRAPHQL_JWT_AUTH_SECRET_KEY', 'some-random-super-secret-key-12345!@#');

// Prevent WP-CLI / core update errors since we use SQLite instead of MySQL
define('DB_NAME', 'sqlite');
define('DB_USER', 'root');
define('DB_PASSWORD', '');
define('DB_HOST', 'localhost');

$table_prefix  = getenv('TABLE_PREFIX') ?: 'wp_';

foreach ($_ENV as $key => $value) {
    $capitalized = strtoupper($key);
    if (!defined($capitalized)) {
        // Convert string boolean values to actual booleans
        if (in_array($value, ['true', 'false'])) {
            $value = filter_var($value, FILTER_VALIDATE_BOOLEAN);
        }

        define($capitalized, $value);
    }
}

if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__FILE__) . '/');
}

require_once(ABSPATH . 'wp-secrets.php');
require_once(ABSPATH . 'wp-settings.php');
