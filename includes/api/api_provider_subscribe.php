<?php
/**
 * REST API endpoint to handle a subscription request.
 * It creates an external plan, customer, and subscription at the active provider using a token.
 * It stores only provider identifiers in WordPress, ensuring no raw card data touches the server.
 */
namespace DQ\API;
use DQ\Providers\ProviderRegistry;
use WP_Error;
use WP_REST_Request;

if (!defined('ABSPATH')) exit;

add_action('rest_api_init', function(){
    register_rest_route('dq/v1','/provider/subscribe', [
        'methods'  => 'POST',
        'callback' => __NAMESPACE__ . '\\handle_subscribe',
        'permission_callback' => 'is_user_logged_in' // Ensure only logged-in users can subscribe
    ]);
});

/**
 * Handles the subscription request from the frontend.
 *
 * @param WP_REST_Request $req The REST request object.
 * @return array|WP_Error
 */
function handle_subscribe(WP_REST_Request $req){
    $params = $req->get_json_params();
    
    // Sanitize and validate input parameters
    $planKey  = sanitize_text_field($params['plan_key'] ?? '');
    $amount   = intval($params['amount_cents'] ?? 0);
    $interval = sanitize_text_field($params['interval'] ?? 'MONTH');
    $count    = intval($params['interval_count'] ?? 1);
    $token    = sanitize_text_field($params['source'] ?? ''); // This is the card token from Clover.js
    $uid      = get_current_user_id();

    // Basic validation
    if (!$uid) {
        return new WP_Error('dq_auth', 'User not logged in.', ['status' => 401]);
    }
    if (empty($planKey) || $amount <= 0 || empty($token)) {
        return new WP_Error('dq_bad_request', 'Missing required fields (plan_key, amount_cents, source).', ['status' => 400]);
    }

    try {
        $provider = ProviderRegistry::active();

        // Step 1: Create or verify the payment plan on Clover.
        // The implementation caches the plan ID in options to avoid creating duplicate plans.
        $plan = $provider->createPlan($planKey, $amount, $interval, $count, get_woocommerce_currency());
        if (!empty($plan['error'])) {
            return new WP_Error('dq_plan_error', $plan['error'], ['status' => 500]);
        }
        $planId = $plan['id'];

        // Step 2: Create a customer profile on Clover with the tokenized card as the payment source.
        $customer = $provider->createCustomerWithSource($uid, $token);
        if (!empty($customer['error'])) {
            return new WP_Error('dq_customer_error', $customer['error'], ['status' => 500]);
        }
        $customerId = $customer['id'];

        // Step 3: Create the actual subscription, linking the customer to the plan.
        $subscription = $provider->createSubscription($planId, $customerId, []);
        if (!empty($subscription['error'])) {
            return new WP_Error('dq_subscription_error', $subscription['error'], ['status' => 500]);
        }

        // Step 4: Save the subscription details locally in the 'dq_user_subscription' CPT.
        // This links the WordPress user to the Clover subscription.
        $post_id = wp_insert_post([
            'post_type'   => 'dq_user_subscription',
            'post_status' => 'publish',
            'post_title'  => 'Clover Subscription - ' . ($subscription['id'] ?? 'ID_UNKNOWN'),
            'post_author' => $uid,
        ]);

        if (is_wp_error($post_id)) {
             // If local save fails, we should ideally log this and maybe even try to cancel the Clover subscription.
             error_log('Failed to create local user subscription post for Clover ID: ' . $subscription['id']);
             return new WP_Error('dq_local_save_error', 'Subscription created externally but failed to save locally.', ['status' => 500]);
        }
        
        // Store the provider and its IDs in post meta for future reference (e.g., for cancellations, webhooks).
        update_post_meta($post_id, '_provider', get_option('dq_active_provider', 'clover'));
        update_post_meta($post_id, '_provider_plan_id', $planId);
        update_post_meta($post_id, '_provider_customer_id', $customerId);
        update_post_meta($post_id, '_provider_subscription_id', $subscription['id'] ?? '');
        
        // Update the local status based on the response from Clover.
        $status = !empty($subscription['active']) ? 'active' : 'pending';
        update_post_meta($post_id, 'subscription_status', $status);
        update_post_meta($post_id, '_provider_status', $status);
        

        return [
            'ok' => true, 
            'subscription' => $subscription, 
            'wp_subscription_id' => $post_id
        ];

    } catch (Exception $e) {
        return new WP_Error('dq_provider_exception', $e->getMessage(), ['status' => 500]);
    }
}