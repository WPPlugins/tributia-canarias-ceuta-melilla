<?php
/**
 * Admin notice when the store's own local tax has no rates.
 *
 * @package CanariasCeutaMelilla
 */

namespace CanariasCeutaMelilla;

use CanariasCeutaMelilla\Core\Permissions;

defined( 'ABSPATH' ) || exit;

/**
 * IPSI rates have no reliable default, and the IGIC rate of a class cannot be deduced when its VAT rate is
 * not 21, 10, 4 or 0 % (for example a Canary store whose own rate is "ES 7 %"). Those classes keep the
 * store's own WooCommerce rates, and the plugin warns until their rates are configured.
 */
class Admin_Notices {

	/**
	 * Rules.
	 *
	 * @var Rules
	 */
	private $rules;

	/**
	 * Rate rows.
	 *
	 * @var Rate_Rows
	 */
	private $rows;

	/**
	 * Constructor.
	 *
	 * @param Rules     $rules Rules.
	 * @param Rate_Rows $rows  Rate rows.
	 */
	public function __construct( Rules $rules, Rate_Rows $rows ) {
		$this->rules = $rules;
		$this->rows  = $rows;
	}

	/**
	 * Registers hooks.
	 */
	public function register() {
		add_action( 'admin_notices', array( $this, 'render' ) );
	}

	/** Screens where the notice is shown: the plugins list and WooCommerce settings, never the whole admin. */
	const SCREENS = array( 'plugins', 'woocommerce_page_wc-settings' );

	/**
	 * Prints the notice when needed. It is limited to the screens where the store configures taxes and
	 * plugins, and it goes away by itself once the rates are configured.
	 */
	public function render() {
		if ( ! Permissions::can_manage() ) {
			return;
		}
		if ( function_exists( 'get_current_screen' ) ) {
			$screen = get_current_screen();
			if ( ! is_object( $screen ) || ! in_array( (string) $screen->id, self::SCREENS, true ) ) {
				return;
			}
		}
		$region = $this->rules->store_region();
		$tax    = $this->rules->tax_type( $region, $region );
		if ( '' === $tax ) {
			return;
		}
		$names   = $this->rows->class_names( __( 'Standard rate', 'tributia-canarias-ceuta-melilla' ) );
		$missing = array();
		foreach ( $this->rows->missing_rates( $tax ) as $slug ) {
			if ( ! $this->rules->is_excluded_class( $slug ) ) {
				$missing[] = isset( $names[ $slug ] ) ? $names[ $slug ] : $slug;
			}
		}
		if ( ! $missing ) {
			return;
		}
		$url = admin_url( 'admin.php?page=wc-settings&tab=' . Settings::TAB );
		printf(
			'<div class="notice notice-warning"><p>%s <a href="%s">%s</a></p></div>',
			esc_html(
				sprintf(
					/* translators: 1: IGIC or IPSI, 2: tax class names. */
					__( 'Tributia Canarias, Ceuta y Melilla: the %1$s rate of these tax classes is not configured: %2$s. Your WooCommerce tax rates are applied to them instead.', 'tributia-canarias-ceuta-melilla' ),
					Rules::TAX_IGIC === $tax ? 'IGIC' : 'IPSI',
					implode( ', ', $missing )
				)
			),
			esc_url( $url ),
			esc_html__( 'Configure rates', 'tributia-canarias-ceuta-melilla' )
		);
	}
}
