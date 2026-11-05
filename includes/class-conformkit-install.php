<?php
/**
 * ACSD - Tabelele pentru magazin: retrageri, reclamații, istoricul de prețuri.
 * Preia datele din ConformKit Pro 0.2 (tabelele ckp_*), dacă există.
 *
 * @package ConformKit
 */

defined( 'ABSPATH' ) || exit;

class ConformKit_Install {

	/**
	 * ACSD - Numele tabelelor.
	 *
	 * @param string $name withdrawals | claims | price_history.
	 * @return string
	 */
	public static function table( $name ) {
		global $wpdb;
		return $wpdb->prefix . 'conformkit_' . $name;
	}

	/**
	 * @return void
	 */
	public static function activate() {
		self::create_tables();
		self::add_defaults();
		self::migrate_pro();
		update_option( 'conformkit_db_version', CONFORMKIT_DB_VERSION, true );
		if ( class_exists( 'WooCommerce' ) ) {
			ConformKit_Prices::schedule_backfill();
		}
	}

	/**
	 * ACSD - Opțiunile există de la început, cu autoload, ca front-end-ul să nu facă interogări.
	 *
	 * @return void
	 */
	public static function add_defaults() {
		foreach ( ConformKit_Shop_Settings::defaults() as $key => $value ) {
			add_option( 'conformkit_' . $key, $value, '', true );
		}
	}

	/**
	 * ACSD - Tabele noi la o versiune nouă a schemei.
	 *
	 * @return void
	 */
	public static function maybe_upgrade() {
		if ( get_option( 'conformkit_db_version' ) !== CONFORMKIT_DB_VERSION ) {
			self::activate();
		}
	}

	/**
	 * @return void
	 */
	public static function create_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset = $wpdb->get_charset_collate();
		$w       = self::table( 'withdrawals' );
		$p       = self::table( 'price_history' );
		$c       = self::table( 'claims' );

		dbDelta(
			"CREATE TABLE {$w} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				order_id bigint(20) unsigned NOT NULL DEFAULT 0,
				order_number varchar(64) NOT NULL DEFAULT '',
				user_id bigint(20) unsigned NOT NULL DEFAULT 0,
				customer_name varchar(200) NOT NULL DEFAULT '',
				email varchar(200) NOT NULL DEFAULT '',
				address varchar(500) NOT NULL DEFAULT '',
				items text NOT NULL,
				note text NOT NULL,
				late tinyint(1) NOT NULL DEFAULT 0,
				submitted_at datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY order_id (order_id),
				KEY submitted_at (submitted_at)
			) {$charset};"
		);

		dbDelta(
			"CREATE TABLE {$p} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				product_id bigint(20) unsigned NOT NULL,
				price decimal(19,4) NOT NULL,
				recorded_at datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY product_time (product_id,recorded_at)
			) {$charset};"
		);

		dbDelta(
			"CREATE TABLE {$c} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				order_id bigint(20) unsigned NOT NULL DEFAULT 0,
				order_number varchar(64) NOT NULL DEFAULT '',
				user_id bigint(20) unsigned NOT NULL DEFAULT 0,
				customer_name varchar(200) NOT NULL DEFAULT '',
				email varchar(200) NOT NULL DEFAULT '',
				product varchar(500) NOT NULL DEFAULT '',
				noticed_on date NULL DEFAULT NULL,
				defect text NOT NULL,
				remedy varchar(20) NOT NULL DEFAULT '',
				status varchar(20) NOT NULL DEFAULT 'new',
				submitted_at datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY order_id (order_id),
				KEY submitted_at (submitted_at)
			) {$charset};"
		);
	}

	/**
	 * ACSD - Din ConformKit Pro 0.2: setările ckp_* și rândurile din tabelele ckp_*.
	 * Se face o singură dată; tabelele vechi rămân, nu ștergem nimic.
	 *
	 * @return void
	 */
	public static function migrate_pro() {
		global $wpdb;
		if ( get_option( 'conformkit_pro_migrated' ) || false === get_option( 'ckp_db_version' ) ) {
			return;
		}

		foreach ( array_keys( ConformKit_Shop_Settings::defaults() ) as $key ) {
			$old = get_option( 'ckp_' . $key, null );
			if ( null !== $old ) {
				update_option( 'conformkit_' . $key, $old, true );
			}
		}
		$since = get_option( 'ckp_history_since' );
		if ( $since ) {
			update_option( 'conformkit_history_since', $since, true );
		}

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		foreach ( array( 'withdrawals', 'price_history' ) as $name ) {
			$old = $wpdb->prefix . 'ckp_' . $name;
			$new = self::table( $name );
			if ( $old === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $old ) ) ) ) {
				$wpdb->query( "INSERT IGNORE INTO {$new} SELECT * FROM {$old}" );
			}
		}
		// phpcs:enable

		update_option( 'conformkit_pro_migrated', time(), true );
	}
}
