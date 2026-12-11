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
		return array(
			'mode'    => in_array( $mode, array( 'on', 'footer' ), true ) ? $mode : 'off',
			'label'   => isset( $value['label'] ) ? sanitize_text_field( (string) $value['label'] ) : '',
			'name'    => isset( $value['name'] ) ? sanitize_text_field( (string) $value['name'] ) : '',
			'address' => isset( $value['address'] ) ? sanitize_textarea_field( (string) $value['address'] ) : '',
			'url'     => $url,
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
		?>
		<tr>
			<th scope="row"><label for="conformkit_mediator_mode"><?php esc_html_e( 'France: consumer mediator', 'conformkit' ); ?></label></th>
			<td>
				<p><label>
					<input type="checkbox" class="conformkit-switch" role="switch" name="<?php echo esc_attr( $o ); ?>[mode]" id="conformkit_mediator_mode" value="on" data-conformkit-switch aria-controls="conformkit-mediator-options" <?php checked( 'off' !== $m['mode'] ); ?>>
					<?php esc_html_e( 'Use a consumer mediator', 'conformkit' ); ?>
				</label></p>
				<div id="conformkit-mediator-options" class="conformkit-switch-options" <?php echo 'off' !== $m['mode'] ? '' : 'hidden'; ?>>
				<p><label>
					<input type="checkbox" class="conformkit-switch" role="switch" name="<?php echo esc_attr( $o ); ?>[footer]" value="1" <?php checked( $m['mode'], 'footer' ); ?>>
					<?php esc_html_e( 'Show in the footer', 'conformkit' ); ?>
				</label></p>
				<p>
					<label for="conformkit_mediator_name"><?php esc_html_e( 'Mediator name', 'conformkit' ); ?></label><br>
					<input type="text" class="regular-text" name="<?php echo esc_attr( $o ); ?>[name]" id="conformkit_mediator_name" value="<?php echo esc_attr( $m['name'] ); ?>">
				</p>
				<p>
					<label for="conformkit_mediator_address"><?php esc_html_e( 'Postal address', 'conformkit' ); ?></label><br>
					<textarea class="regular-text" rows="2" name="<?php echo esc_attr( $o ); ?>[address]" id="conformkit_mediator_address"><?php echo esc_textarea( $m['address'] ); ?></textarea>
				</p>
				<p>
					<label for="conformkit_mediator_url"><?php esc_html_e( 'Mediator website', 'conformkit' ); ?></label><br>
					<input type="url" class="regular-text" name="<?php echo esc_attr( $o ); ?>[url]" id="conformkit_mediator_url" value="<?php echo esc_attr( $m['url'] ); ?>" placeholder="https://">
				</p>
				<p>
					<label for="conformkit_mediator_label"><?php esc_html_e( 'Label (optional)', 'conformkit' ); ?></label><br>
					<input type="text" class="regular-text" name="<?php echo esc_attr( $o ); ?>[label]" id="conformkit_mediator_label" value="<?php echo esc_attr( $m['label'] ); ?>" placeholder="<?php esc_attr_e( 'Consumer mediator', 'conformkit' ); ?>">
				</p>
					<?php if ( '' !== $warning ) : ?>
						<p class="notice notice-warning inline" style="padding:6px 10px;"><?php echo esc_html( $warning ); ?></p>
					<?php endif; ?>
					<p class="description">
						<?php esc_html_e( 'For shops selling to consumers in France. The French Consumer Code (articles L.616-1 and R.616-1) asks the trader to show the details of its consumer mediator visibly on its website, including the mediator\'s website address. Enter the mediator you signed up with (the official list is on economie.gouv.fr/mediation-conso). On a French site you may want the label "Médiateur de la consommation". ConformKit shows only what you enter.', 'conformkit' ); ?>
					</p>
					<p class="description">
						<?php
						/* translators: %s: shortcode */
						printf( esc_html__( 'To place it yourself (for example on your terms page or in an Elementor footer), use %s.', 'conformkit' ), '<code>[conformkit_mediator]</code>' );
						?>
					</p>
					<p class="description">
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
			</td>
		</tr>
		<?php
	}
}
