<?php
if (!defined('ABSPATH')) exit;

// Somewhere appropriate in your frontend (single product / checkout)
function dq_render_subscription_ui($plan_key,$amount_cents,$interval='MONTH',$interval_count=1){
    $active = get_option('dq_active_provider','clover');
    if ($active !== 'clover') {
        echo '<em>Provider UI not implemented yet.</em>';
        return;
    }

    // Use a robust path to enqueue the JS from /assets/js/
    wp_enqueue_script(
        'dq-provider-js',
        plugin_dir_url( dirname( __FILE__ ) ) . 'assets/js/dq-checkout-provider.js',
        array(),
        '1.0',
        true
    );
    ?>
    <div data-dq-subscribe
         data-plan-key="<?php echo esc_attr($plan_key); ?>"
         data-amount-cents="<?php echo esc_attr($amount_cents); ?>"
         data-interval="<?php echo esc_attr($interval); ?>"
         data-interval-count="<?php echo esc_attr($interval_count); ?>">
      <div id="dq-clover-card"></div>
      <button id="dqSubBtn"><?php esc_html_e('Subscribe Now','dq'); ?></button>
      <script src="https://checkout.sandbox.dev.clover.com/sdk.js"></script>
      <script>
        // Pass minimal, non-sensitive config to the browser
        window.DQ_PROVIDER      = 'clover';
        window.DQ_CLOVER_PUBLIC = <?php echo json_encode(get_option('dq_clover_public_token','')); ?>;
        window.DQ_SUB_ENDPOINT  = <?php echo json_encode( esc_url_raw( rest_url('dq/v1/provider/subscribe') ) ); ?>;
      </script>
    </div>
    <?php
}


// Simple shortcode wrapper
add_shortcode('dq_subscription_ui', function($atts){
  $a = shortcode_atts(array(
    'plan_key' => 'gold-monthly',
    'amount_cents' => '4999',
    'interval' => 'MONTH',
    'interval_count' => '1',
  ), $atts);
  ob_start();
  dq_render_subscription_ui($a['plan_key'], (int)$a['amount_cents'], $a['interval'], (int)$a['interval_count']);
  return ob_get_clean();
});

