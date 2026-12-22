<?php
/**
 * Demand tab: what the finder recommended per product and size, against what is in stock.
 *
 * @package SizeFinderWoo
 */

defined( 'ABSPATH' ) || exit;

class SFW_Demand {

	/**
	 * Stock for each size of a variable product: label (lowercase) => qty (int), true (in stock, not counted) or false (sold out).
	 */
	private static function stock_map( $product ) {
		$out = array();
		if ( ! $product || ! $product->is_type( 'variable' ) ) {
			return $out;
		}
		$rs = sfw_resolve_rule_set( $product->get_id() );
		if ( ! $rs ) {
			return $out;
		}
		$key = 'attribute_' . $rs['primary_key'];
		foreach ( $product->get_children() as $vid ) {
			$v = wc_get_product( $vid );
			if ( ! $v || 'publish' !== $v->get_status() ) {
				continue;
			}
			$attrs = $v->get_attributes();
			$slug  = isset( $attrs[ $rs['primary_key'] ] ) ? (string) $attrs[ $rs['primary_key'] ] : '';
			if ( '' === $slug ) {
				continue;
			}
			$names = array( strtolower( $slug ) );
			$term  = get_term_by( 'slug', $slug, $rs['primary_key'] );
			if ( $term ) {
				$names[] = strtolower( $term->name );
			}
			if ( ! $v->is_in_stock() ) {
				$state = false;
			} elseif ( $v->managing_stock() && null !== $v->get_stock_quantity() ) {
				$state = (int) $v->get_stock_quantity();
			} else {
				$state = true;
			}
			foreach ( $names as $n ) {
				$out[ $n ] = $state;
			}
		}
		return $out;
	}

	public static function body() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$stats = get_option( 'sfw_stats', array() );
		$prods = isset( $stats['products'] ) && is_array( $stats['products'] ) ? $stats['products'] : array();
		?>
		<div class="sfw-tabbody">
			<p class="description" style="max-width:820px"><?php esc_html_e( 'How many times each size was recommended on each product, next to what is left in stock now. Counts start from when this version was installed and need Anonymous analytics switched on (Size Finder tab). Reset analytics clears them. A recommendation is counted once per visitor result, not per sale.', 'mode-lagos-size-finder' ); ?></p>
			<?php if ( ! $prods ) : ?>
				<p><em><?php esc_html_e( 'No data yet. It builds up as customers get a size on product pages.', 'mode-lagos-size-finder' ); ?></em></p>
			</div>
			<?php
			return;
		endif;

		$rows = array();
		foreach ( $prods as $pid => $sizes ) {
			$product = wc_get_product( $pid );
			if ( ! $product ) {
				continue;
			}
			$map   = self::stock_map( $product );
			$total = 0;
			foreach ( $sizes as $d ) {
				$total += (int) $d['n'];
			}
			foreach ( $sizes as $label => $d ) {
				$stock = array_key_exists( strtolower( $label ), $map ) ? $map[ strtolower( $label ) ] : null;
				$share = $total > 0 ? $d['n'] / $total : 0;
				$flag  = '';
				if ( false === $stock ) {
					$flag = __( 'Sold out', 'mode-lagos-size-finder' );
				} elseif ( is_int( $stock ) && $d['n'] >= 3 && $stock <= max( 2, (int) ceil( $d['n'] * 0.5 ) ) ) {
					$flag = __( 'Low for demand', 'mode-lagos-size-finder' );
				}
				$rows[] = array(
					'product' => $product->get_name(),
					'link'    => get_edit_post_link( $pid, 'raw' ),
					'size'    => $label,
					'n'       => (int) $d['n'],
					'share'   => $share,
					'oos'     => (int) $d['oos'],
					'stock'   => $stock,
					'flag'    => $flag,
				);
			}
		}
		usort(
			$rows,
			function ( $a, $b ) {
				return array( '' !== $b['flag'], $b['n'] ) <=> array( '' !== $a['flag'], $a['n'] );
			}
		);
		$rows = array_slice( $rows, 0, 60 );
		?>
			<table class="widefat striped" style="max-width:980px">
				<thead><tr>
					<th><?php esc_html_e( 'Product', 'mode-lagos-size-finder' ); ?></th>
					<th><?php esc_html_e( 'Size', 'mode-lagos-size-finder' ); ?></th>
					<th><?php esc_html_e( 'Recommended', 'mode-lagos-size-finder' ); ?></th>
					<th><?php esc_html_e( 'Share of product', 'mode-lagos-size-finder' ); ?></th>
					<th><?php esc_html_e( 'Found sold out', 'mode-lagos-size-finder' ); ?></th>
					<th><?php esc_html_e( 'In stock now', 'mode-lagos-size-finder' ); ?></th>
					<th></th>
				</tr></thead>
				<tbody>
				<?php foreach ( $rows as $r ) : ?>
					<tr>
						<td><a href="<?php echo esc_url( $r['link'] ); ?>"><?php echo esc_html( $r['product'] ); ?></a></td>
						<td><strong><?php echo esc_html( $r['size'] ); ?></strong></td>
						<td><?php echo esc_html( $r['n'] ); ?></td>
						<td><?php echo esc_html( round( 100 * $r['share'] ) . '%' ); ?></td>
						<td><?php echo $r['oos'] ? esc_html( $r['oos'] ) : '-'; ?></td>
						<td>
							<?php
							if ( false === $r['stock'] ) {
								esc_html_e( 'Sold out', 'mode-lagos-size-finder' );
							} elseif ( true === $r['stock'] ) {
								esc_html_e( 'In stock', 'mode-lagos-size-finder' );
							} elseif ( null === $r['stock'] ) {
								echo '-';
							} else {
								echo esc_html( $r['stock'] );
							}
							?>
						</td>
						<td><?php echo $r['flag'] ? '<span style="color:#b32d2e;font-weight:600">' . esc_html( $r['flag'] ) . '</span>' : ''; ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<p class="description"><?php esc_html_e( 'Rows needing attention (sold out or low for demand) come first, then the most recommended. Quantities only show where WooCommerce manages stock for the size. Low for demand means the quantity left is no more than half the number of recommendations. It is a prompt to look, not an order quantity.', 'mode-lagos-size-finder' ); ?></p>
		</div>
		<?php
	}
}
