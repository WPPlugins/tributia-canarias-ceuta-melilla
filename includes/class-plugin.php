<?php
/**
 * Plugin bootstrap.
 *
 * @package CanariasCeutaMelilla
 */

namespace CanariasCeutaMelilla;

use CanariasCeutaMelilla\Core\Woo_Compat;

defined( 'ABSPATH' ) || exit;

/**
 * Wires every component. Runs on plugins_loaded.
 */
final class Plugin {

	/**
	 * Boots the plugin. Without WooCommerce it only shows an admin notice.
	 *
	 * @param bool|null $woocommerce_active Override detection (for tests). Non-booleans are ignored.
	 * @return Plugin|null
	 */
	public static function boot( $woocommerce_active = null ) {
		$active = is_bool( $woocommerce_active ) ? $woocommerce_active : Woo_Compat::is_woocommerce_active();
		if ( ! $active ) {
			Woo_Compat::add_missing_woocommerce_notice(
				static function () {
					return __( 'Tributia Canarias, Ceuta y Melilla for WooCommerce needs WooCommerce to be installed and active.', 'tributia-canarias-ceuta-melilla' );
				}
			);
			return null;
		}
		$plugin = new self();
		$plugin->init();
		return $plugin;
	}

	/**
	 * Rate rows service.
	 *
	 * @return Rate_Rows
	 */
	public static function rate_rows() {
		$options = Settings::options();
		return new Rate_Rows( $options, new Rates( $options ), new Tax_Store() );
	}

	/**
	 * Activation: creates the IGIC / IPSI rate rows.
	 */
	public static function activate() {
		if ( class_exists( '\WC_Tax' ) ) {
			self::rate_rows()->sync();
		}
	}

	/**
	 * Deactivation. The IGIC / IPSI rate rows are kept: they are inert (country "ZZ", never applied while
	 * the plugin is off) and refunds of earlier orders need them to keep their code and percent. They
	 * are deleted on uninstall.
	 */
	public static function deactivate() {
		delete_option( Settings::PREFIX . 'synced_state' );
	}

	/**
	 * Registers hooks of every component.
	 */
	public function init() {
		$options = Settings::options();
		$rules   = new Rules( $options );
		$rows    = self::rate_rows();

		( new Tax_Integration( $rules, $rows ) )->register();
		( new Rate_Sync( $rows ) )->register();
		( new Checkout_Checks( new Destination_Checks( $options, $rules ) ) )->register();
		( new Admin_Notices( $rules, $rows ) )->register();

		add_filter( 'woocommerce_get_settings_pages', array( $this, 'add_settings_page' ) );
		add_filter( 'woocommerce_admin_settings_sanitize_option', array( Settings::class, 'sanitize_option' ), 10, 2 );
		add_filter( 'plugin_action_links_' . plugin_basename( CCMIG_FILE ), array( $this, 'action_links' ) );

		/**
		 * Fires when the plugin is loaded.
		 */
		do_action( 'ccmig_loaded' );
	}

	/**
	 * Adds the settings tab.
	 *
	 * @param mixed $pages Settings pages.
	 * @return mixed
	 */
	public function add_settings_page( $pages ) {
		if ( is_array( $pages ) && class_exists( '\WC_Settings_Page' ) ) {
			$options = Settings::options();
			$pages[] = new Admin\Settings_Page( new Rules( $options ), self::rate_rows(), new Rates( $options ) );
		}
		return $pages;
	}

	/**
	 * "Settings" link in the plugins list.
	 *
	 * @param mixed $links Links.
	 * @return mixed
	 */
	public function action_links( $links ) {
		if ( ! is_array( $links ) ) {
			return $links;
		}
		$url = admin_url( 'admin.php?page=wc-settings&tab=' . Settings::TAB );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'tributia-canarias-ceuta-melilla' ) . '</a>' );
		return $links;
	}
}
