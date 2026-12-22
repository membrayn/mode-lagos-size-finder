<?php
/**
 * Fit feedback: remembers the size the finder suggested against the size actually
 * bought, and whether it was returned, then reports on it (tab on the Size Finder page).
 * Stores no personal data: only the rule set and two size values on the order item.
 *
 * @package SizeFinderWoo
 */

defined( 'ABSPATH' ) || exit;

class SFW_Fit {

	public static function init() {
		add_action( 'woocommerce_add_to_cart', array( __CLASS__, 'remember' ), 10, 6 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( __CLASS__, 'save_item' ), 10, 3 );
		add_action( 'woocommerce_after_order_itemmeta', array( __CLASS__, 'show_in_order' ), 10, 2 );
	}

	/** Size suggestion posted with the add-to-cart form (hidden field added by the popup). */
	public static function remember( $cart_item_key, $product_id, $quantity, $variation_id ) {
		if ( ! $variation_id || empty( $_POST['sfw_rec'] ) || ! function_exists( 'WC' ) || ! WC()->session ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$raw   = sanitize_text_field( wp_unslash( $_POST['sfw_rec'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$parts = explode( '|', substr( $raw, 0, 80 ), 2 );
		if ( 2 !== count( $parts ) || '' === $parts[0] || '' === $parts[1] ) {
			return;
		}
		$recs                    = WC()->session->get( 'sfw_recs', array() );
		$recs                    = is_array( $recs ) ? $recs : array();
		$recs[ (int) $variation_id ] = array( sanitize_key( $parts[0] ), $parts[1] );
		WC()->session->set( 'sfw_recs', $recs );
	}

	private static function squash( $v ) {
		return preg_replace( '/[^a-z0-9]/', '', strtolower( (string) $v ) );
	}

	/** Position of a size on the rule set's ordering, or null. */
	private static function position( $rs, $value, $label = '' ) {
		$letters = sfw_effective_letters( $rs );
		if ( isset( $rs['size_mode'] ) && 'letter' === $rs['size_mode'] && ! empty( $letters ) ) {
			foreach ( $letters as $i => $row ) {
				foreach ( array( $value, $label ) as $cand ) {
					$c = self::squash( $cand );
					if ( '' !== $c && ( self::squash( $row[1] ) === $c || ( isset( $row[2] ) && self::squash( $row[2] ) === $c ) ) ) {
						return $i;
					}
				}
			}
			return null;
		}
		return is_numeric( $value ) ? (float) $value : null;
	}

	public static function save_item( $item, $cart_item_key, $values ) {
		if ( ! function_exists( 'WC' ) || ! WC()->session ) {
			return;
		}
		$vid  = isset( $values['variation_id'] ) ? (int) $values['variation_id'] : 0;
		$recs = WC()->session->get( 'sfw_recs', array() );
		if ( ! $vid || empty( $recs[ $vid ] ) ) {
			return;
		}
		list( $rule_id, $rec ) = $recs[ $vid ];
		$rs = sfw_get_rule_set( $rule_id );
		if ( ! $rs ) {
			return;
		}
		$var = wc_get_product( $vid );
		if ( ! $var ) {
			return;
		}
		$bought = '';
		foreach ( $var->get_variation_attributes( false ) as $name => $value ) {
			if ( preg_replace( '/^attribute_/', '', $name ) === $rs['primary_key'] ) {
				$bought = (string) $value;
			}
		}
		if ( '' === $bought ) {
			return;
		}
		$pr = self::position( $rs, $rec );
		$pb = self::position( $rs, $bought );
		if ( null === $pr || null === $pb ) {
			$dir = 'unknown';
		} else {
			$dir = $pb == $pr ? 'same' : ( $pb > $pr ? 'larger' : 'smaller' ); // phpcs:ignore WordPress.PHP.StrictComparisons
		}
		$item->add_meta_data( '_sfw_rule', $rule_id, true );
		$item->add_meta_data( '_sfw_rec', $rec, true );
		$item->add_meta_data( '_sfw_bought', $bought, true );
		$item->add_meta_data( '_sfw_dir', $dir, true );
	}

	public static function show_in_order( $item_id, $item ) {
		$rec = $item->get_meta( '_sfw_rec' );
		if ( '' === (string) $rec ) {
			return;
		}
		$dirs = array(
			'same'    => __( 'bought the suggested size', 'mode-lagos-size-finder' ),
			'larger'  => __( 'bought a larger size', 'mode-lagos-size-finder' ),
			'smaller' => __( 'bought a smaller size', 'mode-lagos-size-finder' ),
		);
		$dir = $item->get_meta( '_sfw_dir' );
		/* translators: 1: suggested size, 2: what the customer did */
		echo '<p style="margin:4px 0 0;color:#50575e"><em>' . esc_html( sprintf( __( 'Size finder suggested %1$s%2$s', 'mode-lagos-size-finder' ), $rec, isset( $dirs[ $dir ] ) ? ' (' . $dirs[ $dir ] . ')' : '' ) ) . '</em></p>';
	}

	/* ------------------------------------------------------------------ */
	/* Report                                                             */
	/* ------------------------------------------------------------------ */

	private static function collect() {
		global $wpdb;
		$i = $wpdb->prefix . 'woocommerce_order_items';
		$m = $wpdb->prefix . 'woocommerce_order_itemmeta';
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL
		$rows = $wpdb->get_results(
			"SELECT i.order_item_id AS id, i.order_id AS oid,
				MAX(CASE WHEN m.meta_key='_sfw_rule' THEN m.meta_value END) AS rule,
				MAX(CASE WHEN m.meta_key='_sfw_dir' THEN m.meta_value END) AS dir
			FROM $i i JOIN $m m ON m.order_item_id = i.order_item_id AND m.meta_key IN ('_sfw_rule','_sfw_dir')
			WHERE i.order_item_type = 'line_item'
			GROUP BY i.order_item_id ORDER BY i.order_item_id DESC LIMIT 2000"
		);
		// phpcs:enable
		$stats  = array();
		$orders = array();
		foreach ( (array) $rows as $r ) {
			if ( empty( $r->rule ) ) {
				continue;
			}
			if ( ! array_key_exists( $r->oid, $orders ) ) {
				$orders[ $r->oid ] = wc_get_order( $r->oid );
			}
			$order = $orders[ $r->oid ];
			if ( ! $order || in_array( $order->get_status(), array( 'cancelled', 'failed', 'pending', 'trash', 'checkout-draft' ), true ) ) {
				continue;
			}
			$returned = 'refunded' === $order->get_status() || $order->get_qty_refunded_for_item( $r->id ) < 0;
			$k        = $r->rule;
			if ( ! isset( $stats[ $k ] ) ) {
				$stats[ $k ] = array( 'total' => 0, 'same' => 0, 'larger' => 0, 'smaller' => 0, 'ret_same' => 0, 'ret_other' => 0, 'other' => 0 );
			}
			$stats[ $k ]['total']++;
			$dir = in_array( $r->dir, array( 'same', 'larger', 'smaller' ), true ) ? $r->dir : 'other';
			$stats[ $k ][ $dir ]++;
			if ( $returned ) {
				$stats[ $k ][ 'same' === $dir ? 'ret_same' : 'ret_other' ]++;
			}
		}
		return $stats;
	}

	private static function pct( $n, $d ) {
		return $d > 0 ? round( 100 * $n / $d ) . '%' : '-';
	}

	public static function body() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$stats = self::collect();
		$names = wp_list_pluck( sfw_get_rule_sets(), 'name', 'id' );
		?>
		<div class="sfw-tabbody">
			<p class="description" style="max-width:820px"><?php esc_html_e( 'Compares the size the finder suggested with the size customers actually bought, and how often each was returned. Only orders placed after the size finder is applied on the product page are counted (latest 2,000 items). A return is an item refunded in WooCommerce.', 'mode-lagos-size-finder' ); ?></p>
			<?php if ( ! $stats ) : ?>
				<p><em><?php esc_html_e( 'No data yet. It builds up as customers use the size finder and order.', 'mode-lagos-size-finder' ); ?></em></p>
			<?php else : ?>
				<table class="widefat striped" style="max-width:980px">
					<thead><tr>
						<th><?php esc_html_e( 'Rule set', 'mode-lagos-size-finder' ); ?></th>
						<th><?php esc_html_e( 'Items', 'mode-lagos-size-finder' ); ?></th>
						<th><?php esc_html_e( 'Bought suggested size', 'mode-lagos-size-finder' ); ?></th>
						<th><?php esc_html_e( 'Went larger', 'mode-lagos-size-finder' ); ?></th>
						<th><?php esc_html_e( 'Went smaller', 'mode-lagos-size-finder' ); ?></th>
						<th><?php esc_html_e( 'Returned: suggested size', 'mode-lagos-size-finder' ); ?></th>
						<th><?php esc_html_e( 'Returned: other size', 'mode-lagos-size-finder' ); ?></th>
					</tr></thead>
					<tbody>
					<?php foreach ( $stats as $id => $s ) : ?>
						<tr>
							<td><strong><?php echo esc_html( isset( $names[ $id ] ) ? $names[ $id ] : $id ); ?></strong></td>
							<td><?php echo esc_html( $s['total'] ); ?></td>
							<td><?php echo esc_html( self::pct( $s['same'], $s['total'] ) ); ?></td>
							<td><?php echo esc_html( self::pct( $s['larger'], $s['total'] ) ); ?></td>
							<td><?php echo esc_html( self::pct( $s['smaller'], $s['total'] ) ); ?></td>
							<td><?php echo esc_html( self::pct( $s['ret_same'], $s['same'] ) ); ?></td>
							<td><?php echo esc_html( self::pct( $s['ret_other'], $s['total'] - $s['same'] ) ); ?></td>
						</tr>
						<?php
						$hint = '';
						if ( $s['total'] >= 20 ) {
							if ( $s['larger'] / $s['total'] >= 0.3 ) {
								$hint = __( 'Many customers go up a size. The letter size thresholds may be too small: try raising them slightly.', 'mode-lagos-size-finder' );
							} elseif ( $s['smaller'] / $s['total'] >= 0.3 ) {
								$hint = __( 'Many customers go down a size. The thresholds may be too large: try lowering them slightly.', 'mode-lagos-size-finder' );
							} elseif ( $s['same'] > 0 && $s['ret_same'] / $s['same'] >= 0.25 ) {
								$hint = __( 'Suggested sizes are often returned. Review the base size bands and adjustments with the client.', 'mode-lagos-size-finder' );
							}
						}
						if ( $hint ) :
							?>
							<tr><td colspan="7"><em><?php echo esc_html( $hint ); ?></em></td></tr>
						<?php endif; ?>
					<?php endforeach; ?>
					</tbody>
				</table>
				<p class="description"><?php esc_html_e( 'Percentages for small numbers swing a lot. Wait for at least 20 to 30 items per rule set before changing anything.', 'mode-lagos-size-finder' ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}
}
