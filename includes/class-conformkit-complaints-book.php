<?php
/**
 * ACSD - Portugal: link to the electronic complaints book. Decreto-Lei 156/2005, artigo 5.º-B, n.º 2:
 * shops with a website give visible, prominent access to the digital platform.
 * A text link in the official wording; the official logo is not shipped. One autoloaded option, zero queries.
 *
 * @package ConformKit
 */

defined( 'ABSPATH' ) || exit;

class ConformKit_Complaints_Book {

	const URL       = 'https://www.livroreclamacoes.pt';
	const SHORTCODE = 'conformkit_complaints_book';
	const MODE      = 'conformkit_complaints_book';

	// ACSD - Official name in Portuguese, never translated.
	const NAME = 'Livro de Reclamações Eletrónico';

	/**
	 * ACSD - Already placed on this page? Then the footer adds nothing.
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
	 * @param mixed $value Posted value.
	 * @return string off|footer
	 */
	public static function sanitize_mode( $value ) {
		return 'footer' === $value ? 'footer' : 'off';
	}

	/**
	 * @return string
	 */
	public static function html() {
		self::$shown = true;
		return '<a class="conformkit-complaints-book" href="' . esc_url( self::URL ) . '" target="_blank" rel="noopener nofollow" lang="pt"><strong>' . esc_html( self::NAME ) . '</strong></a>';
	}

	/**
	 * @return void
	 */
	public static function footer() {
		if ( 'footer' !== get_option( self::MODE, 'off' ) || self::$shown ) {
			return;
		}
		echo '<div class="conformkit-complaints-book-footer" style="text-align:center;padding:8px 16px;">' . self::html() . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- html() escapes.
	}

	/**
	 * ACSD - Card on the Country rules tab.
	 *
	 * @return void
	 */
	public static function row() {
		$on = 'footer' === get_option( self::MODE, 'off' );
		?>
		<div class="ck-card"<?php ConformKit_Countries::attrs( array( 'PT' ), 'conformkit_complaints_book', $on ); ?>>
			<div class="ck-stack">
				<h3><?php ConformKit_Countries::flag( 'PT' ); ?><?php esc_html_e( 'Portugal: electronic complaints book', 'conformkit' ); ?></h3>
				<p class="ck-muted"><?php esc_html_e( 'Shops with a website must link to it, visibly and prominently.', 'conformkit' ); ?></p>
				<p class="ck-note"><?php echo esc_html( /* translators: %s: name of the law */ sprintf( __( 'Legal basis: %s', 'conformkit' ), 'Decreto-Lei n.º 156/2005, artigo 5.º-B' ) ); ?></p>
			</div>
			<label class="ck-toggle" for="conformkit_complaints_book">
				<input type="checkbox" class="conformkit-switch" role="switch" data-conformkit-switch aria-controls="conformkit-complaints-book-options" name="<?php echo esc_attr( self::MODE ); ?>" id="conformkit_complaints_book" value="footer" <?php checked( $on ); ?>>
				<?php esc_html_e( 'Show the link in the footer', 'conformkit' ); ?>
			</label>
			<div id="conformkit-complaints-book-options" class="conformkit-switch-options ck-stack" <?php echo $on ? '' : 'hidden'; ?>>
				<?php ConformKit_Admin_UI::copy_box( '[conformkit_complaints_book]' ); ?>
				<div class="ck-alert" role="note">
					<?php ConformKit_Admin_UI::e_icon( 'info' ); ?>
					<div>
						<p><?php esc_html_e( 'The link opens livroreclamacoes.pt. Register your business on that platform first. Use the shortcode to place the link yourself.', 'conformkit' ); ?></p>
						<p class="ck-muted">
							<?php
							/* translators: %s: "ConformKit Pro" as a link */
							ConformKit_Admin_UI::pro_widget( 'complaints', __( '%s adds an Elementor widget and a block for this link.', 'conformkit' ) );
							?>
						</p>
					</div>
				</div>
			</div>
		</div>
		<?php
	}
}
