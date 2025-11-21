<?php
/**
 * Plugin Name: Epoint Payment Gateway for WooCommerce
 * Plugin URI: https://epoint.az
 * Description: Accept payments via Epoint payment gateway in your WooCommerce store
 * Version: 1.1.0
 * Author: Serkan Algur
 * Author URI: https://serkanalgur.com.tr
 * Text Domain: epoint-payment-gateway
 * Domain Path: /languages
 * Requires at least: 5.0
 * Requires PHP: 7.2
 * WC requires at least: 3.0
 * WC tested up to: 8.0
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('EPOINT_PLUGIN_VERSION', '1.1.0');
define('EPOINT_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('EPOINT_PLUGIN_URL', plugin_dir_url(__FILE__));
define('EPOINT_PLUGIN_BASENAME', plugin_basename(__FILE__));

/**
 * Check if WooCommerce is active
 */
function epoint_check_woocommerce() {
    if (!in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) {
        add_action('admin_notices', 'epoint_woocommerce_missing_notice');
        return false;
    }
    return true;
}

/**
 * WooCommerce missing notice
 */
function epoint_woocommerce_missing_notice() {
    ?>
    <div class="notice notice-error">
        <p><?php _e('Epoint Payment Gateway requires WooCommerce to be installed and active.', 'epoint-payment-gateway'); ?></p>
    </div>
    <?php
}

/**
 * Initialize the gateway
 */
function epoint_init_gateway() {
    if (!epoint_check_woocommerce()) {
        return;
    }

    // Include required files
    require_once EPOINT_PLUGIN_DIR . 'includes/class-epoint-api.php';
    require_once EPOINT_PLUGIN_DIR . 'includes/class-epoint-webhook.php';
    require_once EPOINT_PLUGIN_DIR . 'includes/class-wc-gateway-epoint.php';

    // Add the gateway to WooCommerce
    add_filter('woocommerce_payment_gateways', 'epoint_add_gateway');
}
add_action('plugins_loaded', 'epoint_init_gateway');

/**
 * Declare compatibility with WooCommerce features
 */
add_action('before_woocommerce_init', function() {
    if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
    }
});

/**
 * Add Epoint gateway to WooCommerce
 */
function epoint_add_gateway($gateways) {
    $gateways[] = 'WC_Gateway_Epoint';
    return $gateways;
}

/**
 * Add settings link on plugin page
 */
function epoint_plugin_action_links($links) {
    $settings_link = '<a href="' . admin_url('admin.php?page=wc-settings&tab=checkout&section=epoint') . '">' . __('Settings', 'epoint-payment-gateway') . '</a>';
    array_unshift($links, $settings_link);
    return $links;
}
add_filter('plugin_action_links_' . EPOINT_PLUGIN_BASENAME, 'epoint_plugin_action_links');

/**
 * Enqueue admin scripts and styles
 */
function epoint_admin_scripts($hook) {
    if ('woocommerce_page_wc-settings' !== $hook) {
        return;
    }

    wp_enqueue_style(
        'epoint-admin-css',
        EPOINT_PLUGIN_URL . 'assets/css/admin.css',
        array(),
        EPOINT_PLUGIN_VERSION
    );

    wp_enqueue_script(
        'epoint-admin-js',
        EPOINT_PLUGIN_URL . 'assets/js/admin.js',
        array('jquery'),
        EPOINT_PLUGIN_VERSION,
        true
    );

    wp_localize_script('epoint-admin-js', 'epointAdmin', array(
        'copiedText' => __('Copied!', 'epoint-payment-gateway'),
        'copyText' => __('Copy', 'epoint-payment-gateway'),
    ));
}
add_action('admin_enqueue_scripts', 'epoint_admin_scripts');

/**
 * Plugin activation hook
 */
function epoint_activate() {
    if (!epoint_check_woocommerce()) {
        deactivate_plugins(EPOINT_PLUGIN_BASENAME);
        wp_die(__('Please install and activate WooCommerce before activating Epoint Payment Gateway.', 'epoint-payment-gateway'));
    }
}
register_activation_hook(__FILE__, 'epoint_activate');

/**
 * Load plugin textdomain
 */
function epoint_load_textdomain() {
    load_plugin_textdomain('epoint-payment-gateway', false, dirname(EPOINT_PLUGIN_BASENAME) . '/languages');
}
add_action('init', 'epoint_load_textdomain');
