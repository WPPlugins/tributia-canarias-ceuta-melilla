<?php
/**
 * WooCommerce → Settings → Canarias, Ceuta y Melilla tab.
 *
 * @package CanariasCeutaMelilla
 */

namespace CanariasCeutaMelilla\Admin;

use CanariasCeutaMelilla\Rate_Rows;
use CanariasCeutaMelilla\Rates;
use CanariasCeutaMelilla\Rules;
use CanariasCeutaMelilla\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Settings tab built with the WooCommerce settings API (it checks "manage_woocommerce" and the nonce).
 */
class Settings_Page extends \WC_Settings_Page {

	const TAB = Settings::TAB;

	/**
	 * Rules.
	 *
	 * @var Rules
	 */
	private $rules;

	/**
	 * Rate rows.
	 *
	 * @var Rate_Rows
	 */
	private $rows;

	/**
	 * Rates.
	 *
	 * @var Rates
	 */
	private $rates;

	/**
	 * Constructor.
	 *
	 * @param Rules     $rules Rules.
	 * @param Rate_Rows $rows  Rate rows.
	 * @param Rates     $rates Rates.
	 */
	public function __construct( Rules $rules, Rate_Rows $rows, Rates $rates ) {
		$this->rules = $rules;
		$this->rows  = $rows;
		$this->rates = $rates;
		$this->id    = self::TAB;
		$this->label = 'Tributia · ' . __( 'Canarias, Ceuta y Melilla', 'tributia-canarias-ceuta-melilla' );
		parent::__construct();
	}

	/**
	 * Region names.
	 *
	 * @return array<string,string>
	 */
	private static function region_names() {
		return array(
			'peninsula' => __( 'Peninsula and Balearic Islands', 'tributia-canarias-ceuta-melilla' ),
			'canarias'  => __( 'Canary Islands', 'tributia-canarias-ceuta-melilla' ),
			'ceuta'     => __( 'Ceuta', 'tributia-canarias-ceuta-melilla' ),
			'melilla'   => __( 'Melilla', 'tributia-canarias-ceuta-melilla' ),
		);
	}

	/**
	 * Settings of the only section.
	 *
	 * @return array
	 */
	protected function get_settings_for_default_section() {
		$p       = Settings::PREFIX;
		$d       = Settings::defaults();
		$regions = self::region_names();
		$origin  = $this->rules->store_region();

		$based_on = '';
		if ( 'shipping' !== get_option( 'woocommerce_tax_based_on', 'shipping' ) ) {
			$based_on = '<div class="notice notice-warning inline"><p>' . esc_html__( 'Your store calculates taxes with the billing address or the store address (WooCommerce → Settings → Tax → Calculate tax based on). The plugin uses that same address for the tax, the customs notice and the shipping limits, even when the goods are shipped elsewhere.', 'tributia-canarias-ceuta-melilla' ) . '</p></div>';
		}

		$settings   = array();
		$settings[] = array(
			'id'    => $p . 'main',
			'type'  => 'title',
			'title' => __( 'Canary Islands, Ceuta and Melilla', 'tributia-canarias-ceuta-melilla' ),
			'desc'  => '<p><strong>' . esc_html__( 'This tool helps you apply taxes in WooCommerce, but it does not replace the advice of a tax adviser. Review the settings with your adviser.', 'tributia-canarias-ceuta-melilla' ) . '</strong></p><p>' . esc_html__( 'Depending on where your store is based and where the goods are delivered, the plugin keeps VAT, applies IGIC or IPSI instead, or sells without tax (exempt, like an export: the buyer pays the import taxes at customs).', 'tributia-canarias-ceuta-melilla' ) . '</p>' . $based_on,
		);
		$settings[] = array(
			'id'       => $p . 'store_region',
			'type'     => 'select',
			'title'    => __( 'Store tax address', 'tributia-canarias-ceuta-melilla' ),
			/* translators: %s: detected region. */
			'desc'     => sprintf( __( 'Now: %s.', 'tributia-canarias-ceuta-melilla' ), $regions[ $origin ] ),
			'default'  => $d['store_region'],
			'options'  => array_merge( array( 'auto' => __( 'Automatic (from the store address in WooCommerce → Settings → General)', 'tributia-canarias-ceuta-melilla' ) ), $regions ),
			'desc_tip' => false,
		);

		$treatments = array(
			Rules::VAT    => __( 'VAT (your WooCommerce tax rates)', 'tributia-canarias-ceuta-melilla' ),
			Rules::EXEMPT => __( 'Exempt (no tax, customs notice)', 'tributia-canarias-ceuta-melilla' ),
			Rules::IGIC   => __( 'IGIC', 'tributia-canarias-ceuta-melilla' ),
			Rules::IPSI   => __( 'IPSI of the destination city', 'tributia-canarias-ceuta-melilla' ),
		);
		foreach ( $regions as $destination => $name ) {
			$default    = Rules::default_matrix()[ $origin ][ $destination ];
			$settings[] = array(
				'id'      => $p . 'matrix_' . $origin . '[' . $destination . ']',
				/* translators: %s: destination region. */
				'title'   => sprintf( __( 'Sales to %s', 'tributia-canarias-ceuta-melilla' ), $name ),
				'type'    => 'select',
				'default' => $default,
				// IGIC only to the Canary Islands, IPSI only to Ceuta and Melilla.
				'options' => array_intersect_key( $treatments, array_flip( Rules::treatments_for( $destination ) ) ),
			);
		}
		$classes = array();
		foreach ( $this->rows->class_names( __( 'Standard rate', 'tributia-canarias-ceuta-melilla' ) ) as $slug => $name ) {
			$classes[ '' === $slug ? Rates::STANDARD_KEY : $slug ] = $name;
		}
		$settings[] = array(
			'id'      => $p . 'excluded_classes',
			'type'    => 'multiselect',
			'class'   => 'wc-enhanced-select',
			'title'   => __( 'Tax classes not handled', 'tributia-canarias-ceuta-melilla' ),
			'desc'    => __( 'Products of these tax classes (for example e-books or services) keep your WooCommerce tax rates in every destination.', 'tributia-canarias-ceuta-melilla' ),
			'options' => $classes,
			'default' => array(),
			'css'     => 'min-width:300px;',
		);
		$settings[] = array(
			'id'      => $p . 'rate_label_igic',
			'type'    => 'text',
			'title'   => __( 'Name of the IGIC tax lines', 'tributia-canarias-ceuta-melilla' ),
			'default' => $d['rate_label_igic'],
			'css'     => 'width:8em;',
		);
		$settings[] = array(
			'id'      => $p . 'rate_label_ipsi',
			'type'    => 'text',
			'title'   => __( 'Name of the IPSI tax lines', 'tributia-canarias-ceuta-melilla' ),
			'default' => $d['rate_label_ipsi'],
			'css'     => 'width:8em;',
		);
		$settings[] = array(
			'id'   => $p . 'main',
			'type' => 'sectionend',
		);

		$taxes      = array(
			Rules::TAX_IGIC         => array( __( 'IGIC rates (%)', 'tributia-canarias-ceuta-melilla' ), __( 'Defaults by the VAT rate of each tax class. IGIC categories do not match VAT ones exactly: review each class with your adviser.', 'tributia-canarias-ceuta-melilla' ) ),
			Rules::TAX_IPSI_CEUTA   => array( __( 'IPSI Ceuta rates (%)', 'tributia-canarias-ceuta-melilla' ), __( 'IPSI rates are set by the city every year: there are no defaults. Leave them empty if you do not sell with IPSI.', 'tributia-canarias-ceuta-melilla' ) ),
			Rules::TAX_IPSI_MELILLA => array( __( 'IPSI Melilla rates (%)', 'tributia-canarias-ceuta-melilla' ), __( 'IPSI rates are set by the city every year: there are no defaults. Leave them empty if you do not sell with IPSI.', 'tributia-canarias-ceuta-melilla' ) ),
		);
		$vat_titles = array(
			'21'      => __( 'For VAT 21 % classes', 'tributia-canarias-ceuta-melilla' ),
			'10'      => __( 'For VAT 10 % classes', 'tributia-canarias-ceuta-melilla' ),
			'4'       => __( 'For VAT 4 % classes', 'tributia-canarias-ceuta-melilla' ),
			'0'       => __( 'For VAT 0 % classes', 'tributia-canarias-ceuta-melilla' ),
			'tobacco' => __( 'Tobacco (classes named "tabaco" or "tobacco")', 'tributia-canarias-ceuta-melilla' ),
		);
		foreach ( $taxes as $tax => $texts ) {
			$settings[] = array(
				'id'    => $p . $tax,
				'type'  => 'title',
				'title' => $texts[0],
				'desc'  => esc_html( $texts[1] ),
			);
			foreach ( $vat_titles as $vat => $title ) {
				$settings[] = array(
					'id'      => $p . $tax . '_' . $vat,
					'type'    => 'text',
					'title'   => $title,
					'default' => $d[ $tax . '_' . $vat ],
					'css'     => 'width:6em;',
				);
			}
			foreach ( $this->rows->class_names( __( 'Standard rate', 'tributia-canarias-ceuta-melilla' ) ) as $slug => $name ) {
				$auto       = $this->rates->rate_for( $tax, $slug, $this->rows->vat_rate_for_class( $slug ) );
				$key        = '' === $slug ? Rates::STANDARD_KEY : $slug;
				$settings[] = array(
					'id'          => $p . $tax . '_class_overrides[' . $key . ']',
					'type'        => 'text',
					/* translators: %s: tax class name. */
					'title'       => sprintf( __( 'Class: %s', 'tributia-canarias-ceuta-melilla' ), $name ),
					'placeholder' => null === $auto ? __( 'not configured', 'tributia-canarias-ceuta-melilla' ) : Rate_Rows::format_percent( $auto ),
					'default'     => '',
					'css'         => 'width:8em;',
				);
			}
			$settings[] = array(
				'id'   => $p . $tax,
				'type' => 'sectionend',
			);
		}

		$settings[] = array(
			'id'    => $p . 'checkout',
			'type'  => 'title',
			'title' => __( 'Checkout', 'tributia-canarias-ceuta-melilla' ),
		);
		$settings[] = array(
			'id'      => $p . 'customs_notice',
			'type'    => 'checkbox',
			'title'   => __( 'Customs notice', 'tributia-canarias-ceuta-melilla' ),
			'desc'    => __( 'Show a notice in the cart and checkout when the goods leave the store territory', 'tributia-canarias-ceuta-melilla' ),
			'default' => $d['customs_notice'],
		);
		$settings[] = array(
			'id'          => $p . 'customs_notice_text',
			'type'        => 'textarea',
			'title'       => __( 'Notice text', 'tributia-canarias-ceuta-melilla' ),
			'placeholder' => __( 'Your order may have customs costs or import taxes payable by the recipient.', 'tributia-canarias-ceuta-melilla' ),
			'default'     => '',
			'css'         => 'width:100%;max-width:600px;height:4em;',
		);
		$settings[] = array(
			'id'      => $p . 'block_region_mismatch',
			'type'    => 'checkbox',
			'title'   => __( 'Address check', 'tributia-canarias-ceuta-melilla' ),
			'desc'    => __( 'Do not accept orders whose postcode and province belong to different territories (for example a Canary Islands postcode with a peninsula province)', 'tributia-canarias-ceuta-melilla' ),
			'default' => $d['block_region_mismatch'],
		);
		$settings[] = array(
			'id'   => $p . 'checkout',
			'type' => 'sectionend',
		);

		$settings[] = array(
			'id'    => $p . 'limits',
			'type'  => 'title',
			'title' => __( 'Shipping limits', 'tributia-canarias-ceuta-melilla' ),
			'desc'  => esc_html__( 'Optional limits for orders that leave the store territory.', 'tributia-canarias-ceuta-melilla' ),
		);
		$categories = self::product_categories();
		foreach ( array( 'canarias', 'ceuta', 'melilla' ) as $destination ) {
			if ( $destination === $origin ) {
				continue; // Sales inside the store territory are never limited.
			}
			$settings[] = array(
				'id'          => $p . 'limit_' . $destination . '_max_amount',
				'type'        => 'text',
				/* translators: %s: destination region. */
				'title'       => sprintf( __( 'Maximum order to %s (€)', 'tributia-canarias-ceuta-melilla' ), $regions[ $destination ] ),
				'desc'        => __( 'Order total, including shipping and taxes.', 'tributia-canarias-ceuta-melilla' ),
				'placeholder' => __( 'no limit', 'tributia-canarias-ceuta-melilla' ),
				'default'     => '',
				'css'         => 'width:8em;',
			);
			$settings[] = array(
				'id'      => $p . 'limit_' . $destination . '_categories',
				'type'    => 'multiselect',
				'class'   => 'wc-enhanced-select',
				/* translators: %s: destination region. */
				'title'   => sprintf( __( 'Categories not shipped to %s', 'tributia-canarias-ceuta-melilla' ), $regions[ $destination ] ),
				'options' => $categories,
				'default' => array(),
				'css'     => 'min-width:300px;',
			);
		}
		$settings[] = array(
			'id'   => $p . 'limits',
			'type' => 'sectionend',
		);

		$settings[] = array(
			'id'    => $p . 'more',
			'type'  => 'title',
			'title' => __( 'More free tools for Spanish stores', 'tributia-canarias-ceuta-melilla' ),
			'desc'  => self::related_plugins_html(),
		);
		$settings[] = array(
			'id'   => $p . 'more',
			'type' => 'sectionend',
		);
		return $settings;
	}

	/**
	 * Product categories: id => name.
	 *
	 * @return array<int,string>
	 */
	private static function product_categories() {
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
			)
		);
		$out   = array();
		if ( is_array( $terms ) ) {
			foreach ( $terms as $term ) {
				$out[ (int) $term->term_id ] = $term->name;
			}
		}
		return $out;
	}

	/**
	 * Discreet links to the other plugins of the pack.
	 *
	 * @return string
	 */
	public static function related_plugins_html() {
		$plugins = array(
			'datos-fiscales-nif-cif-nie'       => __( 'Tributia Datos fiscales: NIF, CIF y NIE for WooCommerce', 'tributia-canarias-ceuta-melilla' ),
			'tributia-recargo-de-equivalencia' => __( 'Tributia Recargo de Equivalencia for WooCommerce', 'tributia-canarias-ceuta-melilla' ),
			'tributia-exportacion-gestoria'    => __( 'Tributia Exportación para la gestoría for WooCommerce (sales invoice book and tax summary)', 'tributia-canarias-ceuta-melilla' ),
		);
		$items   = '';
		foreach ( $plugins as $slug => $name ) {
			$items .= '<li><a href="' . esc_url( 'https://wordpress.org/plugins/' . $slug . '/' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $name ) . '</a></li>';
		}
		$support = '<a href="' . esc_url( 'mailto:soporte.plugins.online@gmail.com' ) . '">soporte.plugins.online@gmail.com</a>';
		return '<ul style="list-style:disc;margin-left:2em;">' . $items . '</ul><p>'
			/* translators: %s: support e-mail address (link). */
			. sprintf( esc_html__( 'Questions or problems? Write to %s.', 'tributia-canarias-ceuta-melilla' ), $support ) . '</p>';
	}
}
