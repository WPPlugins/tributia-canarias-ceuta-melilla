<?php
/**
 * Replaces VAT with IGIC / IPSI, or removes it for exempt sales, in every WooCommerce tax lookup.
 *
 * @package CanariasCeutaMelilla
 */

namespace CanariasCeutaMelilla;

use CanariasCeutaMelilla\Core\Region_Detector;

defined( 'ABSPATH' ) || exit;

/**
 * Every tax lookup of WooCommerce (cart items, fees, shipping, store base rates and order
 * recalculation) goes through WC_Tax::find_rates() and its "woocommerce_find_rates" filter.
 * For Spanish addresses this class looks at where the store is based and where the goods go:
 * - VAT: WooCommerce rates are returned untouched.
 * - Exempt: no tax at all.
 * - IGIC / IPSI: the plugin's own rate for the tax class replaces VAT. A 0 % rate gives no tax line;
 *   a rate that is not configured leaves the store's own WooCommerce rates (and the admin warns).
 * - Tax classes excluded in the settings (e-books, services...) always keep the WooCommerce rates.
 * Foreign addresses, Spanish addresses without province or postcode, and postcodes that do not exist
 * (prefix outside 01-52) are left to WooCommerce.
 *
 * It runs before the "Recargo de Equivalencia" plugin (priority 10 < 20), which then never adds the
 * surcharge to exempt sales or to IGIC / IPSI.
 */
class Tax_Integration {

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
		add_filter( 'woocommerce_find_rates', array( $this, 'filter_rates' ), 10, 2 );
		add_filter( 'ccmig_store_region', array( $this, 'filter_store_region' ) );
		add_filter( 'woocommerce_rate_code', array( $this, 'filter_rate_code' ), 10, 2 );
	}

	/**
	 * Stable rate code stored in orders: "ES-IGIC-7", "ES-IPSI-CE-10", "ES-IPSI-ML-4". Other plugins
	 * (such as "Exportación para la gestoría") use it to classify tax lines.
	 *
	 * @param string $code    Code built by WooCommerce.
	 * @param mixed  $rate_id Rate id.
	 * @return string
	 */
	public function filter_rate_code( $code, $rate_id = 0 ) {
		// Current and archived rows: refunds of older orders keep the code of their percent.
		$data = is_numeric( $rate_id ) ? $this->rows->rate_for_id( (int) $rate_id ) : null;
		if ( null === $data ) {
			return $code;
		}
		$prefixes = array(
			Rules::TAX_IGIC         => 'ES-IGIC-',
			Rules::TAX_IPSI_CEUTA   => 'ES-IPSI-CE-',
			Rules::TAX_IPSI_MELILLA => 'ES-IPSI-ML-',
		);
		return isset( $prefixes[ $data['tax'] ] ) ? $prefixes[ $data['tax'] ] . Rate_Rows::format_percent( $data['rate'] ) : $code;
	}

	/**
	 * Destination region of a set of location args, or "" when the plugin does not handle it.
	 *
	 * @param array $args Location args (country, state, postcode).
	 * @return string
	 */
	public static function destination( array $args ) {
		$country = isset( $args['country'] ) ? strtoupper( (string) $args['country'] ) : '';
		if ( 'ES' !== $country ) {
			return '';
		}
		$postcode = isset( $args['postcode'] ) ? (string) $args['postcode'] : '';
		if ( '' !== trim( $postcode ) && ! Region_Detector::is_valid_postcode( $postcode ) ) {
			return '';
		}
		$region = Region_Detector::detect(
			$country,
			isset( $args['state'] ) ? (string) $args['state'] : '',
			$postcode
		)->region;
		return in_array( $region, Settings::REGIONS, true ) ? $region : '';
	}

	/**
	 * Filter callback of "woocommerce_find_rates".
	 *
	 * @param mixed $rates Matched rates.
	 * @param array $args  Location and tax class.
	 * @return mixed
	 */
	public function filter_rates( $rates, $args = array() ) {
		if ( ! is_array( $rates ) || ! is_array( $args ) ) {
			return $rates;
		}
		$destination = self::destination( $args );
		if ( '' === $destination ) {
			return $rates;
		}
		$tax_class = isset( $args['tax_class'] ) ? (string) $args['tax_class'] : '';
		if ( $this->rules->is_excluded_class( $tax_class ) ) {
			return $rates;
		}
		$origin    = $this->rules->store_region();
		$treatment = $this->rules->treatment( $origin, $destination );
		if ( Rules::VAT === $treatment ) {
			return $rates;
		}

		$tax = $this->rules->tax_type( $origin, $destination );
		if ( '' === $tax ) {
			return array();
		}
		// Not configured (for example a Canary store whose own rate is "ES 7 %"): never 0 % in silence,
		// the store's own WooCommerce rates apply and the admin shows a warning.
		if ( ! $this->rows->is_configured( $tax, $tax_class ) ) {
			return $rates;
		}
		$rate = $this->rows->rate_for( $tax, $tax_class );
		if ( $rate <= 0 ) {
			return array();
		}
		$id = $this->rows->id_for( $tax, $tax_class );
		if ( ! $id ) {
			return $rates;
		}
		return array(
			$id => array(
				'rate'     => $rate,
				'label'    => $this->rows->label( $tax, $rate ),
				'shipping' => 'yes',
				'compound' => 'no',
			),
		);
	}

	/**
	 * Exposes the store region to other plugins: apply_filters( 'ccmig_store_region', 'peninsula' ).
	 *
	 * @param mixed $region Default.
	 * @return string
	 */
	public function filter_store_region( $region ) {
		unset( $region );
		return $this->rules->store_region();
	}
}
