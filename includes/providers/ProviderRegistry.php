<?php
namespace DQ\Providers;

use DQ\Providers\ProviderInterface;
use DQ\Providers\CloverProvider;
use WP_Error;

class ProviderRegistry {
    /**
     * Returns an instance of the currently active payment provider.
     * It dynamically reads the settings from the selected gateway's options in the database.
     *
     * @return ProviderInterface|WP_Error
     */
    public static function active() {
        $active_provider_id = get_option('dq_active_provider', 'clover_payments');

        switch ($active_provider_id) {
            case 'clover_payments':
                // Get all settings from the original "Clover Payments for WooCommerce" plugin
                $clover_settings = get_option('woocommerce_clover_payments_settings');

                if (empty($clover_settings)) {
                    return new WP_Error('provider_error', 'Clover Payments settings are not configured.');
                }

                // Check if the environment is sandbox or production to use the correct keys
                $is_sandbox = isset($clover_settings['environment']) && $clover_settings['environment'] === 'sandbox';

                // Assign keys based on the environment
                $config = [
                    'private_token'   => $is_sandbox ? ($clover_settings['test_private_key'] ?? '') : ($clover_settings['private_key'] ?? ''),
                    'public_token'    => $is_sandbox ? ($clover_settings['test_publishable_key'] ?? '') : ($clover_settings['publishable_key'] ?? ''),
                    'rec_merchant_id' => $is_sandbox ? ($clover_settings['test_merchant_id'] ?? '') : ($clover_settings['merchant_id'] ?? ''),
                    // These URLs are standard for Clover and usually don't need to be in settings, but we provide a fallback
                    'rec_base'        => 'https://' . ($is_sandbox ? 'sandbox.dev.clover.com' : 'www.clover.com'),
                    'ecom_base'       => 'https://' . ($is_sandbox ? 'scl-sandbox.dev.clover.com' : 'scl.clover.com'),
                    'currency'        => get_option('woocommerce_currency', 'USD'),
                ];
                
                // Validate that essential keys are not empty
                if (empty($config['private_token']) || empty($config['public_token']) || empty($config['rec_merchant_id'])) {
                    return new WP_Error('provider_error', 'Clover Payments API credentials are not fully configured in WooCommerce settings.');
                }

                return new CloverProvider($config);

            default:
                return new WP_Error('provider_error', 'No active and supported subscription provider is selected.');
        }
    }
}