<?php
/**
 * ACSD - Romania: ANPC SAL pictogram (#442 A3). Ordin ANPC 449/2022 as amended by Ordin ANPC 270/2026
 * (MO 420 / 19.05.2026): 250 x 50 px pictogram linked to https://reclamatiisal.anpc.ro; the SOL pictogram
 * is gone. ConformKit ships the pictogram (assets/anpc/sal.svg); one switch shows it in the footer.
 *
 * @package ConformKit
 */

defined( 'ABSPATH' ) || exit;

class ConformKit_Anpc {

	const URL       = 'https://reclamatiisal.anpc.ro';
	const SHORTCODE = 'conformkit_anpc_sal';
	const MODE      = 'conformkit_anpc_sal';
	const FILE      = 'assets/anpc/sal.svg';
	const WIDTH     = 250;
	const HEIGHT    = 50;

	/**
	 * ACSD - Already placed on this page (shortcode or widget)? Then the footer switch adds nothing.
	 *
	 * @var bool
	 */
	public static $shown = false;

	/**
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'shortcode_register' ) );
		add_action( 'wp_footer', array( __CLASS__, 'footer' ), 13 );
	}

	/**
	 * @return void
	 */
	public static function shortcode_register() {
		add_shortcode( self::SHORTCODE, array( __CLASS__, 'html' ) );
	}

	/**
	 * ACSD - Settings (group of the ConformKit page).
	 *
	 * @param string $group Settings group.
	 * @return void
	 */
	public static function register( $group ) {
		register_setting(
			$group,
			self::MODE,
			array(
				'type'              => 'string',
				'default'           => 'off',
				'sanitize_callback' => array( __CLASS__, 'sanitize_mode' ),
			)
		);
	}

	/**
	 * @param mixed $value Value (checkbox sends 'footer', unchecked sends nothing).
	 * @return string off|footer
	 */
	public static function sanitize_mode( $value ) {
		return 'footer' === $value ? 'footer' : 'off';
	}

	/**
	 * ACSD - URL of the bundled pictogram.
	 *
	 * @return string
	 */
	public static function src() {
		return CONFORMKIT_URL . self::FILE;
	}

	/**
	 * ACSD - The pictogram with its link.
	 *
	 * @return string
	 */
	public static function html() {
		self::$shown = true;
		return '<a class="conformkit-anpc-sal" href="' . esc_url( self::URL ) . '" target="_blank" rel="noopener nofollow">'
			. '<img src="' . esc_url( self::src() ) . '" width="' . self::WIDTH . '" height="' . self::HEIGHT . '" alt="' . esc_attr__( 'ANPC - Alternative dispute resolution (SAL)', 'conformkit' ) . '" loading="lazy" decoding="async" style="width:250px;max-width:100%;height:auto;aspect-ratio:5/1;object-fit:contain;">'
			. '</a>';
	}

	/**
	 * @return void
	 */
	public static function footer() {
		if ( 'footer' !== get_option( self::MODE, 'off' ) || self::$shown ) {
			return;
		}
		echo '<div class="conformkit-anpc-footer" style="text-align:center;padding:8px 16px;">' . self::html() . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- html() escapes.
	}

	/**
	 * ACSD - Row on the ConformKit page.
	 *
	 * @return void
	 */
	public static function row() {
		$on = 'footer' === get_option( self::MODE, 'off' );
		?>
		<div class="ck-card"<?php ConformKit_Countries::attrs( array( 'RO' ), 'conformkit_anpc_sal', $on ); ?>>
			<div class="ck-card__top">
				<div class="ck-stack">
					<h3><span class="ck-flag ck-flag--ro" aria-hidden="true"><i></i><i></i><i></i></span><?php esc_html_e( 'Romania: ANPC SAL pictogram', 'conformkit' ); ?></h3>
					<p class="ck-muted"><?php esc_html_e( 'For shops selling to consumers in Romania. Order ANPC 270/2026.', 'conformkit' ); ?></p>
				</div>
				<img src="<?php echo esc_url( self::src() ); ?>" width="250" height="50" alt="">
			</div>
			<label class="ck-toggle" for="conformkit_anpc_sal">
				<input type="checkbox" class="conformkit-switch" role="switch" data-conformkit-switch aria-controls="conformkit-anpc-options" name="<?php echo esc_attr( self::MODE ); ?>" id="conformkit_anpc_sal" value="footer" <?php checked( $on ); ?>>
				<?php esc_html_e( 'Show the SAL pictogram in the footer', 'conformkit' ); ?>
			</label>
			<div id="conformkit-anpc-options" class="conformkit-switch-options ck-stack" <?php echo $on ? '' : 'hidden'; ?>>
				<?php ConformKit_Admin_UI::copy_box( '[conformkit_anpc_sal]' ); ?>
				<div class="ck-alert" role="note">
					<?php ConformKit_Admin_UI::e_icon( 'info' ); ?>
					<div>
						<p><?php esc_html_e( 'Order ANPC 270/2026 (Monitorul Oficial 420 of 19 May 2026) asks for one SAL pictogram of 250 x 50 pixels linking to https://reclamatiisal.anpc.ro; the old SOL pictogram is no longer used. ConformKit includes the pictogram and adds the link. Use the shortcode to place it yourself, for example in an Elementor footer.', 'conformkit' ); ?></p>
						<p class="ck-muted">
							<?php
							if ( defined( 'CKP_VERSION' ) && version_compare( CKP_VERSION, '0.17.0', '>=' ) ) {
								esc_html_e( 'In Elementor, use the widget "ANPC SAL pictogram (Romania)" from the ConformKit group; in the block editor, the block with the same name.', 'conformkit' );
							} else {
								printf(
									/* translators: %s: "ConformKit Pro" as a link */
									esc_html__( '%s adds an Elementor widget and a block for the pictogram.', 'conformkit' ),
									'<a href="https://andreacreative.ro/conformkit/" target="_blank" rel="noopener">ConformKit Pro</a>'
								);
							}
							?>
						</p>
					</div>
				</div>
			</div>
		</div>
		<?php
	}
}
