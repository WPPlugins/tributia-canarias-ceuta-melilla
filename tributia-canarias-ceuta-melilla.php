<?php
/**
 * Plugin Name:          Tributia Canarias, Ceuta y Melilla for WooCommerce
 * Description:          Applies IGIC, IPSI or the VAT exemption to sales between the Spanish peninsula, the Canary Islands, Ceuta and Melilla, with customs notice and shipping limits.
 * Version:              1.0.0
 * Requires at least:    6.4
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * WC requires at least: 8.0
 * WC tested up to:      11.3
 * Author:               Diego Dozo Domínguez
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          tributia-canarias-ceuta-melilla
 * Domain Path:          /languages
 *
 * @package CanariasCeutaMelilla
 */

defined( 'ABSPATH' ) || exit;

define( 'CCMIG_VERSION', '1.0.0' );
define( 'CCMIG_FILE', __FILE__ );

require_once __DIR__ . '/core/class-autoloader.php';

\CanariasCeutaMelilla\Core\Autoloader::register( 'CanariasCeutaMelilla\\Core\\', __DIR__ . '/core' );
\CanariasCeutaMelilla\Core\Autoloader::register( 'CanariasCeutaMelilla\\', __DIR__ . '/includes' );

\CanariasCeutaMelilla\Core\Woo_Compat::declare_compatibility( __FILE__ );

register_activation_hook( __FILE__, array( '\CanariasCeutaMelilla\Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( '\CanariasCeutaMelilla\Plugin', 'deactivate' ) );

add_action(
	'init',
	static function () {
		load_plugin_textdomain( 'tributia-canarias-ceuta-melilla', false, dirname( plugin_basename( CCMIG_FILE ) ) . '/languages' );
	},
	-10
);

// A closure, not the method itself: do_action() passes an empty string as first argument.
add_action(
	'plugins_loaded',
	static function () {
		\CanariasCeutaMelilla\Plugin::boot();
	}
);
