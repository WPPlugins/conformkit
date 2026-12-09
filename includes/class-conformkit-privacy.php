<?php
/**
 * ACSD - Tools > Export / Erase Personal Data: withdrawal statements and defect claims.
 * Erasing follows the WooCommerce setting "Remove personal data from orders" (they are order records).
 *
 * @package ConformKit
 */

defined( 'ABSPATH' ) || exit;

class ConformKit_Privacy {

	const PER_PAGE = 50;

	/**
	 * @return void
	 */
	public static function init() {
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'exporters' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'erasers' ) );
	}

	/**
	 * @param array<string,mixed> $items Exporters.
	 * @return array<string,mixed>
	 */
	public static function exporters( $items ) {
		$items['conformkit-withdrawals'] = array(
			'exporter_friendly_name' => __( 'ConformKit withdrawal statements', 'conformkit' ),
			'callback'               => array( __CLASS__, 'export_withdrawals' ),
		);
		$items['conformkit-claims']      = array(
			'exporter_friendly_name' => __( 'ConformKit defect claims', 'conformkit' ),
			'callback'               => array( __CLASS__, 'export_claims' ),
		);
		return $items;
	}

	/**
	 * @param array<string,mixed> $items Erasers.
	 * @return array<string,mixed>
	 */
	public static function erasers( $items ) {
		$items['conformkit-withdrawals'] = array(
			'eraser_friendly_name' => __( 'ConformKit withdrawal statements', 'conformkit' ),
			'callback'             => array( __CLASS__, 'erase_withdrawals' ),
		);
		$items['conformkit-claims']      = array(
			'eraser_friendly_name' => __( 'ConformKit defect claims', 'conformkit' ),
			'callback'             => array( __CLASS__, 'erase_claims' ),
		);
		return $items;
	}

	/**
	 * ACSD - Rows of one person: same email, or same user account.
	 *
	 * @param string $table Table key (withdrawals | claims).
	 * @param string $email Email.
	 * @param int    $page  Page (1-based).
	 * @return array<int,array<string,mixed>>
	 */
	public static function rows( $table, $email, $page ) {
		global $wpdb;
		$name = ConformKit_Install::table( $table );
		$user = get_user_by( 'email', $email );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$name} WHERE email = %s OR ( user_id > 0 AND user_id = %d ) ORDER BY id ASC LIMIT %d OFFSET %d", $email, $user ? $user->ID : 0, self::PER_PAGE, ( max( 1, (int) $page ) - 1 ) * self::PER_PAGE ), ARRAY_A );
	}

	/**
	 * @param string $email Email.
	 * @param int    $page  Page.
	 * @return array<string,mixed>
	 */
	public static function export_withdrawals( $email, $page = 1 ) {
		$rows = self::rows( 'withdrawals', $email, $page );
		$data = array();
		foreach ( $rows as $row ) {
			$data[] = array(
				'group_id'    => 'conformkit-withdrawals',
				'group_label' => __( 'Withdrawal statements', 'conformkit' ),
				'item_id'     => 'conformkit-withdrawal-' . $row['id'],
				'data'        => self::pairs(
					array(
						__( 'Order number', 'conformkit' ) => $row['order_number'],
						__( 'Name of consumer', 'conformkit' ) => $row['customer_name'],
						__( 'Email', 'conformkit' )        => $row['email'],
						__( 'Address', 'conformkit' )      => $row['address'],
						__( 'Products', 'conformkit' )     => $row['items'],
						__( 'Note', 'conformkit' )         => $row['note'],
						__( 'Submitted on', 'conformkit' ) => $row['submitted_at'] . ' UTC',
					)
				),
			);
		}
		return array(
			'data' => apply_filters( 'conformkit_privacy_export_withdrawals', $data, $rows, $email ),
			'done' => count( $rows ) < self::PER_PAGE,
		);
	}

	/**
	 * @param string $email Email.
	 * @param int    $page  Page.
	 * @return array<string,mixed>
	 */
	public static function export_claims( $email, $page = 1 ) {
		$rows = self::rows( 'claims', $email, $page );
		$data = array();
		foreach ( $rows as $row ) {
			$data[] = array(
				'group_id'    => 'conformkit-claims',
				'group_label' => __( 'Defect claims', 'conformkit' ),
				'item_id'     => 'conformkit-claim-' . $row['id'],
				'data'        => self::pairs(
					array(
						__( 'Order number', 'conformkit' ) => $row['order_number'],
						__( 'Name of consumer', 'conformkit' ) => $row['customer_name'],
						__( 'Email', 'conformkit' )        => $row['email'],
						__( 'Product', 'conformkit' )      => $row['product'],
						__( 'Defect noticed on', 'conformkit' ) => (string) $row['noticed_on'],
						__( 'Defect', 'conformkit' )       => $row['defect'],
						__( 'Remedy asked for', 'conformkit' ) => $row['remedy'],
						__( 'Submitted on', 'conformkit' ) => $row['submitted_at'] . ' UTC',
					)
				),
			);
		}
		return array(
			// ACSD - Extensions (ConformKit Pro) add their own fields per claim.
			'data' => apply_filters( 'conformkit_privacy_export_claims', $data, $rows, $email ),
			'done' => count( $rows ) < self::PER_PAGE,
		);
	}

	/**
	 * @param array<string,mixed> $map Label => value.
	 * @return array<int,array<string,string>>
	 */
	protected static function pairs( $map ) {
		$out = array();
		foreach ( $map as $name => $value ) {
			if ( '' !== (string) $value ) {
				$out[] = array(
					'name'  => (string) $name,
					'value' => (string) $value,
				);
			}
		}
		return $out;
	}

	/**
	 * ACSD - Same rule as WooCommerce for orders: erase only when the shop chose to remove order data.
	 *
	 * @return bool
	 */
	public static function may_erase() {
		return (bool) apply_filters( 'conformkit_privacy_erase', 'yes' === get_option( 'woocommerce_erasure_request_removes_order_data', 'no' ) );
	}

	/**
	 * @param string $email Email.
	 * @param int    $page  Page.
	 * @return array<string,mixed>
	 */
	public static function erase_withdrawals( $email, $page = 1 ) {
		unset( $page ); // ACSD - Anonymised rows stop matching, so every call reads page 1.
		return self::erase(
			'withdrawals',
			$email,
			array(
				'customer_name' => 'text',
				'email'         => 'email',
				'address'       => 'text',
				'note'          => 'longtext',
			),
			__( 'Withdrawal statements were kept as order records (WooCommerce > Settings > Accounts & Privacy: personal data is not removed from orders).', 'conformkit' )
		);
	}

	/**
	 * @param string $email Email.
	 * @param int    $page  Page.
	 * @return array<string,mixed>
	 */
	public static function erase_claims( $email, $page = 1 ) {
		unset( $page ); // ACSD - Anonymised rows stop matching, so every call reads page 1.
		return self::erase(
			'claims',
			$email,
			array(
				'customer_name' => 'text',
				'email'         => 'email',
				'defect'        => 'longtext',
			),
			__( 'Defect claims were kept as order records (WooCommerce > Settings > Accounts & Privacy: personal data is not removed from orders).', 'conformkit' )
		);
	}

	/**
	 * ACSD - Anonymise the matching rows (always page 1: anonymised rows no longer match).
	 *
	 * @param string               $table   Table key.
	 * @param string               $email   Email.
	 * @param array<string,string> $columns Column => anonymisation type.
	 * @param string               $kept    Message when kept.
	 * @return array<string,mixed>
	 */
	protected static function erase( $table, $email, $columns, $kept ) {
		$rows = self::rows( $table, $email, 1 );
		$out  = array(
			'items_removed'  => false,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);
		if ( ! $rows ) {
			return $out;
		}
		if ( ! self::may_erase() ) {
			$out['items_retained'] = true;
			$out['messages'][]     = $kept;
			return $out;
		}
		global $wpdb;
		foreach ( $rows as $row ) {
			$data = array( 'user_id' => 0 );
			foreach ( $columns as $column => $type ) {
				$data[ $column ] = wp_privacy_anonymize_data( $type, (string) $row[ $column ] );
			}
			$wpdb->update( ConformKit_Install::table( $table ), $data, array( 'id' => (int) $row['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			/**
			 * ACSD - Extensions remove what they keep for this row (ConformKit Pro: claim photos and messages).
			 *
			 * @param int $id Row ID.
			 */
			do_action( 'claims' === $table ? 'conformkit_privacy_erased_claim' : 'conformkit_privacy_erased_withdrawal', (int) $row['id'] );
		}
		$out['items_removed'] = true;
		$out['done']          = count( $rows ) < self::PER_PAGE;
		return $out;
	}
}
