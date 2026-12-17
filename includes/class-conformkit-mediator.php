<?php
/**
 * ACSD - Consumer dispute body of the shop (France: consumer mediator), for every EU country.
 * Which details are needed comes from ConformKit_Countries. The merchant types the details; ConformKit only
 * shows them and writes no legal text. Autoloaded options: zero extra front-end queries.
 * The names "mediator" stay: ConformKit Pro and existing shortcodes use them.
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
			'mode'      => 'off',
			'label'     => '',
			'name'      => '',
			'address'   => '',
			'url'       => '',
			'footer'    => '',
			'email'     => '',
			'phone'     => '',
			'statement' => '',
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
			'mode'      => in_array( $mode, array( 'on', 'footer' ), true ) ? $mode : 'off',
			'label'     => isset( $value['label'] ) ? sanitize_text_field( (string) $value['label'] ) : '',
			'name'      => isset( $value['name'] ) ? sanitize_text_field( (string) $value['name'] ) : '',
			'address'   => isset( $value['address'] ) ? sanitize_textarea_field( (string) $value['address'] ) : '',
			'url'       => $url,
			'footer'    => $footer,
			'email'     => isset( $value['email'] ) ? sanitize_email( (string) $value['email'] ) : '',
			'phone'     => isset( $value['phone'] ) ? sanitize_text_field( (string) $value['phone'] ) : '',
			'statement' => isset( $value['statement'] ) ? sanitize_textarea_field( (string) $value['statement'] ) : '',
		);
	}

	/**
	 * ACSD - Names of the fields, for the hints and the warning.
	 *
	 * @return array<string,string>
	 */
	public static function fields() {
		return array(
			'name'    => __( 'name', 'conformkit' ),
			'address' => __( 'postal address', 'conformkit' ),
			'url'     => __( 'website', 'conformkit' ),
			'email'   => __( 'e-mail', 'conformkit' ),
			'phone'   => __( 'phone', 'conformkit' ),
		);
	}

	/**
	 * ACSD - Default label on the site.
	 *
	 * @param string $code Country code.
	 * @return string
	 */
	public static function default_label( $code ) {
		return in_array( $code, array( '', 'FR' ), true ) ? __( 'Consumer mediator', 'conformkit' ) : __( 'Consumer dispute body', 'conformkit' );
	}

	/**
	 * ACSD - Only a statement, no body (Germany, Slovenia)?
	 *
	 * @param array<string,string> $m    Values.
	 * @param string               $code Country code.
	 * @return bool
	 */
	private static function statement_only( $m, $code ) {
		return '' === $m['name'] && '' !== $m['statement'] && ConformKit_Countries::allows_statement( $code );
	}

	/**
	 * ACSD - Empty fields out of a list.
	 *
	 * @param array<string,string> $m    Values.
	 * @param array<int,string>    $keys Field keys.
	 * @return array<int,string>
	 */
	private static function missing( $m, $keys ) {
		$out = array();
		foreach ( $keys as $key ) {
			if ( '' === $m[ $key ] ) {
				$out[] = $key;
			}
		}
		return $out;
	}

	/**
	 * ACSD - The block, or '' while something the country needs is missing.
	 *
	 * @return string
	 */
	public static function html() {
		$m    = self::get();
		$code = ConformKit_Countries::saved();
		$only = self::statement_only( $m, $code );
		if ( ! $only && self::missing( $m, ConformKit_Countries::rule( $code )['need'] ) ) {
			return '';
		}
		self::$shown = true;
		$label       = '' !== $m['label'] ? $m['label'] : self::default_label( $code );
		$parts       = array();
		if ( ! $only ) {
			$parts[] = esc_html( $m['name'] );
			if ( '' !== $m['address'] ) {
				$parts[] = nl2br( esc_html( $m['address'] ), false );
			}
			if ( '' !== $m['email'] ) {
				$parts[] = '<a href="' . esc_url( 'mailto:' . $m['email'] ) . '">' . esc_html( $m['email'] ) . '</a>';
			}
			if ( '' !== $m['phone'] ) {
				$parts[] = esc_html( $m['phone'] );
			}
			if ( '' !== $m['url'] ) {
				$parts[] = '<a href="' . esc_url( $m['url'] ) . '" target="_blank" rel="noopener">' . esc_html( preg_replace( '#^https?://#', '', untrailingslashit( $m['url'] ) ) ) . '</a>';
			}
		}
		$html = '<p class="conformkit-mediator"><strong>' . esc_html( $label ) . ':</strong> ' . implode( ', ', $parts );
		if ( '' !== $m['statement'] && ConformKit_Countries::allows_statement( $code ) ) {
			$html .= ( $parts ? '<br>' : '' ) . nl2br( esc_html( $m['statement'] ), false );
		}
		return $html . '</p>';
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
		$m    = self::get();
		$code = ConformKit_Countries::saved();
		if ( 'off' === $m['mode'] || self::statement_only( $m, $code ) ) {
			return '';
		}
		$rule  = ConformKit_Countries::rule( $code );
		$names = self::fields();
		$need  = self::missing( $m, $rule['need'] );
		if ( $need ) {
			/* translators: %s: list of missing fields, e.g. "name, website" */
			return sprintf( __( 'Nothing is shown on your site yet. Still missing: %s.', 'conformkit' ), implode( ', ', array_intersect_key( $names, array_flip( $need ) ) ) );
		}
		$advise = self::missing( $m, $rule['advise'] );
		if ( $advise ) {
			/* translators: %s: list of missing fields, e.g. "postal address" */
			return sprintf( __( 'Please also add: %s.', 'conformkit' ), implode( ', ', array_intersect_key( $names, array_flip( $advise ) ) ) );
		}
		return '';
	}

	/**
	 * ACSD - One sentence: who has to show it.
	 *
	 * @param string $duty Duty key of the rule.
	 * @return string
	 */
	private static function duty_text( $duty ) {
		switch ( $duty ) {
			case 'all':
				return __( 'Shops in this country generally have to show this on their website.', 'conformkit' );
			case 'size':
				return __( 'Shops with more than 10 employees have to say whether they take part in consumer dispute resolution. If you have joined a dispute body, name it.', 'conformkit' );
			case 'choice':
				return __( 'Name the dispute body you recognise, or state that you recognise none.', 'conformkit' );
			case 'extra':
				return __( 'Optional. Only if you have also joined a dispute body, for example in another country.', 'conformkit' );
		}
		return __( 'Needed only if you have joined a dispute body, or if the law obliges you to use one.', 'conformkit' );
	}

	/**
	 * ACSD - Title, duty, details and legal basis of one country.
	 *
	 * @param string $code Country code.
	 * @param string $name Country name.
	 * @return void
	 */
	private static function country_head( $code, $name ) {
		$rule  = ConformKit_Countries::rule( $code );
		$shown = array_intersect_key( self::fields(), array_flip( array_merge( $rule['need'], $rule['advise'] ) ) );
		if ( 'FR' === $code ) {
			$title = __( 'France: consumer mediator', 'conformkit' );
		} elseif ( 'extra' === $rule['duty'] ) {
			$title = __( 'Another consumer dispute body', 'conformkit' );
		} else {
			/* translators: %s: country name */
			$title = sprintf( __( '%s: consumer dispute body', 'conformkit' ), $name );
		}
		?>
		<div class="ck-stack"<?php ConformKit_Countries::attrs( array( $code ) ); ?>>
			<h3><?php ConformKit_Countries::flag( 'extra' === $rule['duty'] ? '' : $code ); ?><?php echo esc_html( $title ); ?></h3>
			<p class="ck-muted"><?php echo esc_html( self::duty_text( $rule['duty'] ) ); ?></p>
			<?php if ( 'extra' !== $rule['duty'] ) : ?>
				<p class="ck-note">
					<?php
					/* translators: %s: list of details, e.g. "name, postal address, website" */
					echo esc_html( sprintf( __( 'Details to show: %s.', 'conformkit' ), implode( ', ', $shown ) ) );
					if ( '' !== $rule['usual'] ) {
						/* translators: %s: name of a dispute body */
						echo ' ' . esc_html( sprintf( __( 'For most shops: %s.', 'conformkit' ), $rule['usual'] ) );
					}
					?>
				</p>
				<p class="ck-note">
					<?php
					/* translators: %s: name of the law */
					echo esc_html( sprintf( __( 'Legal basis: %s', 'conformkit' ), $rule['law'] ) );
					?>
				</p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * ACSD - Card on the Country rules tab.
	 *
	 * @return void
	 */
	public static function row() {
		$m       = self::get();
		$o       = self::OPTION;
		$warning = self::warning();
		$on      = 'off' !== $m['mode'];
		$current = ConformKit_Countries::current();
		$names   = ConformKit_Countries::names();
		$codes   = array_keys( $names );
		?>
		<div class="ck-card"<?php ConformKit_Countries::attrs( $codes, 'conformkit_mediator_mode', $on ); ?>>
			<?php
			foreach ( $names as $code => $name ) {
				self::country_head( $code, $name );
			}
			?>
			<div class="ck-stack"<?php ConformKit_Countries::attrs( array( '', ConformKit_Countries::OUTSIDE ) ); ?>>
				<h3><?php esc_html_e( 'Consumer dispute body', 'conformkit' ); ?></h3>
			</div>
			<label class="ck-toggle">
				<input type="checkbox" class="conformkit-switch" role="switch" name="<?php echo esc_attr( $o ); ?>[mode]" id="conformkit_mediator_mode" value="on" data-conformkit-switch aria-controls="conformkit-mediator-options" <?php checked( $on ); ?>>
				<?php esc_html_e( 'Show my dispute body', 'conformkit' ); ?>
			</label>
			<div id="conformkit-mediator-options" class="conformkit-switch-options ck-stack" <?php echo $on ? '' : 'hidden'; ?>>
				<label class="ck-toggle">
					<input type="checkbox" class="conformkit-switch" role="switch" name="<?php echo esc_attr( $o ); ?>[footer]" value="1" <?php checked( 'footer' === $m['mode'] || '1' === $m['footer'] ); ?>>
					<?php esc_html_e( 'Show in the footer', 'conformkit' ); ?>
				</label>
				<div class="ck-fields">
					<p class="ck-field ck-field--full">
						<label for="conformkit_mediator_name"><?php esc_html_e( 'Name of the body', 'conformkit' ); ?></label>
						<input type="text" name="<?php echo esc_attr( $o ); ?>[name]" id="conformkit_mediator_name" value="<?php echo esc_attr( $m['name'] ); ?>">
					</p>
					<p class="ck-field">
						<label for="conformkit_mediator_address"><?php esc_html_e( 'Postal address', 'conformkit' ); ?></label>
						<textarea rows="2" name="<?php echo esc_attr( $o ); ?>[address]" id="conformkit_mediator_address"><?php echo esc_textarea( $m['address'] ); ?></textarea>
					</p>
					<p class="ck-field">
						<label for="conformkit_mediator_url"><?php esc_html_e( 'Website', 'conformkit' ); ?></label>
						<input type="url" name="<?php echo esc_attr( $o ); ?>[url]" id="conformkit_mediator_url" value="<?php echo esc_attr( $m['url'] ); ?>" placeholder="https://">
					</p>
					<p class="ck-field">
						<label for="conformkit_mediator_email"><?php esc_html_e( 'E-mail', 'conformkit' ); ?></label>
						<input type="email" name="<?php echo esc_attr( $o ); ?>[email]" id="conformkit_mediator_email" value="<?php echo esc_attr( $m['email'] ); ?>">
					</p>
					<p class="ck-field">
						<label for="conformkit_mediator_phone"><?php esc_html_e( 'Phone', 'conformkit' ); ?></label>
						<input type="text" name="<?php echo esc_attr( $o ); ?>[phone]" id="conformkit_mediator_phone" value="<?php echo esc_attr( $m['phone'] ); ?>">
					</p>
					<p class="ck-field ck-field--full">
						<label for="conformkit_mediator_label"><?php esc_html_e( 'Label (optional)', 'conformkit' ); ?></label>
						<input type="text" name="<?php echo esc_attr( $o ); ?>[label]" id="conformkit_mediator_label" value="<?php echo esc_attr( $m['label'] ); ?>" placeholder="<?php echo esc_attr( self::default_label( $current ) ); ?>" data-ck-label="<?php echo esc_attr( self::default_label( 'DE' ) ); ?>" data-ck-label-fr="<?php echo esc_attr( self::default_label( 'FR' ) ); ?>">
					</p>
					<p class="ck-field ck-field--full"<?php ConformKit_Countries::attrs( array_values( array_filter( $codes, array( 'ConformKit_Countries', 'allows_statement' ) ) ) ); ?>>
						<label for="conformkit_mediator_statement"><?php esc_html_e( 'Your statement', 'conformkit' ); ?></label>
						<textarea rows="3" name="<?php echo esc_attr( $o ); ?>[statement]" id="conformkit_mediator_statement"><?php echo esc_textarea( $m['statement'] ); ?></textarea>
						<span class="ck-note"><?php esc_html_e( 'In your own words, in the language of your shop. If you have not joined a body, leave its name empty: only the statement is shown.', 'conformkit' ); ?></span>
					</p>
				</div>
				<?php if ( '' !== $warning ) : ?>
					<div class="ck-alert ck-alert--warn" role="note"><?php ConformKit_Admin_UI::e_icon( 'alert' ); ?><p><?php echo esc_html( $warning ); ?></p></div>
				<?php endif; ?>
				<?php ConformKit_Admin_UI::copy_box( '[conformkit_mediator]' ); ?>
				<div class="ck-alert" role="note">
					<?php ConformKit_Admin_UI::e_icon( 'info' ); ?>
					<div>
						<p><?php esc_html_e( 'ConformKit shows only what you enter. Many countries also want these details in your terms and conditions: place the shortcode there.', 'conformkit' ); ?></p>
						<p><a href="<?php echo esc_url( ConformKit_Countries::BODIES_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Official list of dispute bodies, by country (European Commission)', 'conformkit' ); ?></a></p>
						<p class="ck-muted">
							<?php
							if ( defined( 'CKP_VERSION' ) && version_compare( CKP_VERSION, '0.17.0', '>=' ) ) {
								esc_html_e( 'In Elementor, use the widget "Consumer mediator (France)" from the ConformKit group; in the block editor, the block with the same name.', 'conformkit' );
							} else {
								printf(
									/* translators: %s: "ConformKit Pro" as a link */
									esc_html__( '%s adds an Elementor widget and a block for these details.', 'conformkit' ),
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
