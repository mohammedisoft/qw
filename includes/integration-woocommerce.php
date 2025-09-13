<?php
/**
 * File: dashboard-qahwtea/includes/integration-woocommerce.php
 *
 * Handles all major integrations with WooCommerce, including cart validation,
 * passing subscription data to order items, and capturing the payment token.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Handles adding subscription plan data to the cart item.
 * This is the single, authoritative function for this filter.
 * It handles data from both POST (standard add to cart) and GET (URL redirect).
 *
 * @param array $cart_item_data The session data for the cart item.
 * @param int $product_id The ID of the product being added.
 * @return array Modified cart item data.
 */
function dq_add_subscription_plan_to_cart_item( $cart_item_data, $product_id ) {
    $plan_id = 0;

    // Check for plan ID from the AJAX redirect (GET request)
    if ( isset( $_GET['dq_subscription_plan'] ) ) {
        $plan_id = absint( $_GET['dq_subscription_plan'] );
    } 
    // Check for plan ID from a standard product page form (POST request)
    elseif ( isset( $_POST['dq_subscription_plan'] ) ) {
        $plan_id = absint( $_POST['dq_subscription_plan'] );
    }

    if ( $plan_id > 0 ) {
        $cart_item_data['dq_subscription_plan'] = $plan_id;
        // Add a unique key to prevent merging of items with different plans
        $cart_item_data['unique_key'] = md5( microtime() . rand() );
    }
    
    return $cart_item_data;
}
add_filter( 'woocommerce_add_cart_item_data', 'dq_add_subscription_plan_to_cart_item', 20, 2 );

/**
 * Saves the subscription plan ID and title to the order item meta.
 * This runs when an order is created from the cart.
 *
 * @param WC_Order_Item_Product $item The order item object.
 * @param string $cart_item_key The key of the item in the cart.
 * @param array $values The cart item's data.
 * @param WC_Order $order The order object.
 */
function dq_save_subscription_meta_to_order_item( $item, $cart_item_key, $values, $order ) {
    if ( isset( $values['dq_subscription_plan'] ) ) {
        $subscription_plan_id = absint( $values['dq_subscription_plan'] );
        $subscription_plan_title = get_the_title( $subscription_plan_id );
        
        // Save for display purposes
        $item->add_meta_data( 'Subscription Plan', $subscription_plan_title, true );
        // Save the ID for our internal logic
        $item->add_meta_data( 'dq_subscription_plan_id', $subscription_plan_id, true );
    }
}
add_action( 'woocommerce_checkout_create_order_line_item', 'dq_save_subscription_meta_to_order_item', 10, 4 );

/**
 * CRITICAL: Capture the Clover source token during checkout and save it to the order meta.
 * This allows us to use the token for subscription creation after the initial payment.
 * This hook runs before the payment gateway processes the payment.
 *
 * @param int $order_id The ID of the order being created.
 */
function dq_save_clover_token_to_order_meta( $order_id ) {
    // The token is sent by the "Clover Payments for WooCommerce" JavaScript
    if ( isset( $_POST['clover_token'] ) && ! empty( $_POST['clover_token'] ) ) {
        $token = sanitize_text_field( $_POST['clover_token'] );
        
        // Save the token to the order's metadata. We will retrieve it later.
        $order = wc_get_order( $order_id );
        if ($order) {
            $order->update_meta_data( '_clover_source_token', $token );
            $order->save();
        }
    }
}
// This hook is more reliable than 'update_order_meta' for this purpose.
add_action( 'woocommerce_checkout_order_processed', 'dq_save_clover_token_to_order_meta', 10, 1 );

/**
 * Helper function to clear the cart when our custom 'clear-cart' parameter is in the URL.
 */
function dq_handle_add_to_cart_from_url() {
    if ( isset($_GET['clear-cart']) && $_GET['clear-cart'] === 'true' && !is_admin() ) {
        WC()->cart->empty_cart();
    }
}
add_action('init', 'dq_handle_add_to_cart_from_url');


/**
 * Ensure cart contains either subscription products or regular products, but not both.
 * This function is hooked into 'woocommerce_add_to_cart' and runs after an item is added.
 *
 * @param string $cart_item_key The hash key for the item just added to the cart.
 */
function dq_validate_cart_for_mixed_products( $cart_item_key ) {
    $added_item = WC()->cart->get_cart_item( $cart_item_key );

    if (!$added_item) return;

    $is_added_item_subscription = isset( $added_item['dq_subscription_plan'] );
    $items_removed = false;

    if ( $is_added_item_subscription ) {
        foreach ( WC()->cart->get_cart() as $key => $item ) {
            if ( $key === $cart_item_key ) continue;
            if ( ! isset( $item['dq_subscription_plan'] ) ) {
                WC()->cart->remove_cart_item( $key );
                $items_removed = true;
            }
        }
        if ( $items_removed ) {
            wc_add_notice( __( 'Your subscription has been added. Regular products were removed from your cart as they cannot be purchased with a subscription.', 'dashboard-qahwtea' ), 'notice' );
        }
    } else {
        foreach ( WC()->cart->get_cart() as $key => $item ) {
            if ( $key === $cart_item_key ) continue;
            if ( isset( $item['dq_subscription_plan'] ) ) {
                WC()->cart->remove_cart_item( $cart_item_key );
                wc_add_notice( __( 'This product cannot be added to your cart because it already contains a subscription. Subscriptions must be purchased separately.', 'dashboard-qahwtea' ), 'error' );
                return;
            }
        }
    }
}
add_action( 'woocommerce_add_to_cart', 'dq_validate_cart_for_mixed_products', 20, 1 );