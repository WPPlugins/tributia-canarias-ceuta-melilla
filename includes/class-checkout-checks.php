<?php
/**
 * Connects the destination checks with the classic and block cart and checkout.
 *
 * @package CanariasCeutaMelilla
 */

namespace CanariasCeutaMelilla;

use Automattic\WooCommerce\StoreApi\Exceptions\RouteException;

defined( 'ABSPATH' ) || exit;

/**
 * - Customs notice: classic cart and checkout (inside the parts WooCommerce refreshes) and block cart
 *   and checkout (Store API data + assets/js/customs-notice.js).
 * - Province / postcode of different territories: blocks the order (classic validation, Store API POST).
 * - Shipping limits per destination: classic cart errors and Store API cart errors.
 */
class Checkout_Checks {

	const STORE_API_NAMESPACE = 'tributia-canarias-ceuta-melilla';

	/**
	 * Destination checks.
	 *
	 * @var Destination_Checks
	 */
	private $checks;

	/**
	 * Returns the destination address: array( country, state, postcode ).
	 *
	 * @var callable
	 */
	private $address;

	/**
	 * Returns the cart: array( 'total' => float, 'items' => array of array( name, categories ) ).
	 *
	 * @var callable
	 */
	private $cart;

	/**
	 * Constructor.
	 *
	 * @param Destination_Checks $checks  Checks.
	 * @param callable|null      $address Destination address provider (for tests).
	 * @param callable|null      $cart    Cart provider (for tests).
	 */
	public function __construct( Destination_Checks $checks, $address = null, $cart = null ) {
		$this->checks  = $checks;
		$this->address = is_callable( $address ) ? $address : array( __CLASS__, 'customer_address' );
		$this->cart    = is_callable( $cart ) ? $cart : array( __CLASS__, 'current_cart' );
	}

	/**
	 * Registers hooks.
	 */
	public function register() {
		add_action( 'woocommerce_check_cart_items', array( $this, 'classic_cart_limits' ) );
		add_action( 'woocommerce_after_checkout_validation', array( $this, 'classic_validate_addresses' ), 10, 2 );
		// Inside the order review table, which the classic checkout refreshes when the address changes.
		add_action( 'woocommerce_review_order_before_order_total', array( $this, 'print_customs_notice_row' ) );
		add_action( 'woocommerce_before_cart_totals', array( $this, 'print_customs_notice' ) );
		add_action( 'woocommerce_store_api_cart_errors', array( $this, 'store_api_cart_errors' ) );
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( $this, 'store_api_validate_order' ), 10, 2 );
		add_action( 'woocommerce_init', array( $this, 'register_store_api_data' ) );
		// Only where a cart or checkout block is rendered (page content or template).
		add_filter( 'render_block_woocommerce/cart', array( $this, 'enqueue_for_block' ) );
		add_filter( 'render_block_woocommerce/checkout', array( $this, 'enqueue_for_block' ) );
	}

	/**
	 * Limit errors for the current cart and address.
	 *
	 * @return string[]
	 */
	private function current_limit_errors() {
		list( $country, $state, $postcode ) = array_pad( (array) call_user_func( $this->address ), 3, '' );
		$cart                               = (array) call_user_func( $this->cart );
		return $this->checks->limit_errors(
			$country,
			$state,
			$postcode,
			isset( $cart['total'] ) ? (float) $cart['total'] : 0.0,
			isset( $cart['items'] ) ? (array) $cart['items'] : array()
		);
	}

	/**
	 * Classic cart and checkout: shipping limits.
	 */
	public function classic_cart_limits() {
		foreach ( $this->current_limit_errors() as $message ) {
			wc_add_notice( $message, 'error' );
		}
	}

	/**
	 * Store API (block cart and checkout): shipping limits.
	 *
	 * @param \WP_Error $errors Errors.
	 */
	public function store_api_cart_errors( $errors ) {
		if ( ! is_object( $errors ) ) {
			return;
		}
		foreach ( $this->current_limit_errors() as $message ) {
			$errors->add( 'ccmig_shipping_limit', $message );
		}
	}

	/**
	 * Classic checkout: province / postcode of billing and shipping addresses.
	 *
	 * @param array     $data   Posted data.
	 * @param \WP_Error $errors Errors.
	 */
	public function classic_validate_addresses( $data, $errors ) {
		if ( ! is_array( $data ) || ! is_object( $errors ) ) {
			return;
		}
		$types = array( 'billing' );
		if ( ! empty( $data['ship_to_different_address'] ) ) {
			$types[] = 'shipping';
		}
		foreach ( $types as $type ) {
			$message = $this->checks->region_mismatch_error(
				isset( $data[ "{$type}_country" ] ) ? (string) $data[ "{$type}_country" ] : '',
				isset( $data[ "{$type}_state" ] ) ? (string) $data[ "{$type}_state" ] : '',
				isset( $data[ "{$type}_postcode" ] ) ? (string) $data[ "{$type}_postcode" ] : ''
			);
			if ( '' !== $message ) {
				$errors->add( "ccmig_{$type}_region_mismatch", $message, array( 'id' => "{$type}_postcode" ) );
			}
		}
	}

	/**
	 * Store API: province / postcode check when the order is placed (POST).
	 *
	 * @param object $order   Order.
	 * @param object $request Request.
	 * @throws RouteException When the address is inconsistent.
	 */
	public function store_api_validate_order( $order, $request ) {
		if ( ! is_object( $request ) || ! method_exists( $request, 'get_method' ) || 'POST' !== $request->get_method() ) {
			return;
		}
		if ( ! is_object( $order ) || ! method_exists( $order, 'get_address' ) ) {
			return;
		}
		foreach ( array( 'billing', 'shipping' ) as $type ) {
			$address = (array) $order->get_address( $type );
			$message = $this->checks->region_mismatch_error(
				isset( $address['country'] ) ? (string) $address['country'] : '',
				isset( $address['state'] ) ? (string) $address['state'] : '',
				isset( $address['postcode'] ) ? (string) $address['postcode'] : ''
			);
			if ( '' !== $message ) {
				throw new RouteException( 'ccmig_region_mismatch', esc_html( $message ), 400 );
			}
		}
	}

	/**
	 * Classic cart and checkout: customs notice (inside the parts WooCommerce refreshes by AJAX).
	 */
	public function print_customs_notice() {
		list( $country, $state, $postcode ) = array_pad( (array) call_user_func( $this->address ), 3, '' );
		$text                               = $this->checks->customs_notice( $country, $state, $postcode );
		if ( '' !== $text ) {
			echo '<div class="woocommerce-info ccmig-customs-notice" role="status">' . esc_html( $text ) . '</div>';
		}
	}

	/**
	 * Classic checkout: customs notice as a row of the order review table (refreshed by AJAX).
	 */
	public function print_customs_notice_row() {
		list( $country, $state, $postcode ) = array_pad( (array) call_user_func( $this->address ), 3, '' );
		$text                               = $this->checks->customs_notice( $country, $state, $postcode );
		if ( '' !== $text ) {
			echo '<tr class="ccmig-customs-notice-row"><td colspan="2"><div class="woocommerce-info ccmig-customs-notice" role="status">' . esc_html( $text ) . '</div></td></tr>';
		}
	}

	/**
	 * Registers the Store API cart data used by the block cart and checkout script.
	 */
	public function register_store_api_data() {
		if ( ! function_exists( 'woocommerce_store_api_register_endpoint_data' ) ) {
			return;
		}
		woocommerce_store_api_register_endpoint_data(
			array(
				'endpoint'        => 'cart',
				'namespace'       => self::STORE_API_NAMESPACE,
				'data_callback'   => array( $this, 'store_api_cart_data' ),
				'schema_callback' => array( __CLASS__, 'store_api_cart_schema' ),
				'schema_type'     => ARRAY_A,
			)
		);
	}

	/**
	 * Store API cart data.
	 *
	 * @return array
	 */
	public function store_api_cart_data() {
		list( $country, $state, $postcode ) = array_pad( (array) call_user_func( $this->address ), 3, '' );
		return array( 'customs_notice' => $this->checks->customs_notice( $country, $state, $postcode ) );
	}

	/**
	 * Store API cart schema.
	 *
	 * @return array
	 */
	public static function store_api_cart_schema() {
		return array(
			'customs_notice' => array(
				'description' => 'Customs notice for the current destination, or empty.',
				'type'        => 'string',
				'readonly'    => true,
				'context'     => array( 'view', 'edit' ),
			),
		);
	}

	/**
	 * Loads the block cart and checkout script when one of those blocks is rendered.
	 *
	 * @param mixed $content Block HTML.
	 * @return mixed
	 */
	public function enqueue_for_block( $content ) {
		wp_enqueue_script(
			'ccmig-customs-notice',
			plugins_url( 'assets/js/customs-notice.js', CCMIG_FILE ),
			array( 'wp-data', 'wc-blocks-data-store' ),
			CCMIG_VERSION,
			true
		);
		return $content;
	}

	/**
	 * Destination address of the current customer: the address WooCommerce uses for taxes (shipping or
	 * billing address as set in "Calculate tax based on", or the store address with local pickup), so
	 * the customs notice and the limits always match the tax applied.
	 *
	 * @return array{0:string,1:string,2:string}
	 */
	public static function customer_address() {
		if ( ! function_exists( 'WC' ) || ! WC() || ! WC()->customer ) {
			return array( '', '', '' );
		}
		$address = array_values( (array) WC()->customer->get_taxable_address() );
		return array_map( 'strval', array_slice( array_pad( $address, 3, '' ), 0, 3 ) );
	}

	/**
	 * Category ids with all their parent categories (a blocked category also blocks its subcategories).
	 *
	 * @param int[] $ids Category ids.
	 * @return int[]
	 */
	public static function with_ancestors( array $ids ) {
		$out = array();
		foreach ( array_map( 'intval', $ids ) as $id ) {
			$out[] = $id;
			foreach ( (array) get_ancestors( $id, 'product_cat', 'taxonomy' ) as $parent ) {
				$out[] = (int) $parent;
			}
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * Current cart: total and items with their product categories.
	 *
	 * @return array
	 */
	public static function current_cart() {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return array(
				'total' => 0.0,
				'items' => array(),
			);
		}
		$items = array();
		foreach ( WC()->cart->get_cart() as $item ) {
			$product = isset( $item['data'] ) ? $item['data'] : null;
			if ( ! is_object( $product ) ) {
				continue;
			}
			$product_id = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
			$items[]    = array(
				'name'       => $product->get_name(),
				'categories' => self::with_ancestors( wc_get_product_term_ids( $product_id, 'product_cat' ) ),
			);
		}
		return array(
			'total' => (float) WC()->cart->get_total( 'edit' ),
			'items' => $items,
		);
	}
}
