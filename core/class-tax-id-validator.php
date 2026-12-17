<?php
/**
 * Validation of Spanish tax IDs (NIF, NIE, CIF) and EU VAT numbers.
 *
 * Generated copy of core/src made by tools/sync-core.php. Do not edit it here.
 *
 * @package CanariasCeutaMelilla\Core
 */

namespace CanariasCeutaMelilla\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Stateless validator. It has no WordPress dependencies so it can be unit tested in isolation.
 *
 * Supported formats:
 * - NIF (DNI): 8 digits + control letter (number modulo 23).
 * - NIF K/L/M: special NIFs for minors and non-residents: letter + 7 digits + control letter (modulo 23).
 * - NIE: X, Y or Z + 7 digits + control letter (X=0, Y=1, Z=2, then modulo 23).
 * - CIF: entity letter + 7 digits + control (digit or letter depending on the entity type).
 * - EU VAT number (optional): EU country prefix + 2 to 12 characters, basic format check only.
 *   With the ES prefix the Spanish part is validated with the algorithms above.
 */
final class Tax_Id_Validator {

	/**
	 * Control letters for NIF and NIE, indexed by number modulo 23.
	 */
	const NIF_LETTERS = 'TRWAGMYFPDXBNJZSQVHLCKE';

	/**
	 * Control letters for CIF, indexed by the control digit.
	 */
	const CIF_LETTERS = 'JABCDEFGHI';

	/**
	 * CIF entity types whose control must be a digit.
	 */
	const CIF_DIGIT_TYPES = 'ABEH';

	/**
	 * CIF entity types whose control must be a letter.
	 */
	const CIF_LETTER_TYPES = 'NPQRSW';

	/**
	 * EU VAT prefixes (Greece uses EL, Northern Ireland uses XI).
	 */
	const EU_PREFIXES = array( 'AT', 'BE', 'BG', 'CY', 'CZ', 'DE', 'DK', 'EE', 'EL', 'ES', 'FI', 'FR', 'HR', 'HU', 'IE', 'IT', 'LT', 'LU', 'LV', 'MT', 'NL', 'PL', 'PT', 'RO', 'SE', 'SI', 'SK', 'XI' );

	/**
	 * Normalizes user input: uppercase and without whitespace, dots or hyphens.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function normalize( $value ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		$value = preg_replace( '/[\s\x{00A0}.\-]+/u', '', (string) $value );
		return strtoupper( (string) $value );
	}

	/**
	 * Validates a tax ID.
	 *
	 * @param mixed $value   Raw value as typed by the customer.
	 * @param array $options {
	 *     Optional.
	 *     @type bool $allow_eu_vat Accept EU VAT numbers with a country prefix. Default false.
	 * }
	 * @return Tax_Id_Result
	 */
	public static function validate( $value, array $options = array() ) {
		$allow_eu = ! empty( $options['allow_eu_vat'] );
		$id       = self::normalize( $value );

		if ( '' === $id ) {
			return new Tax_Id_Result( '', '', Tax_Id_Result::ERROR_EMPTY );
		}

		// Spanish IDs never start with two letters, EU VAT numbers always do.
		if ( preg_match( '/^([A-Z]{2})(.+)$/', $id, $m ) && in_array( $m[1], self::EU_PREFIXES, true ) ) {
			if ( ! $allow_eu ) {
				return new Tax_Id_Result( $id, Tax_Id_Result::TYPE_EU_VAT, Tax_Id_Result::ERROR_EU_NOT_ALLOWED, $m[1] );
			}
			return self::validate_eu_vat( $id, $m[1], $m[2] );
		}

		return self::validate_spanish( $id );
	}

	/**
	 * Validates an EU VAT number. Only the basic format is checked, except for Spain.
	 *
	 * @param string $id      Normalized full ID.
	 * @param string $country Country prefix.
	 * @param string $rest    Part after the prefix.
	 * @return Tax_Id_Result
	 */
	private static function validate_eu_vat( $id, $country, $rest ) {
		if ( 'ES' === $country ) {
			$spanish = self::validate_spanish( $rest );
			return new Tax_Id_Result( $id, Tax_Id_Result::TYPE_EU_VAT, $spanish->error, 'ES' );
		}

		if ( ! preg_match( '/^[0-9A-Z+*]{2,12}$/', $rest ) ) {
			return new Tax_Id_Result( $id, Tax_Id_Result::TYPE_EU_VAT, Tax_Id_Result::ERROR_FORMAT, $country );
		}

		return new Tax_Id_Result( $id, Tax_Id_Result::TYPE_EU_VAT, '', $country );
	}

	/**
	 * Validates a Spanish NIF, NIE or CIF.
	 *
	 * @param string $id Normalized ID.
	 * @return Tax_Id_Result
	 */
	private static function validate_spanish( $id ) {
		if ( preg_match( '/^([0-9]{8})([A-Z])$/', $id, $m ) ) {
			return self::control_letter_result( $id, Tax_Id_Result::TYPE_NIF, (int) $m[1], $m[2] );
		}

		if ( preg_match( '/^[KLM]([0-9]{7})([A-Z])$/', $id, $m ) ) {
			return self::control_letter_result( $id, Tax_Id_Result::TYPE_NIF, (int) $m[1], $m[2] );
		}

		if ( preg_match( '/^([XYZ])([0-9]{7})([A-Z])$/', $id, $m ) ) {
			$number = (int) ( strpos( 'XYZ', $m[1] ) . $m[2] );
			return self::control_letter_result( $id, Tax_Id_Result::TYPE_NIE, $number, $m[3] );
		}

		if ( preg_match( '/^([ABCDEFGHJNPQRSUVW])([0-9]{7})([0-9A-J])$/', $id, $m ) ) {
			return self::cif_result( $id, $m[1], $m[2], $m[3] );
		}

		return new Tax_Id_Result( $id, '', Tax_Id_Result::ERROR_FORMAT );
	}

	/**
	 * Builds the result for IDs controlled by a modulo 23 letter.
	 *
	 * @param string $id     Normalized ID.
	 * @param string $type   Type.
	 * @param int    $number Number to apply modulo 23 to.
	 * @param string $letter Letter typed.
	 * @return Tax_Id_Result
	 */
	private static function control_letter_result( $id, $type, $number, $letter ) {
		$expected = self::NIF_LETTERS[ $number % 23 ];
		$error    = ( $expected === $letter ) ? '' : Tax_Id_Result::ERROR_CONTROL;
		return new Tax_Id_Result( $id, $type, $error, 'ES' );
	}

	/**
	 * Builds the result for a CIF.
	 *
	 * @param string $id      Normalized ID.
	 * @param string $entity  Entity type letter.
	 * @param string $digits  Seven digits.
	 * @param string $control Control character typed.
	 * @return Tax_Id_Result
	 */
	private static function cif_result( $id, $entity, $digits, $control ) {
		$expected_digit  = (string) self::cif_control_digit( $digits );
		$expected_letter = self::CIF_LETTERS[ (int) $expected_digit ];

		if ( false !== strpos( self::CIF_DIGIT_TYPES, $entity ) ) {
			$ok = ( $control === $expected_digit );
		} elseif ( false !== strpos( self::CIF_LETTER_TYPES, $entity ) ) {
			$ok = ( $control === $expected_letter );
		} else {
			$ok = ( $control === $expected_digit || $control === $expected_letter );
		}

		return new Tax_Id_Result( $id, Tax_Id_Result::TYPE_CIF, $ok ? '' : Tax_Id_Result::ERROR_CONTROL, 'ES' );
	}

	/**
	 * Computes the CIF control digit.
	 *
	 * Digits in even positions (2nd, 4th, 6th) are added as they are. Digits in odd positions
	 * (1st, 3rd, 5th, 7th) are doubled and the digits of the result are added. The control is
	 * the difference between the last digit of the total and 10 (0 if the last digit is 0).
	 *
	 * @param string $digits Seven digits.
	 * @return int
	 */
	private static function cif_control_digit( $digits ) {
		$sum = 0;
		for ( $i = 0; $i < 7; $i++ ) {
			$digit = (int) $digits[ $i ];
			if ( 0 === $i % 2 ) {
				$double = $digit * 2;
				$sum   += intdiv( $double, 10 ) + ( $double % 10 );
			} else {
				$sum += $digit;
			}
		}
		return ( 10 - ( $sum % 10 ) ) % 10;
	}
}
