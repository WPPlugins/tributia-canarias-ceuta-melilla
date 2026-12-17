<?php
/**
 * Option names and default values.
 *
 * @package CanariasCeutaMelilla
 */

namespace CanariasCeutaMelilla;

use CanariasCeutaMelilla\Core\Options;

defined( 'ABSPATH' ) || exit;

/**
 * Settings definition. Every rate and rule is an editable default.
 */
final class Settings {

	const PREFIX = 'ccmig_';

	/** WooCommerce settings tab id. */
	const TAB = 'ccmig';

	/** Regions handled by the plugin (destination and store regions). */
	const REGIONS = array( 'peninsula', 'canarias', 'ceuta', 'melilla' );

	/**
	 * Default values.
	 *
	 * TODO-FISCAL: IGIC defaults by VAT rate (21 → 7, 10 → 3, 4 → 0, 0 → 0, tobacco → 20). IGIC
	 * categories do not match VAT ones product by product, and recent laws (Ley 9/2025) may have moved
	 * some goods to a 5 % reduced rate. Review each tax class with an adviser.
	 * TODO-FISCAL: IPSI rates have no reliable default (each city sets them by ordinance, 0.5 % to 10 %),
	 * so they start empty and the store must type them.
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults() {
		$defaults = array(
			'store_region'          => 'auto',
			'igic_21'               => '7',
			'igic_10'               => '3',
			'igic_4'                => '0',
			'igic_0'                => '0',
			'igic_tobacco'          => '20',
			'igic_class_overrides'  => array(),
			'customs_notice'        => 'yes',
			'customs_notice_text'   => '',
			'block_region_mismatch' => 'yes',
			'rate_label_igic'       => 'IGIC',
			'rate_label_ipsi'       => 'IPSI',
			'rate_ids'              => array(),
			'rate_values'           => array(),
			'rate_archive'          => array(),
			'excluded_classes'      => array(),
			'synced_state'          => array(),
		);
		foreach ( array( 'ceuta', 'melilla' ) as $city ) {
			foreach ( array( '21', '10', '4', '0', 'tobacco' ) as $vat ) {
				$defaults[ "ipsi_{$city}_{$vat}" ] = '';
			}
			$defaults[ "ipsi_{$city}_class_overrides" ] = array();
		}
		foreach ( self::REGIONS as $region ) {
			$defaults[ "matrix_{$region}" ] = array();
		}
		foreach ( array( 'canarias', 'ceuta', 'melilla' ) as $region ) {
			$defaults[ "limit_{$region}_max_amount" ] = '';
			$defaults[ "limit_{$region}_categories" ] = array();
		}
		return $defaults;
	}

	/**
	 * Options reader.
	 *
	 * @return Options
	 */
	public static function options() {
		return new Options( self::PREFIX, self::defaults() );
	}

	/**
	 * Sanitizes the fields of this plugin's settings tab (other options are returned untouched).
	 *
	 * @param mixed $value  Value from WooCommerce.
	 * @param array $option Field definition.
	 * @return mixed
	 */
	public static function sanitize_option( $value, $option = array() ) {
		$id = isset( $option['id'] ) ? (string) $option['id'] : '';
		if ( 0 !== strpos( $id, self::PREFIX ) ) {
			return $value;
		}
		$key = substr( $id, strlen( self::PREFIX ) );

		if ( preg_match( '/^igic_(21|10|4|0|tobacco)$/', $key ) ) {
			$clean = self::sanitize_rate( $value );
			if ( '' === $clean ) {
				$defaults = self::defaults();
				$clean    = $defaults[ $key ];
			}
			return $clean;
		}
		if ( preg_match( '/^ipsi_(ceuta|melilla)_(21|10|4|0|tobacco)$/', $key ) || preg_match( '/^(igic|ipsi_ceuta|ipsi_melilla)_class_overrides\[/', $key ) ) {
			return self::sanitize_rate( $value );
		}
		if ( preg_match( '/^matrix_(peninsula|canarias|ceuta|melilla)\[(peninsula|canarias|ceuta|melilla)\]$/', $key, $m ) ) {
			// Only treatments that make sense for the destination (IGIC to the Canary Islands, IPSI to Ceuta or Melilla).
			return ( is_string( $value ) && in_array( $value, Rules::treatments_for( $m[2] ), true ) ) ? $value : '';
		}
		if ( 'excluded_classes' === $key ) {
			$slugs = array();
			foreach ( (array) $value as $slug ) {
				if ( is_string( $slug ) && preg_match( '/^[a-z0-9%_-]+$/', $slug ) ) {
					$slugs[] = $slug;
				}
			}
			return array_values( array_unique( $slugs ) );
		}
		if ( in_array( $key, array( 'rate_label_igic', 'rate_label_ipsi' ), true ) ) {
			return is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '';
		}
		if ( preg_match( '/^limit_(canarias|ceuta|melilla)_max_amount$/', $key ) ) {
			if ( ! is_scalar( $value ) || '' === trim( (string) $value ) ) {
				return '';
			}
			$number = Core\Sanitize::decimal( (string) $value, -1.0 );
			return $number < 0 ? '' : rtrim( rtrim( number_format( $number, 2, '.', '' ), '0' ), '.' );
		}
		if ( preg_match( '/^limit_(canarias|ceuta|melilla)_categories$/', $key ) ) {
			$ids = array_filter( array_map( 'absint', array_filter( (array) $value, 'is_numeric' ) ) );
			return array_values( $ids );
		}
		if ( 'store_region' === $key ) {
			return in_array( $value, array_merge( array( 'auto' ), self::REGIONS ), true ) ? $value : 'auto';
		}
		return $value;
	}

	/**
	 * A percent between 0 and 100 as a plain decimal string ("9,5" → "9.5"); "" if empty or invalid.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function sanitize_rate( $value ) {
		if ( ! is_scalar( $value ) || '' === trim( (string) $value ) ) {
			return '';
		}
		$number = Core\Sanitize::decimal( (string) $value, -1.0 );
		if ( $number < 0 || $number > 100 ) {
			return '';
		}
		return rtrim( rtrim( number_format( $number, 4, '.', '' ), '0' ), '.' );
	}
}
