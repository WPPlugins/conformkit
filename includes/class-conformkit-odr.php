<?php
/**
 * ACSD - Old EU ODR platform link check (#442 A3). The platform (ec.europa.eu/consumers/odr) was
 * discontinued on 20 July 2025 by Regulation (EU) 2024/3228. Finds links to it in content, Elementor,
 * menus and widgets. Runs only when an admin asks; removes a link only on a click, per post.
 *
 * @package ConformKit
 */

defined( 'ABSPATH' ) || exit;

class ConformKit_Odr {

	const NEEDLE = 'ec.europa.eu/consumers/odr';
	const OPTION = 'conformkit_odr_scan';
	const SCAN   = 'conformkit_odr_scan';
	const FIX    = 'conformkit_odr_fix';
	const LIMIT  = 200;

	/**
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_post_' . self::SCAN, array( __CLASS__, 'handle_scan' ) );
		add_action( 'admin_post_' . self::FIX, array( __CLASS__, 'handle_fix' ) );
	}

	/**
	 * ACSD - Where the old link still is. Each hit: type (content|elementor|menu|widget|option), id, title, edit URL.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function scan() {
		global $wpdb;
		$like = '%' . $wpdb->esc_like( self::NEEDLE ) . '%';
		// ACSD - JSON (Elementor, block attributes, some options) stores the slashes escaped.
		$json  = '%' . $wpdb->esc_like( str_replace( '/', '\/', self::NEEDLE ) ) . '%';
		$hits  = array();
		$skip  = array( 'revision', 'nav_menu_item', 'customize_changeset', 'oembed_cache' );
		$types = "'" . implode( "','", array_map( 'esc_sql', $skip ) ) . "'";
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$posts = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE ( post_content LIKE %s OR post_content LIKE %s ) AND post_status IN ('publish','private','future','draft','pending') AND post_type NOT IN ({$types}) LIMIT %d", $like, $json, self::LIMIT ) );
		foreach ( $posts as $id ) {
			$hits[] = self::post_hit( (int) $id, 'content' );
		}
		$metas = $wpdb->get_results( $wpdb->prepare( "SELECT m.post_id, m.meta_key FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key IN ('_elementor_data','_menu_item_url') AND ( m.meta_value LIKE %s OR m.meta_value LIKE %s ) AND p.post_status <> 'trash' LIMIT %d", $like, $json, self::LIMIT ), ARRAY_A );
		foreach ( $metas as $m ) {
			$hits[] = '_menu_item_url' === $m['meta_key'] ? self::menu_hit( (int) $m['post_id'] ) : self::post_hit( (int) $m['post_id'], 'elementor' );
		}
		$options = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE ( option_value LIKE %s OR option_value LIKE %s ) AND option_name NOT LIKE %s AND option_name NOT LIKE %s LIMIT %d", $like, $json, $wpdb->esc_like( '_transient' ) . '%', $wpdb->esc_like( '_site_transient' ) . '%', self::LIMIT ) );
		// phpcs:enable
		foreach ( $options as $name ) {
			if ( self::OPTION === $name ) {
				continue;
			}
			$widget = 0 === strpos( $name, 'widget_' );
			$hits[] = array(
				'type'  => $widget ? 'widget' : 'option',
				'id'    => 0,
				'title' => $name,
				'edit'  => $widget ? admin_url( 'widgets.php' ) : ( 0 === strpos( $name, 'theme_mods_' ) ? admin_url( 'customize.php' ) : '' ),
			);
		}
		return $hits;
	}

	/**
	 * @param int    $id   Post.
	 * @param string $type content|elementor.
	 * @return array<string,mixed>
	 */
	protected static function post_hit( $id, $type ) {
		$edit = get_edit_post_link( $id, 'raw' );
		if ( 'elementor' === $type && defined( 'ELEMENTOR_VERSION' ) ) {
			$edit = admin_url( 'post.php?post=' . $id . '&action=elementor' );
		}
		return array(
			'type'  => $type,
			'id'    => $id,
			'title' => get_the_title( $id ),
			'edit'  => (string) $edit,
		);
	}

	/**
	 * @param int $id Menu item.
	 * @return array<string,mixed>
	 */
	protected static function menu_hit( $id ) {
		$menus = wp_get_object_terms( $id, 'nav_menu', array( 'fields' => 'all' ) );
		$menu  = ! is_wp_error( $menus ) && $menus ? $menus[0] : null;
		return array(
			'type'  => 'menu',
			'id'    => $id,
			'title' => get_the_title( $id ) . ( $menu ? ' (' . $menu->name . ')' : '' ),
			'edit'  => $menu ? admin_url( 'nav-menus.php?action=edit&menu=' . $menu->term_id ) : admin_url( 'nav-menus.php' ),
		);
	}

	/**
	 * ACSD - Unwrap links to the old platform, keep their text. Bare URLs in text are left alone.
	 *
	 * @param string $html Content.
	 * @return string
	 */
	public static function unlink( $html ) {
		$out = preg_replace( '#<a\s[^>]*href=["\'][^"\']*ec\.europa\.eu/consumers/odr[^"\']*["\'][^>]*>(.*?)</a>#is', '$1', (string) $html );
		return null === $out ? (string) $html : $out;
	}

	/**
	 * ACSD - Remove the links from one post's content (a revision keeps the old version).
	 *
	 * @param int $id Post.
	 * @return true|WP_Error
	 */
	public static function fix( $id ) {
		$post = get_post( $id );
		if ( ! $post || ! current_user_can( 'edit_post', $id ) ) {
			return new WP_Error( 'conformkit_odr_denied', __( 'You cannot edit this content.', 'conformkit' ) );
		}
		$new = self::unlink( $post->post_content );
		if ( $new === $post->post_content ) {
			return new WP_Error( 'conformkit_odr_none', __( 'No link to remove in the content. The address may be plain text or inside a page builder: open the page and edit it there.', 'conformkit' ) );
		}
		$res = wp_update_post(
			array(
				'ID'           => $id,
				'post_content' => wp_slash( $new ),
			),
			true
		);
		return is_wp_error( $res ) ? $res : true;
	}

	/**
	 * @return void
	 */
	public static function handle_scan() {
		if ( ! current_user_can( ConformKit_Settings::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'conformkit' ), 403 );
		}
		check_admin_referer( self::SCAN );
		update_option(
			self::OPTION,
			array(
				'time' => time(),
				'hits' => self::scan(),
			),
			false
		);
		wp_safe_redirect( admin_url( 'admin.php?page=conformkit#conformkit-odr' ) );
		exit;
	}

	/**
	 * @return void
	 */
	public static function handle_fix() {
		$id = isset( $_POST['post'] ) ? absint( $_POST['post'] ) : 0;
		check_admin_referer( self::FIX . '_' . $id );
		if ( ! current_user_can( ConformKit_Settings::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'conformkit' ), 403 );
		}
		$res = self::fix( $id );
		if ( is_wp_error( $res ) ) {
			set_transient( 'conformkit_odr_msg_' . get_current_user_id(), $res->get_error_message(), MINUTE_IN_SECONDS );
		}
		update_option(
			self::OPTION,
			array(
				'time' => time(),
				'hits' => self::scan(),
			),
			false
		);
		wp_safe_redirect( admin_url( 'admin.php?page=conformkit#conformkit-odr' ) );
		exit;
	}

	/**
	 * @param string $type Hit type.
	 * @return string
	 */
	protected static function type_label( $type ) {
		$labels = array(
			'content'   => __( 'Content', 'conformkit' ),
			'elementor' => __( 'Elementor', 'conformkit' ),
			'menu'      => __( 'Menu', 'conformkit' ),
			'widget'    => __( 'Widget', 'conformkit' ),
			'option'    => __( 'Setting', 'conformkit' ),
		);
		return isset( $labels[ $type ] ) ? $labels[ $type ] : $type;
	}

	/**
	 * ACSD - Section on the ConformKit page.
	 *
	 * @return void
	 */
	public static function section() {
		$last = get_option( self::OPTION );
		$msg  = (string) get_transient( 'conformkit_odr_msg_' . get_current_user_id() );
		delete_transient( 'conformkit_odr_msg_' . get_current_user_id() );
		echo '<div class="ck-split ck-split--end"><div class="ck-stack"><h3>' . esc_html__( 'Old EU online dispute resolution (ODR) link', 'conformkit' ) . '</h3>';
		echo '<p class="ck-muted">' . esc_html__( 'The EU ODR platform (ec.europa.eu/consumers/odr) was closed on 20 July 2025 (Regulation (EU) 2024/3228), so links to it lead nowhere. This check looks for them in your pages, posts, products, Elementor content, menus and widgets. It only runs when you click the button.', 'conformkit' ) . '</p></div>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="' . esc_attr( self::SCAN ) . '">';
		wp_nonce_field( self::SCAN );
		echo '<button type="submit" class="button ck-btn">' . ConformKit_Admin_UI::icon( 'search' ) . esc_html__( 'Check for the old ODR link', 'conformkit' ) . '</button></form></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG.
		if ( '' !== $msg ) {
			echo '<div class="ck-alert ck-alert--err" role="note">' . ConformKit_Admin_UI::icon( 'alert' ) . '<p>' . esc_html( $msg ) . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG.
		}
		if ( ! is_array( $last ) ) {
			return;
		}
		$hits = isset( $last['hits'] ) ? (array) $last['hits'] : array();
		/* translators: %s: date and time */
		$when = sprintf( __( 'Last check: %s.', 'conformkit' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $last['time'] ) );
		if ( ! $hits ) {
			echo '<div class="ck-alert ck-alert--ok" role="note">' . ConformKit_Admin_UI::icon( 'check' ) . '<p>' . esc_html( $when ) . ' <strong>' . esc_html__( 'No link to the old ODR platform found.', 'conformkit' ) . '</strong></p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG.
			return;
		}
		/* translators: %d: number of places */
		echo '<div class="ck-alert ck-alert--warn" role="note">' . ConformKit_Admin_UI::icon( 'alert' ) . '<p>' . esc_html( $when ) . ' <strong>' . esc_html( sprintf( _n( 'Found in %d place. Remove the link or replace it with the dispute resolution body that applies to you.', 'Found in %d places. Remove the link or replace it with the dispute resolution body that applies to you.', count( $hits ), 'conformkit' ), count( $hits ) ) ) . '</strong></p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG.
		echo '<div class="ck-scroll ck-framed"><table class="ck-table" style="min-width:640px"><thead><tr><th scope="col">' . esc_html__( 'Where', 'conformkit' ) . '</th><th scope="col">' . esc_html__( 'Title', 'conformkit' ) . '</th><th scope="col">' . esc_html__( 'Action', 'conformkit' ) . '</th></tr></thead><tbody>';
		foreach ( $hits as $hit ) {
			echo '<tr><td><span class="ck-pill ck-pill--muted">' . esc_html( self::type_label( $hit['type'] ) ) . '</span></td><td>' . esc_html( '' !== (string) $hit['title'] ? $hit['title'] : '#' . $hit['id'] ) . '</td><td><div class="ck-actions">';
			if ( $hit['edit'] ) {
				echo '<a class="button button-small" href="' . esc_url( $hit['edit'] ) . '">' . esc_html__( 'Edit', 'conformkit' ) . '</a> ';
			}
			if ( 'content' === $hit['type'] && current_user_can( 'edit_post', (int) $hit['id'] ) ) {
				echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline"><input type="hidden" name="action" value="' . esc_attr( self::FIX ) . '"><input type="hidden" name="post" value="' . esc_attr( (string) $hit['id'] ) . '">';
				wp_nonce_field( self::FIX . '_' . $hit['id'] );
				echo '<button type="submit" class="button button-primary button-small">' . esc_html__( 'Remove the link (keep the text)', 'conformkit' ) . '</button></form>';
			}
			echo '</div></td></tr>';
		}
		echo '</tbody></table></div>';
	}
}
