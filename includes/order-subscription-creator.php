<?php
/**
 * File: dashboard-qahwtea/includes/order-subscription-creator.php
 *
 * Creates a user subscription record in WordPress and a real subscription in Clover
 * after an order is successfully completed.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use DQ\Providers\ProviderRegistry;

/**
 * Triggered when an order status changes. We check if it's changing to 'completed'.
 *
 * @param int $order_id The ID of the order.
 * @param string $from_status The old status.
 * @param string $to_status The new status.
 * @param WC_Order $order The order object.
 */
function dq_trigger_external_subscription_creation( $order_id, $from_status, $to_status, $order ) {
    // We only want to run this when the order is marked as completed
    if ( $to_status !== 'completed' ) {
        return;
    }
    
    // Check if we already processed this order to avoid duplicates
    if ( $order->get_meta('_dq_subscription_processed') ) {
        return;
    }

    dq_create_user_subscription_externally( $order );
}
add_action( 'woocommerce_order_status_changed', 'dq_trigger_external_subscription_creation', 10, 4 );


/**
 * Processes the order to find subscription items and create them with the payment provider.
 *
 * @param WC_Order $order The order object.
 */
function dq_create_user_subscription_externally( $order ) {
    
    $token = $order->get_meta( '_clover_source_token' );
    $user_id = $order->get_user_id();

    if ( empty( $token ) ) {
        $order->add_order_note('Subscription creation failed: Clover payment token was not found in the order meta.');
        return;
    }

    if ( ! $user_id ) {
        $order->add_order_note('Subscription creation failed: Order was not placed by a logged-in user.');
        return;
    }

    foreach ( $order->get_items() as $item_id => $item ) {
        $subscription_plan_id = $item->get_meta( 'dq_subscription_plan_id', true );

        if ( $subscription_plan_id ) {
            try {
                $provider = ProviderRegistry::active();

                if ( is_wp_error( $provider ) ) {
                    throw new Exception( $provider->get_error_message() );
                }

                $plan_duration = get_post_meta($subscription_plan_id, 'dq_subscription_duration', true);
                $product_price = $item->get_subtotal();
                
                $interval_map = ['daily' => 'DAY', 'weekly' => 'WEEK', 'monthly' => 'MONTH'];
                $interval = $interval_map[$plan_duration] ?? 'MONTH';
                $amount_cents = round($product_price * 100);
                $plan_key = "prod-{$item->get_product_id()}-plan-{$subscription_plan_id}-v2";

                $plan = $provider->createPlan($plan_key, $amount_cents, $interval, 1, $order->get_currency());
                if (!empty($plan['error'])) throw new Exception('Clover Plan Error: ' . $plan['error']);
                
                $customer = $provider->createCustomerWithSource($user_id, $token);
                if (!empty($customer['error'])) throw new Exception('Clover Customer Error: ' . $customer['error']);
                
                $subscription = $provider->createSubscription($plan['id'], $customer['id']);
                if (!empty($subscription['error'])) throw new Exception('Clover Subscription Error: ' . $subscription['error']);

                $local_sub_id = wp_insert_post([
                    'post_type'   => 'dq_user_subscription',
                    'post_title'  => 'Subscription for Order ' . $order->get_id(),
                    'post_status' => 'publish',
                    'post_author' => $user_id,
                ]);

                if ( ! is_wp_error( $local_sub_id ) ) {
                    update_post_meta( $local_sub_id, 'order_id', $order->get_id() );
                    update_post_meta( $local_sub_id, 'order_item_id', $item_id );
                    update_post_meta( $local_sub_id, 'product_id', $item->get_product_id() );
                    update_post_meta( $local_sub_id, 'subscription_plan_id', $subscription_plan_id );
                    update_post_meta( $local_sub_id, 'subscription_status', 'active' );
                    
                    update_post_meta( $local_sub_id, '_provider', 'clover_payments' );
                    update_post_meta( $local_sub_id, '_provider_plan_id', $plan['id'] );
                    update_post_meta( $local_sub_id, '_provider_customer_id', $customer['id'] );
                    update_post_meta( $local_sub_id, '_provider_subscription_id', $subscription['id'] );

                    $order->add_order_note('Successfully created Clover subscription (' . $subscription['id'] . ') linked to local subscription ' . $local_sub_id . '.');
                }
                
            } catch (Exception $e) {
                $order->add_order_note('<strong>CRITICAL ERROR creating subscription:</strong> ' . $e->getMessage());
            }
        }
    }
    
    // Mark the order as processed so we don't try again
    $order->update_meta_data('_dq_subscription_processed', true);
    $order->save();
}