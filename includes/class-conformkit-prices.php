<?php
/**
 * ACSD - Cel mai mic preț din ultimele 30 de zile (art. 6a din Directiva 98/6/CE, Omnibus).
 * Istoricul se scrie la salvarea produsului; valoarea calculată stă în meta,
 * deci afișarea nu face nicio interogare în plus.
 *
 * @package ConformKit
 */

defined( 'ABSPATH' ) || exit;

class ConformKit_Prices {

	const WINDOW   = 30;
	const BATCH    = 200;
	const META     = '_conformkit_prior_price';
	const META_OK  = '_conformkit_prior_complete';
	const META_WRN = '_conformkit_omnibus_warn';
	const META_ST  = '_conformkit_sale_start';
	const HOOK_RUN = 'conformkit_backfill_prices';

	/**
	 * @return void
	 */
	public static function init() {
		add_action( 'woocommerce_after_product_object_save', array( __CLASS__, 'record' ), 20 );
		add_action( self::HOOK_RUN, array( __CLASS__, 'backfill' ) );

		add_action( 'admin_notices', array( __CLASS__, 'admin_warning' ) );

		if ( 'yes' === ConformKit_Shop_Settings::get( 'prices_enabled' ) ) {
			add_filter( 'woocommerce_get_price_html', array( __CLASS__, 'price_html' ), 20, 2 );
		}
	}

	/**
	 * ACSD - Tipurile care au un preț propriu.
	 *
	 * @param WC_Product $product Produsul.
	 * @return bool
	 */
	protected static function has_own_price( $product ) {
		return $product instanceof WC_Product && ! $product->is_type( array( 'variable', 'grouped' ) );
	}

	/**
	 * ACSD - Ultimul preț înregistrat.
	 *
	 * @param int $product_id ID.
	 * @return array<mixed>|null
	 */
	protected static function last( $product_id ) {
		global $wpdb;
		$table = ConformKit_Install::table( 'price_history' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $wpdb->get_row( $wpdb->prepare( "SELECT price, recorded_at FROM {$table} WHERE product_id = %d ORDER BY recorded_at DESC, id DESC LIMIT 1", $product_id ), ARRAY_A );
	}

	/**
	 * ACSD - La fiecare salvare: un rând nou doar dacă prețul s-a schimbat, apoi recalculăm meta.
	 *
	 * @param WC_Product $product Produsul.
	 *
	 * @return void
	 */
	public static function record( $product ) {
		if ( ! self::has_own_price( $product ) ) {
			return;
		}
		$price = $product->get_price( 'edit' );
		if ( '' === $price || null === $price ) {
			return;
		}

		$id   = $product->get_id();
		$last = self::last( $id );

		if ( ! $last || abs( (float) $last['price'] - (float) $price ) > 0.00001 ) {
			global $wpdb;
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter
				ConformKit_Install::table( 'price_history' ),
				array(
					'product_id'  => $id,
					'price'       => wc_format_decimal( $price, 4 ),
					'recorded_at' => gmdate( 'Y-m-d H:i:s' ),
				),
				array( '%d', '%s', '%s' )
			);
		}

		self::refresh( $product );
	}

	/**
	 * ACSD - Calculul prețului anterior pentru reducerea curentă.
	 *
	 * @param WC_Product $product Produsul.
	 *
	 * @return void
	 */
	public static function refresh( $product ) {
		$id = $product->get_id();

		// ACSD - Fereastra de 30 de zile se ancorează la începutul reducerii, nu la ultima
		// schimbare de preț: o reducere mărită la jumătate nu mută fereastra.
		if ( $product->is_on_sale( 'edit' ) ) {
			if ( '' === (string) get_post_meta( $id, self::META_ST, true ) ) {
				$from  = $product->get_date_on_sale_from( 'edit' );
				$start = ( $from && $from->getTimestamp() <= time() ) ? $from->getTimestamp() : time();
				update_post_meta( $id, self::META_ST, gmdate( 'Y-m-d H:i:s', $start ) );
			}
		} else {
			delete_post_meta( $id, self::META_ST );
		}

		$prior = $product->is_on_sale( 'edit' ) ? self::prior_price( $id, $product ) : null;
		if ( null === $prior ) {
			delete_post_meta( $id, self::META );
			delete_post_meta( $id, self::META_OK );
			delete_post_meta( $id, self::META_WRN );
			return;
		}

		update_post_meta( $id, self::META, wc_format_decimal( $prior['price'] ) );
		update_post_meta( $id, self::META_OK, $prior['complete'] ? 'yes' : 'no' );

		// ACSD - Prețul tăiat peste cel mai mic preț din 30 de zile: avertizăm comerciantul.
		$regular = (float) $product->get_regular_price( 'edit' );
		if ( $prior['complete'] && $regular > (float) $prior['price'] + 0.005 ) {
			update_post_meta( $id, self::META_WRN, wc_format_decimal( $prior['price'] ) );
		} else {
			delete_post_meta( $id, self::META_WRN );
		}
	}

	/**
	 * ACSD - Cel mai mic preț din cele 30 de zile dinaintea începerii reducerii.
	 *
	 * @param int        $id      ID.
	 * @param WC_Product $product Produsul.
	 * @return array<mixed>|null price, complete.
	 */
	public static function prior_price( $id, $product ) {
		global $wpdb;
		$table = ConformKit_Install::table( 'price_history' );
		$last  = self::last( $id );
		if ( ! $last ) {
			return null;
		}

		$anchor = (string) get_post_meta( $id, self::META_ST, true );
		$start  = '' !== $anchor ? $anchor : $last['recorded_at'];
		// ACSD - Rândul scris chiar la începutul reducerii e deja prețul redus: îl lăsăm afară.
		if ( '' !== $anchor && strtotime( $last['recorded_at'] . ' UTC' ) >= strtotime( $anchor . ' UTC' ) - 5 ) {
			$first = $wpdb->get_var( $wpdb->prepare( "SELECT MIN(recorded_at) FROM {$table} WHERE product_id = %d AND recorded_at >= %s", $id, gmdate( 'Y-m-d H:i:s', strtotime( $anchor . ' UTC' ) - 5 ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$start = $first ? $first : $start;
		}
		$window = gmdate( 'Y-m-d H:i:s', strtotime( $start . ' UTC' ) - self::WINDOW * DAY_IN_SECONDS );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$in_window = $wpdb->get_var( $wpdb->prepare( "SELECT MIN(price) FROM {$table} WHERE product_id = %d AND recorded_at >= %s AND recorded_at < %s", $id, $window, $start ) );
		$at_start  = $wpdb->get_var( $wpdb->prepare( "SELECT price FROM {$table} WHERE product_id = %d AND recorded_at < %s ORDER BY recorded_at DESC, id DESC LIMIT 1", $id, $window ) );
		// phpcs:enable

		$candidates = array_filter( array( $in_window, $at_start ), 'is_numeric' );
		if ( ! $candidates ) {
			// ACSD - Nu avem niciun preț înaintea reducerii: prețul întreg e singurul cunoscut.
			$regular = $product->get_regular_price( 'edit' );
			return '' === $regular ? null : array(
				'price'    => (float) $regular,
				'complete' => false,
			);
		}

		return array(
			'price'    => min( array_map( 'floatval', $candidates ) ),
			'complete' => null !== $at_start,
		);
	}

	/**
	 * ACSD - Pe ecranul produsului: prețul tăiat nu e cel mai mic din ultimele 30 de zile.
	 *
	 * @return void
	 */
	public static function admin_warning() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'product' !== $screen->post_type || 'post' !== $screen->base || ! current_user_can( 'edit_post', get_the_ID() ) ) {
			return;
		}
		$product = wc_get_product( get_the_ID() );
		if ( ! $product ) {
			return;
		}

		$items = array();
		foreach ( array_merge( array( $product->get_id() ), $product->get_children() ) as $id ) {
			$lowest = get_post_meta( $id, self::META_WRN, true );
			$item   = $id === $product->get_id() ? $product : wc_get_product( $id );
			if ( '' === $lowest || ! $item ) {
				continue;
			}
			$items[] = sprintf(
				/* translators: 1: product or variation name, 2: crossed-out price, 3: lowest price in the last 30 days */
				__( '%1$s: the crossed-out price is %2$s, but the lowest price of the last 30 days was %3$s.', 'conformkit' ),
				$item->get_name(),
				wp_strip_all_tags( wc_price( (float) $item->get_regular_price() ) ),
				wp_strip_all_tags( wc_price( (float) $lowest ) )
			);
		}
		if ( ! $items ) {
			return;
		}

		echo '<div class="notice notice-warning"><p><strong>' . esc_html__( 'ConformKit: check the discount (Omnibus).', 'conformkit' ) . '</strong> ';
		echo esc_html__( 'The reference price of a discount must be the lowest price of the 30 days before it. Customers see that price under the product price.', 'conformkit' ) . '</p><ul style="list-style:disc;margin-left:20px;">';
		foreach ( $items as $item ) {
			echo '<li>' . esc_html( $item ) . '</li>';
		}
		echo '</ul></div>';
	}

	/**
	 * ACSD - Afișarea lângă reducere. Citește doar meta deja încărcată.
	 *
	 * @param string     $html    HTML-ul prețului.
	 * @param WC_Product $product Produsul.
	 * @return string
	 */
	public static function price_html( $html, $product ) {
		if ( ! self::has_own_price( $product ) || ! $product->is_on_sale() ) {
			return $html;
		}
		$prior = $product->get_meta( self::META );
		if ( '' === $prior ) {
			return $html;
		}
		if ( 'yes' !== $product->get_meta( self::META_OK ) && 'hide' === ConformKit_Shop_Settings::get( 'prices_fallback' ) ) {
			return $html;
		}

		$prior = wc_get_price_to_display( $product, array( 'price' => $prior ) );

		return $html . ' <span class="conformkit-prior">' . sprintf(
			/* translators: %s: price */
			esc_html__( 'Lowest price in the last 30 days: %s', 'conformkit' ),
			wc_price( $prior )
		) . '</span>';
	}

	/**
	 * ACSD - La activare: prețul curent al fiecărui produs devine primul rând din istoric.
	 *
	 * @return void
	 */
	public static function schedule_backfill() {
		if ( ! get_option( 'conformkit_history_since' ) ) {
			update_option( 'conformkit_history_since', time(), true );
		}
		// ACSD - Action Scheduler e gata abia după init; mai devreme amânăm programarea.
		if ( ! did_action( 'init' ) ) {
			if ( ! has_action( 'init', array( __CLASS__, 'enqueue_backfill' ) ) ) {
				add_action( 'init', array( __CLASS__, 'enqueue_backfill' ), 20 );
			}
			return;
		}
		self::enqueue_backfill();
	}

	/**
	 * ACSD - Primul lot: prin Action Scheduler când e pregătit, altfel prin WP-Cron. O singură dată.
	 *
	 * @return void
	 */
	public static function enqueue_backfill() {
		if ( function_exists( 'as_enqueue_async_action' ) && function_exists( 'as_has_scheduled_action' ) && did_action( 'action_scheduler_init' ) ) {
			if ( ! as_has_scheduled_action( self::HOOK_RUN, null, 'conformkit' ) ) {
				as_enqueue_async_action( self::HOOK_RUN, array( 0 ), 'conformkit' );
			}
		} elseif ( ! wp_next_scheduled( self::HOOK_RUN, array( 0 ) ) ) {
			wp_schedule_single_event( time(), self::HOOK_RUN, array( 0 ) );
		}
	}

	/**
	 * ACSD - Un lot de produse; programează lotul următor.
	 *
	 * @param int $offset De unde.
	 *
	 * @return void
	 */
	public static function backfill( $offset = 0 ) {
		global $wpdb;
		$offset = absint( $offset );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.NoCaching
		$ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_type IN ('product','product_variation') AND post_status IN ('publish','private') ORDER BY ID ASC LIMIT %d OFFSET %d",
				self::BATCH,
				$offset
			)
		);

		foreach ( $ids as $id ) {
			$product = wc_get_product( (int) $id );
			if ( self::has_own_price( $product ) && ! self::last( (int) $id ) ) {
				self::record( $product );
			}
		}

		if ( count( $ids ) === self::BATCH ) {
			if ( function_exists( 'as_enqueue_async_action' ) && did_action( 'action_scheduler_init' ) ) {
				as_enqueue_async_action( self::HOOK_RUN, array( $offset + self::BATCH ), 'conformkit' );
			} else {
				wp_schedule_single_event( time() + 10, self::HOOK_RUN, array( $offset + self::BATCH ) );
			}
		}
	}
}
