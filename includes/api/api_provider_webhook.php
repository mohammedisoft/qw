<?php
/**
 * Webhook receiver: normalize provider event and update local subscription.
 */
namespace DQ\API;
use DQ\Providers\ProviderRegistry;

if (!defined('ABSPATH')) exit;

add_action('rest_api_init', function(){
    register_rest_route('dq/v1','/provider/webhook', [
        'methods'  => 'POST',
        'callback' => __NAMESPACE__ . '\\handle_webhook',
        'permission_callback' => '__return_true'
    ]);
});

function handle_webhook(\WP_REST_Request $req){
    $payload = json_decode($req->get_body(), true);
    $headers = [];
    foreach ($req->get_headers() as $k=>$v) $headers[$k]=implode(',',$v);

    $provider = ProviderRegistry::active();
    $event = $provider->parseWebhook($payload, $headers);

    if (!empty($event['subscription_id'])) {
        $q = new \WP_Query([
            'post_type'      => 'dq_user_subscription',
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'meta_key'       => '_provider_subscription_id',
            'meta_value'     => $event['subscription_id'],
        ]);
        if ($q->have_posts()) {
            $pid = $q->posts[0];
            if (!empty($event['status'])) update_post_meta($pid, '_provider_status', sanitize_text_field($event['status']));
            if (!empty($event['last_payment_id'])) update_post_meta($pid, '_provider_last_payment_id', sanitize_text_field($event['last_payment_id']));
            // mirror to your legacy meta if you want:
            if (!empty($event['status'])) update_post_meta($pid, 'subscription_status', sanitize_text_field($event['status']));
        }
    }
    return ['ok'=>true];
}
