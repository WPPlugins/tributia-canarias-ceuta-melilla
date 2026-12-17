<?php
/**
 * Sanitizing helpers shared by the plugins.
 *
 * Generated copy of core/src made by tools/sync-core.php. Do not edit it here.
 *
 * @package CanariasCeutaMelilla\Core
 */

namespace CanariasCeutaMelilla\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Pure sanitizing helpers (no WordPress dependencies).
 */
final class Sanitize {

	/**
	 * Parses a decimal number typed in Spanish ("5,2", "1.234,56") or English ("5.2", "1,234.56")
	 * notation. Percent and euro signs and spaces are ignored.
	 *
	 * @param mixed $value          Raw value.
	 * @param float $default_value  Value returned when the input is not a valid number.
	 * @param bool  $allow_negative Whether negative numbers are accepted.
	 * @return float
	 */
	public static function decimal( $value, $default_value = 0.0, $allow_negative = false ) {
		if ( is_int( $value ) || is_float( $value ) ) {
			$number = (float) $value;
			return ( $number < 0 && ! $allow_negative ) ? (float) $default_value : $number;
		}
		if ( ! is_string( $value ) ) {
			return (float) $default_value;
		}

		$clean = preg_replace( '/[\s%€\x{00A0}]+/u', '', $value );
		if ( ! is_string( $clean ) || '' === $clean ) {
			return (float) $default_value;
		}

		$last_comma = strrpos( $clean, ',' );
		$last_dot   = strrpos( $clean, '.' );
		if ( false !== $last_comma && false !== $last_dot ) {
			// The last separator is the decimal one; the other one groups thousands.
			if ( $last_comma > $last_dot ) {
				$clean = str_replace( array( '.', ',' ), array( '', '.' ), $clean );
			} else {
				$clean = str_replace( ',', '', $clean );
			}
		} elseif ( false !== $last_comma ) {
			$clean = str_replace( ',', '.', $clean );
		} elseif ( preg_match( '/^-?[1-9][0-9]{0,2}(\.[0-9]{3})+$/', $clean ) ) {
			// Only dots, each followed by exactly three digits ("3.000", "1.000.000"): Spanish thousands.
			$clean = str_replace( '.', '', $clean );
		}

		if ( ! preg_match( '/^-?[0-9]+(\.[0-9]+)?$/', $clean ) ) {
			return (float) $default_value;
		}

		$number = (float) $clean;
		if ( $number < 0 && ! $allow_negative ) {
			return (float) $default_value;
		}
		return $number;
	}

	/**
	 * Normalizes a checkbox-like value to "yes" or "no".
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function yes_no( $value ) {
		return ( true === $value || 'yes' === $value || '1' === $value || 1 === $value ) ? 'yes' : 'no';
	}

	/**
	 * Returns the value if it is one of the allowed choices, otherwise the default.
	 *
	 * @param mixed    $value         Raw value.
	 * @param string[] $choices       Allowed values.
	 * @param string   $default_value Default.
	 * @return string
	 */
	public static function choice( $value, array $choices, $default_value ) {
		return ( is_string( $value ) && in_array( $value, $choices, true ) ) ? $value : $default_value;
	}
}
