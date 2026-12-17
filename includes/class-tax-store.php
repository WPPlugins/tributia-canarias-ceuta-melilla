<?php
/**
 * Thin adapter over the WooCommerce tax rate tables.
 *
 * @package CanariasCeutaMelilla
 */

namespace CanariasCeutaMelilla;

defined( 'ABSPATH' ) || exit;

/**
 * Wraps the static WC_Tax API so the rest of the plugin can be unit tested with an in-memory store.
 * WC_Tax uses $wpdb->prepare internally and clears its own caches.
 */
class Tax_Store {

	/**
	 * Slugs of the additional tax classes (the standard class "" is not included).
	 *
	 * @return string[]
	 */
	public function class_slugs() {
		return \WC_Tax::get_tax_class_slugs();
	}

	/**
	 * Additional tax classes: real slug => name.
	 *
	 * @return array<string,string>
	 */
	public function class_names() {
		$out = array();
		foreach ( \WC_Tax::get_tax_rate_classes() as $class ) {
			$out[ (string) $class->slug ] = (string) $class->name;
		}
		return $out;
	}

	/**
	 * Rate rows of a tax class.
	 *
	 * @param string $slug Class slug.
	 * @return object[] Keyed by rate id.
	 */
	public function rates_for_class( $slug ) {
		return \WC_Tax::get_rates_for_tax_class( $slug );
	}

	/**
	 * Inserts a rate row.
	 *
	 * @param array $row Row.
	 * @return int Rate id.
	 */
	public function insert( array $row ) {
		return (int) \WC_Tax::_insert_tax_rate( $row );
	}

	/**
	 * Updates a rate row.
	 *
	 * @param int   $id  Rate id.
	 * @param array $row Row.
	 */
	public function update( $id, array $row ) {
		\WC_Tax::_update_tax_rate( (int) $id, $row );
	}

	/**
	 * Deletes a rate row.
	 *
	 * @param int $id Rate id.
	 */
	public function delete( $id ) {
		\WC_Tax::_delete_tax_rate( (int) $id );
	}

	/**
	 * Whether a rate row exists.
	 *
	 * @param int $id Rate id.
	 * @return bool
	 */
	public function exists( $id ) {
		$row = \WC_Tax::_get_tax_rate( (int) $id );
		return ! empty( $row );
	}
}
