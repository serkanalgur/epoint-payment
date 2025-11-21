<?php
/**
 * Epoint API Client
 * 
 * Handles all communication with Epoint payment gateway API
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class Epoint_API {
    
    /**
     * API Base URL
     */
    const API_BASE_URL = 'https://epoint.az/api/1';
    
    /**
     * Private key for API authentication
     */
    private $private_key;
    
    /**
     * Public key (merchant ID)
     */
    private $public_key;
    
    /**
     * Test mode flag
     */
    private $test_mode;
    
    /**
     * Constructor
     */
    public function __construct($public_key, $private_key, $test_mode = false) {
        $this->public_key = $public_key;
        $this->private_key = $private_key;
        $this->test_mode = $test_mode;
    }
    
    /**
     * Generate signature for API request
     */
    public function generate_signature($data) {
        return base64_encode(hash_hmac('sha1', $data, $this->private_key, true));
    }
    
    /**
     * Verify signature from API response
     */
    public function verify_signature($data, $signature) {
        $expected_signature = $this->generate_signature($data);
        return hash_equals($expected_signature, $signature);
    }
    
    /**
     * Create payment request
     */
    public function create_payment($order_id, $amount, $description, $success_url, $error_url, $result_url) {
        $data = array(
            'public_key' => $this->public_key,
            'amount' => number_format($amount, 2, '.', ''),
            'currency' => 'AZN',
            'order_id' => $order_id,
            'description' => $description,
            'success_url' => $success_url,
            'error_url' => $error_url,
            'result_url' => $result_url,
            'language' => $this->get_language(),
        );
        
        $data_json = json_encode($data);
        $signature = $this->generate_signature($data_json);
        
        $response = $this->make_request('request', array(
            'data' => $data_json,
            'signature' => $signature,
        ));
        
        return $response;
    }
    
    /**
     * Check payment status
     */
    public function check_payment($order_id) {
        $data = array(
            'public_key' => $this->public_key,
            'order_id' => $order_id,
        );
        
        $data_json = json_encode($data);
        $signature = $this->generate_signature($data_json);
        
        $response = $this->make_request('get-status', array(
            'data' => $data_json,
            'signature' => $signature,
        ));
        
        return $response;
    }
    
    /**
     * Cancel payment
     */
    public function cancel_payment($transaction_id) {
        $data = array(
            'public_key' => $this->public_key,
            'transaction' => $transaction_id,
        );
        
        $data_json = json_encode($data);
        $signature = $this->generate_signature($data_json);
        
        $response = $this->make_request('cancel', array(
            'data' => $data_json,
            'signature' => $signature,
        ));
        
        return $response;
    }
    
    /**
     * Process refund
     */
    public function refund($card_id, $order_id, $amount, $description) {
        $data = array(
            'public_key' => $this->public_key,
            'card_id' => $card_id,
            'order_id' => $order_id,
            'amount' => number_format($amount, 2, '.', ''),
            'description' => $description,
        );
        
        $data_json = json_encode($data);
        $signature = $this->generate_signature($data_json);
        
        $response = $this->make_request('refund', array(
            'data' => $data_json,
            'signature' => $signature,
        ));
        
        return $response;
    }
    
    /**
     * Make HTTP request to Epoint API
     */
    private function make_request($endpoint, $body) {
        $url = self::API_BASE_URL . '/' . $endpoint;
        
        $args = array(
            'body' => $body,
            'timeout' => 30,
            'headers' => array(
                'Content-Type' => 'application/x-www-form-urlencoded',
            ),
        );
        
        $response = wp_remote_post($url, $args);
        
        if (is_wp_error($response)) {
            $this->log('API Request Error: ' . $response->get_error_message());
            return array(
                'status' => 'error',
                'message' => $response->get_error_message(),
            );
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->log('JSON Decode Error: ' . json_last_error_msg());
            return array(
                'status' => 'error',
                'message' => 'Invalid API response',
            );
        }
        
        $this->log('API Response: ' . print_r($data, true));
        
        return $data;
    }
    
    /**
     * Get language code
     */
    private function get_language() {
        $locale = get_locale();
        
        if (strpos($locale, 'az') === 0) {
            return 'az';
        } elseif (strpos($locale, 'ru') === 0) {
            return 'ru';
        }
        
        return 'en';
    }
    
    /**
     * Log message
     */
    private function log($message) {
        if (class_exists('WC_Logger')) {
            $logger = wc_get_logger();
            $logger->debug($message, array('source' => 'epoint-payment-gateway'));
        }
    }
}
