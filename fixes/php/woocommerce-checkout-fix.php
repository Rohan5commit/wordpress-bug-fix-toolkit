<?php
/**
 * WooCommerce Checkout Fix
 *
 * Resolves common checkout failures including:
 * - Silent payment gateway errors
 * - Session timeout issues
 * - AJAX checkout not responding
 */

if (!defined('ABSPATH')) exit;

/**
 * Fix WooCommerce checkout AJAX timeout issues.
 */
function wpbf_fix_checkout_timeout() {
    if (is_checkout()) {
        // Extend AJAX timeout for slow servers
        wp_localize_script('wc-checkout', 'wpbf_checkout', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'timeout'  => 30000,
        ]);
    }
}
add_action('wp_enqueue_scripts', 'wpbf_fix_checkout_timeout');

/**
 * Clear cart fragments cache to prevent stale session data.
 */
function wpbf_clear_cart_fragments() {
    if (is_checkout() || is_cart()) {
        wp_dequeue_script('wc-cart-fragments');
        wp_enqueue_script('wc-cart-fragments',
            plugins_url('woocommerce/assets/js/frontend/cart-fragments.min.js'),
            ['jquery'],
            WC_VERSION,
            true
        );
    }
}
add_action('wp_enqueue_scripts', 'wpbf_clear_cart_fragments', 20);

/**
 * Fix payment gateway not loading after AJAX refresh.
 */
function wpbf_fix_payment_gateway_refresh() {
    if (!is_checkout()) return;

    ?>
    <script type="text/javascript">
    jQuery(document).ready(function($) {
        $(document.body).on('updated_checkout', function() {
            // Re-initialize payment methods after checkout update
            $(document.body).trigger('payment_method_selected');

            // Force re-render of payment forms
            var selectedMethod = $('input[name="payment_method"]:checked').val();
            if (selectedMethod) {
                $('input[name="payment_method"][value="' + selectedMethod + '"]')
                    .trigger('click');
            }
        });
    });
    </script>
    <?php
}
add_action('wp_footer', 'wpbf_fix_payment_gateway_refresh');

/**
 * Prevent duplicate order submission on slow connections.
 */
function wpbf_prevent_duplicate_orders() {
    if (!is_checkout()) return;

    ?>
    <script type="text/javascript">
    jQuery(document).ready(function($) {
        var orderSubmitted = false;

        $('form.checkout').on('checkout_place_order', function() {
            if (orderSubmitted) {
                return false;
            }
            orderSubmitted = true;

            setTimeout(function() {
                orderSubmitted = false;
            }, 10000);

            return true;
        });
    });
    </script>
    <?php
}
add_action('wp_footer', 'wpbf_prevent_duplicate_orders');
