<?php
/**
 * Admin: settings, rule sets, product override, test panel, stats, import/export.
 *
 * @package SizeFinderWoo
 */

defined( 'ABSPATH' ) || exit;

class SFW_Admin {

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'meta_box' ) );
		add_action( 'save_post_product', array( __CLASS__, 'save_meta' ) );
		add_action( 'admin_post_sfw_export', array( __CLASS__, 'export' ) );
		add_action( 'admin_post_sfw_seed_rules', array( __CLASS__, 'seed_rules' ) );
		add_action( 'admin_post_sfw_import', array( __CLASS__, 'import' ) );
		add_action( 'admin_post_sfw_reset_stats', array( __CLASS__, 'reset_stats' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( SFW_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=sfw' ) ) . '">' . esc_html__( 'Settings', 'mode-lagos-size-finder' ) . '</a>' );
		return $links;
	}

	public static function menu() {
		add_submenu_page( 'woocommerce', __( 'Mode Lagos Size Finder', 'mode-lagos-size-finder' ), __( 'Mode Lagos Size Finder', 'mode-lagos-size-finder' ), 'manage_woocommerce', 'sfw', array( __CLASS__, 'page' ) );
	}

	public static function register() {
		register_setting( 'sfw', 'sfw_settings', array( 'sanitize_callback' => 'sfw_sanitize_settings' ) );
		register_setting( 'sfw', 'sfw_rule_sets', array( 'sanitize_callback' => 'sfw_sanitize_rule_sets' ) );
		add_filter(
			'option_page_capability_sfw',
			function () {
				return 'manage_woocommerce';
			}
		);
	}

	public static function seed_rules() {
		if ( ! current_user_can( 'manage_woocommerce' ) || ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'sfw_seed_rules' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'mode-lagos-size-finder' ) );
		}
		$raw  = file_get_contents( SFW_DIR . 'data/mode-lagos-rule-sets.json' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$data = json_decode( (string) $raw, true );
		$miss = array();
		$sets = sfw_get_rule_sets();
		$n    = 0;
		foreach ( isset( $data['rule_sets'] ) ? (array) $data['rule_sets'] : array() as $st ) {
			$st['categories'] = sfw_category_ids_by_name( isset( $st['category_names'] ) ? $st['category_names'] : array(), $miss );
			unset( $st['category_names'] );
			if ( ! empty( $st['letter_chart_name'] ) ) {
				foreach ( sfw_get_charts() as $ch ) {
					if ( strtolower( $ch['name'] ) === strtolower( $st['letter_chart_name'] ) ) {
						$st['letter_chart'] = $ch['id'];
					}
				}
			}
			unset( $st['letter_chart_name'] );
			$st = array_merge( sfw_default_rule_set(), $st );
			$done = false;
			foreach ( $sets as $k => $existing ) {
				if ( $existing['id'] === $st['id'] ) {
					$sets[ $k ] = $st;
					$done       = true;
				}
			}
			if ( ! $done ) {
				$sets[] = $st;
			}
			$n++;
		}
		update_option( 'sfw_rule_sets', sfw_sanitize_rule_sets( $sets ) );
		/* translators: %d: number of rule sets */
		$msg = sprintf( __( 'Starter rule sets added or reset (%d).', 'mode-lagos-size-finder' ), $n );
		if ( $miss ) {
			/* translators: %s: category names */
			$msg .= ' ' . sprintf( __( 'Categories not found (tick them by hand): %s.', 'mode-lagos-size-finder' ), implode( ', ', array_unique( $miss ) ) );
		}
		wp_safe_redirect( add_query_arg( array( 'page' => 'sfw', 'sfw_msg' => rawurlencode( $msg ) ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function tab() {
		$t = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'settings'; // phpcs:ignore WordPress.Security.NonceVerification
		return in_array( $t, array( 'charts', 'fit', 'demand' ), true ) ? $t : 'settings';
	}

	public static function tabs( $active ) {
		$items = array(
			'settings' => __( 'Size Finder', 'mode-lagos-size-finder' ),
			'charts'   => __( 'Size Charts', 'mode-lagos-size-finder' ),
			'fit'      => __( 'Fit Report', 'mode-lagos-size-finder' ),
			'demand'   => __( 'Size Demand', 'mode-lagos-size-finder' ),
		);
		echo '<nav class="nav-tab-wrapper" style="margin:12px 0 16px">';
		foreach ( $items as $key => $label ) {
			$url = admin_url( 'admin.php?page=sfw' . ( 'settings' === $key ? '' : '&tab=' . $key ) );
			echo '<a class="nav-tab' . ( $key === $active ? ' nav-tab-active' : '' ) . '" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
		}
		echo '</nav>';
	}

	public static function assets( $hook ) {
		if ( 'woocommerce_page_sfw' !== $hook ) {
			return;
		}
		if ( 'charts' === self::tab() ) {
			SFW_Charts_Admin::assets();
		}
		if ( 'settings' !== self::tab() ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'sfw-engine', SFW_URL . 'assets/js/engine.js', array(), SFW_VERSION, true );
		wp_enqueue_script( 'sfw-admin', SFW_URL . 'assets/js/admin.js', array( 'sfw-engine', 'wp-color-picker' ), SFW_VERSION, true );
		wp_add_inline_style( 'wp-color-picker', '.sfw-rs{background:#fff;border:1px solid #c3c4c7;border-radius:6px;padding:0 16px 8px;margin:16px 0;max-width:980px}.sfw-rs>summary{cursor:pointer;font-size:15px;font-weight:600;padding:14px 0}.sfw-rs table.form-table th{width:210px}.sfw-rs textarea{width:100%;max-width:380px;font-family:monospace}.sfw-rs td>.description{max-width:640px}.sfw-adj{display:grid;grid-template-columns:90px repeat(3,minmax(0,90px));gap:8px;align-items:end;margin:0 0 10px}.sfw-adj strong{padding-bottom:6px}.sfw-adj label span,.sfw-pair label span{display:block;font-size:12px;color:#50575e;margin-bottom:2px}.sfw-adj input{width:100%}.sfw-pair{display:flex;gap:10px;flex-wrap:wrap}.sfw-pair label{flex:1 1 150px;max-width:240px}.sfw-pair input{width:100%}.sfw-pair.sfw-stack label{max-width:420px;flex-basis:100%}@media(max-width:782px){.sfw-tgrid{grid-template-columns:repeat(2,minmax(0,1fr))}.sfw-import{flex-direction:column;align-items:stretch}.sfw-import .button{width:100%;text-align:center}.sfw-rs table.form-table th{width:auto}.sfw-rs textarea,.sfw-pair label{max-width:none}.sfw-adj{grid-template-columns:repeat(3,minmax(0,1fr))}.sfw-adj strong{grid-column:1/-1;padding:0}}.sfw-test{background:#fff;border:1px solid #c3c4c7;border-radius:6px;padding:16px;max-width:980px}.sfw-test .sfw-out{font-size:16px;margin-top:16px;padding-top:12px;border-top:1px solid #dcdcde}.sfw-tgrid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;max-width:560px}.sfw-tgrid label span{display:block;font-size:12px;color:#50575e;margin-bottom:2px}.sfw-tgrid input,.sfw-tgrid select{width:100%;max-width:none}.sfw-tfull{grid-column:1/-1}.sfw-import{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin-top:8px}.sfw-import p.submit{margin:0;padding:0}table.sfw-stats{max-width:420px}table.sfw-stats th{text-align:left;font-weight:500}table.sfw-stats td{text-align:right}.sfw-texts{max-width:980px}.sfw-texts input{width:100%}.sfw-stats td,.sfw-stats th{padding:4px 12px 4px 0}.sfw-pics{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;max-width:760px;margin-top:10px}.sfw-pic{background:#fff;border:1px solid #dcdcde;border-radius:6px;padding:10px;text-align:center}.sfw-pic strong{display:block;margin-bottom:6px;font-size:12px}.sfw-pic-prev{height:96px;display:flex;align-items:center;justify-content:center;margin-bottom:8px}.sfw-pic-prev svg,.sfw-pic-prev img{max-width:96px;max-height:96px;width:auto;height:auto;color:#1d2327}.sfw-pic .button{margin:2px}@media(max-width:600px){.sfw-pics{grid-template-columns:repeat(2,minmax(0,1fr))}}' );
		wp_localize_script(
			'sfw-admin',
			'SFW_ADMIN',
			array(
				'ruleSets' => array_map( 'sfw_rule_for_js', sfw_get_rule_sets() ),
				'names'    => wp_list_pluck( sfw_get_rule_sets(), 'name', 'id' ),
				'confirm'  => __( 'Remove this rule set?', 'mode-lagos-size-finder' ),
				'choose'   => __( 'Choose picture', 'mode-lagos-size-finder' ),
				'change'   => __( 'Change picture', 'mode-lagos-size-finder' ),
			)
		);
	}

	/* ------------------------------------------------------------------ */
	/* Settings page                                                      */
	/* ------------------------------------------------------------------ */

	public static function page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$tab = self::tab();
		if ( 'settings' !== $tab ) {
			echo '<div class="wrap"><h1>' . esc_html__( 'Mode Lagos Size Finder', 'mode-lagos-size-finder' ) . '</h1>';
			self::tabs( $tab );
			if ( 'charts' === $tab ) {
				SFW_Charts_Admin::body();
			} elseif ( 'demand' === $tab ) {
				SFW_Demand::body();
			} else {
				SFW_Fit::body();
			}
			echo '</div>';
			return;
		}
		$s    = sfw_get_settings();
		$sets = sfw_get_rule_sets();
		$cats = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
		$cats = is_wp_error( $cats ) ? array() : $cats;
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Mode Lagos Size Finder', 'mode-lagos-size-finder' ); ?></h1>
			<?php self::tabs( 'settings' ); ?>
			<?php if ( isset( $_GET['sfw_msg'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
				<div class="notice notice-info is-dismissible"><p><?php echo esc_html( sanitize_text_field( wp_unslash( $_GET['sfw_msg'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification ?></p></div>
			<?php endif; ?>

			<form method="post" action="options.php">
				<?php settings_fields( 'sfw' ); ?>

				<h2><?php esc_html_e( 'General', 'mode-lagos-size-finder' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th><label for="sfw_button_label"><?php esc_html_e( 'Button label', 'mode-lagos-size-finder' ); ?></label></th>
						<td><input type="text" id="sfw_button_label" class="regular-text" name="sfw_settings[button_label]" value="<?php echo esc_attr( $s['button_label'] ); ?>"></td>
					</tr>
					<tr>
						<th><label for="sfw_position"><?php esc_html_e( 'Button position', 'mode-lagos-size-finder' ); ?></label></th>
						<td>
							<select id="sfw_position" name="sfw_settings[position]">
								<option value="before_form" <?php selected( $s['position'], 'before_form' ); ?>><?php esc_html_e( 'Above the size options', 'mode-lagos-size-finder' ); ?></option>
								<option value="after_options" <?php selected( $s['position'], 'after_options' ); ?>><?php esc_html_e( 'Below the size options', 'mode-lagos-size-finder' ); ?></option>
								<option value="before_cart" <?php selected( $s['position'], 'before_cart' ); ?>><?php esc_html_e( 'Next to the Add to cart button', 'mode-lagos-size-finder' ); ?></option>
								<option value="manual" <?php selected( $s['position'], 'manual' ); ?>><?php esc_html_e( 'Manual (shortcode or block only)', 'mode-lagos-size-finder' ); ?></option>
							</select>
							<p class="description"><?php esc_html_e( 'Manual placement: use the shortcode [size_finder] or the "Size Finder" block in your product template.', 'mode-lagos-size-finder' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><label for="sfw_align"><?php esc_html_e( 'Button alignment', 'mode-lagos-size-finder' ); ?></label></th>
						<td>
							<select id="sfw_align" name="sfw_settings[align]">
								<option value="left" <?php selected( $s['align'], 'left' ); ?>><?php esc_html_e( 'Left', 'mode-lagos-size-finder' ); ?></option>
								<option value="center" <?php selected( $s['align'], 'center' ); ?>><?php esc_html_e( 'Centre', 'mode-lagos-size-finder' ); ?></option>
								<option value="right" <?php selected( $s['align'], 'right' ); ?>><?php esc_html_e( 'Right', 'mode-lagos-size-finder' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th><label for="sfw_units"><?php esc_html_e( 'Default units', 'mode-lagos-size-finder' ); ?></label></th>
						<td>
							<select id="sfw_units" name="sfw_settings[units]">
								<option value="imperial" <?php selected( $s['units'], 'imperial' ); ?>><?php esc_html_e( 'ft / in and lbs', 'mode-lagos-size-finder' ); ?></option>
								<option value="metric" <?php selected( $s['units'], 'metric' ); ?>><?php esc_html_e( 'cm and kg', 'mode-lagos-size-finder' ); ?></option>
							</select>
							<p class="description"><?php esc_html_e( 'Shoppers can switch units inside the popup.', 'mode-lagos-size-finder' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><label for="sfw_flow"><?php esc_html_e( 'Question flow', 'mode-lagos-size-finder' ); ?></label></th>
						<td>
							<select id="sfw_flow" name="sfw_settings[flow]">
								<option value="compact" <?php selected( $s['flow'], 'compact' ); ?>><?php esc_html_e( 'Compact: body basics, then one screen for the other questions (fewer taps)', 'mode-lagos-size-finder' ); ?></option>
								<option value="classic" <?php selected( $s['flow'], 'classic' ); ?>><?php esc_html_e( 'One question per screen', 'mode-lagos-size-finder' ); ?></option>
							</select>
							<p class="description"><?php esc_html_e( 'In compact mode Average and Regular fit are pre-selected, so most shoppers only need to tap See my size.', 'mode-lagos-size-finder' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><label for="sfw_accent_mode"><?php esc_html_e( 'Colours', 'mode-lagos-size-finder' ); ?></label></th>
						<td>
							<select id="sfw_accent_mode" name="sfw_settings[accent_mode]">
								<option value="custom" <?php selected( $s['accent_mode'], 'custom' ); ?>><?php esc_html_e( 'Use my brand colour', 'mode-lagos-size-finder' ); ?></option>
								<option value="theme" <?php selected( $s['accent_mode'], 'theme' ); ?>><?php esc_html_e( 'Match my theme (copies the Add to cart button colour)', 'mode-lagos-size-finder' ); ?></option>
							</select>
							<p><input type="text" id="sfw_accent" class="sfw-color" name="sfw_settings[accent]" value="<?php echo esc_attr( $s['accent'] ); ?>"></p>
							<p class="description"><?php esc_html_e( 'The brand colour is used when "Use my brand colour" is selected, and as a fallback if the theme colour cannot be read.', 'mode-lagos-size-finder' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><label for="sfw_button_radius_mode"><?php esc_html_e( 'Button corners', 'mode-lagos-size-finder' ); ?></label></th>
						<td>
							<select id="sfw_button_radius_mode" name="sfw_settings[button_radius_mode]">
								<option value="custom" <?php selected( $s['button_radius_mode'], 'custom' ); ?>><?php esc_html_e( 'Custom radius', 'mode-lagos-size-finder' ); ?></option>
								<option value="match" <?php selected( $s['button_radius_mode'], 'match' ); ?>><?php esc_html_e( 'Match my theme buttons', 'mode-lagos-size-finder' ); ?></option>
							</select>
							<input type="number" min="0" max="60" style="width:80px" name="sfw_settings[button_radius]" value="<?php echo esc_attr( $s['button_radius'] ); ?>" aria-label="<?php esc_attr_e( 'Button corner radius in pixels', 'mode-lagos-size-finder' ); ?>"> px
							<p class="description"><?php esc_html_e( 'Applies to the "What\'s my size?" button and the buttons inside the popup. Use 0 for square, 60 for fully round.', 'mode-lagos-size-finder' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><label for="sfw_radius"><?php esc_html_e( 'Popup corner radius (px)', 'mode-lagos-size-finder' ); ?></label></th>
						<td><input type="number" id="sfw_radius" min="0" max="40" name="sfw_settings[radius]" value="<?php echo esc_attr( $s['radius'] ); ?>"></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Size badge on listings', 'mode-lagos-size-finder' ); ?></th>
						<td>
							<label><input type="checkbox" name="sfw_settings[badge]" value="1" <?php checked( $s['badge'], 1 ); ?>> <?php esc_html_e( 'On shop and category pages, show "Your size: M" (or "Your size is sold out") under each product, for shoppers who have already used the size finder', 'mode-lagos-size-finder' ); ?></label>
							<p class="description"><?php esc_html_e( 'Works with classic WooCommerce product grids. Nothing shows for shoppers who have not answered the size questions. Stock status can lag by a few minutes; the product page is always exact.', 'mode-lagos-size-finder' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Send my size', 'mode-lagos-size-finder' ); ?></th>
						<td>
							<label><input type="checkbox" name="sfw_settings[share]" value="1" <?php checked( $s['share'], 1 ); ?>> <?php esc_html_e( 'On the result screen, let customers send their answers as a link (for gifts or buying for someone else)', 'mode-lagos-size-finder' ); ?></label>
							<p class="description"><?php esc_html_e( 'The link opens the product page with the answers filled in, as a separate "Shared size" profile on the other person\'s device. Nothing is stored on your server.', 'mode-lagos-size-finder' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Between sizes tip', 'mode-lagos-size-finder' ); ?></th>
						<td>
							<label><input type="checkbox" name="sfw_settings[between]" value="1" <?php checked( $s['between'], 1 ); ?>> <?php esc_html_e( 'When the result is close to the edge of a size, add one line naming the closest size and the neighbouring one, with a link to switch', 'mode-lagos-size-finder' ); ?></label>
							<p class="description"><?php esc_html_e( 'The recommended size always stays the closest match. The tip only shows when the next size is in stock.', 'mode-lagos-size-finder' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Anonymous analytics', 'mode-lagos-size-finder' ); ?></th>
						<td>
							<label><input type="checkbox" name="sfw_settings[analytics]" value="1" <?php checked( $s['analytics'], 1 ); ?>> <?php esc_html_e( 'Count popup opens, completions and recommended sizes (no measurements are stored)', 'mode-lagos-size-finder' ); ?></label>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Saved sizes', 'mode-lagos-size-finder' ); ?></th>
						<td>
							<input type="hidden" name="sfw_settings[profiles]" value="0">
							<label><input type="checkbox" name="sfw_settings[profiles]" value="1" <?php checked( $s['profiles'], 1 ); ?>> <?php esc_html_e( 'Let logged-in customers save sizes to their account (Save For Me, Buy For Someone profiles). Shows a Size profiles page in My Account.', 'mode-lagos-size-finder' ); ?></label>
							<p><label><?php esc_html_e( 'Delete saved sizes not updated for', 'mode-lagos-size-finder' ); ?> <input type="number" min="0" max="120" style="width:70px" name="sfw_settings[retention_months]" value="<?php echo esc_attr( $s['retention_months'] ); ?>"> <?php esc_html_e( 'months (0 = keep until the customer removes them)', 'mode-lagos-size-finder' ); ?></label></p>
							<p class="description"><?php esc_html_e( 'Saving always asks for consent. Saved sizes are included in WordPress personal data export and erase tools.', 'mode-lagos-size-finder' ); ?></p>
						</td>
					</tr>
				</table>

				<details class="sfw-texts">
					<summary><strong><?php esc_html_e( 'Option pictures', 'mode-lagos-size-finder' ); ?></strong></summary>
					<p class="description"><?php esc_html_e( 'Replace the built-in drawings shown on the shoulders, stomach and fit steps with your own pictures. Square images with a plain or transparent background work best (about 300 x 300 px). Reset brings back the original drawing.', 'mode-lagos-size-finder' ); ?></p>
					<?php
					$pic_labels = array(
						'shoulders_narrow' => __( 'Shoulders: Narrow', 'mode-lagos-size-finder' ),
						'shoulders_average' => __( 'Shoulders: Average', 'mode-lagos-size-finder' ),
						'shoulders_broad'  => __( 'Shoulders: Broad', 'mode-lagos-size-finder' ),
						'stomach_flat'     => __( 'Stomach: Flat', 'mode-lagos-size-finder' ),
						'stomach_average'  => __( 'Stomach: Average', 'mode-lagos-size-finder' ),
						'stomach_fuller'   => __( 'Stomach: Fuller', 'mode-lagos-size-finder' ),
						'fit_slim'         => __( 'Fit: Slim', 'mode-lagos-size-finder' ),
						'fit_regular'      => __( 'Fit: Regular', 'mode-lagos-size-finder' ),
						'fit_relaxed'      => __( 'Fit: Relaxed', 'mode-lagos-size-finder' ),
					);
					$pic_ids = isset( $s['images'] ) && is_array( $s['images'] ) ? $s['images'] : array();
					?>
					<div class="sfw-pics">
						<?php
						foreach ( $pic_labels as $k => $label ) :
							$pid  = isset( $pic_ids[ $k ] ) ? (int) $pic_ids[ $k ] : 0;
							$purl = $pid ? wp_get_attachment_image_url( $pid, 'medium' ) : '';
							$def  = SFW_DIR . 'assets/svg/' . str_replace( '_', '-', $k ) . '.svg';
							?>
							<div class="sfw-pic">
								<strong><?php echo esc_html( $label ); ?></strong>
								<div class="sfw-pic-prev" data-default="<?php echo esc_attr( file_exists( $def ) ? file_get_contents( $def ) : '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions ?>">
									<?php
									if ( $purl ) {
										echo '<img src="' . esc_url( $purl ) . '" alt="">';
									} elseif ( file_exists( $def ) ) {
										echo file_get_contents( $def ); // phpcs:ignore WordPress.WP.AlternativeFunctions, WordPress.Security.EscapeOutput
									}
									?>
								</div>
								<input type="hidden" class="sfw-pic-id" name="sfw_settings[images][<?php echo esc_attr( $k ); ?>]" value="<?php echo esc_attr( $pid ? $pid : '' ); ?>">
								<button type="button" class="button sfw-pic-pick"><?php echo $pid ? esc_html__( 'Change picture', 'mode-lagos-size-finder' ) : esc_html__( 'Choose picture', 'mode-lagos-size-finder' ); ?></button>
								<button type="button" class="button-link sfw-pic-reset" <?php echo $pid ? '' : 'style="display:none"'; ?>><?php esc_html_e( 'Reset', 'mode-lagos-size-finder' ); ?></button>
							</div>
						<?php endforeach; ?>
					</div>
				</details>

				<details class="sfw-texts">
					<summary><strong><?php esc_html_e( 'Edit all popup text', 'mode-lagos-size-finder' ); ?></strong></summary>
					<table class="form-table" role="presentation">
						<?php foreach ( sfw_default_texts() as $k => $default ) : ?>
							<tr>
								<th><label for="sfw_t_<?php echo esc_attr( $k ); ?>"><?php echo esc_html( ucfirst( str_replace( '_', ' ', $k ) ) ); ?></label></th>
								<td><input type="text" id="sfw_t_<?php echo esc_attr( $k ); ?>" name="sfw_settings[texts][<?php echo esc_attr( $k ); ?>]" value="<?php echo esc_attr( $s['texts'][ $k ] ); ?>"></td>
							</tr>
						<?php endforeach; ?>
					</table>
					<p class="description"><?php esc_html_e( 'Leave a field empty to restore its default. "sold_out" keeps the %1$s placeholder, which becomes the ideal size.', 'mode-lagos-size-finder' ); ?></p>
				</details>

				<h2><?php esc_html_e( 'Rule sets', 'mode-lagos-size-finder' ); ?></h2>
				<p class="description" style="max-width:820px">
					<?php esc_html_e( 'A rule set turns a shopper\'s answers into a size. Create one per garment type (for example Trousers, Tops). A shopper\'s height and weight give a base size from the bands below, then age, stomach, shoulders and fit preference add or subtract inches. The result is matched to the sizes the product actually has, preferring those in stock.', 'mode-lagos-size-finder' ); ?>
				</p>

				<div id="sfw-rulesets">
					<?php foreach ( $sets as $i => $rs ) : ?>
						<?php self::render_rule_set( $i, $rs, $cats ); ?>
					<?php endforeach; ?>
				</div>
				<p><button type="button" class="button" id="sfw-add-rs"><?php esc_html_e( 'Add rule set', 'mode-lagos-size-finder' ); ?></button></p>
				<div class="sfw-test" style="margin-top:16px">
					<strong><?php esc_html_e( 'Mode Lagos starter rule sets', 'mode-lagos-size-finder' ); ?></strong>
					<p class="description" style="max-width:720px"><?php esc_html_e( 'Pre-fills letter-size rule sets for pants, joggers, shorts and shirts. Pants, joggers and shorts read their letter sizes straight from the size charts (add the starter charts first), so the sizes are edited in one place; shirts use a manual box. Categories are ticked by name. Assumes the size attribute is called pa_size: change it in each rule set if yours differs. Running it again restores these four to their starter values; your other rule sets are not touched. Save any unsaved changes first.', 'mode-lagos-size-finder' ); ?></p>
					<a class="button" onclick="return confirm('<?php echo esc_js( __( 'Add or reset the Mode Lagos starter rule sets? Any edits to those four will be replaced.', 'mode-lagos-size-finder' ) ); ?>')" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sfw_seed_rules' ), 'sfw_seed_rules' ) ); ?>"><?php esc_html_e( 'Add or reset starter rule sets', 'mode-lagos-size-finder' ); ?></a>
				</div>

				<script type="text/template" id="sfw-rs-template">
					<?php self::render_rule_set( '__i__', array_merge( sfw_default_rule_set(), array( 'id' => '', 'name' => 'New rule set', 'apply_all' => 0 ) ), $cats ); ?>
				</script>

				<?php submit_button(); ?>
			</form>

			<hr>
			<h2><?php esc_html_e( 'Test panel', 'mode-lagos-size-finder' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Try answers against your saved rule sets. Save your changes first.', 'mode-lagos-size-finder' ); ?></p>
			<?php self::render_test_panel(); ?>

			<hr>
			<h2><?php esc_html_e( 'Import / export', 'mode-lagos-size-finder' ); ?></h2>
			<p>
				<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sfw_export' ), 'sfw_export' ) ); ?>"><?php esc_html_e( 'Export rule sets and size charts (JSON)', 'mode-lagos-size-finder' ); ?></a>
			</p>
			<form class="sfw-import" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
				<input type="hidden" name="action" value="sfw_import">
				<?php wp_nonce_field( 'sfw_import' ); ?>
				<input type="file" name="sfw_file" accept=".json,application/json" required>
				<?php submit_button( __( 'Import and replace', 'mode-lagos-size-finder' ), 'secondary', 'submit', false ); ?>
			</form>

			<?php if ( ! empty( $s['analytics'] ) ) : ?>
				<hr>
				<h2><?php esc_html_e( 'Analytics', 'mode-lagos-size-finder' ); ?></h2>
				<?php self::render_stats(); ?>
			<?php endif; ?>
		</div>
		<?php
	}

	private static function render_rule_set( $i, $rs, $cats ) {
		$n = 'sfw_rule_sets[' . $i . ']';
		?>
		<details class="sfw-rs" <?php echo is_numeric( $i ) && 0 === (int) $i ? 'open' : ''; ?>>
			<summary><?php echo esc_html( $rs['name'] ); ?></summary>
			<input type="hidden" name="<?php echo esc_attr( $n ); ?>[id]" value="<?php echo esc_attr( $rs['id'] ); ?>">
			<table class="form-table" role="presentation">
				<tr><th><?php esc_html_e( 'Name', 'mode-lagos-size-finder' ); ?></th>
					<td><input type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[name]" value="<?php echo esc_attr( $rs['name'] ); ?>"></td></tr>

				<tr><th><?php esc_html_e( 'Applies to', 'mode-lagos-size-finder' ); ?></th>
					<td>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[apply_all]" value="1" <?php checked( $rs['apply_all'], 1 ); ?>> <?php esc_html_e( 'All variable products (unless a category rule set or product override matches first)', 'mode-lagos-size-finder' ); ?></label>
						<p><strong><?php esc_html_e( 'Categories', 'mode-lagos-size-finder' ); ?></strong></p>
						<div style="max-height:130px;overflow:auto;border:1px solid #dcdcde;padding:6px 10px;max-width:420px">
							<?php foreach ( $cats as $c ) : ?>
								<label style="display:block"><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[categories][]" value="<?php echo esc_attr( $c->term_id ); ?>" <?php checked( in_array( (int) $c->term_id, array_map( 'intval', (array) $rs['categories'] ), true ) ); ?>> <?php echo esc_html( $c->name ); ?></label>
							<?php endforeach; ?>
							<?php if ( ! $cats ) : ?><em><?php esc_html_e( 'No product categories yet.', 'mode-lagos-size-finder' ); ?></em><?php endif; ?>
						</div>
						<p class="description"><?php esc_html_e( 'You can also override per product in the "Size Finder" box on the product edit screen.', 'mode-lagos-size-finder' ); ?></p>
					</td></tr>

				<tr><th><?php esc_html_e( 'Main size attribute', 'mode-lagos-size-finder' ); ?></th>
					<td>
						<div class="sfw-pair"><label><span>Attribute key</span><input type="text" name="<?php echo esc_attr( $n ); ?>[primary_key]" value="<?php echo esc_attr( $rs['primary_key'] ); ?>" placeholder="pa_waist"></label>
						<label><span>Display label</span><input type="text" name="<?php echo esc_attr( $n ); ?>[primary_label]" value="<?php echo esc_attr( $rs['primary_label'] ); ?>" placeholder="Waist"></label></div>
						<p class="description"><?php esc_html_e( 'Attribute key, then display label. Global attributes look like pa_waist; custom attributes use their name in lowercase, such as waist.', 'mode-lagos-size-finder' ); ?></p>
					</td></tr>

				<tr><th><?php esc_html_e( 'Second attribute (optional)', 'mode-lagos-size-finder' ); ?></th>
					<td>
						<div class="sfw-pair"><label><span>Attribute key</span><input type="text" name="<?php echo esc_attr( $n ); ?>[secondary_key]" value="<?php echo esc_attr( $rs['secondary_key'] ); ?>" placeholder="pa_length"></label>
						<label><span>Display label</span><input type="text" name="<?php echo esc_attr( $n ); ?>[secondary_label]" value="<?php echo esc_attr( $rs['secondary_label'] ); ?>" placeholder="Length"></label></div>
						<p class="description"><?php esc_html_e( 'Leave empty for products with a single size attribute.', 'mode-lagos-size-finder' ); ?></p>
					</td></tr>

				<tr><th><?php esc_html_e( 'Size options on the product', 'mode-lagos-size-finder' ); ?></th>
					<td>
						<select name="<?php echo esc_attr( $n ); ?>[size_mode]">
							<option value="numeric" <?php selected( isset( $rs['size_mode'] ) ? $rs['size_mode'] : 'numeric', 'numeric' ); ?>><?php esc_html_e( 'Numbers (32, 34, 36...)', 'mode-lagos-size-finder' ); ?></option>
							<option value="letter" <?php selected( isset( $rs['size_mode'] ) ? $rs['size_mode'] : 'numeric', 'letter' ); ?>><?php esc_html_e( 'Letters (S, M, L, XL...)', 'mode-lagos-size-finder' ); ?></option>
						</select>
						<p class="description"><?php esc_html_e( 'Choose Letters when the product\'s size attribute is S, M, L, XL (for shirts, shorts, joggers). The calculated size is turned into a letter using the Letter sizes box below, then matched to the product\'s options, preferring those in stock. The second attribute and "Sizes you offer" are ignored in this mode.', 'mode-lagos-size-finder' ); ?></p>
					</td></tr>

				<tr><th><?php esc_html_e( 'How the size is estimated', 'mode-lagos-size-finder' ); ?></th>
					<td>
						<select name="<?php echo esc_attr( $n ); ?>[estimate]">
							<option value="waist" <?php selected( isset( $rs['estimate'] ) ? $rs['estimate'] : 'waist', 'waist' ); ?>><?php esc_html_e( 'Waist-equivalent from the base size bands (trousers, shorts)', 'mode-lagos-size-finder' ); ?></option>
							<option value="chest" <?php selected( isset( $rs['estimate'] ) ? $rs['estimate'] : 'waist', 'chest' ); ?>><?php esc_html_e( 'Garment chest in inches (shirts, tops)', 'mode-lagos-size-finder' ); ?></option>
							<option value="foot" <?php selected( isset( $rs['estimate'] ) ? $rs['estimate'] : 'waist', 'foot' ); ?>><?php esc_html_e( 'Foot length in cm (footwear)', 'mode-lagos-size-finder' ); ?></option>
						</select>
						<?php $ch = isset( $rs['chest'] ) ? $rs['chest'] : array( 'base' => 19, 'bmi' => 0.8, 'height' => 0.1, 'ease' => 4 ); ?>
						<div class="sfw-pair" style="margin-top:8px">
							<label><span><?php esc_html_e( 'Body chest at BMI 0 (in)', 'mode-lagos-size-finder' ); ?></span><input type="number" step="0.1" name="<?php echo esc_attr( $n ); ?>[chest][base]" value="<?php echo esc_attr( $ch['base'] ); ?>"></label>
							<label><span><?php esc_html_e( 'Inches per BMI point', 'mode-lagos-size-finder' ); ?></span><input type="number" step="0.05" name="<?php echo esc_attr( $n ); ?>[chest][bmi]" value="<?php echo esc_attr( $ch['bmi'] ); ?>"></label>
							<label><span><?php esc_html_e( 'Inches per cm of height over 173', 'mode-lagos-size-finder' ); ?></span><input type="number" step="0.01" name="<?php echo esc_attr( $n ); ?>[chest][height]" value="<?php echo esc_attr( $ch['height'] ); ?>"></label>
							<label><span><?php esc_html_e( 'Ease: shirt chest minus body chest (in)', 'mode-lagos-size-finder' ); ?></span><input type="number" step="0.5" name="<?php echo esc_attr( $n ); ?>[chest][ease]" value="<?php echo esc_attr( $ch['ease'] ); ?>"></label>
						</div>
						<?php $ft = isset( $rs['foot'] ) ? $rs['foot'] : array( 'ease' => 0.5 ); ?>
						<div class="sfw-pair" style="margin-top:8px">
							<label><span><?php esc_html_e( 'Footwear: room added to foot length (cm)', 'mode-lagos-size-finder' ); ?></span><input type="number" step="0.1" name="<?php echo esc_attr( $n ); ?>[foot][ease]" value="<?php echo esc_attr( $ft['ease'] ); ?>"></label>
						</div>
						<p class="description"><?php esc_html_e( 'Footwear mode asks one question, foot length in cm, adds the room above and compares it with the foot length column of a size chart (choose that chart and column under Letter sizes; the chart sizes such as 40, 41, 42 become the options). Customers see a short how-to-measure note. The other answers and adjustments are not used.', 'mode-lagos-size-finder' ); ?></p>
						<p class="description"><?php esc_html_e( 'Chest mode estimates the body chest from height and weight (base + inches per BMI point + height adjustment), adds the ease, then the adjustments below (stomach, shoulders, fit, age) in inches. It is compared with the chest column of a size chart: choose that chart and its Chest column under Letter sizes. The defaults are a starting point from typical adult male proportions; check them against real customers. The base size bands are not used in this mode.', 'mode-lagos-size-finder' ); ?></p>
					</td></tr>

				<tr><th><?php esc_html_e( 'Ask about shoulders', 'mode-lagos-size-finder' ); ?></th>
					<td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[ask_shoulders]" value="1" <?php checked( $rs['ask_shoulders'], 1 ); ?>> <?php esc_html_e( 'Include the shoulder question (use for tops; leave off for trousers)', 'mode-lagos-size-finder' ); ?></label></td></tr>

				<tr><th><?php esc_html_e( 'Base size bands', 'mode-lagos-size-finder' ); ?></th>
					<td>
						<textarea rows="8" name="<?php echo esc_attr( $n ); ?>[bands]"><?php echo esc_textarea( sfw_pairs_to_text( $rs['bands'] ) ); ?></textarea>
						<p class="description"><?php esc_html_e( 'One band per line as "BMI limit, size". A shopper whose BMI is below the limit gets that size. The last line catches everyone above it (use a large limit such as 999). BMI = weight in kg divided by height in metres squared.', 'mode-lagos-size-finder' ); ?></p>
					</td></tr>

				<tr><th><?php esc_html_e( 'Age adjustments', 'mode-lagos-size-finder' ); ?></th>
					<td>
						<textarea rows="3" name="<?php echo esc_attr( $n ); ?>[age_rules]"><?php echo esc_textarea( sfw_pairs_to_text( $rs['age_rules'] ) ); ?></textarea>
						<p class="description"><?php esc_html_e( 'One per line as "minimum age, size adjustment". Example: 45,1 adds 1 to the size from age 45. The highest matching line applies.', 'mode-lagos-size-finder' ); ?></p>
					</td></tr>

				<tr><th><?php esc_html_e( 'Adjustments to the main size', 'mode-lagos-size-finder' ); ?></th>
					<td>
						<?php foreach ( array( 'stomach' => array( __( 'Stomach', 'mode-lagos-size-finder' ), array( 'flat', 'average', 'fuller' ) ), 'shoulders' => array( __( 'Shoulders', 'mode-lagos-size-finder' ), array( 'narrow', 'average', 'broad' ) ), 'fit' => array( __( 'Fit', 'mode-lagos-size-finder' ), array( 'slim', 'regular', 'relaxed' ) ) ) as $group => $def ) : ?>
							<div class="sfw-adj">
								<strong><?php echo esc_html( $def[0] ); ?></strong>
								<?php foreach ( $def[1] as $o ) : ?>
									<label><span><?php echo esc_html( ucfirst( $o ) ); ?></span>
										<input type="number" step="0.5" name="<?php echo esc_attr( $n . '[' . $group . '][' . $o . ']' ); ?>" value="<?php echo esc_attr( $rs[ $group ][ $o ] ); ?>"></label>
								<?php endforeach; ?>
							</div>
						<?php endforeach; ?>
						<p class="description"><?php esc_html_e( 'Added to the base size (for example Stomach: fuller = 2 adds 2 inches to the waist). Shoulder values only apply when the shoulder question is on.', 'mode-lagos-size-finder' ); ?></p>
					</td></tr>

				<tr><th><?php esc_html_e( 'Length as % of height', 'mode-lagos-size-finder' ); ?></th>
					<td>
						<input type="number" step="0.1" min="0" max="100" name="<?php echo esc_attr( $n ); ?>[length_pct]" value="<?php echo esc_attr( $rs['length_pct'] ); ?>">
						<p class="description"><?php esc_html_e( 'Estimates the second attribute from height. 58.8 gives a 40 inch length for someone 5 ft 8 in tall. Set 0 to ignore the second attribute.', 'mode-lagos-size-finder' ); ?></p>
					</td></tr>

				<tr><th><?php esc_html_e( 'Sizes you offer (for testing)', 'mode-lagos-size-finder' ); ?></th>
					<td>
						<div class="sfw-pair sfw-stack"><label><span><?php echo esc_html( $rs['primary_label'] ? $rs['primary_label'] : 'Main size' ); ?> sizes</span><input type="text" name="<?php echo esc_attr( $n ); ?>[primary_sizes]" value="<?php echo esc_attr( sfw_list_to_text( $rs['primary_sizes'] ) ); ?>" placeholder="32, 34, 36"></label>
						<label><span><?php echo esc_html( $rs['secondary_label'] ? $rs['secondary_label'] : 'Second attribute' ); ?> sizes</span><input type="text" name="<?php echo esc_attr( $n ); ?>[secondary_sizes]" value="<?php echo esc_attr( sfw_list_to_text( $rs['secondary_sizes'] ) ); ?>" placeholder="40, 42, 44"></label></div>
						<p class="description"><?php esc_html_e( 'Used by the test panel below, and as a fallback if a product\'s variations cannot be read. The storefront normally uses each product\'s real variations and stock.', 'mode-lagos-size-finder' ); ?></p>
					</td></tr>
				<tr><th><?php esc_html_e( 'Letter sizes (S, M, L, XL...)', 'mode-lagos-size-finder' ); ?></th>
					<td>
						<p>
							<label><?php esc_html_e( 'Take them from size chart', 'mode-lagos-size-finder' ); ?>
							<select name="<?php echo esc_attr( $n ); ?>[letter_chart]">
								<option value=""><?php esc_html_e( 'None (use the box below)', 'mode-lagos-size-finder' ); ?></option>
								<?php foreach ( sfw_get_charts() as $ch ) : ?>
									<option value="<?php echo esc_attr( $ch['id'] ); ?>" <?php selected( isset( $rs['letter_chart'] ) ? $rs['letter_chart'] : '', $ch['id'] ); ?>><?php echo esc_html( $ch['name'] ); ?></option>
								<?php endforeach; ?>
							</select></label>
							<label><?php esc_html_e( 'using column number', 'mode-lagos-size-finder' ); ?> <input type="number" min="0" max="12" style="width:70px" name="<?php echo esc_attr( $n ); ?>[letter_col]" value="<?php echo esc_attr( isset( $rs['letter_col'] ) ? $rs['letter_col'] : 0 ); ?>"></label>
						</p>
						<p><label><?php esc_html_e( 'Allow a size to run this much small', 'mode-lagos-size-finder' ); ?> <input type="number" min="0" max="5" step="0.25" style="width:70px" name="<?php echo esc_attr( $n ); ?>[letter_tol]" value="<?php echo esc_attr( isset( $rs['letter_tol'] ) ? $rs['letter_tol'] : 0 ); ?>"> <?php esc_html_e( 'inches (0.5 stops a tiny difference pushing someone up a size)', 'mode-lagos-size-finder' ); ?></label></p>
						<p class="description"><?php esc_html_e( 'Edit your sizes once, in the chart. Pick the column that measures the same thing as the size finder (the Waist column for pants, joggers and shorts); ranges such as 32 - 36 use their middle. The size names come from the chart\'s highlight column. Not suitable for shirts, whose charts list chest rather than waist: use the box below for those.', 'mode-lagos-size-finder' ); ?></p>
						<?php
						if ( ! empty( $rs['letter_chart'] ) && ! empty( $rs['letter_col'] ) ) :
							$eff = sfw_effective_letters( $rs );
							$man = isset( $rs['letter_map'] ) ? $rs['letter_map'] : array();
							if ( $eff !== $man ) :
								?>
								<p><strong><?php esc_html_e( 'In use from the chart:', 'mode-lagos-size-finder' ); ?></strong> <code><?php echo esc_html( str_replace( "\n", '  ', sfw_letters_to_text( $eff ) ) ); ?></code></p>
							<?php else : ?>
								<p class="description" style="color:#b32d2e"><?php esc_html_e( 'The chart or column could not be read, so the box below is being used.', 'mode-lagos-size-finder' ); ?></p>
								<?php
							endif;
						endif;
						?>
						<textarea rows="8" name="<?php echo esc_attr( $n ); ?>[letter_map]" placeholder="<?php echo esc_attr( "32,S,Small\n34,M,Medium\n36,L,Large\n38,XL,Extra Large\n40,2XL,2XL\n999,3XL,3XL" ); ?>"><?php echo esc_textarea( sfw_letters_to_text( isset( $rs['letter_map'] ) ? $rs['letter_map'] : array() ) ); ?></textarea>
						<p class="description"><?php esc_html_e( 'One per line as "main size up to, short label, full name". Example: 34,M,Medium means a main size up to 34 shows as Medium (M). The last line catches larger sizes (use a big number such as 999). Used when no chart is chosen above. Leave empty to show only the numeric size.', 'mode-lagos-size-finder' ); ?></p>
					</td></tr>
			</table>
			<p><button type="button" class="button-link-delete sfw-remove-rs"><?php esc_html_e( 'Remove this rule set', 'mode-lagos-size-finder' ); ?></button></p>
		</details>
		<?php
	}

	private static function render_test_panel() {
		$sets = sfw_get_rule_sets();
		if ( ! $sets ) {
			echo '<p><em>' . esc_html__( 'No rule sets saved yet.', 'mode-lagos-size-finder' ) . '</em></p>';
			return;
		}
		?>
		<div class="sfw-test" id="sfw-test">
			<div class="sfw-tgrid">
				<label class="sfw-tfull"><span><?php esc_html_e( 'Rule set', 'mode-lagos-size-finder' ); ?></span>
					<select id="sfw-t-rs"><?php foreach ( $sets as $rs ) : ?><option value="<?php echo esc_attr( $rs['id'] ); ?>"><?php echo esc_html( $rs['name'] ); ?></option><?php endforeach; ?></select></label>
				<label><span><?php esc_html_e( 'Height (cm)', 'mode-lagos-size-finder' ); ?></span><input type="number" id="sfw-t-h" value="173"></label>
				<label><span><?php esc_html_e( 'Weight (kg)', 'mode-lagos-size-finder' ); ?></span><input type="number" id="sfw-t-w" value="73"></label>
				<label><span><?php esc_html_e( 'Age', 'mode-lagos-size-finder' ); ?></span><input type="number" id="sfw-t-a" value="30"></label>
				<label><span><?php esc_html_e( 'Foot length (cm, footwear)', 'mode-lagos-size-finder' ); ?></span><input type="number" step="0.1" id="sfw-t-ft" value="26"></label>
				<label><span><?php esc_html_e( 'Shoulders', 'mode-lagos-size-finder' ); ?></span><select id="sfw-t-s"><option value="narrow">Narrow</option><option value="average" selected>Average</option><option value="broad">Broad</option></select></label>
				<label><span><?php esc_html_e( 'Stomach', 'mode-lagos-size-finder' ); ?></span><select id="sfw-t-b"><option value="flat">Flat</option><option value="average" selected>Average</option><option value="fuller">Fuller</option></select></label>
				<label><span><?php esc_html_e( 'Fit', 'mode-lagos-size-finder' ); ?></span><select id="sfw-t-f"><option value="slim">Slim</option><option value="regular" selected>Regular</option><option value="relaxed">Relaxed</option></select></label>
			</div>
			<div class="sfw-out" id="sfw-t-out" aria-live="polite"></div>
		</div>
		<?php
	}

	private static function render_stats() {
		$stats = get_option( 'sfw_stats', array() );
		$stats = is_array( $stats ) ? $stats : array();
		$open  = isset( $stats['open'] ) ? (int) $stats['open'] : 0;
		$done  = isset( $stats['complete'] ) ? (int) $stats['complete'] : 0;
		$apply = isset( $stats['apply'] ) ? (int) $stats['apply'] : 0;
		?>
		<table class="sfw-stats widefat striped">
			<tr><th><?php esc_html_e( 'Popup opens', 'mode-lagos-size-finder' ); ?></th><td><?php echo esc_html( $open ); ?></td></tr>
			<tr><th><?php esc_html_e( 'Completed (saw a result)', 'mode-lagos-size-finder' ); ?></th><td><?php echo esc_html( $done ); ?><?php echo $open ? ' (' . esc_html( round( $done / $open * 100 ) ) . '%)' : ''; ?></td></tr>
			<tr><th><?php esc_html_e( 'Applied size to product', 'mode-lagos-size-finder' ); ?></th><td><?php echo esc_html( $apply ); ?></td></tr>
		</table>
		<?php
		if ( ! empty( $stats['sizes'] ) ) {
			arsort( $stats['sizes'] );
			echo '<h3>' . esc_html__( 'Most recommended sizes', 'mode-lagos-size-finder' ) . '</h3><table class="sfw-stats">';
			foreach ( array_slice( $stats['sizes'], 0, 10, true ) as $size => $count ) {
				echo '<tr><td>' . esc_html( $size ) . '</td><td>' . esc_html( $count ) . '</td></tr>';
			}
			echo '</table>';
		}
		echo '<p><a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sfw_reset_stats' ), 'sfw_reset_stats' ) ) . '">' . esc_html__( 'Reset counters', 'mode-lagos-size-finder' ) . '</a></p>';
	}

	/* ------------------------------------------------------------------ */
	/* Product override                                                   */
	/* ------------------------------------------------------------------ */

	public static function meta_box() {
		add_meta_box( 'sfw_product', __( 'Size Finder', 'mode-lagos-size-finder' ), array( __CLASS__, 'render_meta_box' ), 'product', 'side' );
	}

	public static function render_meta_box( $post ) {
		$val = get_post_meta( $post->ID, '_sfw_rule_set', true );
		wp_nonce_field( 'sfw_product', 'sfw_product_nonce' );
		echo '<p><select name="sfw_rule_set" style="width:100%">';
		echo '<option value="">' . esc_html__( 'Automatic (by category)', 'mode-lagos-size-finder' ) . '</option>';
		echo '<option value="none"' . selected( $val, 'none', false ) . '>' . esc_html__( 'Do not show on this product', 'mode-lagos-size-finder' ) . '</option>';
		foreach ( sfw_get_rule_sets() as $rs ) {
			echo '<option value="' . esc_attr( $rs['id'] ) . '"' . selected( $val, $rs['id'], false ) . '>' . esc_html( $rs['name'] ) . '</option>';
		}
		echo '</select></p>';

		$cval = get_post_meta( $post->ID, '_sfw_chart', true );
		echo '<p><strong>' . esc_html__( 'Size chart', 'mode-lagos-size-finder' ) . '</strong><br><select name="sfw_chart" style="width:100%">';
		echo '<option value="">' . esc_html__( 'Automatic (by category)', 'mode-lagos-size-finder' ) . '</option>';
		echo '<option value="none"' . selected( $cval, 'none', false ) . '>' . esc_html__( 'Do not show on this product', 'mode-lagos-size-finder' ) . '</option>';
		foreach ( sfw_get_charts() as $c ) {
			echo '<option value="' . esc_attr( $c['id'] ) . '"' . selected( $cval, $c['id'], false ) . '>' . esc_html( $c['name'] ) . '</option>';
		}
		echo '</select></p>';
	}

	public static function save_meta( $post_id ) {
		if ( ! isset( $_POST['sfw_product_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sfw_product_nonce'] ) ), 'sfw_product' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$val = isset( $_POST['sfw_rule_set'] ) ? sanitize_key( wp_unslash( $_POST['sfw_rule_set'] ) ) : '';
		if ( '' === $val ) {
			delete_post_meta( $post_id, '_sfw_rule_set' );
		} else {
			update_post_meta( $post_id, '_sfw_rule_set', $val );
		}
		$cval = isset( $_POST['sfw_chart'] ) ? sanitize_key( wp_unslash( $_POST['sfw_chart'] ) ) : '';
		if ( '' === $cval ) {
			delete_post_meta( $post_id, '_sfw_chart' );
		} else {
			update_post_meta( $post_id, '_sfw_chart', $cval );
		}
	}

	/* ------------------------------------------------------------------ */
	/* Import / export / reset                                            */
	/* ------------------------------------------------------------------ */

	public static function export() {
		if ( ! current_user_can( 'manage_woocommerce' ) || ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'sfw_export' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'mode-lagos-size-finder' ) );
		}
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="size-finder-export.json"' );
		echo wp_json_encode( array( 'version' => 2, 'rule_sets' => sfw_get_rule_sets(), 'charts' => sfw_get_charts() ), JSON_PRETTY_PRINT );
		exit;
	}

	public static function import() {
		if ( ! current_user_can( 'manage_woocommerce' ) || ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'sfw_import' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'mode-lagos-size-finder' ) );
		}
		$msg = __( 'Import failed: please upload a JSON file exported from Size Finder.', 'mode-lagos-size-finder' );
		if ( ! empty( $_FILES['sfw_file']['tmp_name'] ) && is_uploaded_file( $_FILES['sfw_file']['tmp_name'] ) && $_FILES['sfw_file']['size'] < 1048576 ) { // phpcs:ignore
			$raw  = file_get_contents( $_FILES['sfw_file']['tmp_name'] ); // phpcs:ignore
			$data = json_decode( (string) $raw, true );
			if ( is_array( $data ) ) {
				$parts = array();
				if ( ! empty( $data['rule_sets'] ) && is_array( $data['rule_sets'] ) ) {
					$clean = sfw_sanitize_rule_sets( $data['rule_sets'] );
					if ( $clean ) {
						update_option( 'sfw_rule_sets', $clean );
						/* translators: %d: number of rule sets */
						$parts[] = sprintf( __( '%d rule set(s)', 'mode-lagos-size-finder' ), count( $clean ) );
					}
				}
				if ( ! empty( $data['charts'] ) && is_array( $data['charts'] ) ) {
					$clean = sfw_sanitize_charts( $data['charts'] );
					if ( $clean ) {
						update_option( 'sfw_charts', $clean );
						/* translators: %d: number of charts */
						$parts[] = sprintf( __( '%d size chart(s)', 'mode-lagos-size-finder' ), count( $clean ) );
					}
				}
				if ( $parts ) {
					/* translators: %s: list of imported items */
					$msg = sprintf( __( 'Imported %s.', 'mode-lagos-size-finder' ), implode( ', ', $parts ) );
				}
			}
		}
		wp_safe_redirect( add_query_arg( array( 'page' => 'sfw', 'sfw_msg' => rawurlencode( $msg ) ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function reset_stats() {
		if ( ! current_user_can( 'manage_woocommerce' ) || ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'sfw_reset_stats' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'mode-lagos-size-finder' ) );
		}
		delete_option( 'sfw_stats' );
		wp_safe_redirect( add_query_arg( array( 'page' => 'sfw', 'sfw_msg' => rawurlencode( __( 'Counters reset.', 'mode-lagos-size-finder' ) ) ), admin_url( 'admin.php' ) ) );
		exit;
	}
}
