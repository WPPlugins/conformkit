<?php
/**
 * ACSD - Lista retragerilor în admin + export CSV.
 *
 * @package ConformKit
 */

defined( 'ABSPATH' ) || exit;

class ConformKit_Withdrawal_Admin {

	const SLUG     = 'conformkit-withdrawals';
	const PER_PAGE = 50;

	/**
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 21 );
		add_action( 'admin_post_conformkit_export', array( __CLASS__, 'export' ) );
	}

	/**
	 * @return void
	 */
	public static function menu() {
		add_submenu_page(
			'conformkit',
			__( 'Withdrawals', 'conformkit' ),
			__( 'Withdrawals', 'conformkit' ),
			ConformKit_Shop_Settings::cap(),
			self::SLUG,
			array( __CLASS__, 'page' )
		);
	}

	/**
	 * ACSD - Rândurile, cele mai noi primele.
	 *
	 * @param int $limit  Câte.
	 * @param int $offset De unde.
	 * @return array<mixed>
	 */
	protected static function rows( $limit, $offset = 0 ) {
		global $wpdb;
		$table = ConformKit_Install::table( 'withdrawals' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} ORDER BY id DESC LIMIT %d OFFSET %d", $limit, $offset ), ARRAY_A );
	}

	/**
	 * @return mixed
	 */
	protected static function count() {
		global $wpdb;
		$table = ConformKit_Install::table( 'withdrawals' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
	}

	/**
	 * @return void
	 */
	public static function page() {
		if ( ! current_user_can( ConformKit_Shop_Settings::cap() ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$total  = self::count();
		$rows   = self::rows( self::PER_PAGE, ( $paged - 1 ) * self::PER_PAGE );
		$export = wp_nonce_url( admin_url( 'admin-post.php?action=conformkit_export' ), 'conformkit_export' );
		?>
		<?php
		ConformKit_Admin_UI::open(
			self::SLUG,
			__( 'Withdrawals', 'conformkit' ),
			$total ? ConformKit_Admin_UI::link_button( $export, __( 'Export CSV', 'conformkit' ) ) : '',
			__( 'Withdrawal statements sent by customers, newest first.', 'conformkit' ),
			__( 'Requests', 'conformkit' )
		);
		?>
			<div class="ck-card ck-card--table">
			<table class="ck-table">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Submitted on', 'conformkit' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Order', 'conformkit' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Customer', 'conformkit' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Goods', 'conformkit' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Period', 'conformkit' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php if ( ! $rows ) : ?>
					<tr><td colspan="5" class="ck-empty"><?php esc_html_e( 'No withdrawals yet.', 'conformkit' ); ?></td></tr>
				<?php endif; ?>
				<?php foreach ( $rows as $row ) : ?>
					<?php $order = function_exists( 'wc_get_order' ) && $row['order_id'] ? wc_get_order( (int) $row['order_id'] ) : null; ?>
					<tr>
						<td><?php echo esc_html( ConformKit_Withdrawal::format_time( $row['submitted_at'] ) ); ?></td>
						<td>
							<?php if ( $order ) : ?>
								<a href="<?php echo esc_url( $order->get_edit_order_url() ); ?>">#<?php echo esc_html( $row['order_number'] ); ?></a>
							<?php else : ?>
								#<?php echo esc_html( $row['order_number'] ); ?>
							<?php endif; ?>
						</td>
						<td><span class="ck-person"><?php echo ConformKit_Admin_UI::avatar( $row['customer_name'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?><span><strong><?php echo esc_html( $row['customer_name'] ); ?></strong><a href="mailto:<?php echo esc_attr( $row['email'] ); ?>"><?php echo esc_html( $row['email'] ); ?></a></span></span></td>
						<td><?php echo nl2br( esc_html( $row['items'] ) ); ?><?php echo 'partial' === $row['note'] ? ' <em>(' . esc_html__( 'partial', 'conformkit' ) . ')</em>' : ''; ?></td>
						<td><?php echo $row['late'] ? '<span class="ck-status ck-status--err">' . esc_html__( 'Late', 'conformkit' ) . '</span>' : '<span class="ck-status ck-status--ok">' . esc_html__( 'In time', 'conformkit' ) . '</span>'; ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			</div>
			<?php
			$pages = (int) ceil( $total / self::PER_PAGE );
			if ( $pages > 1 ) {
				echo '<div class="tablenav"><div class="tablenav-pages">';
				echo wp_kses_post(
					paginate_links(
						array(
							'base'    => add_query_arg( 'paged', '%#%' ),
							'format'  => '',
							'current' => $paged,
							'total'   => $pages,
						)
					)
				);
				echo '</div></div>';
			}
			ConformKit_Admin_UI::close();
	}

	/**
	 * ACSD - Export CSV, toate rândurile, cu BOM ca Excel să citească diacriticele.
	 *
	 * @return void
	 */
	public static function export() {
		if ( ! current_user_can( ConformKit_Shop_Settings::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'conformkit' ), 403 );
		}
		check_admin_referer( 'conformkit_export' );

		$file = 'withdrawals-' . gmdate( 'Y-m-d' ) . '.csv';
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $file . '"' );

		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
		fputcsv( $out, array( 'id', 'submitted_at_utc', 'submitted_at_local', 'order_number', 'order_id', 'customer_name', 'email', 'goods', 'partial', 'late' ) );

		$offset = 0;
		do {
			$rows = self::rows( 500, $offset );
			foreach ( $rows as $row ) {
				fputcsv(
					$out,
					array(
						$row['id'],
						$row['submitted_at'],
						ConformKit_Withdrawal::format_time( $row['submitted_at'] ),
						self::cell( $row['order_number'] ),
						$row['order_id'],
						self::cell( $row['customer_name'] ),
						self::cell( $row['email'] ),
						self::cell( $row['items'] ),
						'partial' === $row['note'] ? 'yes' : 'no',
						$row['late'] ? 'yes' : 'no',
					)
				);
			}
			$offset += 500;
			$more    = 500 === count( $rows );
		} while ( $more );

		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}

	/**
	 * ACSD - Fără formule în Excel (CSV injection).
	 *
	 * @param string $value Valoarea.
	 * @return string
	 */
	public static function cell( $value ) {
		$value = (string) $value;
		return preg_match( '/^[=+\-@\t\r]/', $value ) ? "'" . $value : $value;
	}
}
