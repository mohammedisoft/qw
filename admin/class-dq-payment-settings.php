<?php
/**
 * File: admin/class-dq-payment-settings.php
 *
 * Creates the admin page for payment provider settings.
 * Allows selecting the default provider for subscriptions and shows the status of its configuration.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class DQ_Payment_Settings {

    public function __construct() {
        add_action( 'admin_menu', array( $this, 'add_settings_page' ), 20 );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
    }

    public function add_settings_page() {
        add_submenu_page(
            'dashboard-qahwtea',
            __( 'Payment Settings', 'dashboard-qahwtea' ),
            __( 'Payment Settings', 'dashboard-qahwtea' ),
            'manage_options',
            'dq-payment-settings',
            array( $this, 'render_settings_page' )
        );
    }

    public function register_settings() {
        register_setting( 'dq-payment-settings-group', 'dq_active_provider' );

        add_settings_section(
            'dq_provider_selection_section',
            __( 'Subscription Payment Provider', 'dashboard-qahwtea' ),
            null,
            'dq-payment-settings'
        );

        add_settings_field(
            'dq_active_provider',
            __( 'Active Provider', 'dashboard-qahwtea' ),
            array( $this, 'render_select_provider_field' ),
            'dq-payment-settings',
            'dq_provider_selection_section'
        );
    }

    public function render_select_provider_field() {
        $active_provider = get_option( 'dq_active_provider', 'clover_payments' );
        ?>
        <select id="dq_active_provider" name="dq_active_provider">
            <option value="clover_payments" <?php selected( $active_provider, 'clover_payments' ); ?>>
                <?php esc_html_e( 'Clover Payments for WooCommerce', 'dashboard-qahwtea' ); ?>
            </option>
            </select>
        <p class="description"><?php esc_html_e( 'Select the installed payment gateway to handle subscriptions.', 'dashboard-qahwtea' ); ?></p>
        <?php
    }

    public function render_settings_page() {
        // Fetch the settings from the actual Clover Payments plugin
        $clover_settings = get_option('woocommerce_clover_payments_settings');
        $is_sandbox = isset($clover_settings['environment']) && $clover_settings['environment'] === 'sandbox';
        $merchant_id = $is_sandbox ? ($clover_settings['test_merchant_id'] ?? '') : ($clover_settings['merchant_id'] ?? '');
        $public_key = $is_sandbox ? ($clover_settings['test_publishable_key'] ?? '') : ($clover_settings['publishable_key'] ?? '');
        
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Payment Provider Settings', 'dashboard-qahwtea' ); ?></h1>
            <form action="options.php" method="post">
                <?php
                settings_fields( 'dq-payment-settings-group' );
                do_settings_sections( 'dq-payment-settings' );
                submit_button();
                ?>
            </form>

            <hr>

            <h2><?php esc_html_e( 'Clover Settings Status (Read-Only)', 'dashboard-qahwtea' ); ?></h2>
            <p><?php esc_html_e( 'These are the current settings read from the "Clover Payments for WooCommerce" plugin.', 'dashboard-qahwtea' ); ?></p>
            <table class="form-table">
                <tbody>
                    <tr>
                        <th scope="row"><?php esc_html_e( 'Environment', 'dashboard-qahwtea' ); ?></th>
                        <td><code><?php echo esc_html( $is_sandbox ? 'Sandbox (Test Mode)' : 'Production (Live Mode)' ); ?></code></td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e( 'Merchant ID', 'dashboard-qahwtea' ); ?></th>
                        <td><code><?php echo esc_html( $merchant_id ? 'Configured' : 'Not Configured' ); ?></code></td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e( 'Public Key', 'dashboard-qahwtea' ); ?></th>
                        <td><code><?php echo esc_html( $public_key ? 'Configured' : 'Not Configured' ); ?></code></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <?php
    }
}

new DQ_Payment_Settings();