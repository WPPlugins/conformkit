<?php
/**
 * ACSD - Afișarea anunțului privind garanția legală de conformitate.
 *
 * Anexa I din Regulamentul (UE) 2025/1960. Obligatoriu de la 27 septembrie 2026
 * pentru orice comerciant care vinde bunuri B2C în UE. Online se afișează color.
 * Niciun element nu se editează.
 *
 * @package ConformKit
 */

defined( 'ABSPATH' ) || exit;

class ConformKit_Notice {

	/**
	 * ACSD - Modurile de afișare ale unei plasări.
	 */
	const MODES = array( 'off', 'text', 'icon_text', 'icon' );

	/**
	 * ACSD - Acțiunile unei plasări.
	 */
	const ACTIONS = array( 'link', 'popup' );

	/**
	 * ACSD - Se scrie dialogul în subsol? Doar dacă o plasare chiar îl cere.
	 *
	 * @var bool
	 */
	private static $wants_dialog = false;

	/**
	 * ACSD - CSS-ul se încarcă doar când ConformKit afișează ceva: anunțul,
	 * linkul din footer sau reamintirea de la checkout. Un stil cerut la
	 * mijlocul paginii sau din wp_footer (prioritate < 20) se tipărește în
	 * footer, prin print_late_styles().
	 *
	 * @return void
	 */
	public static function enqueue_style() {
		wp_enqueue_style( 'conformkit', CONFORMKIT_URL . 'assets/css/conformkit.css', array(), CONFORMKIT_VERSION );
	}

	/**
	 * ACSD - Randează anunțul: imaginea oficială plus link către regulament.
	 *
	 * @param array<mixed> $args Opțiuni de afișare.
	 * @return string HTML escapat.
	 */
	public static function render( $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'language' => '',
				'class'    => '',
			)
		);

		$language = $args['language'] ? sanitize_key( $args['language'] ) : ConformKit_Assets::current_language();

		$image  = ConformKit_Assets::url( 'notice', $language, 'jpg' );
		$source = ConformKit_Assets::source_url( $language );

		if ( ! $image ) {
			// ACSD - Fără fișierul oficial nu inventăm nimic pe front-end.
			if ( current_user_can( 'manage_options' ) ) {
				return '<p class="conformkit-missing">' . esc_html__( 'ConformKit: the official Commission files are not installed yet. Open ConformKit in the admin menu.', 'conformkit' ) . '</p>';
			}
			return '';
		}

		self::enqueue_style();

		// ACSD - Fiecare clasă curățată separat: class="a b" rămâne două clase.
		$classes = array( 'conformkit-notice' );
		foreach ( preg_split( '/\s+/', (string) $args['class'] ) as $class ) {
			$class = sanitize_html_class( $class );
			if ( '' !== $class ) {
				$classes[] = $class;
			}
		}

		$size = ConformKit_Assets::size( 'notice', $language );

		$html  = '<div class="' . esc_attr( implode( ' ', $classes ) ) . '">';
		$html .= '<img src="' . esc_url( $image ) . '"';
		if ( $size[0] ) {
			$html .= ' width="' . (int) $size[0] . '" height="' . (int) $size[1] . '"';
		}
		$html .= ' alt="' . esc_attr__( 'Harmonised notice on the legal guarantee of conformity', 'conformkit' ) . '"';
		// ACSD - Pe pagina anunțului imaginea e elementul principal (LCP): prima se încarcă imediat.
		static $first = true;
		$page_id      = (int) get_option( 'conformkit_page_id', 0 );
		if ( $first && $page_id && ! is_admin() && is_page( $page_id ) ) {
			$html .= ' loading="eager" fetchpriority="high" decoding="async" class="conformkit-notice__image" />';
		} else {
			$html .= ' loading="lazy" decoding="async" class="conformkit-notice__image" />';
		}
		$first = false;

		$html .= '<p class="conformkit-notice__link"><a href="' . esc_url( $source ) . '" target="_blank" rel="noopener">';
		$html .= esc_html__( 'Official text of the regulation', 'conformkit' );
		$html .= '</a></p>';

		$html .= '</div>';

		return $html;
	}

	/**
	 * ACSD - Shortcode [conformkit_notice].
	 *
	 * @param array<mixed> $atts Atributele shortcode-ului.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'language' => '',
				'class'    => '',
			),
			$atts,
			'conformkit_notice'
		);

		return self::render( $atts );
	}

	/**
	 * ACSD - Linkul din footer către pagina anunțului.
	 *
	 * @return mixed
	 */
	public static function icon() {
		// ACSD - Icoană proprie, de navigare. Nu imită niciun semn oficial UE.
		return '<svg class="conformkit-icon" width="22" height="22" viewBox="0 0 24 24"'
			. ' fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"'
			. ' stroke-linejoin="round" aria-hidden="true" focusable="false">'
			. '<path d="M12 3 4.5 6v5.6c0 4.3 3.1 7.6 7.5 8.9 4.4-1.3 7.5-4.6 7.5-8.9V6L12 3Z"/>'
			. '<path d="m8.8 12.2 2.2 2.2 4.2-4.4"/></svg>';
	}

	/**
	 * ACSD - Cum se afișează o plasare: off, text, icon_text sau icon.
	 * Valorile vechi (1/0) se citesc ca text/off, ca update-ul să nu schimbe nimic.
	 *
	 * @param string $option   Numele opțiunii.
	 * @param string $fallback Implicit.
	 * @return string
	 */
	public static function display_mode( $option, $fallback = 'text' ) {
		$value = get_option( $option, $fallback );

		if ( true === $value || 1 === $value || '1' === $value ) {
			return 'text';
		}
		if ( false === $value || 0 === $value || '0' === $value || '' === $value ) {
			return 'off';
		}

		return in_array( $value, self::MODES, true ) ? $value : 'text';
	}

	/**
	 * ACSD - Unde duce linkul: pagina pluginului sau URL-ul ales de comerciant.
	 *
	 * @return string URL, sau șir gol dacă nu există nicio destinație validă.
	 */
	public static function link_url() {
		if ( 'custom' === get_option( 'conformkit_link_target', 'page' ) ) {
			$custom = trim( (string) get_option( 'conformkit_custom_url', '' ) );
			if ( $custom ) {
				return $custom;
			}
			// ACSD - URL gol: cădem pe pagina proprie, nu scoatem un link rupt.
		}

		$page_id = (int) get_option( 'conformkit_page_id', 0 );
		if ( ! $page_id || 'publish' !== get_post_status( $page_id ) ) {
			return '';
		}

		return get_permalink( $page_id );
	}

	/**
	 * ACSD - Scrie o plasare (footer sau checkout) în modul ales.
	 *
	 * @param string $mode  off | text | icon_text | icon.
	 * @param string $css_class Clasa CSS a paragrafului.
	 * @param string $label Textul linkului, deja tradus.
	 * @param bool   $blank Deschide în filă nouă.
	 *
	 * @return void
	 * @param string $action Valoarea.
	 */
	private static function placement( $mode, $css_class, $label, $blank = false, $action = 'link' ) {
		if ( 'off' === $mode ) {
			return;
		}

		$url = self::link_url();
		if ( ! $url ) {
			return;
		}

		self::enqueue_style();

		// ACSD - Popup doar dacă avem chiar imaginea de arătat.
		$popup = 'popup' === $action && ConformKit_Assets::url( 'notice', '', 'jpg' );
		// ACSD - Fără JavaScript linkul se deschide în filă nouă, deci clientul nu pierde checkout-ul.
		if ( $popup ) {
			self::$wants_dialog = true;
		}

		$inner = '';
		if ( 'icon' === $mode || 'icon_text' === $mode ) {
			$inner     .= self::icon();
			$css_class .= ' conformkit-has-icon';
		}
		if ( 'icon' !== $mode ) {
			$inner .= '<span>' . esc_html( $label ) . '</span>';
		} else {
			$css_class .= ' conformkit-icon-only';
		}

		printf(
			'<p class="%1$s"><a href="%2$s"%3$s%4$s%5$s>%6$s</a></p>',
			esc_attr( $css_class ),
			esc_url( $url ),
			$blank ? ' target="_blank" rel="noopener"' : '',
			'icon' === $mode ? ' aria-label="' . esc_attr( $label ) . '"' : '',
			$popup ? ' data-conformkit-popup aria-haspopup="dialog"' : '',
			$inner // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG propriu, textul e escapat mai sus.
		);
	}

	/**
	 * ACSD - Linkul din footer către anunț.
	 *
	 * @return void
	 */
	public static function footer_link() {
		self::placement(
			self::display_mode( 'conformkit_footer_link' ),
			'conformkit-footer-link',
			__( 'Legal guarantee', 'conformkit' ),
			false,
			self::action( 'conformkit_footer_action', 'link' )
		);
	}

	/**
	 * ACSD - Reamintirea de lângă checkout, cerută ca element vizibil.
	 *
	 * @return void
	 */
	public static function checkout_notice() {
		// ACSD - Gardă: o singură dată per pagină, oricâte hook-uri ar chema-o.
		static $done = false;
		if ( $done ) {
			return;
		}

		$mode = self::display_mode( 'conformkit_checkout' );
		if ( 'off' === $mode ) {
			return;
		}

		$done = true;

		self::placement(
			$mode,
			'conformkit-checkout',
			__( 'Your legal guarantee of conformity', 'conformkit' ),
			true,
			self::action( 'conformkit_checkout_action', 'popup' )
		);
	}

	/**
	 * ACSD - Leagă o plasare de pagina produsului. Paginile făcute cu Elementor Pro nu rulează
	 * woocommerce_single_product_summary, dar formularul de coș rulează hook-ul lui.
	 *
	 * @param callable $callback Funcția care afișează.
	 * @param int      $priority Prioritatea.
	 * @return void
	 */
	public static function place( $callback, $priority ) {
		add_action( 'woocommerce_single_product_summary', $callback, $priority );
		add_action( 'woocommerce_after_add_to_cart_form', $callback, $priority );
	}

	/**
	 * ACSD - Afișăm acum? Sub formular doar în afara rezumatului, doar pentru produsul paginii, o singură dată.
	 *
	 * @param string $key Plasarea (notice, garan).
	 * @return bool
	 */
	public static function can_place( $key ) {
		static $done = array();
		global $product;
		$id = $product instanceof WC_Product ? $product->get_id() : 0;

		if ( ! doing_action( 'woocommerce_after_add_to_cart_form' ) ) {
			return ! isset( $done[ $key ][ $id ] );
		}
		if ( doing_action( 'woocommerce_single_product_summary' ) || did_action( 'woocommerce_single_product_summary' ) ) {
			return false;
		}
		if ( ! $id || ! is_product() || get_queried_object_id() !== $id || isset( $done[ $key ][ $id ] ) ) {
			return false;
		}
		$done[ $key ][ $id ] = true;
		return true;
	}

	/**
	 * ACSD - Pe pagina produsului WooCommerce, sub butonul de coș.
	 *
	 * @return void
	 */
	public static function product_notice() {
		if ( ! self::can_place( 'notice' ) ) {
			return;
		}
		self::placement(
			self::display_mode( 'conformkit_product', 'off' ),
			'conformkit-product',
			__( 'Legal guarantee of conformity', 'conformkit' ),
			false,
			self::action( 'conformkit_product_action', 'popup' )
		);
	}

	/**
	 * ACSD - Ce face clicul: duce la pagină sau deschide popup-ul.
	 *
	 * @param string $option  Numele opțiunii.
	 * @param string $fallback Valoarea implicită.
	 * @return string
	 */
	public static function action( $option, $fallback = 'link' ) {
		$value = (string) get_option( $option, $fallback );
		return in_array( $value, self::ACTIONS, true ) ? $value : $fallback;
	}

	/**
	 * ACSD - Dialogul, scris o singură dată, la sfârșitul paginii.
	 *
	 * Imaginea are doar data-atribut: se cere la prima deschidere, nu la
	 * încărcarea paginii. Fără JavaScript, linkul de deasupra navighează
	 * normal, deci anunțul rămâne accesibil oricum.
	 *
	 * @return void
	 */
	public static function dialog() {
		// ACSD - Pe checkout dialogul se scrie oricum: reamintirea poate veni abia prin AJAX.
		$checkout_popup = function_exists( 'is_checkout' ) && is_checkout()
			&& 'off' !== self::display_mode( 'conformkit_checkout' )
			&& 'popup' === self::action( 'conformkit_checkout_action', 'popup' );

		if ( ! self::$wants_dialog && ! $checkout_popup ) {
			return;
		}

		if ( $checkout_popup ) {
			self::enqueue_style();
		}

		$image = ConformKit_Assets::url( 'notice', '', 'jpg' );
		if ( ! $image ) {
			return;
		}

		$source = ConformKit_Assets::source_url();
		$url    = self::link_url();

		wp_enqueue_script(
			'conformkit',
			CONFORMKIT_URL . 'assets/js/conformkit.js',
			array(),
			CONFORMKIT_VERSION,
			true
		);
		?>
		<dialog id="conformkit-dialog" aria-label="<?php esc_attr_e( 'Harmonised notice on the legal guarantee of conformity', 'conformkit' ); ?>">
			<div class="conformkit-dialog__bar">
				<button type="button" class="conformkit-dialog__close" data-conformkit-close
					aria-label="<?php esc_attr_e( 'Close', 'conformkit' ); ?>">&times;</button>
			</div>
			<div class="conformkit-dialog__body">
				<img data-conformkit-image="<?php echo esc_url( $image ); ?>" alt="<?php esc_attr_e( 'Harmonised notice on the legal guarantee of conformity', 'conformkit' ); ?>" />
				<p class="conformkit-dialog__links">
					<?php if ( $url ) : ?>
						<a href="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'Open the full page', 'conformkit' ); ?></a>
					<?php endif; ?>
					<a href="<?php echo esc_url( $source ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Official text of the regulation', 'conformkit' ); ?></a>
				</p>
			</div>
		</dialog>
		<?php
	}

	/**
	 * ACSD - Creează pagina dedicată la activare, dacă nu există deja.
	 *
	 * @return int ID-ul paginii.
	 */
	public static function ensure_page( $force = false ) {
		$page_id = (int) get_option( 'conformkit_page_id', 0 );

		// ACSD - Nu pe AJAX, nu când linkul duce la o pagină proprie și doar pentru cine poate publica pagini
		// (activarea trimite $force = true, ca să meargă și din WP-CLI).
		if ( wp_doing_ajax() || 'custom' === get_option( 'conformkit_link_target', 'page' ) ) {
			return $page_id;
		}
		if ( true !== $force && ! current_user_can( 'publish_pages' ) ) {
			return $page_id;
		}

		$status = $page_id ? get_post_status( $page_id ) : false;

		// ACSD - Pagina există (publicată, ciornă, privată sau la gunoi): n-o dublăm. Dacă e la gunoi,
		// comerciantul a ales asta; avertismentul din admin îi spune. O refacem doar când a fost ștearsă definitiv.
		if ( $status ) {
			return $page_id;
		}

		$page_id = wp_insert_post(
			array(
				'post_title'   => __( 'Legal guarantee', 'conformkit' ),
				'post_name'    => 'legal-guarantee',
				'post_content' => '[conformkit_notice]',
				'post_status'  => 'publish',
				'post_type'    => 'page',
			)
		);

		if ( $page_id && ! is_wp_error( $page_id ) ) {
			update_option( 'conformkit_page_id', (int) $page_id );
			return (int) $page_id;
		}

		return 0;
	}
}
