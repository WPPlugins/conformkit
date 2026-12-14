<?php
/**
 * ACSD - France: consumer mediator details (#442 A3). Code de la consommation L.612-1, L.616-1 and R.616-1:
 * the trader shows, visibly and legibly on its website, the details of the consumer mediator(s) it belongs to,
 * including the mediator's website address. The merchant types the details; ConformKit only shows them.
 * One autoloaded option: zero extra front-end queries.
 *
 * @package ConformKit
 */

defined( 'ABSPATH' ) || exit;

class ConformKit_Mediator {

	/**
	 * ACSD - Already placed on this page (shortcode or widget)? Then the footer adds nothing.
	 *
	 * @var bool
	 */
	public static $shown = false;

	const OPTION    = 'conformkit_mediator';
	const SHORTCODE = 'conformkit_mediator';

	/**
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'shortcode_register' ) );
		add_action( 'wp_footer', array( __CLASS__, 'footer' ), 14 );
	}

	/**
	 * @return void
	 */
	public static function shortcode_register() {
		add_shortcode( self::SHORTCODE, array( __CLASS__, 'html' ) );
	}

	/**
	 * @return array<string,string>
	 */
	public static function defaults() {
		return array(
			'mode'    => 'off',
			'label'   => '',
			'name'    => '',
			'address' => '',
			'url'     => '',
			'footer'  => '',
		);
	}

	/**
	 * @return array<string,string>
	 */
	public static function get() {
		$value = get_option( self::OPTION, array() );
		return array_merge( self::defaults(), is_array( $value ) ? array_map( 'strval', $value ) : array() );
	}

	/**
	 * @param string $group Settings group.
	 * @return void
	 */
	public static function register( $group ) {
		register_setting(
			$group,
			self::OPTION,
			array(
				'type'              => 'array',
				'default'           => self::defaults(),
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
			)
		);
	}

	/**
	 * @param mixed $value Posted value.
	 * @return array<string,string>
	 */
	public static function sanitize( $value ) {
		$value = is_array( $value ) ? $value : array();
		$url   = isset( $value['url'] ) ? esc_url_raw( trim( (string) $value['url'] ), array( 'http', 'https' ) ) : '';
		// ACSD - off | on (shortcode / Pro widget only) | footer. The form sends mode=on plus footer=1.
		$mode = isset( $value['mode'] ) ? (string) $value['mode'] : 'off';
		if ( 'on' === $mode && ! empty( $value['footer'] ) ) {
			$mode = 'footer';
		}
		// ACSD - The footer tick is kept while the switch is off, so off -> on restores it (Tester #1106).
		$footer = ( ! empty( $value['footer'] ) || 'footer' === $mode ) ? '1' : '';
		return array(
			'mode'    => in_array( $mode, array( 'on', 'footer' ), true ) ? $mode : 'off',
			'label'   => isset( $value['label'] ) ? sanitize_text_field( (string) $value['label'] ) : '',
			'name'    => isset( $value['name'] ) ? sanitize_text_field( (string) $value['name'] ) : '',
			'address' => isset( $value['address'] ) ? sanitize_textarea_field( (string) $value['address'] ) : '',
			'url'     => $url,
			'footer'  => $footer,
		);
	}

	/**
	 * ACSD - The mediator block, or '' while the name or the website is missing.
	 *
	 * @return string
	 */
	public static function html() {
		$m = self::get();
		if ( '' === $m['name'] || '' === $m['url'] ) {
			return '';
		}
		self::$shown = true;
		$label       = '' !== $m['label'] ? $m['label'] : __( 'Consumer mediator', 'conformkit' );
		$parts       = array( esc_html( $m['name'] ) );
		if ( '' !== $m['address'] ) {
			$parts[] = nl2br( esc_html( $m['address'] ), false );
		}
		$parts[] = '<a href="' . esc_url( $m['url'] ) . '" target="_blank" rel="noopener">' . esc_html( preg_replace( '#^https?://#', '', untrailingslashit( $m['url'] ) ) ) . '</a>';
		return '<p class="conformkit-mediator"><strong>' . esc_html( $label ) . ':</strong> ' . implode( ', ', $parts ) . '</p>';
	}

	/**
	 * @return void
	 */
	public static function footer() {
		$m = self::get();
		if ( 'footer' !== $m['mode'] || self::$shown ) {
			return;
		}
		$html = self::html();
		if ( '' !== $html ) {
			echo '<div class="conformkit-mediator-footer" style="text-align:center;padding:8px 16px;overflow-wrap:anywhere;">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- html() escapes.
		}
	}

	/**
	 * ACSD - Warning for the settings page (empty = fine).
	 *
	 * @return string
	 */
	public static function warning() {
		$m = self::get();
		if ( 'off' !== $m['mode'] && ( '' === $m['name'] || '' === $m['url'] ) ) {
			return __( 'The mediator block is switched on but the mediator name or website is missing, so nothing is shown.', 'conformkit' );
		}
		return '';
	}

	/**
	 * ACSD - Row on the ConformKit page.
	 *
	 * @return void
	 */
	public static function row() {
		$m       = self::get();
		$o       = self::OPTION;
		$warning = self::warning();
		$on      = 'off' !== $m['mode'];
		?>
		<div class="ck-card">
			<div class="ck-stack">
				<h3><span class="ck-flag ck-flag--fr" aria-hidden="true"><i></i><i></i><i></i></span><?php esc_html_e( 'France: consumer mediator', 'conformkit' ); ?></h3>
				<p class="ck-muted"><?php esc_html_e( 'For shops selling to consumers in France.', 'conformkit' ); ?></p>
			</div>
			<label class="ck-toggle">
				<input type="checkbox" class="conformkit-switch" role="switch" name="<?php echo esc_attr( $o ); ?>[mode]" id="conformkit_mediator_mode" value="on" data-conformkit-switch aria-controls="conformkit-mediator-options" <?php checked( $on ); ?>>
				<?php esc_html_e( 'Use a consumer mediator', 'conformkit' ); ?>
			</label>
			<div id="conformkit-mediator-options" class="conformkit-switch-options ck-stack" <?php echo $on ? '' : 'hidden'; ?>>
				<label class="ck-toggle">
					<input type="checkbox" class="conformkit-switch" role="switch" name="<?php echo esc_attr( $o ); ?>[footer]" value="1" <?php checked( 'footer' === $m['mode'] || '1' === $m['footer'] ); ?>>
					<?php esc_html_e( 'Show in the footer', 'conformkit' ); ?>
				</label>
				<div class="ck-fields">
					<p class="ck-field ck-field--full">
						<label for="conformkit_mediator_name"><?php esc_html_e( 'Mediator name', 'conformkit' ); ?></label>
						<input type="text" name="<?php echo esc_attr( $o ); ?>[name]" id="conformkit_mediator_name" value="<?php echo esc_attr( $m['name'] ); ?>">
					</p>
					<p class="ck-field">
						<label for="conformkit_mediator_address"><?php esc_html_e( 'Postal address', 'conformkit' ); ?></label>
						<textarea rows="2" name="<?php echo esc_attr( $o ); ?>[address]" id="conformkit_mediator_address"><?php echo esc_textarea( $m['address'] ); ?></textarea>
					</p>
					<p class="ck-field">
						<label for="conformkit_mediator_url"><?php esc_html_e( 'Mediator website', 'conformkit' ); ?></label>
						<input type="url" name="<?php echo esc_attr( $o ); ?>[url]" id="conformkit_mediator_url" value="<?php echo esc_attr( $m['url'] ); ?>" placeholder="https://">
					</p>
					<p class="ck-field ck-field--full">
						<label for="conformkit_mediator_label"><?php esc_html_e( 'Label (optional)', 'conformkit' ); ?></label>
						<input type="text" name="<?php echo esc_attr( $o ); ?>[label]" id="conformkit_mediator_label" value="<?php echo esc_attr( $m['label'] ); ?>" placeholder="<?php esc_attr_e( 'Consumer mediator', 'conformkit' ); ?>">
					</p>
				</div>
				<?php if ( '' !== $warning ) : ?>
					<div class="ck-alert ck-alert--warn" role="note"><?php ConformKit_Admin_UI::e_icon( 'alert' ); ?><p><?php echo esc_html( $warning ); ?></p></div>
				<?php endif; ?>
				<?php ConformKit_Admin_UI::copy_box( '[conformkit_mediator]' ); ?>
				<div class="ck-alert" role="note">
					<?php ConformKit_Admin_UI::e_icon( 'info' ); ?>
					<div>
				<p><?php esc_html_e( 'The French Consumer Code (articles L.616-1 and R.616-1) asks the trader to show the details of its consumer mediator visibly on its website, including the mediator\'s website address. Enter the mediator you signed up with (the official list is on economie.gouv.fr/mediation-conso). On a French site you may want the label "Médiateur de la consommation". ConformKit shows only what you enter. Use the shortcode to place it yourself, for example on your terms page or in an Elementor footer.', 'conformkit' ); ?></p>
				<p class="ck-muted">
					<?php
					if ( defined( 'CKP_VERSION' ) && version_compare( CKP_VERSION, '0.17.0', '>=' ) ) {
						esc_html_e( 'In Elementor, use the widget "Consumer mediator (France)" from the ConformKit group; in the block editor, the block with the same name.', 'conformkit' );
					} else {
						printf(
							/* translators: %s: "ConformKit Pro" as a link */
							esc_html__( '%s adds an Elementor widget and a block for the mediator details.', 'conformkit' ),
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
