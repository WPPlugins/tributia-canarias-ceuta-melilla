<?php
/**
 * Detection of the Spanish fiscal region of an address.
 *
 * Generated copy of core/src made by tools/sync-core.php. Do not edit it here.
 *
 * @package CanariasCeutaMelilla\Core
 */

namespace CanariasCeutaMelilla\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Detects whether an address belongs to the peninsula and Balearic Islands, the Canary Islands,
 * Ceuta, Melilla or is outside Spain.
 *
 * This is geography, not tax rates: the first two digits of a Spanish postcode identify the
 * province (01 to 52). Canary Islands: 35 (Las Palmas) and 38 (Santa Cruz de Tenerife).
 * Ceuta: 51. Melilla: 52. Province codes are the ones used by WooCommerce.
 */
final class Region_Detector {

	const PENINSULA     = 'peninsula';
	const CANARIAS      = 'canarias';
	const CEUTA         = 'ceuta';
	const MELILLA       = 'melilla';
	const OUTSIDE_SPAIN = 'outside_spain';
	const UNKNOWN       = 'unknown';

	/**
	 * WooCommerce province code => postcode prefix.
	 *
	 * @var array<string,string>
	 */
	const STATE_PREFIXES = array(
		'VI' => '01',
		'AB' => '02',
		'A'  => '03',
		'AL' => '04',
		'AV' => '05',
		'BA' => '06',
		'PM' => '07',
		'B'  => '08',
		'BU' => '09',
		'CC' => '10',
		'CA' => '11',
		'CS' => '12',
		'CR' => '13',
		'CO' => '14',
		'C'  => '15',
		'CU' => '16',
		'GI' => '17',
		'GR' => '18',
		'GU' => '19',
		'SS' => '20',
		'H'  => '21',
		'HU' => '22',
		'J'  => '23',
		'LE' => '24',
		'L'  => '25',
		'LO' => '26',
		'LU' => '27',
		'M'  => '28',
		'MA' => '29',
		'MU' => '30',
		'NA' => '31',
		'OR' => '32',
		'O'  => '33',
		'P'  => '34',
		'GC' => '35',
		'PO' => '36',
		'SA' => '37',
		'TF' => '38',
		'S'  => '39',
		'SG' => '40',
		'SE' => '41',
		'SO' => '42',
		'T'  => '43',
		'TE' => '44',
		'TO' => '45',
		'V'  => '46',
		'VA' => '47',
		'BI' => '48',
		'ZA' => '49',
		'Z'  => '50',
		'CE' => '51',
		'ML' => '52',
	);

	/**
	 * Postcode prefix => special region.
	 *
	 * @var array<string,string>
	 */
	const SPECIAL_PREFIXES = array(
		'35' => self::CANARIAS,
		'38' => self::CANARIAS,
		'51' => self::CEUTA,
		'52' => self::MELILLA,
	);

	/**
	 * Detects the fiscal region. The postcode wins over the province when both are valid.
	 *
	 * @param string $country  ISO country code.
	 * @param string $state    WooCommerce province code.
	 * @param string $postcode Postcode.
	 * @return Region_Result
	 */
	public static function detect( $country, $state = '', $postcode = '' ) {
		$country = strtoupper( trim( (string) $country ) );
		if ( '' !== $country && 'ES' !== $country ) {
			return new Region_Result( self::OUTSIDE_SPAIN, 'country' );
		}

		$postcode        = self::normalize_postcode( $postcode );
		$state           = strtoupper( trim( (string) $state ) );
		$postcode_region = self::is_valid_postcode( $postcode ) ? self::region_for_prefix( substr( $postcode, 0, 2 ) ) : '';
		$state_prefix    = isset( self::STATE_PREFIXES[ $state ] ) ? self::STATE_PREFIXES[ $state ] : '';
		$state_region    = '' !== $state_prefix ? self::region_for_prefix( $state_prefix ) : '';

		$mismatch        = '' !== $postcode_region && '' !== $state_prefix && substr( $postcode, 0, 2 ) !== $state_prefix;
		$region_mismatch = $mismatch && $postcode_region !== $state_region;

		if ( '' !== $postcode_region ) {
			return new Region_Result( $postcode_region, 'postcode', $postcode_region, $state_region, $mismatch, $region_mismatch );
		}
		if ( '' !== $state_region ) {
			return new Region_Result( $state_region, 'state', '', $state_region );
		}
		return new Region_Result( self::UNKNOWN, '' );
	}

	/**
	 * Whether a postcode is a valid Spanish postcode (5 digits, prefix 01 to 52).
	 *
	 * @param string $postcode Postcode.
	 * @return bool
	 */
	public static function is_valid_postcode( $postcode ) {
		$postcode = self::normalize_postcode( $postcode );
		if ( ! preg_match( '/^[0-9]{5}$/', $postcode ) ) {
			return false;
		}
		$prefix = (int) substr( $postcode, 0, 2 );
		return $prefix >= 1 && $prefix <= 52;
	}

	/**
	 * Province code for a postcode, or empty string.
	 *
	 * @param string $postcode Postcode.
	 * @return string
	 */
	public static function state_for_postcode( $postcode ) {
		$postcode = self::normalize_postcode( $postcode );
		if ( ! self::is_valid_postcode( $postcode ) ) {
			return '';
		}
		$state = array_search( substr( $postcode, 0, 2 ), self::STATE_PREFIXES, true );
		return false === $state ? '' : $state;
	}

	/**
	 * All province => prefix pairs.
	 *
	 * @return array<string,string>
	 */
	public static function state_prefixes() {
		return self::STATE_PREFIXES;
	}

	/**
	 * Whether a region is the Canary Islands, Ceuta or Melilla.
	 *
	 * @param string $region Region.
	 * @return bool
	 */
	public static function is_special_territory( $region ) {
		return in_array( $region, array( self::CANARIAS, self::CEUTA, self::MELILLA ), true );
	}

	/**
	 * Region for a two-digit prefix.
	 *
	 * @param string $prefix Prefix.
	 * @return string
	 */
	private static function region_for_prefix( $prefix ) {
		return isset( self::SPECIAL_PREFIXES[ $prefix ] ) ? self::SPECIAL_PREFIXES[ $prefix ] : self::PENINSULA;
	}

	/**
	 * Removes whitespace from a postcode.
	 *
	 * @param mixed $postcode Postcode.
	 * @return string
	 */
	private static function normalize_postcode( $postcode ) {
		return is_scalar( $postcode ) ? (string) preg_replace( '/\s+/', '', (string) $postcode ) : '';
	}
}
