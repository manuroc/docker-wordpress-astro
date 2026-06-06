<?php
add_action('after_setup_theme', function() {
    // Register a primary navigation menu so WPGraphQL can expose it
    register_nav_menus([
        'primary' => 'Primary Menu'
    ]);
    
    // Ensure featured images and title tags are supported by WPGraphQL
    add_theme_support('post-thumbnails');
    add_theme_support('title-tag'); 
});
