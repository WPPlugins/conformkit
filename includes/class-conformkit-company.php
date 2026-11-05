<?php
/**
 * ACSD - Datele de identificare ale firmei: shortcode și, opțional, în subsol.
 *
 * @package ConformKit
 */

defined( 'ABSPATH' ) || exit;

class ConformKit_Company {

	const SHORTCODE = 'conformkit_company';

	/**
	 * @return void
	 */
	public static function init() {
		add_shortcode( self::SHORTCODE, array( __CLASS__, 'shortcode' ) );
		if ( 'yes' === ConformKit_Shop_Settings::get( 'company_footer' ) ) {
			add_action( 'wp_footer', array( __CLASS__, 'footer' ), 11 );
			add_action(
				'wp_enqueue_scripts',
				function () {
					wp_enqueue_style( 'conformkit-shop' );
				}
			);
		}
	}

	/**
	 * ACSD - Rândurile: etichetă => valoare, doar cele completate.
	 *
	 * @return array<mixed>
	 */
	public static function rows() {
		$t      = ConformKit_Model_Form::trader();
		$return = trim( (string) ConformKit_Shop_Settings::get( 'trader_return' ) );
		$rows   = array(
			__( 'Company name', 'conformkit' )          => $t['name'],
			__( 'Tax ID (CUI)', 'conformkit' )          => ConformKit_Shop_Settings::get( 'trader_cui' ),
			__( 'Trade register number', 'conformkit' ) => ConformKit_Shop_Settings::get( 'trader_regcom' ),
			__( 'Registered office', 'conformkit' )     => $t['address'],
			__( 'Return address', 'conformkit' )        => $return !== $t['address'] ? $return : '',
			__( 'Share capital', 'conformkit' )         => ConformKit_Shop_Settings::get( 'trader_capital' ),
			__( 'Phone', 'conformkit' )                 => $t['phone'],
			__( 'Email', 'conformkit' )                 => $t['email'],
		);
		return array_filter( array_map( 'trim', array_map( 'strval', $rows ) ) );
	}

	/**
	 * ACSD - [conformkit_company layout="list|inline"].
	 *
	 * @param array<mixed> $atts Atribute.
	 * @return string
	 */
	public static function shortcode( $atts = array() ) {
		$atts = shortcode_atts( array( 'layout' => 'list' ), $atts, self::SHORTCODE );
		wp_enqueue_style( 'conformkit-shop' );

		$rows = self::rows();
		if ( ! $rows ) {
			return '';
		}

		if ( 'inline' === $atts['layout'] ) {
			$parts = array();
			foreach ( $rows as $label => $value ) {
				$parts[] = '<span><span class="conformkit-company__label">' . esc_html( $label ) . ':</span> ' . esc_html( $value ) . '</span>';
			}
			return '<p class="conformkit-company conformkit-company--inline">' . implode( ' <span aria-hidden="true">·</span> ', $parts ) . '</p>';
		}

		$html = '<dl class="conformkit-company">';
		foreach ( $rows as $label => $value ) {
			$html .= '<dt>' . esc_html( $label ) . '</dt><dd>' . esc_html( $value ) . '</dd>';
		}
		return $html . '</dl>';
	}

	/**
	 * @return void
	 */
	public static function footer() {
		echo '<div class="conformkit-footer-company">' . self::shortcode( array( 'layout' => 'inline' ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escapat în shortcode().
	}
}
