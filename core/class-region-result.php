<?php
/**
 * Result of detecting the fiscal region of an address.
 *
 * Generated copy of core/src made by tools/sync-core.php. Do not edit it here.
 *
 * @package CanariasCeutaMelilla\Core
 */

namespace CanariasCeutaMelilla\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Value object returned by Region_Detector::detect().
 */
final class Region_Result {

	/**
	 * Final region (one of the Region_Detector constants).
	 *
	 * @var string
	 */
	public $region;

	/**
	 * What decided the region: "postcode", "state", "country" or "" when unknown.
	 *
	 * @var string
	 */
	public $source;

	/**
	 * Region according to the postcode ("" when the postcode is not valid).
	 *
	 * @var string
	 */
	public $postcode_region;

	/**
	 * Region according to the province ("" when the province is not known).
	 *
	 * @var string
	 */
	public $state_region;

	/**
	 * True when province and postcode are both valid but do not belong to the same province.
	 *
	 * @var bool
	 */
	public $mismatch;

	/**
	 * True when province and postcode point to different fiscal regions (the important case).
	 *
	 * @var bool
	 */
	public $region_mismatch;

	/**
	 * Constructor.
	 *
	 * @param string $region          Region.
	 * @param string $source          Source.
	 * @param string $postcode_region Region from postcode.
	 * @param string $state_region    Region from province.
	 * @param bool   $mismatch        Province mismatch.
	 * @param bool   $region_mismatch Region mismatch.
	 */
	public function __construct( $region, $source, $postcode_region = '', $state_region = '', $mismatch = false, $region_mismatch = false ) {
		$this->region          = $region;
		$this->source          = $source;
		$this->postcode_region = $postcode_region;
		$this->state_region    = $state_region;
		$this->mismatch        = $mismatch;
		$this->region_mismatch = $region_mismatch;
	}
}
