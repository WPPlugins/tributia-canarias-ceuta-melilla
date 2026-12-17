<?php
/**
 * Capability and nonce checks.
 *
 * Generated copy of core/src made by tools/sync-core.php. Do not edit it here.
 *
 * @package CanariasCeutaMelilla\Core
 */

namespace CanariasCeutaMelilla\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Small wrappers so every admin action checks capability and nonce the same way.
 */
final class Permissions {

	const CAPABILITY = 'manage_woocommerce';

	/**
	 * Whether the current user can manage WooCommerce.
	 *
	 * @return bool
	 */
	public static function can_manage() {
		return (bool) current_user_can( self::CAPABILITY );
	}

	/**
	 * Verifies a nonce sent in the current request.
	 *
	 * @param string $action Nonce action.
	 * @param string $field  Request field holding the nonce.
	 * @return bool
	 */
	public static function verify_nonce( $action, $field = '_wpnonce' ) {
		if ( ! isset( $_REQUEST[ $field ] ) || ! is_string( $_REQUEST[ $field ] ) ) {
			return false;
		}
		$nonce = sanitize_text_field( wp_unslash( $_REQUEST[ $field ] ) );
		return false !== wp_verify_nonce( $nonce, $action );
	}

	/**
	 * Capability plus nonce: the check every admin form or action must pass.
	 *
	 * @param string $action Nonce action.
	 * @param string $field  Request field holding the nonce.
	 * @return bool
	 */
	public static function can_manage_request( $action, $field = '_wpnonce' ) {
		return self::verify_nonce( $action, $field ) && self::can_manage();
	}
}
