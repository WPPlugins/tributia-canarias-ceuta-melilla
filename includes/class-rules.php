<?php
/**
 * Origin (store) → destination (customer) tax rules.
 *
 * @package CanariasCeutaMelilla
 */

namespace CanariasCeutaMelilla;

use CanariasCeutaMelilla\Core\Options;
use CanariasCeutaMelilla\Core\Region_Detector;

defined( 'ABSPATH' ) || exit;

/**
 * Decides which indirect tax applies to a sale of goods depending on where the store is based
 * and where the goods are delivered.
 *
 * Default matrix (all editable in the settings):
 * - Peninsula and Balearic Islands → same territory: VAT (the store's WooCommerce rates, untouched).
 * - Canary Islands → Canary Islands: IGIC. Ceuta → Ceuta and Melilla → Melilla: IPSI of the city.
 * - Any other combination: exempt (treated like an export; the buyer pays the import taxes of the
 *   destination at customs, so a customs notice is shown).
 *
 * TODO-FISCAL: the defaults follow the usual treatment of goods (exports exempt, local tax at import).
 * Proof of export (DUA), low-value consignments and services are not handled. Review with an adviser.
 * TODO-FISCAL: services and electronic services (e-books, downloads) follow other place-of-supply
 * rules; the store can exclude their tax classes ("excluded_classes"), which then keep the WooCommerce
 * rates in every destination. Whether those rates are right for each destination is for the adviser.
 */
class Rules {

	const VAT    = 'vat';
	const EXEMPT = 'exempt';
	const IGIC   = 'igic';
	const IPSI   = 'ipsi';

	const TAX_IGIC         = 'igic';
	const TAX_IPSI_CEUTA   = 'ipsi_ceuta';
	const TAX_IPSI_MELILLA = 'ipsi_melilla';

	/**
	 * Options.
	 *
	 * @var Options
	 */
	private $options;

	/**
	 * Returns the WooCommerce store base location: array( country, state, postcode ).
	 *
	 * @var callable
	 */
	private $base_location;

	/**
	 * Constructor.
	 *
	 * @param Options       $options       Options.
	 * @param callable|null $base_location Store base location provider (for tests).
	 */
	public function __construct( Options $options, $base_location = null ) {
		$this->options       = $options;
		$this->base_location = is_callable( $base_location ) ? $base_location : array( __CLASS__, 'woocommerce_base_location' );
	}

	/**
	 * Default treatment of each origin → destination pair.
	 *
	 * @return array<string,array<string,string>>
	 */
	public static function default_matrix() {
		$matrix = array();
		foreach ( Settings::REGIONS as $origin ) {
			foreach ( Settings::REGIONS as $destination ) {
				$matrix[ $origin ][ $destination ] = self::EXEMPT;
			}
		}
		$matrix['peninsula']['peninsula'] = self::VAT;
		$matrix['canarias']['canarias']   = self::IGIC;
		$matrix['ceuta']['ceuta']         = self::IPSI;
		$matrix['melilla']['melilla']     = self::IPSI;
		return $matrix;
	}

	/**
	 * Allowed treatments.
	 *
	 * @return string[]
	 */
	public static function treatments() {
		return array( self::VAT, self::EXEMPT, self::IGIC, self::IPSI );
	}

	/**
	 * Treatments that make sense for a destination: IGIC only in the Canary Islands and IPSI only in
	 * Ceuta and Melilla (any other choice would sell at 0 % without saying so).
	 *
	 * @param string $destination Destination region.
	 * @return string[]
	 */
	public static function treatments_for( $destination ) {
		$out = array( self::VAT, self::EXEMPT );
		if ( Region_Detector::CANARIAS === $destination ) {
			$out[] = self::IGIC;
		} elseif ( in_array( $destination, array( Region_Detector::CEUTA, Region_Detector::MELILLA ), true ) ) {
			$out[] = self::IPSI;
		}
		return $out;
	}

	/**
	 * Treatment for a sale.
	 *
	 * @param string $origin      Store region.
	 * @param string $destination Destination region.
	 * @return string One of the treatment constants.
	 */
	public function treatment( $origin, $destination ) {
		$defaults = self::default_matrix();
		if ( ! isset( $defaults[ $origin ][ $destination ] ) ) {
			return self::VAT;
		}
		$allowed = self::treatments_for( $destination );
		// One option per store region (the WooCommerce settings API saves one level: name[key]).
		$row       = $this->options->get( 'matrix_' . $origin );
		$value     = ( is_array( $row ) && isset( $row[ $destination ] ) ) ? $row[ $destination ] : '';
		$treatment = in_array( $value, $allowed, true ) ? $value : $defaults[ $origin ][ $destination ];

		/**
		 * Filters the treatment of a sale (developer API, for example for a Pro version).
		 *
		 * @param string $treatment   "vat", "exempt", "igic" or "ipsi".
		 * @param string $origin      Store region: peninsula, canarias, ceuta or melilla.
		 * @param string $destination Destination region.
		 */
		$filtered = apply_filters( 'ccmig_treatment', $treatment, $origin, $destination );
		return in_array( $filtered, $allowed, true ) ? $filtered : $treatment;
	}

	/**
	 * Whether a tax class is excluded in the settings (it always keeps the WooCommerce rates).
	 *
	 * @param string $tax_class Tax class slug ("" for the standard class).
	 * @return bool
	 */
	public function is_excluded_class( $tax_class ) {
		$excluded = (array) $this->options->get( 'excluded_classes' );
		$key      = '' === (string) $tax_class ? Rates::STANDARD_KEY : (string) $tax_class;
		return in_array( $key, $excluded, true );
	}

	/**
	 * Local tax charged for a sale: IGIC, IPSI of the destination city, or "" (VAT or exempt).
	 *
	 * @param string $origin      Store region.
	 * @param string $destination Destination region.
	 * @return string
	 */
	public function tax_type( $origin, $destination ) {
		$treatment = $this->treatment( $origin, $destination );
		if ( self::IGIC === $treatment && Region_Detector::CANARIAS === $destination ) {
			return self::TAX_IGIC;
		}
		if ( self::IPSI === $treatment && in_array( $destination, array( Region_Detector::CEUTA, Region_Detector::MELILLA ), true ) ) {
			return 'ipsi_' . $destination;
		}
		return '';
	}

	/**
	 * Region where the store is based: the setting, or automatic from the WooCommerce store address.
	 * Unknown or foreign addresses count as peninsula (the usual case).
	 *
	 * @return string
	 */
	public function store_region() {
		$setting = (string) $this->options->get( 'store_region' );
		if ( in_array( $setting, Settings::REGIONS, true ) ) {
			return $setting;
		}
		list( $country, $state, $postcode ) = array_pad( (array) call_user_func( $this->base_location ), 3, '' );
		$region                             = Region_Detector::detect( $country, $state, $postcode )->region;
		return in_array( $region, Settings::REGIONS, true ) ? $region : Region_Detector::PENINSULA;
	}

	/**
	 * WooCommerce store base location.
	 *
	 * @return array{0:string,1:string,2:string}
	 */
	public static function woocommerce_base_location() {
		if ( ! function_exists( 'WC' ) || ! WC()->countries ) {
			return array( '', '', '' );
		}
		return array(
			WC()->countries->get_base_country(),
			WC()->countries->get_base_state(),
			WC()->countries->get_base_postcode(),
		);
	}
}
