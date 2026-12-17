<?php
/**
 * WooCommerce compatibility helpers.
 *
 * Generated copy of core/src made by tools/sync-core.php. Do not edit it here.
 *
 * @package CanariasCeutaMelilla\Core
 */

namespace CanariasCeutaMelilla\Core;

defined( 'ABSPATH' ) || exit;

/**
 * HPOS and block checkout declarations, and the "WooCommerce is not active" notice.
 */
final class Woo_Compat {

	/**
	 * Declares compatibility with HPOS (custom order tables) and the cart and checkout blocks.
	 * Must be called while the main plugin file loads.
	 *
	 * @param string $plugin_file Main plugin file.
	 */
	public static function declare_compatibility( $plugin_file ) {
		add_action(
			'before_woocommerce_init',
			static function () use ( $plugin_file ) {
				if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
					\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', $plugin_file, true );
					\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', $plugin_file, true );
				}
			}
		);
	}

	/**
	 * Whether WooCommerce is loaded.
	 *
	 * @return bool
	 */
	public static function is_woocommerce_active() {
		return class_exists( 'WooCommerce' ) && function_exists( 'WC' );
	}

	/**
	 * Shows an admin notice saying WooCommerce is required.
	 *
	 * @param callable|string $message Translated message, or a callable returning it. A callable lets the
	 *                                 caller translate late (on admin_notices) and avoid loading
	 *                                 translations too early.
	 */
	public static function add_missing_woocommerce_notice( $message ) {
		add_action(
			'admin_notices',
			static function () use ( $message ) {
				if ( ! current_user_can( 'activate_plugins' ) ) {
					return;
				}
				$text = is_callable( $message ) ? call_user_func( $message ) : $message;
				printf( '<div class="notice notice-error"><p>%s</p></div>', esc_html( (string) $text ) );
			}
		);
	}

	/**
	 * Whether the installed WooCommerce supports the additional checkout fields API (block checkout).
	 *
	 * @return bool
	 */
	public static function supports_additional_checkout_fields() {
		return function_exists( 'woocommerce_register_additional_checkout_field' );
	}
}
