<?php
/*
Plugin Name: Headless Routing
Description: Updates WordPress permalinks and preview links to point to the headless Astro frontend.
Author: Gemini
Version: 1.1
*/

define( 'HEADLESS_FRONTEND_URL', 'http://localhost:4321' );

/**
 * Filter all permalinks to point to the headless frontend.
 */
function headless_replace_permalink( $url ) {
    // Do not modify URLs when WPGraphQL is compiling its response
    if ( defined( 'GRAPHQL_HTTP_REQUEST' ) && GRAPHQL_HTTP_REQUEST ) {
        return $url;
    }
    if ( function_exists( 'is_graphql_http_request' ) && is_graphql_http_request() ) {
        return $url;
    }
    
    $home_url = home_url();
    if ( strpos( $url, $home_url ) === 0 ) {
        return str_replace( $home_url, HEADLESS_FRONTEND_URL, $url );
    }
    return $url;
}

add_filter( 'post_link', 'headless_replace_permalink', 99, 1 );
add_filter( 'page_link', 'headless_replace_permalink', 99, 1 );
add_filter( 'post_type_link', 'headless_replace_permalink', 99, 1 );
add_filter( 'attachment_link', 'headless_replace_permalink', 99, 1 );

/**
 * Filter the preview link to point to the headless frontend.
 */
function headless_replace_preview_link( $link, $post ) {
    if ( ! $post ) {
        return $link;
    }
    return trailingslashit( HEADLESS_FRONTEND_URL ) . 'preview?id=' . $post->ID;
}
add_filter( 'preview_post_link', 'headless_replace_preview_link', 99, 2 );

/**
 * Gutenberg relies heavily on the REST API. We must ensure the `link` property
 * in the REST API response is also updated, otherwise the editor UI will still
 * show the default WordPress URL.
 */
function headless_rest_prepare_post( $response, $post, $request ) {
    if ( isset( $response->data['link'] ) ) {
        // If it's a draft being previewed, we want to show the preview link
        if ( 'draft' === $post->post_status || 'auto-draft' === $post->post_status ) {
            $response->data['link'] = headless_replace_preview_link( $response->data['link'], $post );
        } else {
            $response->data['link'] = headless_replace_permalink( $response->data['link'] );
        }
    }
    return $response;
}
add_filter( 'rest_prepare_post', 'headless_rest_prepare_post', 99, 3 );
add_filter( 'rest_prepare_page', 'headless_rest_prepare_post', 99, 3 );
