<?php
/*
Plugin Name: Headless CORS
Description: Allows cross-origin requests from the Astro frontend.
Author: Gemini
Version: 1.0
*/

add_action( 'init', function() {
    // In production, you would restrict this to your specific frontend URL
    header("Access-Control-Allow-Origin: *");
    header("Access-Control-Allow-Methods: POST, GET, OPTIONS, PUT, DELETE");
    header("Access-Control-Allow-Headers: Origin, Content-Type, Accept, Authorization, X-Requested-With");
    
    if ( 'OPTIONS' == $_SERVER['REQUEST_METHOD'] ) {
        status_header(200);
        exit();
    }
} );
