<?php
/**
 * IGIC and IPSI rate of each WooCommerce tax class.
 *
 * @package CanariasCeutaMelilla
 */

namespace CanariasCeutaMelilla;

use CanariasCeutaMelilla\Core\Options;
use CanariasCeutaMelilla\Core\Sanitize;

defined( 'ABSPATH' ) || exit;

/**
 * Like the VAT classes of WooCommerce, each class gets an IGIC / IPSI rate:
 * 1. A value typed for the class in the settings wins.
 * 2. Classes whose slug mentions tobacco use the tobacco rate.
 * 3. Otherwise the VAT rate of the class (21, 10, 4 or 0 %) picks the default.
 * 4. Anything else, or an empty default (IPSI), is "not configured" (null): the plugin never guesses,
 *    and for that class the store's own WooCommerce rates apply (with a warning in the admin).
 */
class Rates {

	/** Key used in the settings form for the standard class (""). */
	const STANDARD_KEY = 'standard';

	/**
	 * Options.
	 *
	 * @var Options
	 */
	private $options;

	/**
	 * Constructor.
	 *
	 * @param Options $options Options.
	 */
	public function __construct( Options $options ) {
		$this->options = $options;
	}

	/**
	 * Taxes handled.
	 *
	 * @return string[]
	 */
	public static function taxes() {
		return array( Rules::TAX_IGIC, Rules::TAX_IPSI_CEUTA, Rules::TAX_IPSI_MELILLA );
	}

	/**
	 * Rate in percent, or null when not configured.
	 *
	 * @param string     $tax        Tax (Rules::TAX_*).
	 * @param string     $class_slug Tax class slug.
	 * @param float|null $vat_rate   VAT rate of the class, or null if unknown.
	 * @return float|null
	 */
	public function rate_for( $tax, $class_slug, $vat_rate ) {
		if ( ! in_array( $tax, self::taxes(), true ) ) {
			return null;
		}
		$rate = $this->configured_rate( $tax, $class_slug, $vat_rate );

		/**
		 * Filters the IGIC / IPSI rate of a tax class (developer API, for example for a Pro version).
		 *
		 * @param float|null $rate       Percent, or null when not configured (the store's own rates apply).
		 * @param string     $tax        "igic", "ipsi_ceuta" or "ipsi_melilla".
		 * @param string     $class_slug Tax class slug ("" for the standard class).
		 * @param float|null $vat_rate   General Spanish VAT rate of the class, or null.
		 */
		$filtered = apply_filters( 'ccmig_rate', $rate, $tax, $class_slug, $vat_rate );
		if ( null === $filtered ) {
			return null;
		}
		return ( is_numeric( $filtered ) && (float) $filtered >= 0 ) ? (float) $filtered : $rate;
	}

	/**
	 * Rate from the settings, or null when not configured.
	 *
	 * @param string     $tax        Tax.
	 * @param string     $class_slug Tax class slug.
	 * @param float|null $vat_rate   VAT rate of the class, or null if unknown.
	 * @return float|null
	 */
	private function configured_rate( $tax, $class_slug, $vat_rate ) {
		$overrides = $this->options->get( $tax . '_class_overrides' );
		$key       = ( '' === $class_slug && is_array( $overrides ) && ! isset( $overrides[''] ) ) ? self::STANDARD_KEY : $class_slug;
		if ( is_array( $overrides ) && isset( $overrides[ $key ] ) && '' !== trim( (string) $overrides[ $key ] ) ) {
			$value = Sanitize::decimal( $overrides[ $key ], -1.0 );
			if ( $value >= 0 ) {
				return $value;
			}
		}

		if ( preg_match( '/tabac|tobacco/i', (string) $class_slug ) ) {
			return $this->configured( $tax . '_tobacco' );
		}
		if ( null === $vat_rate ) {
			return null;
		}
		foreach ( array( 21, 10, 4, 0 ) as $vat ) {
			if ( abs( (float) $vat_rate - $vat ) < 0.0001 ) {
				return $this->configured( $tax . '_' . $vat );
			}
		}
		return null;
	}

	/**
	 * Option as a rate, or null when empty or invalid.
	 *
	 * @param string $key Option key.
	 * @return float|null
	 */
	private function configured( $key ) {
		$value = trim( (string) $this->options->get( $key ) );
		if ( '' === $value ) {
			return null;
		}
		$number = Sanitize::decimal( $value, -1.0 );
		return $number >= 0 ? $number : null;
	}
}
