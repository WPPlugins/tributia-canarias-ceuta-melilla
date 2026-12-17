<?php
/**
 * IGIC and IPSI tax rate rows managed by the plugin.
 *
 * @package CanariasCeutaMelilla
 */

namespace CanariasCeutaMelilla;

use CanariasCeutaMelilla\Core\Options;

defined( 'ABSPATH' ) || exit;

/**
 * Keeps one WooCommerce tax rate row per tax (IGIC, IPSI Ceuta, IPSI Melilla), tax class and percent
 * above 0 %, so the local tax is a real WooCommerce tax line (label and percent stored in orders).
 *
 * The rows use the country code "ZZ", which never matches an address: WooCommerce never applies them
 * on its own; Tax_Integration adds them only when the rules say so.
 *
 * A row is never repurposed: WooCommerce reads the code, label and percent of a row again when an
 * order is refunded or recalculated, so changing a row would relabel older orders. When a percent
 * changes, a new row is created and the old one is kept, inert, in the archive (rate id => tax and
 * percent). Rows are only deleted on uninstall, and only rows of the plugin with country "ZZ".
 */
class Rate_Rows {

	/** Country code that never matches an address. */
	const INERT_COUNTRY = 'ZZ';

	/**
	 * Options.
	 *
	 * @var Options
	 */
	private $options;

	/**
	 * Rates.
	 *
	 * @var Rates
	 */
	private $rates;

	/**
	 * Tax store.
	 *
	 * @var Tax_Store
	 */
	private $store;

	/**
	 * Constructor.
	 *
	 * @param Options   $options Options.
	 * @param Rates     $rates   Rates.
	 * @param Tax_Store $store   Tax store.
	 */
	public function __construct( Options $options, Rates $rates, Tax_Store $store ) {
		$this->options = $options;
		$this->rates   = $rates;
		$this->store   = $store;
	}

	/**
	 * Row key.
	 *
	 * @param string $tax       Tax.
	 * @param string $tax_class Class slug.
	 * @return string
	 */
	public static function key( $tax, $tax_class ) {
		return $tax . '|' . $tax_class;
	}

	/**
	 * All class slugs, standard first.
	 *
	 * @return string[]
	 */
	private function class_slugs() {
		return array_merge( array( '' ), array_map( 'strval', $this->store->class_slugs() ) );
	}

	/**
	 * Creates the rows needed by the settings. Existing rows are reused only for the same tax, class
	 * and percent; nothing is deleted.
	 *
	 * @return array<string,int> Key => rate id.
	 */
	public function sync() {
		$old_values = $this->values();
		$archive    = $this->archive();
		$new        = array();
		$values     = array();

		// Installs from before the archive existed: keep their current rows known (only inert rows:
		// an id that now points to a rate of the store is never adopted).
		$inert = $this->inert_ids();
		foreach ( $this->ids() as $key => $id ) {
			if ( ! isset( $archive[ $id ] ) && isset( $old_values[ $key ] ) && (float) $old_values[ $key ] > 0 && in_array( $id, $inert, true ) ) {
				$archive[ $id ] = array(
					'tax'  => (string) explode( '|', (string) $key, 2 )[0],
					'rate' => (float) $old_values[ $key ],
				);
			}
		}

		foreach ( Rates::taxes() as $tax ) {
			foreach ( $this->class_slugs() as $slug ) {
				$rate = $this->rates->rate_for( $tax, $slug, $this->vat_rate_for_class( $slug, array_keys( $archive ) ) );
				if ( null === $rate ) {
					continue;
				}
				$key            = self::key( $tax, $slug );
				$values[ $key ] = (float) $rate;
				if ( $rate <= 0 ) {
					continue;
				}
				$row = $this->row( $tax, $slug, $rate );
				$id  = $this->reusable_row( $tax, $slug, $rate, $archive );
				if ( $id > 0 ) {
					// Same tax, class and percent: only the label can change.
					$this->store->update( $id, $row );
				} else {
					$id = $this->store->insert( $row );
				}
				$new[ $key ]    = $id;
				$archive[ $id ] = array(
					'tax'  => $tax,
					'rate' => (float) $rate,
				);
			}
		}

		update_option( $this->options->name( 'rate_ids' ), $new );
		update_option( $this->options->name( 'rate_values' ), $values );
		update_option( $this->options->name( 'rate_archive' ), $archive );
		return $new;
	}

	/**
	 * Existing plugin row (country ZZ) of a class with exactly this tax and percent, or 0.
	 *
	 * @param string $tax     Tax.
	 * @param string $slug    Class slug.
	 * @param float  $percent Percent.
	 * @param array  $archive Rate id => array( tax, rate ).
	 * @return int
	 */
	private function reusable_row( $tax, $slug, $percent, array $archive ) {
		foreach ( $this->store->rates_for_class( $slug ) as $id => $rate ) {
			$id = isset( $rate->tax_rate_id ) ? (int) $rate->tax_rate_id : (int) $id;
			if ( ! isset( $archive[ $id ] ) || $tax !== $archive[ $id ]['tax'] || ! self::is_inert( $rate ) ) {
				continue;
			}
			if ( abs( (float) $rate->tax_rate - (float) $percent ) < 0.00001 ) {
				return $id;
			}
		}
		return 0;
	}

	/**
	 * Whether a rate row has the inert country "ZZ".
	 *
	 * @param object $rate Rate row.
	 * @return bool
	 */
	private static function is_inert( $rate ) {
		return isset( $rate->tax_rate_country ) && self::INERT_COUNTRY === strtoupper( (string) $rate->tax_rate_country );
	}

	/**
	 * Ids of every inert row (country "ZZ") in the tax classes of the store.
	 *
	 * @return int[]
	 */
	private function inert_ids() {
		$ids = array();
		foreach ( $this->class_slugs() as $slug ) {
			foreach ( $this->store->rates_for_class( $slug ) as $id => $rate ) {
				if ( self::is_inert( $rate ) ) {
					$ids[] = isset( $rate->tax_rate_id ) ? (int) $rate->tax_rate_id : (int) $id;
				}
			}
		}
		return $ids;
	}

	/**
	 * Removes every row created by the plugin, current and archived, and only if its country is still
	 * "ZZ" (uninstall only: refunds of older orders made afterwards lose the IGIC / IPSI code).
	 */
	public function remove_all() {
		foreach ( array_intersect( $this->inert_ids(), $this->all_ids() ) as $id ) {
			$this->store->delete( $id );
		}
		update_option( $this->options->name( 'rate_ids' ), array() );
		update_option( $this->options->name( 'rate_values' ), array() );
		update_option( $this->options->name( 'rate_archive' ), array() );
	}

	/**
	 * Key => rate id of the rows currently applied.
	 *
	 * @return array<string,int>
	 */
	public function ids() {
		$ids = $this->options->get( 'rate_ids' );
		return is_array( $ids ) ? array_map( 'intval', $ids ) : array();
	}

	/**
	 * Every rate id the plugin created that may still be used by orders: current and archived.
	 *
	 * @return int[]
	 */
	public function all_ids() {
		return array_values( array_unique( array_merge( array_values( $this->ids() ), array_keys( $this->archive() ) ) ) );
	}

	/**
	 * Rate id => array( 'tax' => string, 'rate' => float ) of every row created by the plugin.
	 *
	 * @return array<int,array>
	 */
	public function archive() {
		$archive = $this->options->get( 'rate_archive' );
		$out     = array();
		if ( is_array( $archive ) ) {
			foreach ( $archive as $id => $data ) {
				if ( is_array( $data ) && isset( $data['tax'], $data['rate'] ) ) {
					$out[ (int) $id ] = array(
						'tax'  => (string) $data['tax'],
						'rate' => (float) $data['rate'],
					);
				}
			}
		}
		return $out;
	}

	/**
	 * Key => configured percent (0 included) of the last sync.
	 *
	 * @return array<string,float>
	 */
	private function values() {
		$values = $this->options->get( 'rate_values' );
		return is_array( $values ) ? $values : array();
	}

	/**
	 * Rate id for a tax and class, or 0.
	 *
	 * @param string $tax       Tax.
	 * @param string $tax_class Class slug.
	 * @return int
	 */
	public function id_for( $tax, $tax_class ) {
		$ids = $this->ids();
		$key = self::key( $tax, $tax_class );
		return isset( $ids[ $key ] ) ? $ids[ $key ] : 0;
	}

	/**
	 * Whether the rate of a tax and class was configured (0 % included) in the last sync.
	 *
	 * @param string $tax       Tax.
	 * @param string $tax_class Class slug.
	 * @return bool
	 */
	public function is_configured( $tax, $tax_class ) {
		return array_key_exists( self::key( $tax, $tax_class ), $this->values() );
	}

	/**
	 * Synced rate for a tax and class, or 0.
	 *
	 * @param string $tax       Tax.
	 * @param string $tax_class Class slug.
	 * @return float
	 */
	public function rate_for( $tax, $tax_class ) {
		$values = $this->values();
		$key    = self::key( $tax, $tax_class );
		return isset( $values[ $key ] ) ? (float) $values[ $key ] : 0.0;
	}

	/**
	 * Tax and percent of a rate id (current or archived), or null if the id is not ours.
	 *
	 * @param int $rate_id Rate id.
	 * @return array{tax:string,rate:float}|null
	 */
	public function rate_for_id( $rate_id ) {
		$key = array_search( (int) $rate_id, $this->ids(), true );
		if ( false !== $key ) {
			list( $tax, $tax_class ) = array_pad( explode( '|', (string) $key, 2 ), 2, '' );
			return array(
				'tax'  => $tax,
				'rate' => $this->rate_for( $tax, $tax_class ),
			);
		}
		$archive = $this->archive();
		return isset( $archive[ (int) $rate_id ] ) ? $archive[ (int) $rate_id ] : null;
	}

	/**
	 * Classes whose rate for a tax is not configured.
	 *
	 * @param string $tax Tax.
	 * @return string[]
	 */
	public function missing_rates( $tax ) {
		$missing = array();
		foreach ( $this->class_slugs() as $slug ) {
			if ( null === $this->rates->rate_for( $tax, $slug, $this->vat_rate_for_class( $slug ) ) ) {
				$missing[] = $slug;
			}
		}
		return $missing;
	}

	/**
	 * Tax classes with their real slugs, standard first: slug => name.
	 *
	 * @param string $standard_label Name of the standard class.
	 * @return array<string,string>
	 */
	public function class_names( $standard_label ) {
		return array( '' => (string) $standard_label ) + $this->store->class_names();
	}

	/**
	 * Label of a tax line, for example "IGIC 7 %" or "IPSI 4 %".
	 *
	 * @param string $tax     Tax.
	 * @param float  $percent Percent.
	 * @return string
	 */
	public function label( $tax, $percent ) {
		$key  = Rules::TAX_IGIC === $tax ? 'rate_label_igic' : 'rate_label_ipsi';
		$base = trim( (string) $this->options->get( $key ) );
		if ( '' === $base ) {
			$base = Rules::TAX_IGIC === $tax ? 'IGIC' : 'IPSI';
		}
		return $base . ' ' . self::format_percent( $percent ) . ' %';
	}

	/**
	 * Formats a percent the Spanish way: 9.5 → "9,5".
	 *
	 * @param float $percent Percent.
	 * @return string
	 */
	public static function format_percent( $percent ) {
		$text = rtrim( rtrim( number_format( (float) $percent, 4, '.', '' ), '0' ), '.' );
		return str_replace( '.', ',', $text );
	}

	/**
	 * General Spanish VAT rate of a class, ignoring the plugin's own rows and other inert rows. Null if none.
	 *
	 * Rows limited to a province, city or postcode (for example "ES, Las Palmas, 0 %") are not the
	 * general rate: the row for the whole of Spain is preferred, then a row for every country, and only
	 * then a limited Spanish row.
	 *
	 * @param string     $slug Class slug.
	 * @param array|null $own  Ids of the plugin rows (default: every row the plugin created).
	 * @return float|null
	 */
	public function vat_rate_for_class( $slug, $own = null ) {
		$own     = array_map( 'intval', is_array( $own ) ? $own : $this->all_ids() );
		$limited = null;
		$any     = null;
		foreach ( $this->store->rates_for_class( $slug ) as $id => $rate ) {
			$id      = isset( $rate->tax_rate_id ) ? (int) $rate->tax_rate_id : (int) $id;
			$country = isset( $rate->tax_rate_country ) ? strtoupper( (string) $rate->tax_rate_country ) : '';
			if ( in_array( $id, $own, true ) || self::INERT_COUNTRY === $country ) {
				continue;
			}
			$general = ! self::is_limited( $rate );
			if ( 'ES' === $country && $general ) {
				return (float) $rate->tax_rate;
			}
			if ( 'ES' === $country && null === $limited ) {
				$limited = (float) $rate->tax_rate;
			}
			if ( '' === $country && $general && null === $any ) {
				$any = (float) $rate->tax_rate;
			}
		}
		return null !== $any ? $any : $limited;
	}

	/**
	 * Whether a tax rate row only applies to some provinces, cities or postcodes.
	 *
	 * @param object $rate Rate row.
	 * @return bool
	 */
	private static function is_limited( $rate ) {
		if ( isset( $rate->tax_rate_state ) && '' !== trim( (string) $rate->tax_rate_state ) ) {
			return true;
		}
		foreach ( array( 'postcode', 'city', 'postcode_count', 'city_count' ) as $key ) {
			if ( ! empty( $rate->$key ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Row data.
	 *
	 * @param string $tax     Tax.
	 * @param string $slug    Class slug.
	 * @param float  $percent Percent.
	 * @return array
	 */
	private function row( $tax, $slug, $percent ) {
		return array(
			'tax_rate_country'  => self::INERT_COUNTRY,
			'tax_rate_state'    => '',
			'tax_rate'          => number_format( (float) $percent, 4, '.', '' ),
			'tax_rate_name'     => $this->label( $tax, $percent ),
			'tax_rate_priority' => 1,
			'tax_rate_compound' => 0,
			'tax_rate_shipping' => 1,
			'tax_rate_order'    => 0,
			'tax_rate_class'    => $slug,
		);
	}
}
