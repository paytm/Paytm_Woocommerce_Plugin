<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__.'/includes/PaytmHelper.php';
use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

final class WC_Paytm_Blocks extends AbstractPaymentMethodType {

     private $gateway;
    protected $name = 'paytm';

    public function initialize() {
        $this->settings = get_option( 'woocommerce_paytm_settings', array() );
    }

    public function is_active() {
        return true;
    }

    public function get_payment_method_script_handles() {

        wp_register_script(
            'paytm-blocks-integration',
            plugin_dir_url(__FILE__) .'assets/'.PaytmConstants::PLUGIN_VERSION_FOLDER.'/js/checkout-block.js',
            [
                'wc-blocks-registry',
                'wc-settings',
                'wp-element',
                'wp-html-entities',
                'wp-i18n',
            ],
            PaytmConstants::PLUGIN_VERSION . '-checkout',
            true
        );
        wp_enqueue_script( 'paytm-blocks-integration' );
        if( function_exists( 'wp_set_script_translations' ) ) {            
            wp_set_script_translations( 'wc_paytm-blocks-integration');
            
        }
        return [ 'paytm-blocks-integration' ];
    }

    public function get_payment_method_data() {
        $supports = array( 'products' );
        if ( method_exists( $this, 'get_supported_features' ) ) {
            $parent_supports = $this->get_supported_features();
            if ( is_array( $parent_supports ) && ! empty( $parent_supports ) ) {
                $supports = $parent_supports;
            }
        }

        return array(
            'title'       => 'Pay With Paytm',
            'description' => isset( $this->settings['description'] ) ? $this->settings['description'] : '',
            'invertLogo'  => isset( $this->settings['invertLogo'] ) ? $this->settings['invertLogo'] : '0',
            'supports'    => $supports,
        );
    } 

}
?>