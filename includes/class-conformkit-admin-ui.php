<?php
/**
 * ACSD - Shared admin shell: header, status pill, tabs, icons. Pro pages use it too.
 *
 * @package ConformKit
 */

defined( 'ABSPATH' ) || exit;

class ConformKit_Admin_UI {

	const DOCS = 'https://andreacreative.ro/conformkit/';

	/**
	 * ACSD - Tabs of the main settings page (one form, panels switched in the browser).
	 *
	 * @return array<string,string>
	 */
	public static function main_tabs() {
		return array(
			'general' => __( 'General', 'conformkit' ),
			'display' => __( 'Display', 'conformkit' ),
			'country' => __( 'Country rules', 'conformkit' ),
		);
	}

	/**
	 * ACSD - Current tab of the main page.
	 *
	 * @return string
	 */
	public static function current_tab() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks the visible panel.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'display';
		return in_array( $tab, array( 'general', 'display', 'country', 'advanced' ), true ) ? $tab : 'display';
	}

	/**
	 * ACSD - Small line icons (own drawings, stroke = currentColor).
	 *
	 * @param string $name Icon name.
	 * @return string
	 */
	public static function icon( $name ) {
		$paths = array(
			'check'    => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
			'shield'   => '<path d="M12 3 4.5 6v5.6c0 4.3 3.1 7.6 7.5 8.9 4.4-1.3 7.5-4.6 7.5-8.9V6L12 3Z"/><path d="m8.8 12.2 2.2 2.2 4.2-4.4"/>',
			'footer'   => '<rect x="3.5" y="4" width="17" height="16" rx="2"/><path d="M3.5 15.5h17"/>',
			'bag'      => '<path d="M5 8h14l-1 12H6L5 8Z"/><path d="M9 8V6.5a3 3 0 0 1 6 0V8"/>',
			'tag'      => '<path d="M3.5 12.2V4.5a1 1 0 0 1 1-1h7.7l8.3 8.3a1 1 0 0 1 0 1.4l-7.3 7.3a1 1 0 0 1-1.4 0l-8.3-8.3Z"/><circle cx="8" cy="8" r="1.4"/>',
			'copy'     => '<rect x="8.5" y="8.5" width="11" height="11" rx="2"/><path d="M15.5 8.5V6a1.5 1.5 0 0 0-1.5-1.5H6A1.5 1.5 0 0 0 4.5 6v8A1.5 1.5 0 0 0 6 15.5h2.5"/>',
			'alert'    => '<path d="M12 4 2.8 19.5h18.4L12 4Z"/><path d="M12 10v4.2"/><path d="M12 17h.01"/>',
			'info'     => '<circle cx="12" cy="12" r="8.5"/><path d="M12 11v5"/><path d="M12 8h.01"/>',
			'download' => '<path d="M12 4v11"/><path d="m7.5 10.5 4.5 4.5 4.5-4.5"/><path d="M5 19.5h14"/>',
			'external' => '<path d="M14 4.5h5.5V10"/><path d="M19.5 4.5 11 13"/><path d="M17 14v4.5a1 1 0 0 1-1 1H5.5a1 1 0 0 1-1-1V8a1 1 0 0 1 1-1H10"/>',
			'refresh'  => '<path d="M19.5 12a7.5 7.5 0 0 1-13.2 4.9"/><path d="M4.5 12a7.5 7.5 0 0 1 13.2-4.9"/><path d="M18 3.5v3.8h-3.8"/><path d="M6 20.5v-3.8h3.8"/>',
			'search'   => '<circle cx="11" cy="11" r="6.5"/><path d="m16 16 4 4"/>',
			'inbox'    => '<path d="M3.5 13.5 6 5.5h12l2.5 8v5a1 1 0 0 1-1 1h-15a1 1 0 0 1-1-1v-5Z"/><path d="M3.5 13.5h5l1 2h5l1-2h5"/>',
			'clock'    => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
			'undo'     => '<path d="M4.5 9.5h10a5 5 0 0 1 0 10H9"/><path d="m8 5.5-3.5 4 3.5 4"/>',
			'x-circle' => '<circle cx="12" cy="12" r="8.5"/><path d="m9 9 6 6"/><path d="m15 9-6 6"/>',
			'box'      => '<path d="M12 3.5 19.5 7.5v9L12 20.5 4.5 16.5v-9L12 3.5Z"/><path d="M4.5 7.5 12 11.5l7.5-4"/><path d="M12 11.5v9"/>',
			'file'     => '<path d="M14 3.5H7a1.5 1.5 0 0 0-1.5 1.5v14A1.5 1.5 0 0 0 7 20.5h10a1.5 1.5 0 0 0 1.5-1.5V8L14 3.5Z"/><path d="M14 3.5V8h4.5"/><path d="M9 13h6"/><path d="M9 16.5h6"/>',
			'chevron'  => '<path d="m6 9 6 6 6-6"/>',
			'prev'     => '<path d="m15 6-6 6 6 6"/>',
			'next'     => '<path d="m9 6 6 6-6 6"/>',
		);
		if ( ! isset( $paths[ $name ] ) ) {
			return '';
		}
		return '<svg class="ck-i ck-i--' . esc_attr( $name ) . '" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
	}

	/**
	 * ACSD - Echo an icon (static markup, no user data).
	 *
	 * @param string $name Icon name.
	 * @return void
	 */
	public static function e_icon( $name ) {
		echo self::icon( $name ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG.
	}

	/**
	 * ACSD - Status of the official files, for the header pill.
	 *
	 * @return array{ok:bool,text:string}
	 */
	public static function status() {
		if ( ! ConformKit_Assets::installed() ) {
			return array(
				'ok'   => false,
				'text' => __( 'Official files missing', 'conformkit' ),
			);
		}
		$missing = ConformKit_Assets::missing_languages();
		if ( $missing ) {
			return array(
				'ok'   => false,
				'text' => __( 'Shown in English: a language file is missing', 'conformkit' ),
			);
		}
		$shown = ConformKit_Assets::site_languages();
		if ( ! $shown ) {
			$shown = array( ConformKit_Assets::served_language( ConformKit_Assets::FALLBACK ) );
		}
		return array(
			'ok'    => true,
			'text'  => sprintf(
				/* translators: %d: number of languages */
				__( 'Official files installed · %d languages · Showing:', 'conformkit' ),
				count( ConformKit_Assets::available_languages() )
			),
			'flags' => $shown,
		);
	}

	/**
	 * ACSD - Header + tabs. $action: HTML for the main button (already escaped), or ''.
	 *
	 * @param string $page   Current page slug.
	 * @param string $action Main action HTML.
	 * @return void
	 */
	public static function header( $page, $action = '' ) {
		$status = self::status();
		$sub    = sprintf(
			/* translators: %s: version */
			__( 'EU legal guarantee and shop compliance · %s', 'conformkit' ),
			defined( 'CKP_VERSION' ) ? 'Pro ' . CKP_VERSION : CONFORMKIT_VERSION
		);
		?>
		<div class="ck-head">
			<div class="ck-head__top">
				<span class="ck-logo" aria-hidden="true"><?php self::e_icon( 'shield' ); ?></span>
				<div class="ck-head__name">
					<h1><?php echo esc_html( self::brand() ); ?></h1>
					<span><?php echo esc_html( $sub ); ?></span>
				</div>
				<span class="ck-pill <?php echo $status['ok'] ? 'ck-pill--ok' : 'ck-pill--err'; ?>"><span class="ck-dot" aria-hidden="true"></span><?php echo esc_html( $status['text'] ); ?>
				<?php
				foreach ( isset( $status['flags'] ) ? $status['flags'] : array() as $ck_code ) {
					self::flag( $ck_code ); }
				?>
				</span>
				<div class="ck-head__actions">
					<a class="button ck-doc" href="<?php echo esc_url( self::DOCS ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Documentation', 'conformkit' ); ?></a>
					<?php if ( 'conformkit-setup' !== $page && current_user_can( 'manage_options' ) ) : ?>
						<a class="button ck-doc" href="<?php echo esc_url( ConformKit_Setup::url( 'shop' ) ); ?>"><?php esc_html_e( 'Setup', 'conformkit' ); ?></a>
					<?php endif; ?>
					<?php echo $action; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the caller. ?>
				</div>
			</div>
			<?php self::tabs( $page ); ?>
		</div>
		<?php
	}

	/**
	 * ACSD - Menu name (Pro white label may change it).
	 *
	 * @return string
	 */
	public static function brand() {
		return (string) apply_filters( 'conformkit_admin_brand', __( 'ConformKit', 'conformkit' ) );
	}

	/**
	 * ACSD - Says which Pro widget and block do the same job, by the name the installed Pro gives it; else what Pro adds.
	 *
	 * @param string $key    Pro element key.
	 * @param string $upsell Translated sentence, %s = "ConformKit Pro" link.
	 * @return void
	 */
	public static function pro_widget( $key, $upsell ) {
		// ACSD - Hooked only when Pro runs with a licence.
		$titles = class_exists( 'CKP_Blocks' ) && has_action( 'elementor/widgets/register', array( 'CKP_Blocks', 'elementor_widgets' ) ) ? CKP_Blocks::titles() : array();
		if ( isset( $titles[ $key ] ) ) {
			/* translators: %s: name of the widget */
			echo esc_html( sprintf( __( 'In Elementor, use the widget "%s" from the ConformKit group; in the block editor, the block with the same name.', 'conformkit' ), $titles[ $key ] ) );
			return;
		}
		printf( esc_html( $upsell ), '<a href="https://andreacreative.ro/conformkit/" target="_blank" rel="noopener">ConformKit Pro</a>' );
	}

	/**
	 * ACSD - Save button for a form elsewhere on the page.
	 *
	 * @param string $form Form id.
	 * @return string
	 */
	public static function save_button( $form ) {
		return '<button type="submit" form="' . esc_attr( $form ) . '" class="button button-primary ck-save">' . self::icon( 'check' ) . esc_html__( 'Save changes', 'conformkit' ) . '</button>';
	}

	/**
	 * ACSD - Tabs = the main page tabs + every ConformKit submenu page + Advanced.
	 *
	 * @param string $page Current page slug.
	 * @return void
	 */
	public static function tabs( $page ) {
		global $submenu;

		$main    = 'conformkit' === $page;
		$current = $main ? self::current_tab() : '';
		$items   = array();
		foreach ( self::main_tabs() as $tab => $label ) {
			$items[] = array(
				'label' => $label,
				'url'   => admin_url( 'admin.php?page=conformkit&tab=' . $tab ),
				'on'    => $current === $tab,
				'tab'   => $tab,
				'slug'  => '',
			);
		}
		$subs = isset( $submenu['conformkit'] ) ? (array) $submenu['conformkit'] : array();
		foreach ( $subs as $sub ) {
			if ( empty( $sub[2] ) || 'conformkit' === $sub[2] || ( isset( $sub[1] ) && ! current_user_can( $sub[1] ) ) ) {
				continue;
			}
			$items[] = array(
				'label' => wp_strip_all_tags( (string) $sub[0] ),
				'url'   => admin_url( 'admin.php?page=' . $sub[2] ),
				'on'    => $page === $sub[2],
				'tab'   => '',
				'slug'  => (string) $sub[2],
			);
		}
		$items[] = array(
			'label' => __( 'Advanced', 'conformkit' ),
			'url'   => admin_url( 'admin.php?page=conformkit&tab=advanced' ),
			'on'    => 'advanced' === $current,
			'tab'   => 'advanced',
			'slug'  => 'conformkit-advanced',
		);
		// ACSD - A thin line before each group: shop, checks, licence.
		$groups = (array) apply_filters( 'conformkit_admin_tab_groups', array( 'conformkit-shop', 'conformkit-compliance', 'conformkit-pro', 'conformkit-advanced' ) );
		?>
		<nav class="ck-tabs" aria-label="<?php esc_attr_e( 'ConformKit sections', 'conformkit' ); ?>" <?php echo $main ? 'data-ck-tabs' : ''; ?>>
			<?php foreach ( $items as $item ) : ?>
				<?php
				if ( '' !== $item['slug'] && in_array( $item['slug'], $groups, true ) ) {
					echo '<span class="ck-tabs__sep" aria-hidden="true"></span>';
				}
				$count = '' !== $item['slug'] ? (int) apply_filters( 'conformkit_admin_tab_count', 0, $item['slug'] ) : 0;
				?>
				<a class="ck-tab" href="<?php echo esc_url( $item['url'] ); ?>" <?php echo $item['on'] ? 'aria-current="page"' : ''; ?> <?php echo $main && $item['tab'] ? 'data-ck-tab="' . esc_attr( $item['tab'] ) . '"' : ''; ?>><?php echo esc_html( $item['label'] ); ?>
					<?php if ( $count > 0 ) : ?>
						<span class="ck-tab__count"><?php echo esc_html( number_format_i18n( $count ) ); ?><span class="screen-reader-text"><?php esc_html_e( 'open', 'conformkit' ); ?></span></span>
					<?php endif; ?>
				</a>
			<?php endforeach; ?>
		</nav>
		<?php
	}

	/**
	 * ACSD - Copy box for a shortcode.
	 *
	 * @param string $code Shortcode.
	 * @param bool   $wide Full width with a labelled button.
	 * @return void
	 */
	public static function copy_box( $code, $wide = false ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- ACSD - kept for callers.
		?>
		<div class="ck-code">
			<code><?php echo esc_html( $code ); ?></code>
			<button type="button" class="button ck-copy" data-ck-copy="<?php echo esc_attr( $code ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: shortcode */ __( 'Copy %s', 'conformkit' ), $code ) ); ?>">
				<?php self::e_icon( 'copy' ); ?><span data-ck-copy-label><?php esc_html_e( 'Copy', 'conformkit' ); ?></span>
			</button>
		</div>
		<?php
	}

	/**
	 * ACSD - Secondary header button (e.g. Export CSV).
	 *
	 * @param string $url   Link.
	 * @param string $label Text.
	 * @param string $icon  Icon name.
	 * @return string
	 */
	public static function link_button( $url, $label, $icon = 'download' ) {
		return '<a class="button button-primary ck-btn" href="' . esc_url( $url ) . '">' . self::icon( $icon ) . esc_html( $label ) . '</a>';
	}

	/**
	 * ACSD - Initials in a circle, for a customer cell.
	 *
	 * @param string $name Name.
	 * @return string
	 */
	public static function avatar( $name ) {
		$parts    = preg_split( '/\s+/', trim( (string) $name ) );
		$initials = '';
		foreach ( array_slice( (array) $parts, 0, 2 ) as $part ) {
			$initials .= function_exists( 'mb_substr' ) ? mb_substr( $part, 0, 1 ) : substr( $part, 0, 1 );
		}
		return '<span class="ck-avatar" aria-hidden="true">' . esc_html( function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $initials ) : strtoupper( $initials ) ) . '</span>';
	}

	/**
	 * ACSD - Open the shell for a list page: header, tabs, page title.
	 *
	 * @param string $page   Page slug.
	 * @param string $title  Page title.
	 * @param string $action Header action HTML (escaped).
	 * @param string $lead    Line under the title.
	 * @param string $eyebrow Small label above the title.
	 * @return void
	 */
	public static function open( $page, $title, $action = '', $lead = '', $eyebrow = '' ) {
		echo '<div class="wrap ck-admin">';
		self::header( $page, $action );
		echo '<div class="ck-body"><div class="ck-title"><div>' . ( '' !== $eyebrow ? '<span class="ck-eyebrow">' . esc_html( $eyebrow ) . '</span>' : '' ) . '<h2>' . esc_html( $title ) . '</h2>';
		if ( '' !== $lead ) {
			echo '<p class="ck-lead">' . esc_html( $lead ) . '</p>';
		}
		echo '</div></div><hr class="wp-header-end">';
	}

	/**
	 * ACSD - Close the shell opened with open().
	 *
	 * @return void
	 */
	public static function close() {
		echo '</div></div>';
	}

	/**
	 * ACSD - Page title block: eyebrow, title, lead.
	 *
	 * @param string $eyebrow Small label.
	 * @param string $title   Title.
	 * @param string $lead    Line under it.
	 * @return void
	 */
	public static function title( $eyebrow, $title, $lead = '' ) {
		echo '<div class="ck-title"><div><span class="ck-eyebrow">' . esc_html( $eyebrow ) . '</span><h2>' . esc_html( $title ) . '</h2>';
		if ( '' !== $lead ) {
			echo '<p class="ck-lead">' . esc_html( $lead ) . '</p>';
		}
		echo '</div></div>';
	}

	/**
	 * ACSD - Icon in a soft tile (card headings).
	 *
	 * @param string $name Icon.
	 * @param string $tone ''|ok|warn|err.
	 * @return string
	 */
	public static function tile( $name, $tone = '' ) {
		return '<span class="ck-icon-tile' . ( '' !== $tone ? ' ck-icon-tile--' . esc_attr( $tone ) : '' ) . '" aria-hidden="true">' . self::icon( $name ) . '</span>';
	}

	/**
	 * ACSD - Body class on ConformKit screens (page background).
	 *
	 * @param string $classes Classes.
	 * @return string
	 */
	public static function body_class( $classes ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks the screen.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		return ( 'conformkit' === $page || 0 === strpos( $page, 'conformkit-' ) ) ? $classes . ' ck-screen' : $classes;
	}
	/**
	 * ACSD - Small flag of the country whose language is served (simplified drawings).
	 *
	 * @param string $lang Two-letter language code.
	 * @return void
	 */
	public static function flag( $lang ) {
		$name = ConformKit_Assets::language_name( $lang );
		$map  = array(
			'bg' => array( 'h', '#fff', '#00966e', '#d62612' ),
			'cs' => array( 'cz' ),
			'da' => array( 'cross', '#c8102e', '#fff' ),
			'de' => array( 'h', '#000', '#dd0000', '#ffce00' ),
			'et' => array( 'h', '#0072ce', '#000', '#fff' ),
			'el' => array( 'gr' ),
			'en' => array( 'gb' ),
			'es' => array( 'h', '#aa151b', '#f1bf00', '#aa151b', '1:2:1' ),
			'fr' => array( 'v', '#002654', '#fff', '#ce1126' ),
			'ga' => array( 'v', '#169b62', '#fff', '#ff883e' ),
			'hr' => array( 'h', '#ff0000', '#fff', '#171796' ),
			'it' => array( 'v', '#009246', '#fff', '#ce2b37' ),
			'lv' => array( 'h', '#9e3039', '#fff', '#9e3039', '2:1:2' ),
			'lt' => array( 'h', '#fdb913', '#006a44', '#c1272d' ),
			'hu' => array( 'h', '#ce2939', '#fff', '#477050' ),
			'mt' => array( 'v', '#fff', '#cf142b' ),
			'nl' => array( 'h', '#ae1c28', '#fff', '#21468b' ),
			'pl' => array( 'h', '#fff', '#dc143c' ),
			'pt' => array( 'v', '#006600', '#ff0000', '', '2:3' ),
			'ro' => array( 'v', '#002b7f', '#fcd116', '#ce1126' ),
			'sk' => array( 'h', '#fff', '#0b4ea2', '#ee1c25' ),
			'sl' => array( 'h', '#fff', '#005da4', '#ed1c24' ),
			'fi' => array( 'cross', '#fff', '#002f6c' ),
			'sv' => array( 'cross', '#006aa7', '#fecc02' ),
			// ACSD - Countries without a language of their own in the list.
			'at' => array( 'h', '#ed2939', '#fff', '#ed2939' ),
			'be' => array( 'v', '#000', '#fae042', '#ed2939' ),
			'lu' => array( 'h', '#ed2939', '#fff', '#00a1de' ),
		);
		$d   = isset( $map[ $lang ] ) ? $map[ $lang ] : array( 'h', '#003399', '#003399', '#003399' );
		$svg = '<svg class="ck-flag" viewBox="0 0 60 42" role="img" aria-label="' . esc_attr( $name ) . '">';
		switch ( $d[0] ) {
			case 'gb':
				$svg .= '<rect width="60" height="42" fill="#012169"/><path d="M0 0 60 42M60 0 0 42" stroke="#fff" stroke-width="8"/><path d="M0 0 60 42M60 0 0 42" stroke="#c8102e" stroke-width="3"/><path d="M30 0v42M0 21h60" stroke="#fff" stroke-width="12"/><path d="M30 0v42M0 21h60" stroke="#c8102e" stroke-width="7"/>';
				break;
			case 'cz':
				$svg .= '<rect width="60" height="21" fill="#fff"/><rect y="21" width="60" height="21" fill="#d7141a"/><path d="M0 0 30 21 0 42Z" fill="#11457e"/>';
				break;
			case 'gr':
				$svg .= '<rect width="60" height="42" fill="#0d5eaf"/>';
				for ( $i = 1; $i < 9; $i += 2 ) {
					$svg .= '<rect y="' . ( $i * 42 / 9 ) . '" width="60" height="' . ( 42 / 9 ) . '" fill="#fff"/>';
				}
				$svg .= '<rect width="23" height="23" fill="#0d5eaf"/><path d="M11.5 0v23M0 11.5h23" stroke="#fff" stroke-width="4.5"/>';
				break;
			case 'cross':
				$svg .= '<rect width="60" height="42" fill="' . esc_attr( $d[1] ) . '"/><path d="M22 0v42M0 21h60" stroke="' . esc_attr( $d[2] ) . '" stroke-width="8"/>';
				break;
			case 'h':
			case 'v':
				$colors = array_values( array_filter( array_slice( $d, 1, 3 ), 'strlen' ) );
				$ratio  = isset( $d[4] ) ? array_map( 'intval', explode( ':', $d[4] ) ) : array_fill( 0, count( $colors ), 1 );
				$total  = array_sum( $ratio );
				$pos    = 0;
				foreach ( $colors as $i => $c ) {
					$size = ( 'h' === $d[0] ? 42 : 60 ) * $ratio[ $i ] / $total;
					$svg .= 'h' === $d[0]
						? '<rect y="' . $pos . '" width="60" height="' . $size . '" fill="' . esc_attr( $c ) . '"/>'
						: '<rect x="' . $pos . '" width="' . $size . '" height="42" fill="' . esc_attr( $c ) . '"/>';
					$pos += $size;
				}
				break;
		}
		$svg .= '<rect width="60" height="42" fill="none" stroke="rgba(27,18,38,.15)"/></svg>';
		echo $svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above with esc_attr.
	}
}
