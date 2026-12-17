<?php
/**
 * Reporting period (month, quarter, year or date range).
 *
 * Generated copy of core/src made by tools/sync-core.php. Do not edit it here.
 *
 * @package CanariasCeutaMelilla\Core
 */

namespace CanariasCeutaMelilla\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Immutable period with inclusive start and end days (Y-m-d). No WordPress dependencies.
 */
final class Period {

	/**
	 * First day.
	 *
	 * @var string
	 */
	private $start;

	/**
	 * Last day.
	 *
	 * @var string
	 */
	private $end;

	/**
	 * Constructor.
	 *
	 * @param string $start First day (Y-m-d).
	 * @param string $end   Last day (Y-m-d).
	 */
	private function __construct( $start, $end ) {
		$this->start = $start;
		$this->end   = $end;
	}

	/**
	 * Builds a period from form input. Returns null when the input is not valid.
	 *
	 * @param mixed $type  "month" (value Y-m), "quarter" (value Y-1..4, also Y-T1 or Y-Q1), "year" (value Y) or "range".
	 * @param mixed $value Value for month, quarter and year.
	 * @param mixed $from  First day for ranges (Y-m-d).
	 * @param mixed $to    Last day for ranges (Y-m-d).
	 * @return Period|null
	 */
	public static function from_input( $type, $value = '', $from = '', $to = '' ) {
		if ( ! is_string( $type ) || ! is_string( $value ) || ! is_string( $from ) || ! is_string( $to ) ) {
			return null;
		}
		switch ( $type ) {
			case 'month':
				if ( ! preg_match( '/^(\d{4})-(\d{2})$/', $value, $m ) || (int) $m[2] < 1 || (int) $m[2] > 12 ) {
					return null;
				}
				$days = self::days_in_month( (int) $m[1], (int) $m[2] );
				return new self( sprintf( '%s-%s-01', $m[1], $m[2] ), sprintf( '%s-%s-%02d', $m[1], $m[2], $days ) );

			case 'quarter':
				if ( ! preg_match( '/^(\d{4})-[TQtq]?([1-4])$/', $value, $m ) ) {
					return null;
				}
				return self::quarter( (int) $m[1], (int) $m[2] );

			case 'year':
				if ( ! preg_match( '/^\d{4}$/', $value ) ) {
					return null;
				}
				return new self( $value . '-01-01', $value . '-12-31' );

			case 'range':
				if ( ! self::is_date( $from ) || ! self::is_date( $to ) || $from > $to ) {
					return null;
				}
				return new self( $from, $to );
		}
		return null;
	}

	/**
	 * Quarter containing a day.
	 *
	 * @param string $day Day (Y-m-d).
	 * @return Period
	 */
	public static function current_quarter( $day ) {
		$year  = (int) substr( $day, 0, 4 );
		$month = (int) substr( $day, 5, 2 );
		return self::quarter( $year, (int) ceil( $month / 3 ) );
	}

	/**
	 * A quarter.
	 *
	 * @param int $year    Year.
	 * @param int $quarter Quarter 1 to 4.
	 * @return Period
	 */
	private static function quarter( $year, $quarter ) {
		$first = ( $quarter - 1 ) * 3 + 1;
		$last  = $first + 2;
		return new self(
			sprintf( '%04d-%02d-01', $year, $first ),
			sprintf( '%04d-%02d-%02d', $year, $last, self::days_in_month( $year, $last ) )
		);
	}

	/**
	 * First day.
	 *
	 * @return string
	 */
	public function start() {
		return $this->start;
	}

	/**
	 * Last day.
	 *
	 * @return string
	 */
	public function end() {
		return $this->end;
	}

	/**
	 * Start as a date-time.
	 *
	 * @return string
	 */
	public function start_datetime() {
		return $this->start . ' 00:00:00';
	}

	/**
	 * End as a date-time.
	 *
	 * @return string
	 */
	public function end_datetime() {
		return $this->end . ' 23:59:59';
	}

	/**
	 * Value for the "date_created" (or "date_completed") argument of wc_get_orders(): "start...end".
	 *
	 * @return string
	 */
	public function wc_date_query() {
		return $this->start . '...' . $this->end;
	}

	/**
	 * Text usable in file names.
	 *
	 * @return string
	 */
	public function slug() {
		return $this->start . '_' . $this->end;
	}

	/**
	 * Whether a string is a real Y-m-d date.
	 *
	 * @param string $date Date.
	 * @return bool
	 */
	private static function is_date( $date ) {
		if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m ) ) {
			return false;
		}
		return checkdate( (int) $m[2], (int) $m[3], (int) $m[1] );
	}

	/**
	 * Days in a month (without the optional calendar extension).
	 *
	 * @param int $year  Year.
	 * @param int $month Month.
	 * @return int
	 */
	private static function days_in_month( $year, $month ) {
		return (int) gmdate( 't', gmmktime( 0, 0, 0, $month, 1, $year ) );
	}
}
