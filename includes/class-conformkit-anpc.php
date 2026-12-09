<?php
/**
 * ACSD - Romania: ANPC SAL pictogram (#442 A3). Ordin ANPC 449/2022 as amended by Ordin ANPC 270/2026
 * (MO 420 / 19.05.2026): 250 x 50 px pictogram linked to https://reclamatiisal.anpc.ro; the SOL pictogram
 * is gone. The merchant downloads the official file from anpc.ro and picks it from the Media Library;
 * ConformKit does not ship or draw it. The image URL is stored on save: zero front-end queries.
 *
 * @package ConformKit
 */

defined( 'ABSPATH' ) || exit;

class ConformKit_Anpc {

	const URL       = 'https://reclamatiisal.anpc.ro';
	const SHORTCODE = 'conformkit_anpc_sal';
	const MODE      = 'conformkit_anpc_sal';
	const IMAGE     = 'conformkit_anpc_sal_image';
	const SRC       = 'conformkit_anpc_sal_src';
	const WIDTH     = 250;
	const HEIGHT    = 50;

	/**
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'shortcode_register' ) );
		add_action( 'wp_footer', array( __CLASS__, 'footer' ), 13 );
		add_action( 'add_option_' . self::IMAGE, array( __CLASS__, 'store_src' ), 10, 0 );
		add_action( 'update_option_' . self::IMAGE, array( __CLASS__, 'store_src' ), 10, 0 );
		add_action( 'delete_attachment', array( __CLASS__, 'attachment_deleted' ) );
	}

	/**
	 * ACSD - The chosen image was deleted: stop showing a broken image.
	 *
	 * @param int $id Attachment.
	 * @return void
	 */
	public static function attachment_deleted( $id ) {
		if ( absint( get_option( self::IMAGE, 0 ) ) === (int) $id ) {
			update_option( self::IMAGE, 0 );
			update_option( self::SRC, '', true );
		}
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
		register_setting(
			$group,
			self::IMAGE,
			array(
				'type'              => 'integer',
				'default'           => 0,
				'sanitize_callback' => array( __CLASS__, 'sanitize_image' ),
			)
		);
	}

	/**
	 * @param mixed $value Value.
	 * @return string off|footer
	 */
	public static function sanitize_mode( $value ) {
		return 'footer' === $value ? 'footer' : 'off';
	}

	/**
	 * ACSD - Only an image from this site's Media Library.
	 *
	 * @param mixed $value Attachment ID.
	 * @return int
	 */
	public static function sanitize_image( $value ) {
		$id = absint( $value );
		return $id && wp_attachment_is_image( $id ) ? $id : 0;
	}

	/**
	 * ACSD - Keep the image URL in an option, so the front end reads no extra row.
	 *
	 * @return void
	 */
	public static function store_src() {
		$id  = absint( get_option( self::IMAGE, 0 ) );
		$src = $id ? wp_get_attachment_url( $id ) : '';
		update_option( self::SRC, $src ? esc_url_raw( $src ) : '', true );
	}

	/**
	 * ACSD - The pictogram with its link, or '' when no image was chosen.
	 *
	 * @return string
	 */
	public static function html() {
		$src = (string) get_option( self::SRC, '' );
		if ( '' === $src ) {
			return '';
		}
		return '<a class="conformkit-anpc-sal" href="' . esc_url( self::URL ) . '" target="_blank" rel="noopener nofollow">'
			. '<img src="' . esc_url( $src ) . '" width="' . self::WIDTH . '" height="' . self::HEIGHT . '" alt="' . esc_attr__( 'ANPC - Alternative dispute resolution (SAL)', 'conformkit' ) . '" loading="lazy" decoding="async" style="max-width:100%;height:auto;">'
			. '</a>';
	}

	/**
	 * @return void
	 */
	public static function footer() {
		if ( 'footer' !== get_option( self::MODE, 'off' ) ) {
			return;
		}
		$html = self::html();
		if ( '' !== $html ) {
			echo '<div class="conformkit-anpc-footer" style="text-align:center;padding:8px 16px;">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- html() escapes.
		}
	}

	/**
	 * ACSD - Warning for the settings page (empty = fine).
	 *
	 * @return string
	 */
	public static function warning() {
		$id = absint( get_option( self::IMAGE, 0 ) );
		if ( 'footer' === get_option( self::MODE, 'off' ) && ! $id ) {
			return __( 'The SAL pictogram is switched on but no image is chosen, so nothing is shown. Download the pictogram from anpc.ro and choose it below.', 'conformkit' );
		}
		$meta = $id ? wp_get_attachment_metadata( $id ) : array();
		if ( $id && is_array( $meta ) && isset( $meta['width'], $meta['height'] ) && ( self::WIDTH !== (int) $meta['width'] || self::HEIGHT !== (int) $meta['height'] ) ) {
			/* translators: 1: width, 2: height */
			return sprintf( __( 'The chosen image is %1$d x %2$d pixels; the ANPC pictogram is 250 x 50. It is shown at 250 x 50; check that it is the official file.', 'conformkit' ), (int) $meta['width'], (int) $meta['height'] );
		}
		return '';
	}

	/**
	 * ACSD - Row on the ConformKit page.
	 *
	 * @return void
	 */
	public static function row() {
		$id      = absint( get_option( self::IMAGE, 0 ) );
		$preview = $id ? wp_get_attachment_image_url( $id, 'full' ) : '';
		$warning = self::warning();
		?>
		<tr>
			<th scope="row"><label for="conformkit_anpc_sal"><?php esc_html_e( 'Romania: ANPC SAL pictogram', 'conformkit' ); ?></label></th>
			<td>
				<select name="<?php echo esc_attr( self::MODE ); ?>" id="conformkit_anpc_sal">
					<option value="off" <?php selected( get_option( self::MODE, 'off' ), 'off' ); ?>><?php esc_html_e( 'Off', 'conformkit' ); ?></option>
					<option value="footer" <?php selected( get_option( self::MODE, 'off' ), 'footer' ); ?>><?php esc_html_e( 'In the footer', 'conformkit' ); ?></option>
				</select>
				<input type="hidden" name="<?php echo esc_attr( self::IMAGE ); ?>" id="conformkit-anpc-image" value="<?php echo esc_attr( (string) $id ); ?>">
				<button type="button" class="button" id="conformkit-anpc-choose" data-title="<?php esc_attr_e( 'Choose the ANPC SAL pictogram', 'conformkit' ); ?>"><?php esc_html_e( 'Choose image', 'conformkit' ); ?></button>
				<button type="button" class="button-link" id="conformkit-anpc-clear" <?php echo $id ? '' : 'hidden'; ?>><?php esc_html_e( 'Remove', 'conformkit' ); ?></button>
				<p><img id="conformkit-anpc-preview" src="<?php echo esc_url( (string) $preview ); ?>" width="250" height="50" alt="" style="max-width:100%;height:auto;<?php echo $preview ? '' : 'display:none;'; ?>"></p>
				<?php if ( '' !== $warning ) : ?>
					<p class="notice notice-warning inline" style="padding:6px 10px;"><?php echo esc_html( $warning ); ?></p>
				<?php endif; ?>
				<p class="description">
					<?php esc_html_e( 'For shops selling to consumers in Romania. Order ANPC 270/2026 (Monitorul Oficial 420 of 19 May 2026) asks for one SAL pictogram of 250 x 50 pixels linking to https://reclamatiisal.anpc.ro; the old SOL pictogram is no longer used. Download the official pictogram from anpc.ro, upload it to the Media Library and choose it here. ConformKit adds the link; it does not draw or change the image.', 'conformkit' ); ?>
				</p>
				<p class="description">
					<?php
					/* translators: %s: shortcode */
					printf( esc_html__( 'To place it yourself (for example in an Elementor footer), use %s.', 'conformkit' ), '<code>[conformkit_anpc_sal]</code>' );
					?>
				</p>
			</td>
		</tr>
		<?php
	}
}
