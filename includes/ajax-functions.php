<?php
// File: dashboard-qahwtea/includes/ajax-functions.php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Fetch Products by Subscription Category (AJAX).
 */
function dq_get_products() {
    if ( isset( $_POST['category'] ) ) {
        $category_slug = sanitize_text_field( $_POST['category'] );

        $args = array(
            'post_type'      => 'product',
            'posts_per_page' => -1,
            'tax_query'      => array(
                array(
                    'taxonomy' => 'subscription_category',
                    'field'    => 'slug',
                    'terms'    => $category_slug,
                ),
            ),
        );
        $products = new WP_Query( $args );

        if ( $products->have_posts() ) {
            while ( $products->have_posts() ) {
                $products->the_post();
                $product_id = get_the_ID();
                $thumbnail = get_the_post_thumbnail_url( $product_id, 'medium' );
                echo '<div class="dq-product-item" onclick="fetchSubscriptions(' . esc_attr( $product_id ) . ')">
                        <img src="' . esc_url( $thumbnail ) . '" alt="' . get_the_title() . '">
                        <p>' . get_the_title() . '</p>
                    </div>';
            }
        } else {
            echo '<p>No products found.</p>';
        }
        wp_reset_postdata();
    }
    wp_die();
}
add_action( 'wp_ajax_dq_get_products', 'dq_get_products' );
add_action( 'wp_ajax_nopriv_dq_get_products', 'dq_get_products' );

/**
 * Fetch Subscriptions by Product (AJAX).
 */
function dq_get_subscriptions() {
    if ( isset( $_POST['product_id'] ) ) {
        $product_id = absint( $_POST['product_id'] );
        $subs = get_post_meta( $product_id, 'dq_product_subscriptions', true );

        if ( is_array( $subs ) && ! empty( $subs ) ) {
            // Wrap the output in a container that can inherit parent styles.
            echo '<div class="dq-subscription-content">';
            echo '<h3>Choose a Subscription Plan for ' . esc_html( get_the_title( $product_id ) ) . '</h3>';
            echo '<form method="post" action="' . esc_url( wc_get_cart_url() ) . '">';
            echo '<input type="hidden" name="add-to-cart" value="' . esc_attr( $product_id ) . '">';
            foreach ( $subs as $sub_id ) {
                echo '<label><input type="radio" name="dq_subscription_plan" value="' . esc_attr( $sub_id ) . '"> ' . esc_html( get_the_title( $sub_id ) ) . '</label>';
            }
            echo '<p><input type="submit" value="Subscribe"></p>';
            echo '</form>';
            echo '</div>';
        } else {
            echo '<p>No subscription plans available for this product.</p>';
        }
    }
    wp_die();
}
add_action( 'wp_ajax_dq_get_subscriptions', 'dq_get_subscriptions' );
add_action( 'wp_ajax_nopriv_dq_get_subscriptions', 'dq_get_subscriptions' );






function dq_save_cropped_banner_image() {
    // Check user capabilities.
    if ( ! current_user_can( 'upload_files' ) ) {
        wp_send_json_error( 'Permission denied.' );
    }
    // Check if image data is provided.
    if ( ! isset( $_POST['image_data'] ) ) {
        wp_send_json_error( 'No image data provided.' );
    }
    $image_data = $_POST['image_data'];

    // Validate and decode the image data.
    if ( preg_match( '/^data:image\/(\w+);base64,/', $image_data, $type ) ) {
        $image_data = substr( $image_data, strpos( $image_data, ',' ) + 1 );
        $image_data = base64_decode( $image_data );
        if ( $image_data === false ) {
            wp_send_json_error( 'Base64 decode failed.' );
        }
        $extension = strtolower( $type[1] );
        if ( ! in_array( $extension, array( 'jpg', 'jpeg', 'png', 'gif' ) ) ) {
            wp_send_json_error( 'Invalid image type.' );
        }
    } else {
        wp_send_json_error( 'Invalid image data.' );
    }

    // Save the image to the WordPress uploads directory.
    $upload = wp_upload_bits( "cropped_banner_" . time() . ".{$extension}", null, $image_data );
    if ( $upload['error'] ) {
        wp_send_json_error( $upload['error'] );
    }

    // Insert the image into the WordPress media library.
    $wp_filetype = wp_check_filetype( $upload['file'], null );
    $attachment = array(
        'post_mime_type' => $wp_filetype['type'],
        'post_title'     => sanitize_file_name( basename( $upload['file'] ) ),
        'post_content'   => '',
        'post_status'    => 'inherit'
    );
    $attach_id = wp_insert_attachment( $attachment, $upload['file'] );
    require_once( ABSPATH . 'wp-admin/includes/image.php' );
    $attach_data = wp_generate_attachment_metadata( $attach_id, $upload['file'] );
    wp_update_attachment_metadata( $attach_id, $attach_data );

    // Return the URL of the uploaded image.
    wp_send_json_success( array( 'url' => $upload['url'] ) );
}
add_action( 'wp_ajax_dq_save_cropped_banner_image', 'dq_save_cropped_banner_image' );