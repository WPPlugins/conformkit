<?php
/**
 * ACSD - Tabul „ConformKit” din datele produsului (eticheta GARAN) și puntea spre pluginul
 * companion „ConformKit Product Compliance Fields” (GPSR, baterie, CRA, operator UE, EUDR).
 * Informațiile de siguranță ale produsului (Reg. (UE) 2023/988, art. 19) se completează și se
 * afișează în acel plugin; ConformKit doar le citește pentru verificări.
 *
 * @package ConformKit
 */

defined( 'ABSPATH' ) || exit;

class ConformKit_Product {

	/**
	 * ACSD - Slug-ul și fișierul pluginului companion de pe wordpress.org.
	 */
	const COMPANION      = 'conformkit-product-compliance-fields';
	const COMPANION_FILE = 'conformkit-product-compliance-fields/conformkit-product-compliance-fields.php';

	/**
	 * ACSD - Meta din ConformKit 0.5 (înainte de mutare); citite doar dacă pluginul companion lipsește.
	 */
	const GPSR = array(
		'manufacturer' => '_conformkit_gpsr_manufacturer',
		'responsible'  => '_conformkit_gpsr_responsible',
		'identifier'   => '_conformkit_gpsr_identifier',
		'warnings'     => '_conformkit_gpsr_warnings',
	);

	/**
	 * @return void
	 */
	public static function init() {
		add_filter( 'woocommerce_product_data_tabs', array( __CLASS__, 'admin_tab' ) );
		add_action( 'woocommerce_product_data_panels', array( __CLASS__, 'admin_panel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save' ) );
	}

	/**
	 * ACSD - Pluginul companion e activ.
	 *
	 * @return bool
	 */
	public static function companion_active() {
		return function_exists( 'ckpcf_get_product_data' );
	}

	/**
	 * ACSD - Starea companionului: active | installed | missing.
	 *
	 * @return string
	 */
	public static function companion_state() {
		if ( self::companion_active() ) {
			return 'active';
		}
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$plugins = get_plugins();
		return isset( $plugins[ self::COMPANION_FILE ] ) ? 'installed' : 'missing';
	}

	/**
	 * ACSD - Linkul pentru pasul următor: instalare din wordpress.org (instalatorul WordPress) sau activare.
	 *
	 * @return string Gol dacă utilizatorul nu are dreptul sau pluginul e deja activ.
	 */
	public static function companion_action_url() {
		$state = self::companion_state();
		if ( 'missing' === $state && current_user_can( 'install_plugins' ) ) {
			if ( ! self::companion_available() ) {
				return '';
			}
			return wp_nonce_url( self_admin_url( 'update.php?action=install-plugin&plugin=' . self::COMPANION ), 'install-plugin_' . self::COMPANION );
		}
		if ( 'installed' === $state && current_user_can( 'activate_plugins' ) ) {
			return wp_nonce_url( self_admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( self::COMPANION_FILE ) ), 'activate-plugin_' . self::COMPANION_FILE );
		}
		return '';
	}

	/**
	 * ACSD - Pluginul companion se poate instala din wordpress.org? Întrebăm API-ul wordpress.org
	 * (ca instalatorul WordPress), doar în ecranul de setări, cu rezultatul ținut 12 ore.
	 *
	 * @return bool
	 */
	public static function companion_available() {
		$cached = get_transient( 'conformkit_pcf_available' );
		if ( 'yes' === $cached || 'no' === $cached ) {
			return 'yes' === $cached;
		}
		if ( ! function_exists( 'plugins_api' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
		}
		$info = plugins_api(
			'plugin_information',
			array(
				'slug'   => self::COMPANION,
				'fields' => array(
					'sections'    => false,
					'banners'     => false,
					'icons'       => false,
					'reviews'     => false,
					'screenshots' => false,
				),
			)
		);
		$ok   = ! is_wp_error( $info ) && is_object( $info ) && ! empty( $info->download_link );
		set_transient( 'conformkit_pcf_available', $ok ? 'yes' : 'no', $ok ? 12 * HOUR_IN_SECONDS : HOUR_IN_SECONDS );
		return $ok;
	}

	/**
	 * ACSD - Există date GPSR salvate cu ConformKit 0.5 (pentru mesajul de mutare).
	 *
	 * @return bool
	 */
	public static function has_legacy_data() {
		foreach ( array( 'manufacturer', 'responsible', 'warnings' ) as $key ) {
			if ( '' !== trim( (string) get_option( 'conformkit_gpsr_' . $key, '' ) ) ) {
				return true;
			}
		}
		$found = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'meta_key'       => '_conformkit_gpsr_manufacturer', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- O singură verificare, doar în pagina de setări.
			)
		);
		return ! empty( $found );
	}

	/**
	 * @param array<mixed> $tabs Taburile.
	 * @return array<mixed>
	 */
	public static function admin_tab( $tabs ) {
		$tabs['conformkit'] = array(
			'label'    => __( 'ConformKit', 'conformkit' ),
			'target'   => 'conformkit_product_data',
			'class'    => array(),
			'priority' => 85,
		);
		return $tabs;
	}

	/**
	 * ACSD - Câmpurile GARAN; Woo verifică nonce-ul și drepturile la salvare.
	 *
	 * @return void
	 */
	public static function admin_panel() {
		echo '<div id="conformkit_product_data" class="panel woocommerce_options_panel hidden">';

		echo '<div class="options_group"><p><strong>' . esc_html__( 'GARAN durability label', 'conformkit' ) . '</strong><br>' . esc_html__( 'Only if the producer offers a commercial guarantee of durability longer than two years, at no extra cost. Leave the years empty for no label.', 'conformkit' ) . '</p>';
		woocommerce_wp_text_input(
			array(
				'id'                => ConformKit_Garan::META_YEARS,
				'label'             => __( 'Guarantee of durability (years)', 'conformkit' ),
				'type'              => 'number',
				'custom_attributes' => array(
					'min'  => '3',
					'max'  => '99',
					'step' => '1',
				),
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'    => ConformKit_Garan::META_BRAND,
				'label' => __( 'Producer (brand or trademark)', 'conformkit' ),
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'          => ConformKit_Garan::META_MODEL,
				'label'       => __( 'Model identifier', 'conformkit' ),
				'description' => __( 'Empty uses the SKU.', 'conformkit' ),
				'desc_tip'    => true,
			)
		);
		echo '</div>';

		echo '<div class="options_group"><p>';
		if ( self::companion_active() ) {
			esc_html_e( 'Product safety (GPSR), battery, security-update and EU operator information: see the Compliance tab.', 'conformkit' );
		} else {
			esc_html_e( 'Product safety (GPSR), battery, security-update and EU operator information are handled by the free ConformKit Product Compliance Fields plugin. Turn it on under ConformKit > Shop.', 'conformkit' );
		}
		echo '</p></div>';

		/**
		 * ACSD - Extensiile își adaugă câmpurile în tabul ConformKit.
		 */
		do_action( 'conformkit_product_panel' );
		echo '</div>';
	}

	/**
	 * @return array<string,string>
	 */
	public static function labels() {
		return array(
			'manufacturer' => __( 'Manufacturer', 'conformkit' ),
			'responsible'  => __( 'Responsible person in the EU', 'conformkit' ),
			'identifier'   => __( 'Product identifier', 'conformkit' ),
			'warnings'     => __( 'Warnings and safety information', 'conformkit' ),
		);
	}

	/**
	 * ACSD - Salvare din ecranul produsului (nonce și capabilitate verificate de WooCommerce).
	 *
	 * @param WC_Product $product Produsul.
	 * @return void
	 */
	public static function save( $product ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verificat de WooCommerce în WC_Admin_Meta_Boxes.
		$years = isset( $_POST[ ConformKit_Garan::META_YEARS ] ) ? absint( wp_unslash( $_POST[ ConformKit_Garan::META_YEARS ] ) ) : 0;
		$product->update_meta_data( ConformKit_Garan::META_YEARS, $years >= 3 && $years <= 99 ? (string) $years : '' );

		foreach ( array( ConformKit_Garan::META_BRAND, ConformKit_Garan::META_MODEL ) as $meta ) {
			$value = isset( $_POST[ $meta ] ) ? sanitize_text_field( wp_unslash( $_POST[ $meta ] ) ) : '';
			$product->update_meta_data( $meta, $value );
		}
		// phpcs:enable

		// ACSD - Imaginea GARAN se face acum, nu la prima vizită.
		$data = ConformKit_Garan::data( $product );
		if ( $data ) {
			ConformKit_Garan::url( 'full', $data );
			ConformKit_Garan::url( 'strip', $data );
		}
	}

	/**
	 * ACSD - Datele GPSR ale produsului pentru verificări: din pluginul companion dacă e activ,
	 * altfel din meta și setările ConformKit 0.5 (ca să nu se piardă înainte de mutare).
	 *
	 * @param WC_Product $product Produsul.
	 * @return array<string,string> manufacturer, responsible, identifier, warnings (doar cele completate).
	 */
	public static function gpsr( $product ) {
		$out = array();
		if ( self::companion_active() ) {
			$data = (array) ckpcf_get_product_data( $product );
			foreach ( array_keys( self::GPSR ) as $key ) {
				if ( isset( $data[ $key ] ) && '' !== (string) $data[ $key ] ) {
					$out[ $key ] = (string) $data[ $key ];
				}
			}
		} else {
			foreach ( self::GPSR as $key => $meta ) {
				$value = trim( (string) $product->get_meta( $meta ) );
				if ( '' === $value && 'identifier' !== $key ) {
					$value = trim( (string) get_option( 'conformkit_gpsr_' . $key, '' ) );
				}
				if ( '' === $value && 'identifier' === $key ) {
					$value = (string) $product->get_sku();
				}
				if ( '' !== $value ) {
					$out[ $key ] = $value;
				}
			}
		}
		/**
		 * ACSD - Extensiile pot completa datele GPSR.
		 *
		 * @param array<string,string> $out     manufacturer, responsible, identifier, warnings.
		 * @param WC_Product           $product Produsul.
		 */
		return (array) apply_filters( 'conformkit_gpsr_data', $out, $product );
	}
}
