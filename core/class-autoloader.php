<?php
/**
 * WordPress-style class autoloader.
 *
 * Generated copy of core/src made by tools/sync-core.php. Do not edit it here.
 *
 * @package CanariasCeutaMelilla\Core
 */

namespace CanariasCeutaMelilla\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Maps "Prefix\Sub_Ns\Foo_Bar" to "{dir}/sub-ns/class-foo-bar.php".
 */
final class Autoloader {

	/**
	 * Registers an autoloader for a namespace prefix.
	 *
	 * @param string $prefix Namespace prefix, with trailing backslash.
	 * @param string $dir    Base directory without trailing slash.
	 */
	public static function register( $prefix, $dir ) {
		spl_autoload_register(
			static function ( $class_name ) use ( $prefix, $dir ) {
				$file = self::class_to_file( $class_name, $prefix, $dir );
				if ( '' !== $file && is_readable( $file ) ) {
					require $file;
				}
			}
		);
	}

	/**
	 * File for a class, or empty string if the class is outside the prefix.
	 *
	 * @param string $class_name Fully qualified class name.
	 * @param string $prefix     Namespace prefix.
	 * @param string $dir        Base directory.
	 * @return string
	 */
	public static function class_to_file( $class_name, $prefix, $dir ) {
		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return '';
		}
		$parts  = explode( '\\', substr( $class_name, strlen( $prefix ) ) );
		$class  = array_pop( $parts );
		$subdir = '';
		if ( $parts ) {
			$subdir = strtolower( str_replace( '_', '-', implode( '/', $parts ) ) ) . '/';
		}
		return $dir . '/' . $subdir . 'class-' . strtolower( str_replace( '_', '-', $class ) ) . '.php';
	}
}
