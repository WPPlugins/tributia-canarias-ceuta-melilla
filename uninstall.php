<?php
/**
 * Uninstall: deletes the plugin options and its IGIC / IPSI rate rows.
 *
 * Only rows created by the plugin that still have the inert country "ZZ" are deleted (never a rate of
 * the store). They can only be deleted while WooCommerce is active; if it is not, they stay inert.
 * Orders keep their tax lines (fiscal records of the store); they are never touched.
 *
 * @package CanariasCeutaMelilla
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/core/class-autoloader.php';
\CanariasCeutaMelilla\Core\Autoloader::register( 'CanariasCeutaMelilla\\Core\\', __DIR__ . '/core' );
\CanariasCeutaMelilla\Core\Autoloader::register( 'CanariasCeutaMelilla\\', __DIR__ . '/includes' );

if ( class_exists( 'WC_Tax' ) ) {
	\CanariasCeutaMelilla\Plugin::rate_rows()->remove_all();
}

foreach ( \CanariasCeutaMelilla\Settings::options()->all_names() as $ccmig_option ) {
	delete_option( $ccmig_option );
}
