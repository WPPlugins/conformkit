<?php
/**
 * ACSD - Modelul de formular de retragere: anexa I(B) la Directiva 2011/83/UE,
 * în România anexa, partea B, din OUG 34/2014. Textul e cel oficial; pluginul
 * completează doar datele comerciantului, cum cere anexa. Se afișează pe pagină,
 * se printează și se descarcă în PDF.
 *
 * @package ConformKit
 */

defined( 'ABSPATH' ) || exit;

class ConformKit_Model_Form {

	const SHORTCODE = 'conformkit_withdrawal_model';
	const QUERY     = 'conformkit-withdrawal-form';

	/**
	 * @return void
	 */
	public static function init() {
		add_shortcode( self::SHORTCODE, array( __CLASS__, 'shortcode' ) );
		add_action( 'template_redirect', array( __CLASS__, 'maybe_pdf' ), 5 );
	}

	/**
	 * ACSD - Datele comerciantului: din setări, altfel din WooCommerce.
	 *
	 * @return array<mixed> name, address, phone, email.
	 */
	public static function trader() {
		$address = trim( (string) ConformKit_Shop_Settings::get( 'trader_address' ) );
		if ( '' === $address ) {
			$parts   = array(
				get_option( 'woocommerce_store_address', '' ),
				get_option( 'woocommerce_store_address_2', '' ),
				trim( get_option( 'woocommerce_store_postcode', '' ) . ' ' . get_option( 'woocommerce_store_city', '' ) ),
			);
			$country = (string) get_option( 'woocommerce_default_country', '' );
			$country = strtok( $country, ':' );
			if ( $country && function_exists( 'WC' ) && WC()->countries ) {
				$list    = WC()->countries->get_countries();
				$parts[] = isset( $list[ $country ] ) ? $list[ $country ] : $country;
			}
			$address = implode( ', ', array_filter( array_map( 'trim', $parts ) ) );
		}

		$name  = trim( (string) ConformKit_Shop_Settings::get( 'trader_name' ) );
		$email = trim( (string) ConformKit_Shop_Settings::get( 'trader_email' ) );

		return array(
			'name'    => '' !== $name ? $name : get_bloginfo( 'name' ),
			'address' => $address,
			'phone'   => trim( (string) ConformKit_Shop_Settings::get( 'trader_phone' ) ),
			'email'   => is_email( $email ) ? $email : (string) get_option( 'woocommerce_email_from_address', get_option( 'admin_email' ) ),
		);
	}

	/**
	 * ACSD - Comerciantul pe un rând: nume, adresă, telefon, email.
	 *
	 * @return string
	 */
	public static function trader_line() {
		$t      = self::trader();
		$return = trim( (string) ConformKit_Shop_Settings::get( 'trader_return' ) );
		if ( '' !== $return ) {
			$t['address'] = $return;
		}
		return implode( ', ', array_filter( $t ) );
	}

	/**
	 * ACSD - Rândurile modelului, cu textul oficial al anexei I(B) în limba anunțului
	 * (date în ConformKit_Official_Texts, nu traduceri gettext).
	 *
	 * @param string $language Cod de limbă; gol = limba curentă.
	 * @return array<mixed> title, intro, lines, note.
	 */
	public static function text( $language = '' ) {
		$lines = (array) ConformKit_Official_Texts::get( 'lines', $language );
		array_unshift( $lines, sprintf( (string) ConformKit_Official_Texts::get( 'to', $language ), self::trader_line() ) );

		return array(
			'title' => (string) ConformKit_Official_Texts::get( 'title', $language ),
			'intro' => (string) ConformKit_Official_Texts::get( 'intro', $language ),
			'lines' => $lines,
			'note'  => (string) ConformKit_Official_Texts::get( 'note', $language ),
		);
	}

	/**
	 * ACSD - Linkul de descărcare PDF.
	 *
	 * @return string
	 */
	public static function pdf_url() {
		return add_query_arg( self::QUERY, 'pdf', home_url( '/' ) );
	}

	/**
	 * ACSD - Shortcode [conformkit_withdrawal_model]: modelul, print și PDF.
	 *
	 * @return string
	 */
	public static function shortcode() {
		wp_enqueue_style( 'conformkit-shop' );
		wp_enqueue_script( 'conformkit-print', CONFORMKIT_URL . 'assets/js/conformkit-print.js', array(), CONFORMKIT_VERSION, true );

		$t     = self::text();
		$html  = '<section class="conformkit-model" aria-labelledby="conformkit-model-title">';
		$html .= '<h2 id="conformkit-model-title">' . esc_html( $t['title'] ) . '</h2>';
		$html .= '<p class="conformkit-model__intro">' . esc_html( $t['intro'] ) . '</p><ul class="conformkit-model__lines">';
		foreach ( $t['lines'] as $i => $line ) {
			$html .= '<li>' . esc_html( $line ) . ( $i > 0 ? '<span class="conformkit-model__fill" aria-hidden="true"></span>' : '' ) . '</li>';
		}
		$html .= '</ul><p class="conformkit-model__note">' . esc_html( $t['note'] ) . '</p>';
		$html .= '<p class="conformkit-model__actions">';
		$html .= '<a class="button conformkit-button" href="' . esc_url( self::pdf_url() ) . '" download>' . esc_html__( 'Download the form (PDF)', 'conformkit' ) . '</a> ';
		$html .= '<button type="button" class="button conformkit-button conformkit-model__print" data-conformkit-print hidden>' . esc_html__( 'Print the form', 'conformkit' ) . '</button>';
		$html .= '</p></section>';

		return $html;
	}

	/**
	 * ACSD - ?conformkit-withdrawal-form=pdf întoarce modelul ca PDF.
	 *
	 * @return void
	 */
	public static function maybe_pdf() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Descărcare publică, fără date personale.
		if ( ! isset( $_GET[ self::QUERY ] ) || 'pdf' !== $_GET[ self::QUERY ] ) {
			return;
		}
		// ACSD - Doar când modulul de retragere e pornit (audit Tester #645 L1).
		if ( 'yes' !== ConformKit_Shop_Settings::get( 'withdrawal_enabled' ) ) {
			return;
		}

		$language = ConformKit_Assets::current_language();
		$cache    = 'conformkit_model_pdf_' . $language;
		$hash     = md5( self::trader_line() . CONFORMKIT_VERSION );
		$stored   = get_transient( $cache );
		$t        = self::text( $language );
		$lines    = array( array( $t['title'], 15, true ), array( $t['intro'], 10, false ) );
		foreach ( $t['lines'] as $i => $line ) {
			$lines[] = array( $line, 11, false, $i > 0 );
		}
		$lines[] = array( $t['note'], 9, false );

		// ACSD - PDF-ul se refolosește o zi, cât timp datele comerciantului și versiunea sunt aceleași.
		$pdf = '';
		if ( is_array( $stored ) && isset( $stored['hash'], $stored['pdf'] ) && $hash === $stored['hash'] && ctype_xdigit( (string) $stored['pdf'] ) ) {
			$pdf = (string) hex2bin( (string) $stored['pdf'] );
		}
		if ( '' === $pdf ) {
			$pdf = ConformKit_Pdf::build( $lines );
			set_transient(
				$cache,
				array(
					'hash' => $hash,
					'pdf'  => bin2hex( $pdf ), // ACSD - Hex: baza de date nu acceptă octeți binari în text.
				),
				DAY_IN_SECONDS
			);
		}
		$name = 'withdrawal-form-' . $language . '.pdf';

		nocache_headers();
		header( 'Content-Type: application/pdf' );
		header( 'Content-Disposition: attachment; filename="' . $name . '"' );
		header( 'Content-Length: ' . strlen( $pdf ) );
		header( 'X-Robots-Tag: noindex' );
		echo $pdf; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fișier PDF binar.
		exit;
	}
}
