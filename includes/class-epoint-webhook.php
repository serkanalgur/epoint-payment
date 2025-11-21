<?php
/**
 * Epoint Webhook Handler
 * 
 * Handles payment notifications from Epoint
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class Epoint_Webhook {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('woocommerce_api_epoint_webhook', array($this, 'handle_webhook'));
        add_action('woocommerce_api_epoint_success', array($this, 'handle_success'));
        add_action('woocommerce_api_epoint_error', array($this, 'handle_error'));
    }
    
    /**
     * Handle webhook notification from Epoint
     */
    public function handle_webhook() {
        $this->log('Webhook received');
        
        // Get POST data
        $data = isset($_POST['data']) ? $_POST['data'] : '';
        $signature = isset($_POST['signature']) ? $_POST['signature'] : '';
        
        if (empty($data) || empty($signature)) {
            $this->log('Webhook error: Missing data or signature');
            status_header(400);
            exit;
        }
        
        // Get gateway settings
        $gateway = $this->get_gateway();
        if (!$gateway) {
            $this->log('Webhook error: Gateway not found');
            status_header(500);
            exit;
        }
        
        // Verify signature
        $api = new Epoint_API(
            $gateway->get_option('public_key'),
            $gateway->get_option('private_key'),
            $gateway->get_option('test_mode') === 'yes'
        );
        
        if (!$api->verify_signature($data, $signature)) {
            $this->log('Webhook error: Invalid signature');
            status_header(403);
            exit;
        }
        
        // Parse data
        $payment_data = json_decode($data);
        
        if (!$payment_data) {
            $this->log('Webhook error: Invalid JSON data');
            status_header(400);
            exit;
        }
        
        $this->log('Webhook data: ' . print_r($payment_data, true));
        
        // Get order
        $order_id = isset($payment_data->order_id) ? sanitize_text_field($payment_data->order_id) : '';
        $order = wc_get_order($order_id);
        
        if (!$order) {
            $this->log('Webhook error: Order not found - ' . $order_id);
            status_header(404);
            exit;
        }
        
        // Process payment result
        $status = isset($payment_data->status) ? $payment_data->status : '';
        $transaction_id = isset($payment_data->transaction) ? $payment_data->transaction : '';
        $bank_transaction = isset($payment_data->bank_transaction) ? $payment_data->bank_transaction : '';
        
        if ($status === 'success') {
            // Payment successful
            $order->payment_complete($transaction_id);
            
            // Add order notes
            $order->add_order_note(
                sprintf(
                    __('Epoint payment completed. Transaction ID: %s, Bank Transaction: %s', 'epoint-payment-gateway'),
                    $transaction_id,
                    $bank_transaction
                )
            );
            
            // Store transaction details
            $order->update_meta_data('_epoint_transaction_id', $transaction_id);
            $order->update_meta_data('_epoint_bank_transaction', $bank_transaction);
            
            // Store card details if available
            if (isset($payment_data->card_id)) {
                $order->update_meta_data('_epoint_card_id', $payment_data->card_id);
            }
            if (isset($payment_data->card_mask)) {
                $order->update_meta_data('_epoint_card_mask', $payment_data->card_mask);
            }
            
            $order->save();
            
            $this->log('Payment completed for order ' . $order_id);
            
        } else {
            // Payment failed
            $error_message = isset($payment_data->message) ? $payment_data->message : __('Payment failed', 'epoint-payment-gateway');
            
            $order->update_status('failed', sprintf(__('Epoint payment failed: %s', 'epoint-payment-gateway'), $error_message));
            
            $this->log('Payment failed for order ' . $order_id . ': ' . $error_message);
        }
        
        status_header(200);
        exit;
    }
    
    /**
     * Handle success redirect
     */
    public function handle_success() {
        $order_id = isset($_GET['order_id']) ? absint($_GET['order_id']) : 0;
        
        if ($order_id) {
            $order = wc_get_order($order_id);
            if ($order) {
                wp_redirect($order->get_checkout_order_received_url());
                exit;
            }
        }
        
        wp_redirect(wc_get_page_permalink('shop'));
        exit;
    }
    
    /**
     * Handle error redirect
     */
    public function handle_error() {
        $order_id = isset($_GET['order_id']) ? absint($_GET['order_id']) : 0;
        $message = isset($_GET['message']) ? sanitize_text_field($_GET['message']) : __('Payment failed. Please try again.', 'epoint-payment-gateway');
        
        if ($order_id) {
            $order = wc_get_order($order_id);
            if ($order) {
                $order->update_status('failed', $message);
            }
        }
        
        wc_add_notice($message, 'error');
        wp_redirect(wc_get_checkout_url());
        exit;
    }
    
    /**
     * Get gateway instance
     */
    private function get_gateway() {
        $gateways = WC()->payment_gateways->payment_gateways();
        return isset($gateways['epoint']) ? $gateways['epoint'] : null;
    }
    
    /**
     * Log message
     */
    private function log($message) {
        if (class_exists('WC_Logger')) {
            $logger = wc_get_logger();
            $logger->info($message, array('source' => 'epoint-webhook'));
        }
    }
}

// Initialize webhook handler
new Epoint_Webhook();
