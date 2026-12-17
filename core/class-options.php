<?php
/**
 * Prefixed options with defaults.
 *
 * Generated copy of core/src made by tools/sync-core.php. Do not edit it here.
 *
 * @package CanariasCeutaMelilla\Core
 */

namespace CanariasCeutaMelilla\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Reads plugin options stored as individual WordPress options with a common prefix.
 * Every option has a default value, so tax rates and thresholds are never hidden constants.
 */
class Options {

	/**
	 * Option name prefix, for example "dfnifwc_".
	 *
	 * @var string
	 */
	private $prefix;

	/**
	 * Defaults keyed by option key (without prefix).
	 *
	 * @var array<string,mixed>
	 */
	private $defaults;

	/**
	 * Constructor.
	 *
	 * @param string $prefix   Prefix.
	 * @param array  $defaults Defaults.
	 */
	public function __construct( $prefix, array $defaults ) {
		$this->prefix   = $prefix;
		$this->defaults = $defaults;
	}

	/**
	 * Full option name.
	 *
	 * @param string $key Key without prefix.
	 * @return string
	 */
	public function name( $key ) {
		return $this->prefix . $key;
	}

	/**
	 * All option names (used on uninstall).
	 *
	 * @return string[]
	 */
	public function all_names() {
		return array_map( array( $this, 'name' ), array_keys( $this->defaults ) );
	}

	/**
	 * Default value of a key.
	 *
	 * @param string $key Key.
	 * @return mixed
	 */
	public function default_value( $key ) {
		return array_key_exists( $key, $this->defaults ) ? $this->defaults[ $key ] : '';
	}

	/**
	 * Raw option value.
	 *
	 * @param string $key Key.
	 * @return mixed
	 */
	public function get( $key ) {
		return get_option( $this->name( $key ), $this->default_value( $key ) );
	}

	/**
	 * Boolean option stored as "yes"/"no".
	 *
	 * @param string $key Key.
	 * @return bool
	 */
	public function get_bool( $key ) {
		return 'yes' === Sanitize::yes_no( $this->get( $key ) );
	}

	/**
	 * Decimal option. Invalid stored values fall back to the default.
	 *
	 * @param string $key Key.
	 * @return float
	 */
	public function get_float( $key ) {
		$default_value = Sanitize::decimal( $this->default_value( $key ), 0.0 );
		return Sanitize::decimal( $this->get( $key ), $default_value );
	}
}
