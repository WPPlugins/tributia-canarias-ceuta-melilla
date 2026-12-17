<?php
/**
 * Result of validating a tax identification number.
 *
 * Generated copy of core/src made by tools/sync-core.php. Do not edit it here.
 *
 * @package CanariasCeutaMelilla\Core
 */

namespace CanariasCeutaMelilla\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Immutable value object with the outcome of a tax ID validation.
 */
final class Tax_Id_Result {

	const TYPE_NIF    = 'nif';
	const TYPE_NIE    = 'nie';
	const TYPE_CIF    = 'cif';
	const TYPE_EU_VAT = 'eu_vat';

	const ERROR_EMPTY          = 'empty';
	const ERROR_FORMAT         = 'format';
	const ERROR_CONTROL        = 'control';
	const ERROR_EU_NOT_ALLOWED = 'eu_not_allowed';

	/**
	 * Detected type (one of the TYPE_* constants) or empty string when unknown.
	 *
	 * @var string
	 */
	public $type;

	/**
	 * Normalized value: uppercase, without spaces, dots or hyphens.
	 *
	 * @var string
	 */
	public $normalized;

	/**
	 * Error code (one of the ERROR_* constants) or empty string when valid.
	 *
	 * @var string
	 */
	public $error;

	/**
	 * Two-letter country code ("ES" for Spanish IDs, the VAT prefix for EU numbers).
	 *
	 * @var string
	 */
	public $country;

	/**
	 * Constructor.
	 *
	 * @param string $normalized Normalized value.
	 * @param string $type       Type.
	 * @param string $error      Error code.
	 * @param string $country    Country code.
	 */
	public function __construct( $normalized, $type, $error = '', $country = '' ) {
		$this->normalized = (string) $normalized;
		$this->type       = (string) $type;
		$this->error      = (string) $error;
		$this->country    = (string) $country;
	}

	/**
	 * Whether the value is valid.
	 *
	 * @return bool
	 */
	public function is_valid() {
		return '' === $this->error;
	}
}
