<?php
/**
 * ACSD - Eticheta GARAN pentru garanția comercială de durabilitate
 * (anexa II din Regulamentul (UE) 2025/1960). Doar câmpurile permise se
 * completează: XX = anii, Brand/Trademark = producătorul, Model identifier = modelul.
 * Restul imaginii oficiale rămâne neatins. Fontul e Inter, cum cere anexa.
 * Imaginea se generează o dată (la salvarea produsului) și stă în uploads.
 *
 * @package ConformKit
 */

defined( 'ABSPATH' ) || exit;

class ConformKit_Garan {

	const META_YEARS = '_conformkit_garan_years';
	const META_BRAND = '_conformkit_garan_brand';
	const META_MODEL = '_conformkit_garan_model';
	const SHORTCODE  = 'conformkit_garan';
	const FORMAT     = 1;

	/**
	 * ACSD - Unde stau câmpurile pe imaginile oficiale (pixeli). Masca acoperă
	 * doar textul-exemplu al câmpului editabil.
	 */
	const LAYOUT = array(
		'full'  => array(
			'file'  => 'garan.jpg',
			'brand' => array(
				'mask'     => array( 16, 182, 300, 214 ),
				'x'        => 20,
				'baseline' => 205,
				'cap'      => 18,
				'max'      => 280,
			),
			'model' => array(
				'mask'     => array( 470, 182, 727, 214 ),
				'right'    => 722,
				'baseline' => 205,
				'cap'      => 18,
				'max'      => 250,
			),
			'years' => array(
				'mask'     => array( 16, 250, 331, 418 ),
				'x'        => 22,
				'baseline' => 413,
				'cap'      => 158,
				'max'      => 306,
			),
		),
		'strip' => array(
			'file'  => 'garan-strip.jpg',
			'years' => array(
				'mask'     => array( 30, 44, 197, 136 ),
				'x'        => 35,
				'baseline' => 131,
				'cap'      => 83,
				'max'      => 160,
			),
		),
	);

	/**
	 * @return void
	 */
	public static function init() {
		add_shortcode( self::SHORTCODE, array( __CLASS__, 'shortcode' ) );
		if ( 'yes' === ConformKit_Shop_Settings::get( 'garan_enabled' ) ) {
			ConformKit_Notice::place( array( __CLASS__, 'product' ), 35 );
		}
	}

	/**
	 * ACSD - Serverul poate scrie text pe imagine?
	 *
	 * @return bool
	 */
	public static function can_render() {
		return function_exists( 'imagecreatefromjpeg' ) && function_exists( 'imagettftext' ) && function_exists( 'imagepng' );
	}

	/**
	 * ACSD - Datele etichetei unui produs; null dacă nu are garanție de durabilitate peste 2 ani.
	 *
	 * @param WC_Product $product Produsul.
	 * @return array<mixed>|null years, brand, model.
	 */
	public static function data( $product ) {
		if ( ! $product instanceof WC_Product ) {
			return null;
		}
		$years = absint( $product->get_meta( self::META_YEARS ) );
		$brand = trim( (string) $product->get_meta( self::META_BRAND ) );
		$model = trim( (string) $product->get_meta( self::META_MODEL ) );
		if ( '' === $model ) {
			$model = (string) $product->get_sku();
		}

		/**
		 * ACSD - Extensiile pot completa datele (de ex. implicite pe categorie).
		 *
		 * @param array      $raw     years, brand, model.
		 * @param WC_Product $product Produsul.
		 */
		$raw   = (array) apply_filters( 'conformkit_garan_data', compact( 'years', 'brand', 'model' ), $product );
		$years = isset( $raw['years'] ) ? absint( $raw['years'] ) : 0;
		$brand = isset( $raw['brand'] ) ? trim( (string) $raw['brand'] ) : '';
		$model = isset( $raw['model'] ) ? trim( (string) $raw['model'] ) : '';
		// ACSD - Eticheta e doar pentru garanții peste doi ani, cu producătorul cunoscut.
		if ( $years < 3 || $years > 99 || '' === $brand || '' === $model ) {
			return null;
		}
		return array(
			'years' => $years,
			'brand' => $brand,
			'model' => $model,
		);
	}

	/**
	 * ACSD - Folderul imaginilor generate.
	 *
	 * @return array<mixed> dir, url.
	 */
	protected static function store() {
		$up = wp_upload_dir( null, false );
		return array(
			'dir' => trailingslashit( $up['basedir'] ) . 'conformkit/garan/',
			'url' => trailingslashit( $up['baseurl'] ) . 'conformkit/garan/',
		);
	}

	/**
	 * ACSD - Numele fișierului depinde doar de conținut, deci se refolosește.
	 *
	 * @param string       $variant full | strip.
	 * @param array<mixed> $data    Datele.
	 * @return string
	 */
	protected static function filename( $variant, $data ) {
		$parts = 'strip' === $variant ? array( $data['years'] ) : array( $data['years'], $data['brand'], $data['model'] );
		return $variant . '-' . substr( md5( self::FORMAT . '|' . implode( '|', $parts ) ), 0, 16 ) . '.png';
	}

	/**
	 * ACSD - URL-ul imaginii; o generează dacă lipsește.
	 *
	 * @param string       $variant full | strip.
	 * @param array<mixed> $data    Datele.
	 * @return string URL sau gol.
	 */
	public static function url( $variant, $data ) {
		$store = self::store();
		$file  = self::filename( $variant, $data );
		if ( ! file_exists( $store['dir'] . $file ) && ! self::generate( $variant, $data, $store['dir'] . $file ) ) {
			return '';
		}
		return $store['url'] . $file;
	}

	/**
	 * ACSD - Scrie textul pe o copie a imaginii oficiale.
	 *
	 * @param string       $variant full | strip.
	 * @param array<mixed> $data    Datele.
	 * @param string       $path    Fișierul de scris.
	 * @return bool
	 */
	public static function generate( $variant, $data, $path ) {
		if ( ! self::can_render() || ! isset( self::LAYOUT[ $variant ] ) ) {
			return false;
		}
		$layout = self::LAYOUT[ $variant ];
		$source = CONFORMKIT_PATH . 'assets/garan/' . $layout['file'];
		$im     = @imagecreatefromjpeg( $source ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Fișier lipsă = fără etichetă.
		if ( ! $im ) {
			return false;
		}
		$im = self::truecolor( $im );

		$white = (int) imagecolorallocate( $im, 255, 255, 255 );
		$black = (int) imagecolorallocate( $im, 0, 0, 0 );
		$fonts = CONFORMKIT_PATH . 'assets/fonts/';

		foreach ( array( 'years', 'brand', 'model' ) as $field ) {
			if ( empty( $layout[ $field ] ) ) {
				continue;
			}
			$f = $layout[ $field ];
			imagefilledrectangle( $im, $f['mask'][0], $f['mask'][1], $f['mask'][2], $f['mask'][3], $white );
			$font = $fonts . ( 'years' === $field ? 'inter-extrabold.ttf' : 'inter-regular.ttf' );
			self::text( $im, $font, (string) $data[ $field ], $f, $black );
		}

		wp_mkdir_p( dirname( $path ) );
		$ok = imagepng( $im, $path, 6 );
		// ACSD - PHP 8+ frees GD images itself; imagedestroy() is deprecated from 8.5.
		if ( PHP_VERSION_ID < 80000 ) {
			imagedestroy( $im );
		}
		return (bool) $ok;
	}

	/**
	 * @param GdImage|resource $im Imaginea.
	 * @return GdImage|resource
	 */
	protected static function truecolor( $im ) {
		if ( function_exists( 'imageistruecolor' ) && ! imageistruecolor( $im ) ) {
			imagepalettetotruecolor( $im );
		}
		imagealphablending( $im, true );
		return $im;
	}

	/**
	 * ACSD - Un câmp: mărimea după înălțimea majusculei din original, micșorat doar dacă nu încape.
	 *
	 * @param GdImage|resource $im    Imaginea.
	 * @param string           $font  Fontul TTF.
	 * @param string           $text  Textul.
	 * @param array<mixed>     $f     Poziția.
	 * @param int              $color Culoarea.
	 * @return void
	 */
	protected static function text( $im, $font, $text, $f, $color ) {
		// ACSD - Înălțimea lui „H” (sau a unei cifre) la mărimea 100, ca să aflăm scara.
		$probe = imagettfbbox( 100, 0, $font, ctype_digit( $text ) ? '0' : 'H' );
		$cap   = $probe ? abs( $probe[7] - $probe[1] ) : 72;
		$size  = 100 * $f['cap'] / max( 1, $cap );

		$box   = imagettfbbox( $size, 0, $font, $text );
		$width = $box ? abs( $box[2] - $box[0] ) : 0;
		if ( $width > $f['max'] ) {
			$size *= $f['max'] / $width;
			$box   = imagettfbbox( $size, 0, $font, $text );
			$width = $box ? abs( $box[2] - $box[0] ) : 0;
		}

		$x = isset( $f['right'] ) ? $f['right'] - $width : $f['x'];
		if ( $box ) {
			$x -= $box[0];
		}
		imagettftext( $im, $size, 0, (int) round( $x ), (int) $f['baseline'], $color, $font, $text );
	}

	/**
	 * ACSD - Eticheta ca HTML: întreagă sau imbricată (bandă care se deschide la clic sau atingere).
	 *
	 * @param array<mixed> $data    Datele.
	 * @param string       $display nested | full.
	 * @return string
	 */
	public static function html( $data, $display = '' ) {
		$display = $display ? $display : ConformKit_Shop_Settings::get( 'garan_display' );
		$full    = self::url( 'full', $data );
		if ( ! $full ) {
			return '';
		}
		wp_enqueue_style( 'conformkit-shop' );

		$alt = sprintf(
			/* translators: 1: years, 2: producer, 3: model */
			__( 'GARAN label: producer guarantee of durability of %1$d years, %2$s, model %3$s', 'conformkit' ),
			$data['years'],
			$data['brand'],
			$data['model']
		);
		$img = '<img src="' . esc_url( $full ) . '" width="741" height="780" alt="' . esc_attr( $alt ) . '" loading="lazy" decoding="async" class="conformkit-garan__label">';

		if ( 'nested' !== $display ) {
			return '<div class="conformkit-garan">' . $img . '</div>';
		}

		$strip = self::url( 'strip', $data );
		if ( ! $strip ) {
			return '<div class="conformkit-garan">' . $img . '</div>';
		}

		// ACSD - Banda deschide eticheta întreagă într-un panou lateral (<dialog> nativ), fără să împingă conținutul.
		// Fără JavaScript linkul deschide imaginea etichetei.
		wp_enqueue_script( 'conformkit-garan', CONFORMKIT_URL . 'assets/js/conformkit-garan.js', array(), CONFORMKIT_VERSION, true );
		$id = wp_unique_id( 'conformkit-garan-' );
		return '<div class="conformkit-garan conformkit-garan--nested">'
			. '<a class="conformkit-garan__open" href="' . esc_url( $full ) . '" data-conformkit-garan="' . esc_attr( $id ) . '" aria-haspopup="dialog">'
			. '<img src="' . esc_url( $strip ) . '" width="1030" height="163" alt="' . esc_attr( $alt ) . '" decoding="async" class="conformkit-garan__strip">'
			. '<span class="screen-reader-text">' . esc_html__( 'Show the full GARAN label', 'conformkit' ) . '</span>'
			. '</a>'
			. '<dialog id="' . esc_attr( $id ) . '" class="conformkit-garan-panel" aria-label="' . esc_attr__( 'GARAN label', 'conformkit' ) . '">'
			. '<div class="conformkit-garan-panel__bar"><button type="button" class="conformkit-garan-panel__close" data-conformkit-garan-close aria-label="' . esc_attr__( 'Close', 'conformkit' ) . '">&times;</button></div>'
			. '<img data-conformkit-garan-src="' . esc_url( $full ) . '" width="741" height="780" alt="' . esc_attr( $alt ) . '" decoding="async" class="conformkit-garan__label">'
			. '</dialog></div>';
	}

	/**
	 * ACSD - Pe pagina produsului, sub butonul de coș.
	 *
	 * @return void
	 */
	public static function product() {
		global $product;
		if ( ! ConformKit_Notice::can_place( 'garan' ) ) {
			return;
		}
		$data = self::data( $product );
		if ( $data ) {
			echo self::html( $data ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escapat în html().
		}
	}

	/**
	 * ACSD - [conformkit_garan id="123" display="nested|full"]; fără id, produsul curent.
	 *
	 * @param array<mixed> $atts Atribute.
	 * @return string
	 */
	public static function shortcode( $atts = array() ) {
		$atts    = shortcode_atts(
			array(
				'id'      => 0,
				'display' => '',
			),
			$atts,
			self::SHORTCODE
		);
		$product = $atts['id'] ? wc_get_product( absint( $atts['id'] ) ) : ( isset( $GLOBALS['product'] ) ? $GLOBALS['product'] : null );
		$data    = self::data( $product );
		if ( ! $data ) {
			return '';
		}
		$display = in_array( $atts['display'], array( 'nested', 'full' ), true ) ? $atts['display'] : '';
		return self::html( $data, $display );
	}
}
