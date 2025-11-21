<?php
/**
 * WooCommerce Epoint Payment Gateway
 * 
 * Main payment gateway class
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class WC_Gateway_Epoint extends WC_Payment_Gateway {
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->id = 'epoint';
        $this->icon = EPOINT_PLUGIN_URL . 'assets/images/epoint-logo.png';
        $this->has_fields = false;
        $this->method_title = __('Epoint Payment Gateway', 'epoint-payment-gateway');
        $this->method_description = __('Accept payments via Epoint payment gateway', 'epoint-payment-gateway');
        
        // Load settings
        $this->init_form_fields();
        $this->init_settings();
        
        // Get settings
        $this->title = $this->get_option('title');
        $this->description = $this->get_option('description');
        $this->enabled = $this->get_option('enabled');
        $this->test_mode = $this->get_option('test_mode') === 'yes';
        $this->public_key = $this->get_option('public_key');
        $this->private_key = $this->get_option('private_key');
        $this->enable_logging = $this->get_option('enable_logging') === 'yes';
        
        // Supports
        $this->supports = array(
            'products',
            'refunds',
        );
        
        // Hooks
        add_action('woocommerce_update_options_payment_gateways_' . $this->id, array($this, 'process_admin_options'));
        add_action('woocommerce_receipt_' . $this->id, array($this, 'receipt_page'));
    }
    
    /**
     * Initialize gateway settings form fields
     */
    public function init_form_fields() {
        $this->form_fields = array(
            'enabled' => array(
                'title' => __('Enable/Disable', 'epoint-payment-gateway'),
                'type' => 'checkbox',
                'label' => __('Enable Epoint Payment Gateway', 'epoint-payment-gateway'),
                'default' => 'no',
            ),
            'title' => array(
                'title' => __('Title', 'epoint-payment-gateway'),
                'type' => 'text',
                'description' => __('Payment method title that customers will see during checkout.', 'epoint-payment-gateway'),
                'default' => __('Epoint Payment Gateway', 'epoint-payment-gateway'),
                'desc_tip' => true,
            ),
            'description' => array(
                'title' => __('Description', 'epoint-payment-gateway'),
                'type' => 'textarea',
                'description' => __('Payment method description that customers will see during checkout.', 'epoint-payment-gateway'),
                'default' => __('Pay securely using your credit or debit card via Epoint.', 'epoint-payment-gateway'),
                'desc_tip' => true,
            ),
            'public_key' => array(
                'title' => __('Public Key', 'epoint-payment-gateway'),
                'type' => 'text',
                'description' => __('Enter your Epoint Public Key (Merchant ID).', 'epoint-payment-gateway'),
                'default' => '',
                'desc_tip' => true,
            ),
            'private_key' => array(
                'title' => __('Private Key', 'epoint-payment-gateway'),
                'type' => 'password',
                'description' => __('Enter your Epoint Private Key (Secret Key).', 'epoint-payment-gateway'),
                'default' => '',
                'desc_tip' => true,
            ),
            'test_mode' => array(
                'title' => __('Test Mode', 'epoint-payment-gateway'),
                'type' => 'checkbox',
                'label' => __('Enable Test Mode', 'epoint-payment-gateway'),
                'description' => __('Enable this to test payments without processing real transactions.', 'epoint-payment-gateway'),
                'default' => 'yes',
                'desc_tip' => true,
            ),
            'enable_logging' => array(
                'title' => __('Enable Logging', 'epoint-payment-gateway'),
                'type' => 'checkbox',
                'label' => __('Enable transaction logging', 'epoint-payment-gateway'),
                'description' => __('Save detailed logs for debugging purposes.', 'epoint-payment-gateway'),
                'default' => 'yes',
                'desc_tip' => true,
            ),
            'url_section' => array(
                'title' => __('Callback URLs Configuration', 'epoint-payment-gateway'),
                'type' => 'title',
                'description' => $this->get_url_section_description(),
            ),
            'success_url' => array(
                'title' => __('Success URL', 'epoint-payment-gateway'),
                'type' => 'text',
                'custom_attributes' => array('readonly' => 'readonly'),
                'default' => $this->get_success_url(),
                'description' => __('Copy this URL and paste it in your Epoint merchant account settings.', 'epoint-payment-gateway'),
                'class' => 'epoint-url-field',
            ),
            'error_url' => array(
                'title' => __('Error URL', 'epoint-payment-gateway'),
                'type' => 'text',
                'custom_attributes' => array('readonly' => 'readonly'),
                'default' => $this->get_error_url(),
                'description' => __('Copy this URL and paste it in your Epoint merchant account settings.', 'epoint-payment-gateway'),
                'class' => 'epoint-url-field',
            ),
            'result_url' => array(
                'title' => __('Result URL (Webhook)', 'epoint-payment-gateway'),
                'type' => 'text',
                'custom_attributes' => array('readonly' => 'readonly'),
                'default' => $this->get_result_url(),
                'description' => __('Copy this URL and paste it in your Epoint merchant account settings.', 'epoint-payment-gateway'),
                'class' => 'epoint-url-field',
            ),
        );
    }
    
    /**
     * Get URL section description
     */
    private function get_url_section_description() {
        $html = '<div class="epoint-url-section-info">';
        $html .= '<p><strong>' . __('Important: Configure these URLs in your Epoint merchant account', 'epoint-payment-gateway') . '</strong></p>';
        $html .= '<p>' . __('These URLs are automatically generated and must be added to your Epoint merchant dashboard for the payment gateway to work correctly.', 'epoint-payment-gateway') . '</p>';
        
        if (!is_ssl() && !$this->test_mode) {
            $html .= '<div class="notice notice-warning inline">';
            $html .= '<p><span class="dashicons dashicons-warning"></span> ';
            $html .= __('Warning: Your site is not using HTTPS. Epoint requires HTTPS for production environments.', 'epoint-payment-gateway');
            $html .= '</p></div>';
        }
        
        $html .= '<ul class="epoint-url-list">';
        $html .= '<li><span class="dashicons dashicons-yes-alt"></span> <strong>' . __('Success URL:', 'epoint-payment-gateway') . '</strong> ' . __('Customers are redirected here after successful payment', 'epoint-payment-gateway') . '</li>';
        $html .= '<li><span class="dashicons dashicons-dismiss"></span> <strong>' . __('Error URL:', 'epoint-payment-gateway') . '</strong> ' . __('Customers are redirected here after failed payment', 'epoint-payment-gateway') . '</li>';
        $html .= '<li><span class="dashicons dashicons-admin-plugins"></span> <strong>' . __('Result URL:', 'epoint-payment-gateway') . '</strong> ' . __('Epoint sends payment notifications to this webhook endpoint', 'epoint-payment-gateway') . '</li>';
        $html .= '</ul>';
        $html .= '</div>';
        
        return $html;
    }
    
    /**
     * Generate form HTML for settings fields
     */
    public function generate_text_html($key, $data) {
        $field_key = $this->get_field_key($key);
        $defaults = array(
            'title' => '',
            'disabled' => false,
            'class' => '',
            'css' => '',
            'placeholder' => '',
            'type' => 'text',
            'desc_tip' => false,
            'description' => '',
            'custom_attributes' => array(),
        );

        $data = wp_parse_args($data, $defaults);

        ob_start();
        ?>
        <tr valign="top">
            <th scope="row" class="titledesc">
                <label for="<?php echo esc_attr($field_key); ?>"><?php echo wp_kses_post($data['title']); ?> <?php echo $this->get_tooltip_html($data); ?></label>
            </th>
            <td class="forminp">
                <fieldset>
                    <legend class="screen-reader-text"><span><?php echo wp_kses_post($data['title']); ?></span></legend>
                    <div class="epoint-url-input-wrapper">
                        <input class="input-text regular-input <?php echo esc_attr($data['class']); ?>" type="<?php echo esc_attr($data['type']); ?>" name="<?php echo esc_attr($field_key); ?>" id="<?php echo esc_attr($field_key); ?>" style="<?php echo esc_attr($data['css']); ?>" value="<?php echo esc_attr($this->get_option($key)); ?>" placeholder="<?php echo esc_attr($data['placeholder']); ?>" <?php disabled($data['disabled'], true); ?> <?php echo $this->get_custom_attribute_html($data); ?> />
                        <?php if (in_array($key, array('success_url', 'error_url', 'result_url'))): ?>
                            <button type="button" class="button epoint-copy-btn" data-clipboard-target="#<?php echo esc_attr($field_key); ?>">
                                <span class="dashicons dashicons-clipboard"></span> <?php _e('Copy', 'epoint-payment-gateway'); ?>
                            </button>
                        <?php endif; ?>
                    </div>
                    <?php echo $this->get_description_html($data); ?>
                </fieldset>
            </td>
        </tr>
        <?php

        return ob_get_clean();
    }
    
    /**
     * Get success URL
     */
    private function get_success_url() {
        return add_query_arg('wc-api', 'epoint_success', home_url('/'));
    }
    
    /**
     * Get error URL
     */
    private function get_error_url() {
        return add_query_arg('wc-api', 'epoint_error', home_url('/'));
    }
    
    /**
     * Get result URL (webhook)
     */
    private function get_result_url() {
        return add_query_arg('wc-api', 'epoint_webhook', home_url('/'));
    }
    
    /**
     * Process payment
     */
    public function process_payment($order_id) {
        $order = wc_get_order($order_id);
        
        // Return redirect to receipt page
        return array(
            'result' => 'success',
            'redirect' => $order->get_checkout_payment_url(true),
        );
    }
    
    /**
     * Receipt page
     */
    public function receipt_page($order_id) {
        $order = wc_get_order($order_id);
        
        if (!$order) {
            return;
        }
        
        // Initialize API
        $api = new Epoint_API($this->public_key, $this->private_key, $this->test_mode);
        
        // Prepare payment data
        $amount = $order->get_total();
        $description = sprintf(__('Order #%s', 'epoint-payment-gateway'), $order->get_order_number());
        
        $success_url = add_query_arg('order_id', $order_id, $this->get_success_url());
        $error_url = add_query_arg('order_id', $order_id, $this->get_error_url());
        $result_url = $this->get_result_url();
        
        // Create payment
        $response = $api->create_payment(
            $order_id,
            $amount,
            $description,
            $success_url,
            $error_url,
            $result_url
        );
        
        if (isset($response->status) && $response->status === 'success' && isset($response->redirect_url)) {
            // Add order note
            $order->add_order_note(__('Customer redirected to Epoint payment page.', 'epoint-payment-gateway'));
            
            // Redirect to payment page
            wp_redirect($response->redirect_url);
            exit;
        } else {
            // Payment initialization failed
            $error_message = isset($response->message) ? $response->message : __('Payment initialization failed.', 'epoint-payment-gateway');
            wc_add_notice($error_message, 'error');
            
            $order->add_order_note(sprintf(__('Epoint payment initialization failed: %s', 'epoint-payment-gateway'), $error_message));
            
            wp_redirect($order->get_checkout_payment_url());
            exit;
        }
    }
    
    /**
     * Process refund
     */
    public function process_refund($order_id, $amount = null, $reason = '') {
        $order = wc_get_order($order_id);
        
        if (!$order) {
            return new WP_Error('invalid_order', __('Invalid order ID', 'epoint-payment-gateway'));
        }
        
        // Get transaction details
        $card_id = $order->get_meta('_epoint_card_id');
        
        if (empty($card_id)) {
            return new WP_Error('no_card_id', __('Card ID not found. Refund cannot be processed.', 'epoint-payment-gateway'));
        }
        
        // Initialize API
        $api = new Epoint_API($this->public_key, $this->private_key, $this->test_mode);
        
        // Process refund
        $description = !empty($reason) ? $reason : sprintf(__('Refund for order #%s', 'epoint-payment-gateway'), $order->get_order_number());
        
        $response = $api->refund($card_id, $order_id, $amount, $description);
        
        if (isset($response->status) && $response->status === 'success') {
            $order->add_order_note(
                sprintf(
                    __('Refund of %s processed successfully via Epoint. Reason: %s', 'epoint-payment-gateway'),
                    wc_price($amount),
                    $reason
                )
            );
            
            return true;
        } else {
            $error_message = isset($response->message) ? $response->message : __('Refund failed', 'epoint-payment-gateway');
            return new WP_Error('refund_failed', $error_message);
        }
    }
    
    /**
     * Admin options
     */
    public function admin_options() {
        ?>
        <h2><?php echo esc_html($this->get_method_title()); ?></h2>
        <p><?php echo esc_html($this->get_method_description()); ?></p>
        <table class="form-table">
            <?php $this->generate_settings_html(); ?>
        </table>
        <?php
    }
}
