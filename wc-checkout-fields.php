<?php
/**
 * Plugin Name:          Custom Checkout Fields for WooCommerce
 * Description:          Add custom fields (text, dropdown or date) to the WooCommerce checkout, save them on the order and show them in the order admin, emails and customer account.
 * Version:              1.0.0
 * Requires at least:    6.0
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * WC requires at least: 8.0
 * Author:               Francisco Palacios
 * Author URI:           https://github.com/FranPalacios2022
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          wc-checkout-fields
 *
 * @package WCCF
 */

defined( 'ABSPATH' ) || exit;

define( 'WCCF_FILE', __FILE__ );

require_once __DIR__ . '/src/Fields.php';
require_once __DIR__ . '/src/Checkout.php';
require_once __DIR__ . '/src/OrderDisplay.php';
require_once __DIR__ . '/src/BlocksIntegration.php';
require_once __DIR__ . '/src/SettingsPage.php';

// Order data is read and written only through the WC_Order API, so the
// plugin works with High-Performance Order Storage (HPOS) and the block checkout.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', WCCF_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', WCCF_FILE, true );
		}
	}
);

add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		$fields = new \WCCF\Fields();

		( new \WCCF\Checkout( $fields ) )->register();
		( new \WCCF\OrderDisplay( $fields ) )->register();
		( new \WCCF\BlocksIntegration( $fields ) )->register();

		if ( is_admin() ) {
			( new \WCCF\SettingsPage( $fields ) )->register();
		}
	}
);
