/**
 * Epoint Payment Gateway Admin JavaScript
 */

(function($) {
    'use strict';

    $(document).ready(function() {
        
        /**
         * Copy to clipboard functionality
         */
        $('.epoint-copy-btn').on('click', function(e) {
            e.preventDefault();
            
            var $button = $(this);
            var $input = $button.siblings('input.epoint-url-field');
            
            if ($input.length === 0) {
                return;
            }
            
            // Select and copy the text
            $input.select();
            
            try {
                // Modern clipboard API
                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText($input.val()).then(function() {
                        showCopySuccess($button);
                    }).catch(function() {
                        // Fallback to execCommand
                        fallbackCopy($input, $button);
                    });
                } else {
                    // Fallback for older browsers or non-HTTPS
                    fallbackCopy($input, $button);
                }
            } catch (err) {
                console.error('Copy failed:', err);
            }
        });
        
        /**
         * Fallback copy method using execCommand
         */
        function fallbackCopy($input, $button) {
            $input[0].select();
            $input[0].setSelectionRange(0, 99999); // For mobile devices
            
            var successful = document.execCommand('copy');
            
            if (successful) {
                showCopySuccess($button);
            } else {
                showCopyError($button);
            }
        }
        
        /**
         * Show copy success feedback
         */
        function showCopySuccess($button) {
            var originalText = $button.html();
            
            $button.addClass('copied');
            $button.html('<span class="dashicons dashicons-yes"></span> ' + epointAdmin.copiedText);
            
            setTimeout(function() {
                $button.removeClass('copied');
                $button.html(originalText);
            }, 2000);
        }
        
        /**
         * Show copy error feedback
         */
        function showCopyError($button) {
            var originalText = $button.html();
            
            $button.addClass('error');
            $button.html('<span class="dashicons dashicons-no"></span> Failed');
            
            setTimeout(function() {
                $button.removeClass('error');
                $button.html(originalText);
            }, 2000);
        }
        
        /**
         * Auto-select URL on focus
         */
        $('input.epoint-url-field').on('focus', function() {
            $(this).select();
        });
        
        /**
         * Prevent editing of readonly URL fields
         */
        $('input.epoint-url-field').on('keydown', function(e) {
            // Allow Ctrl+C, Ctrl+A, Tab, and navigation keys
            if (e.ctrlKey || e.metaKey || e.keyCode === 9 || 
                (e.keyCode >= 35 && e.keyCode <= 40)) {
                return true;
            }
            e.preventDefault();
            return false;
        });
        
        /**
         * Highlight URL field on copy button hover
         */
        $('.epoint-copy-btn').on('mouseenter', function() {
            $(this).siblings('input.epoint-url-field').css('border-color', '#2271b1');
        }).on('mouseleave', function() {
            $(this).siblings('input.epoint-url-field').css('border-color', '');
        });
        
        /**
         * Form validation
         */
        $('form').on('submit', function() {
            var $publicKey = $('#woocommerce_epoint_public_key');
            var $privateKey = $('#woocommerce_epoint_private_key');
            var $enabled = $('#woocommerce_epoint_enabled');
            
            // Only validate if gateway is enabled
            if ($enabled.is(':checked')) {
                if ($publicKey.val().trim() === '') {
                    alert('Please enter your Epoint Public Key.');
                    $publicKey.focus();
                    return false;
                }
                
                if ($privateKey.val().trim() === '') {
                    alert('Please enter your Epoint Private Key.');
                    $privateKey.focus();
                    return false;
                }
            }
            
            return true;
        });
        
    });
    
})(jQuery);
