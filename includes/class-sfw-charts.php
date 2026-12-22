<?php
/**
 * Admin: size charts (tab on the Size Finder page).
 *
 * @package SizeFinderWoo
 */

defined( 'ABSPATH' ) || exit;

class SFW_Charts_Admin {

	public static function init() {
		add_action( 'admin_post_sfw_seed_charts', array( __CLASS__, 'seed' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
	}

	public static function seed() {
		if ( ! current_user_can( 'manage_woocommerce' ) || ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'sfw_seed_charts' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'mode-lagos-size-finder' ) );
		}
		$raw  = file_get_contents( SFW_DIR . 'data/mode-lagos-charts.json' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$data = json_decode( (string) $raw, true );
		/* Renamed in 1.10.1 so it is clear which short sleeve chart is which. */
		$renames  = array(
			'shirts (inches)' => array( 'Short Sleeve Shirt (Normal Size)', 'Short Sleeve Shirt Size Guide (Normal Size)' ),
			'oversized shirt' => array( 'Short Sleeve Shirt (Oversized)', 'Short Sleeve Shirt Size Guide (Oversized)' ),
		);
		$existing = sfw_get_charts();
		foreach ( $existing as $k => $ex ) {
			$key = strtolower( $ex['name'] );
			if ( isset( $renames[ $key ] ) ) {
				$existing[ $k ]['name'] = $renames[ $key ][0];
				if ( in_array( $ex['title'], array( 'Short Sleeve Shirt Size Guide', 'Oversized Shirt Size Guide' ), true ) ) {
					$existing[ $k ]['title'] = $renames[ $key ][1];
				}
			}
		}
		$have = array_map( 'strtolower', wp_list_pluck( $existing, 'name' ) );
		$new  = array();
		$miss = array();
		foreach ( isset( $data['charts'] ) ? (array) $data['charts'] : array() as $c ) {
			if ( in_array( strtolower( $c['name'] ), $have, true ) ) {
				continue;
			}
			$c['categories'] = sfw_category_ids_by_name( isset( $c['category_names'] ) ? $c['category_names'] : array(), $miss );
			unset( $c['category_names'] );
			$new[] = $c;
		}
		$merged = sfw_sanitize_charts( array_merge( $existing, $new ) );
		update_option( 'sfw_charts', $merged );
		/* translators: %d: number of charts added */
		$msg = sprintf( __( 'Added %d size chart(s).', 'mode-lagos-size-finder' ), count( $new ) );
		if ( $miss ) {
			/* translators: %s: category names */
			$msg .= ' ' . sprintf( __( 'Categories not found (tick them by hand): %s.', 'mode-lagos-size-finder' ), implode( ', ', array_unique( $miss ) ) );
		}
		wp_safe_redirect( add_query_arg( array( 'page' => 'sfw', 'tab' => 'charts', 'sfw_msg' => rawurlencode( $msg ) ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function register() {
		register_setting( 'sfw_charts', 'sfw_charts', array( 'sanitize_callback' => 'sfw_sanitize_charts' ) );
		add_filter(
			'option_page_capability_sfw_charts',
			function () {
				return 'manage_woocommerce';
			}
		);
	}

	/** Called by SFW_Admin when the Size Charts tab is open. */
	public static function assets() {
		wp_enqueue_media();
		wp_enqueue_script( 'sfw-admin-charts', SFW_URL . 'assets/js/admin-charts.js', array( 'jquery' ), SFW_VERSION, true );
		wp_localize_script(
			'sfw-admin-charts',
			'SFW_CHARTS',
			array(
				'confirm' => __( 'Remove this size chart?', 'mode-lagos-size-finder' ),
				'choose'  => __( 'Choose image', 'mode-lagos-size-finder' ),
				'change'  => __( 'Change image', 'mode-lagos-size-finder' ),
				'addRow'  => __( 'Add row', 'mode-lagos-size-finder' ),
				'addCol'  => __( 'Add column', 'mode-lagos-size-finder' ),
				'delRow'  => __( 'Delete row', 'mode-lagos-size-finder' ),
				'delCol'  => __( 'Delete column', 'mode-lagos-size-finder' ),
				'asText'  => __( 'Edit as text', 'mode-lagos-size-finder' ),
				'asGrid'  => __( 'Back to grid', 'mode-lagos-size-finder' ),
				'gridHelp' => __( 'The first row is the heading. You can paste a block of cells straight from Excel or Google Sheets.', 'mode-lagos-size-finder' ),
			)
		);
		wp_register_style( 'sfw-admin-charts', false, array(), SFW_VERSION );
		wp_enqueue_style( 'sfw-admin-charts' );
		wp_add_inline_style(
			'sfw-admin-charts',
			'.sfw-rs{background:#fff;border:1px solid #c3c4c7;border-radius:6px;padding:0 16px 8px;margin:16px 0;max-width:980px}.sfw-rs>summary{cursor:pointer;font-size:15px;font-weight:600;padding:14px 0}.sfw-rs table.form-table th{width:210px}.sfw-rs textarea{width:100%;max-width:560px}.sfw-rs textarea.sfw-mono{font-family:monospace}.sfw-rs td>.description{max-width:640px}.sfw-grid-scroll{overflow-x:auto;max-width:640px;border:1px solid #dcdcde;border-radius:4px;background:#fff}.sfw-grid{border-collapse:collapse}.sfw-grid td,.sfw-grid th{padding:0;border:1px solid #eee}.sfw-grid input{width:84px;border:0;border-radius:0;box-shadow:none;margin:0;padding:6px 8px;min-height:0}.sfw-grid input:focus{box-shadow:inset 0 0 0 2px #2271b1}.sfw-grid input.sfw-g-h{font-weight:600;background:#f6f7f7}.sfw-g-x{background:#f6f7f7;text-align:center;width:26px}.sfw-g-del{border:0;background:none;color:#a7aaad;cursor:pointer;font-size:16px;line-height:1;padding:4px 6px}.sfw-g-del:hover{color:#b32d2e}.sfw-grid-bar{margin:8px 0 4px}.sfw-fit-ends{display:flex;gap:8px;flex-wrap:wrap}.sfw-fit-ends input{width:110px}.sfw-img-prev img{max-width:220px;height:auto;display:block;margin:0 0 8px;border:1px solid #dcdcde}@media(max-width:782px){.sfw-rs table.form-table th{width:auto}.sfw-rs textarea{max-width:none}}'
		);
	}

	public static function body() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$charts = sfw_get_charts();
		$cats   = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
		$cats   = is_wp_error( $cats ) ? array() : $cats;
		?>
		<div class="sfw-tabbody">
			<?php settings_errors(); ?>
			<?php if ( isset( $_GET['sfw_msg'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
				<div class="notice notice-success is-dismissible"><p><?php echo esc_html( sanitize_text_field( wp_unslash( $_GET['sfw_msg'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification ?></p></div>
			<?php endif; ?>
			<p class="description" style="max-width:820px">
				<?php esc_html_e( 'A size chart adds a "Size guide" button next to the size finder on matching products: a table of measurements, an optional how-to-measure diagram and an optional fit indicator. Create one per category (for example Shirts, Bottoms, Footwear). It also works on products that have no size finder, such as footwear. When a customer uses the size finder, the chart opens with their recommended size highlighted.', 'mode-lagos-size-finder' ); ?>
			</p>
			<form method="post" action="options.php">
				<?php settings_fields( 'sfw_charts' ); ?>
				<div id="sfw-charts">
					<?php foreach ( $charts as $i => $c ) : ?>
						<?php self::render_chart( $i, $c, $cats ); ?>
					<?php endforeach; ?>
				</div>
				<?php if ( ! $charts ) : ?>
					<p><em id="sfw-no-charts"><?php esc_html_e( 'No size charts yet.', 'mode-lagos-size-finder' ); ?></em></p>
				<?php endif; ?>
				<p><button type="button" class="button" id="sfw-add-chart"><?php esc_html_e( 'Add size chart', 'mode-lagos-size-finder' ); ?></button></p>
				<script type="text/template" id="sfw-chart-template">
					<?php self::render_chart( '__i__', sfw_default_chart(), $cats ); ?>
				</script>
				<?php submit_button(); ?>
			</form>
			<hr>
			<h2><?php esc_html_e( 'Starter charts', 'mode-lagos-size-finder' ); ?></h2>
			<p class="description" style="max-width:820px"><?php esc_html_e( 'Adds the nine size charts currently used on the store (short and long sleeve shirts, oversized shirts, joggers, shorts, normal and baggy pants) and ticks their categories by name. Charts you already have are kept. Categories that cannot be found are listed afterwards so you can tick them by hand.', 'mode-lagos-size-finder' ); ?></p>
			<p><a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sfw_seed_charts' ), 'sfw_seed_charts' ) ); ?>"><?php esc_html_e( 'Add the Mode Lagos starter charts', 'mode-lagos-size-finder' ); ?></a></p>
			<p class="description"><?php esc_html_e( 'Shortcodes for manual placement: [size_finder] (finder and size guide) and [size_guide] (size guide only). You can override the chart for a single product in the Size Finder box on the product edit screen.', 'mode-lagos-size-finder' ); ?></p>
		</div>
		<?php
	}

	private static function render_chart( $i, $c, $cats ) {
		$n   = 'sfw_charts[' . $i . ']';
		$img = ! empty( $c['image_id'] ) ? wp_get_attachment_image_url( $c['image_id'], 'medium' ) : '';
		?>
		<details class="sfw-rs sfw-chart" <?php echo is_numeric( $i ) && 0 === (int) $i ? 'open' : ''; ?>>
			<summary><?php echo esc_html( $c['name'] ); ?></summary>
			<input type="hidden" name="<?php echo esc_attr( $n ); ?>[id]" value="<?php echo esc_attr( $c['id'] ); ?>">
			<table class="form-table" role="presentation">
				<tr><th><?php esc_html_e( 'Name (only you see this)', 'mode-lagos-size-finder' ); ?></th>
					<td><input type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[name]" value="<?php echo esc_attr( $c['name'] ); ?>"></td></tr>

				<tr><th><?php esc_html_e( 'Popup title', 'mode-lagos-size-finder' ); ?></th>
					<td><input type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[title]" value="<?php echo esc_attr( $c['title'] ); ?>" placeholder="Cargo Pants Size Guide"></td></tr>

				<tr><th><?php esc_html_e( 'Applies to', 'mode-lagos-size-finder' ); ?></th>
					<td>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[apply_all]" value="1" <?php checked( $c['apply_all'], 1 ); ?>> <?php esc_html_e( 'All products (unless a category chart or product override matches first)', 'mode-lagos-size-finder' ); ?></label>
						<p><strong><?php esc_html_e( 'Categories', 'mode-lagos-size-finder' ); ?></strong></p>
						<div style="max-height:130px;overflow:auto;border:1px solid #dcdcde;padding:6px 10px;max-width:420px">
							<?php foreach ( $cats as $t ) : ?>
								<label style="display:block"><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[categories][]" value="<?php echo esc_attr( $t->term_id ); ?>" <?php checked( in_array( (int) $t->term_id, array_map( 'intval', (array) $c['categories'] ), true ) ); ?>> <?php echo esc_html( $t->name ); ?></label>
							<?php endforeach; ?>
							<?php if ( ! $cats ) : ?><em><?php esc_html_e( 'No product categories yet.', 'mode-lagos-size-finder' ); ?></em><?php endif; ?>
						</div>
					</td></tr>

				<tr><th><?php esc_html_e( 'Size table', 'mode-lagos-size-finder' ); ?></th>
					<td>
						<textarea class="sfw-mono" rows="9" name="<?php echo esc_attr( $n ); ?>[table]" placeholder="Size | Waist | Length | Hem&#10;32 | 32 | 39 | 20"><?php echo esc_textarea( sfw_table_to_text( $c['table'] ) ); ?></textarea>
						<p class="description"><?php esc_html_e( 'One row per line, columns separated by | (or paste straight from Excel or Google Sheets). The first line is the header row. Use any columns you like: for footwear try EU | UK | US | Foot length (cm).', 'mode-lagos-size-finder' ); ?></p>
						<p><label><?php esc_html_e( 'Highlight the row matching the size finder result using column number', 'mode-lagos-size-finder' ); ?>
							<input type="number" min="0" max="12" style="width:70px" name="<?php echo esc_attr( $n ); ?>[match_col]" value="<?php echo esc_attr( $c['match_col'] ); ?>"></label></p>
						<p class="description"><?php esc_html_e( 'The column holding the size the customer picks (for trousers, the waist or size column; for tops, a column with S, M, L, XL). Use 0 to turn highlighting off.', 'mode-lagos-size-finder' ); ?></p>
					</td></tr>

				<tr><th><?php esc_html_e( 'How-to-measure image', 'mode-lagos-size-finder' ); ?></th>
					<td>
						<div class="sfw-img-prev"><?php echo $img ? '<img src="' . esc_url( $img ) . '" alt="">' : ''; ?></div>
						<input type="hidden" class="sfw-img-id" name="<?php echo esc_attr( $n ); ?>[image_id]" value="<?php echo esc_attr( $c['image_id'] ); ?>">
						<button type="button" class="button sfw-pick-img"><?php echo $img ? esc_html__( 'Change image', 'mode-lagos-size-finder' ) : esc_html__( 'Choose image', 'mode-lagos-size-finder' ); ?></button>
						<button type="button" class="button-link-delete sfw-clear-img" <?php echo $img ? '' : 'style="display:none"'; ?>><?php esc_html_e( 'Remove', 'mode-lagos-size-finder' ); ?></button>
					</td></tr>

				<tr><th><?php esc_html_e( 'How-to-measure text', 'mode-lagos-size-finder' ); ?></th>
					<td>
						<textarea rows="6" name="<?php echo esc_attr( $n ); ?>[measure_text]" placeholder="<strong>Waist:</strong> Measure around your natural waistline, just above the navel. Keep the tape snug but not tight."><?php echo esc_textarea( $c['measure_text'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'Optional. Basic formatting (bold, links, lists) is allowed. Shown with the image on a "How to measure" tab.', 'mode-lagos-size-finder' ); ?></p>
					</td></tr>

				<tr><th><?php esc_html_e( 'Fit indicator', 'mode-lagos-size-finder' ); ?></th>
					<td>
						<p><label><?php esc_html_e( 'Label', 'mode-lagos-size-finder' ); ?> <input type="text" name="<?php echo esc_attr( $n ); ?>[fit_label]" value="<?php echo esc_attr( $c['fit_label'] ); ?>" placeholder="Regular Fit"></label>
						<label><?php esc_html_e( 'Position', 'mode-lagos-size-finder' ); ?>
							<select name="<?php echo esc_attr( $n ); ?>[fit_pos]">
								<option value="0"><?php esc_html_e( 'Do not show', 'mode-lagos-size-finder' ); ?></option>
								<?php for ( $k = 1; $k <= 5; $k++ ) : ?>
									<option value="<?php echo esc_attr( $k ); ?>" <?php selected( (int) $c['fit_pos'], $k ); ?>><?php echo esc_html( $k ); ?></option>
								<?php endfor; ?>
							</select></label></p>
						<div class="sfw-fit-ends">
							<?php foreach ( array( 0, 1, 2 ) as $k ) : ?>
								<input type="text" name="<?php echo esc_attr( $n ); ?>[fit_ends][<?php echo esc_attr( $k ); ?>]" value="<?php echo esc_attr( isset( $c['fit_ends'][ $k ] ) ? $c['fit_ends'][ $k ] : '' ); ?>" aria-label="<?php esc_attr_e( 'Scale label', 'mode-lagos-size-finder' ); ?>">
							<?php endforeach; ?>
						</div>
						<p class="description"><?php esc_html_e( 'A five-step scale showing how the garment fits (1 = runs small, 3 = true to size, 5 = runs large). Left, middle and right labels sit under the scale.', 'mode-lagos-size-finder' ); ?></p>
					</td></tr>

				<tr><th><?php esc_html_e( 'Note under the table', 'mode-lagos-size-finder' ); ?></th>
					<td><input type="text" class="large-text" name="<?php echo esc_attr( $n ); ?>[note]" value="<?php echo esc_attr( $c['note'] ); ?>" placeholder="All measurements are in inches. If you are between sizes, size up."></td></tr>
			</table>
			<p><button type="button" class="button-link-delete sfw-remove-chart"><?php esc_html_e( 'Remove this chart', 'mode-lagos-size-finder' ); ?></button></p>
		</details>
		<?php
	}
}
