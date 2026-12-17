<?php
/**
 * Customs notice, region mismatch and shipping limits (pure logic).
 *
 * @package CanariasCeutaMelilla
 */

namespace CanariasCeutaMelilla;

use CanariasCeutaMelilla\Core\Options;
use CanariasCeutaMelilla\Core\Region_Detector;
use CanariasCeutaMelilla\Core\Sanitize;

defined( 'ABSPATH' ) || exit;

/**
 * Decisions shown or enforced at checkout. Checkout_Checks connects them to WooCommerce.
 */
class Destination_Checks {

	/**
	 * Options.
	 *
	 * @var Options
	 */
	private $options;

	/**
	 * Rules.
	 *
	 * @var Rules
	 */
	private $rules;

	/**
	 * Constructor.
	 *
	 * @param Options $options Options.
	 * @param Rules   $rules   Rules.
	 */
	public function __construct( Options $options, Rules $rules ) {
		$this->options = $options;
		$this->rules   = $rules;
	}

	/**
	 * Destination region of an address, or "" when not handled (foreign or incomplete).
	 *
	 * @param string $country  Country.
	 * @param string $state    State.
	 * @param string $postcode Postcode.
	 * @return string
	 */
	private function destination( $country, $state, $postcode ) {
		return Tax_Integration::destination(
			array(
				'country'  => $country,
				'state'    => $state,
				'postcode' => $postcode,
			)
		);
	}

	/**
	 * Customs notice for an address, or "" when not needed: the goods leave the store's customs
	 * territory (peninsula and Balearic Islands, Canary Islands, Ceuta and Melilla are different ones).
	 *
	 * @param string $country  Country.
	 * @param string $state    State.
	 * @param string $postcode Postcode.
	 * @return string
	 */
	public function customs_notice( $country, $state, $postcode ) {
		if ( ! $this->options->get_bool( 'customs_notice' ) ) {
			return '';
		}
		$destination = $this->destination( $country, $state, $postcode );
		if ( '' === $destination || $destination === $this->rules->store_region() ) {
			return '';
		}
		$text = trim( (string) $this->options->get( 'customs_notice_text' ) );
		return '' !== $text ? $text : __( 'Your order may have customs costs or import taxes payable by the recipient.', 'tributia-canarias-ceuta-melilla' );
	}

	/**
	 * Error when province and postcode belong to different tax territories (the tax would be wrong).
	 *
	 * @param string $country  Country.
	 * @param string $state    State.
	 * @param string $postcode Postcode.
	 * @return string Message, or "" when fine.
	 */
	public function region_mismatch_error( $country, $state, $postcode ) {
		if ( ! $this->options->get_bool( 'block_region_mismatch' ) || 'ES' !== strtoupper( (string) $country ) ) {
			return '';
		}
		// WooCommerce accepts any five digits; a prefix outside 01-52 does not exist in Spain.
		if ( '' !== trim( (string) $postcode ) && ! Region_Detector::is_valid_postcode( $postcode ) ) {
			return __( 'The postcode is not a valid Spanish postcode. Please check the address: taxes depend on it.', 'tributia-canarias-ceuta-melilla' );
		}
		$result = Region_Detector::detect( $country, $state, $postcode );
		if ( ! $result->region_mismatch ) {
			return '';
		}
		return __( 'The postcode does not match the province (for example, a Canary Islands postcode with a peninsula province). Please check the address: taxes depend on it.', 'tributia-canarias-ceuta-melilla' );
	}

	/**
	 * Errors for the shipping limits of the destination.
	 *
	 * @param string $country  Country.
	 * @param string $state    State.
	 * @param string $postcode Postcode.
	 * @param float  $total    Cart total (with shipping and taxes, as the customer pays it).
	 * @param array  $items    Items: array( 'name' => string, 'categories' => int[] ).
	 * @return string[]
	 */
	public function limit_errors( $country, $state, $postcode, $total, array $items ) {
		$destination = $this->destination( $country, $state, $postcode );
		if ( ! in_array( $destination, array( 'canarias', 'ceuta', 'melilla' ), true ) || $destination === $this->rules->store_region() ) {
			return array();
		}
		$errors = array();
		$names  = array(
			'canarias' => __( 'the Canary Islands', 'tributia-canarias-ceuta-melilla' ),
			'ceuta'    => __( 'Ceuta', 'tributia-canarias-ceuta-melilla' ),
			'melilla'  => __( 'Melilla', 'tributia-canarias-ceuta-melilla' ),
		);

		$max = trim( (string) $this->options->get( "limit_{$destination}_max_amount" ) );
		if ( '' !== $max ) {
			$limit = Sanitize::decimal( $max, -1.0 );
			if ( $limit >= 0 && round( (float) $total, 2 ) > round( $limit, 2 ) ) {
				$errors[] = sprintf(
					/* translators: 1: destination, 2: maximum amount. */
					__( 'Orders to %1$s cannot exceed %2$s €.', 'tributia-canarias-ceuta-melilla' ),
					$names[ $destination ],
					str_replace( '.', ',', (string) $limit )
				);
			}
		}

		$blocked = array_map( 'intval', (array) $this->options->get( "limit_{$destination}_categories" ) );
		if ( $blocked ) {
			$products = array();
			foreach ( $items as $item ) {
				$categories = isset( $item['categories'] ) ? array_map( 'intval', (array) $item['categories'] ) : array();
				if ( array_intersect( $categories, $blocked ) ) {
					$products[] = isset( $item['name'] ) ? (string) $item['name'] : '';
				}
			}
			if ( $products ) {
				$errors[] = sprintf(
					/* translators: 1: destination, 2: product names. */
					__( 'These products cannot be shipped to %1$s: %2$s.', 'tributia-canarias-ceuta-melilla' ),
					$names[ $destination ],
					implode( ', ', array_unique( $products ) )
				);
			}
		}
		return $errors;
	}
}
