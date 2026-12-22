<?php
/**
 * Storefront: button placement, shortcode, block, assets, anonymous counters.
 *
 * @package SizeFinderWoo
 */

defined( 'ABSPATH' ) || exit;

class SFW_Frontend {

	/** @var int[] Products already rendered on this request. */
	private static $rendered = array();

	public static function init() {
		$s = sfw_get_settings();

		if ( 'before_form' === $s['position'] ) {
			add_action( 'woocommerce_before_variations_form', array( __CLASS__, 'echo_button' ), 5 );
		} elseif ( 'after_options' === $s['position'] ) {
			add_action( 'woocommerce_after_variations_table', array( __CLASS__, 'echo_button' ), 5 );
		} elseif ( 'before_cart' === $s['position'] ) {
			add_action( 'woocommerce_before_add_to_cart_button', array( __CLASS__, 'echo_button' ), 5 );
		}

		if ( in_array( $s['position'], array( 'before_form', 'after_options' ), true ) ) {
			// Simple products (no variations form) still get the size guide link.
			add_action( 'woocommerce_before_add_to_cart_button', array( __CLASS__, 'echo_button_simple' ), 5 );
		}

		if ( ! empty( $s['badge'] ) ) {
			add_action( 'woocommerce_after_shop_loop_item_title', array( __CLASS__, 'echo_badge' ), 11 );
		}

		add_shortcode( 'size_finder', array( __CLASS__, 'shortcode' ) );
		add_shortcode( 'size_badge', array( __CLASS__, 'shortcode_badge' ) );
		add_shortcode( 'size_guide', array( __CLASS__, 'shortcode_guide' ) );
		add_action( 'init', array( __CLASS__, 'register_block' ) );

		add_action( 'wp_ajax_sfw_track', array( __CLASS__, 'track' ) );
		add_action( 'wp_ajax_nopriv_sfw_track', array( __CLASS__, 'track' ) );
	}

	public static function echo_button() {
		global $product;
		if ( $product instanceof WC_Product ) {
			echo self::render( $product ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}

	/**
	 * Product listing badge. Rendered hidden; the script reveals it only for visitors
	 * who already answered the size questions, so page caching stays safe.
	 */
	public static function echo_badge() {
		global $product;
		echo self::badge_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput
	}

	/** [size_badge] for Elementor loop items and other custom product cards. */
	public static function shortcode_badge( $atts ) {
		$atts    = shortcode_atts( array( 'product_id' => 0 ), $atts, 'size_badge' );
		$product = $atts['product_id'] ? wc_get_product( absint( $atts['product_id'] ) ) : wc_get_product( get_the_ID() );
		return self::badge_html( $product );
	}

	private static function badge_html( $product ) {
		if ( ! $product instanceof WC_Product || ! $product->is_type( 'variable' ) ) {
			return '';
		}
		$pid = $product->get_id();
		$rs  = sfw_resolve_rule_set( $pid );
		if ( ! $rs || '' === $rs['primary_key'] ) {
			return '';
		}
		$key  = 'sfw_b_' . $pid . '_' . $rs['id'] . '_' . md5( wp_json_encode( array( $rs['primary_key'], $rs['secondary_key'], isset( $rs['size_mode'] ) ? $rs['size_mode'] : '' ) ) );
		$data = get_transient( $key );
		if ( ! is_array( $data ) ) {
			$keys = array_filter( array( $rs['primary_key'], isset( $rs['size_mode'] ) && 'letter' === $rs['size_mode'] ? '' : $rs['secondary_key'] ) );
			list( $variations, $labels ) = self::variation_data( $product, $keys );
			$slim = array();
			foreach ( $variations as $v ) {
				$slim[] = array( 'a' => $v['attrs'], 's' => $v['in_stock'] ? 1 : 0 );
			}
			$data = array( 'r' => $rs['id'], 'v' => $slim, 'l' => $labels );
			set_transient( $key, $data, 10 * MINUTE_IN_SECONDS ); // stock changes show within minutes; the product page is always exact.
		}
		self::enqueue( sfw_get_settings() );
		self::badge_rule( $rs );
		return '<span class="sfw-badge" hidden data-sfw-badge="' . esc_attr( wp_json_encode( $data ) ) . '"></span>';
	}

	private static function badge_rule( $rs ) {
		static $seen = array();
		if ( isset( $seen[ $rs['id'] ] ) ) {
			return;
		}
		$seen[ $rs['id'] ] = true;
		wp_add_inline_script( 'sfw-finder', 'window.SFW_RULES=window.SFW_RULES||{};window.SFW_RULES[' . wp_json_encode( $rs['id'] ) . ']=' . wp_json_encode( sfw_rule_for_js( $rs ) ) . ';', 'before' );
	}

	public static function echo_button_simple() {
		global $product;
		if ( $product instanceof WC_Product && ! $product->is_type( 'variable' ) ) {
			echo self::render( $product ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}

	public static function shortcode_guide( $atts ) {
		$atts    = shortcode_atts( array( 'product_id' => 0 ), $atts, 'size_guide' );
		$product = $atts['product_id'] ? wc_get_product( absint( $atts['product_id'] ) ) : wc_get_product( get_the_ID() );
		return $product instanceof WC_Product ? self::render( $product, 'guide' ) : '';
	}

	public static function shortcode( $atts ) {
		$atts    = shortcode_atts( array( 'product_id' => 0 ), $atts, 'size_finder' );
		$product = $atts['product_id'] ? wc_get_product( absint( $atts['product_id'] ) ) : wc_get_product( get_the_ID() );
		if ( ! $product ) {
			global $product;
		}
		return $product instanceof WC_Product ? self::render( $product ) : '';
	}

	public static function register_block() {
		wp_register_script( 'sfw-block', SFW_URL . 'assets/js/block.js', array( 'wp-blocks', 'wp-element', 'wp-i18n' ), SFW_VERSION, true );
		register_block_type(
			'sfw/size-finder',
			array(
				'title'           => 'Mode Lagos Size Finder',
				'editor_script'   => 'sfw-block',
				'attributes'      => array( 'productId' => array( 'type' => 'number', 'default' => 0 ) ),
				'render_callback' => function ( $attrs ) {
					$pid     = ! empty( $attrs['productId'] ) ? absint( $attrs['productId'] ) : get_the_ID();
					$product = wc_get_product( $pid );
					return $product ? self::render( $product ) : '';
				},
			)
		);
	}

	/**
	 * Variations in the shape the engine expects.
	 */
	private static function variation_data( WC_Product_Variable $product, array $keys ) {
		$out    = array();
		$labels = array();
		foreach ( $product->get_children() as $vid ) {
			$v = wc_get_product( $vid );
			if ( ! $v || ! $v->exists() || 'publish' !== $v->get_status() ) {
				continue;
			}
			$attrs = array();
			foreach ( $v->get_variation_attributes( false ) as $name => $value ) {
				$key = preg_replace( '/^attribute_/', '', $name );
				if ( in_array( $key, $keys, true ) && '' !== $value ) {
					$attrs[ $key ] = (string) $value;
					if ( ! isset( $labels[ $key ][ $value ] ) ) {
						$labels[ $key ][ $value ] = $value;
						if ( taxonomy_exists( $key ) ) {
							$term = get_term_by( 'slug', $value, $key );
							if ( $term && ! is_wp_error( $term ) ) {
								$labels[ $key ][ $value ] = $term->name;
							}
						}
					}
				}
			}
			if ( ! $attrs ) {
				continue;
			}
			$out[] = array(
				'id'       => $vid,
				'attrs'    => $attrs,
				'in_stock' => $v->is_purchasable() && $v->is_in_stock(),
			);
		}
		return array( $out, $labels );
	}

	public static function render( WC_Product $product, $only = '' ) {
		$pid = $product->get_id();
		if ( in_array( $pid, self::$rendered, true ) ) {
			return '';
		}
		$rs = null;
		if ( 'guide' !== $only && $product->is_type( 'variable' ) ) {
			$rs = sfw_resolve_rule_set( $pid );
			if ( $rs && '' === $rs['primary_key'] ) {
				$rs = null;
			}
		}
		$chart = sfw_resolve_chart( $pid );
		if ( ! $rs && ! $chart ) {
			return '';
		}
		self::$rendered[] = $pid;

		$s = sfw_get_settings();
		self::enqueue( $s );
		$html = '';

		if ( $rs ) {
			$keys = array_filter( array( $rs['primary_key'], $rs['secondary_key'] ) );
			list( $variations, $labels ) = self::variation_data( $product, $keys );
			$cfg  = array(
				'product'    => $product->get_name(),
				'pid'        => $product->get_id(),
				'rule'       => sfw_rule_for_js( $rs ),
				'variations' => $variations,
				'labels'     => $labels,
			);
			$html .= sprintf(
				'<button type="button" class="sfw-open" aria-haspopup="dialog" data-sfw="%s">%s</button>',
				esc_attr( wp_json_encode( $cfg ) ),
				esc_html( $s['button_label'] )
			);
		}
		if ( $chart ) {
			$html .= sprintf(
				'<button type="button" class="sfw-guide" aria-haspopup="dialog" data-sfw-guide="%s">%s</button>',
				esc_attr( wp_json_encode( sfw_chart_for_js( $chart, $s['texts'] ) ) ),
				esc_html( $s['texts']['guide_btn'] )
			);
		}
		return '<div class="sfw-wrap sfw-align-' . esc_attr( $s['align'] ) . '">' . $html . '</div>';
	}

	private static function enqueue( $s ) {
		static $done = false;
		if ( $done ) {
			return;
		}
		$done = true;

		wp_enqueue_style( 'sfw-finder', SFW_URL . 'assets/css/finder.css', array(), SFW_VERSION );
		// Always output the saved values; in theme/match mode the script overrides them once it can read the theme's own button.
		$vars  = '--sfw-radius:' . (int) $s['radius'] . 'px;';
		$vars .= '--sfw-accent:' . $s['accent'] . ';';
		$vars .= '--sfw-btn-radius:' . (int) $s['button_radius'] . 'px;';
		wp_add_inline_style( 'sfw-finder', ':root{' . esc_html( $vars ) . '}' );

		wp_enqueue_script( 'sfw-engine', SFW_URL . 'assets/js/engine.js', array(), SFW_VERSION, true );
		wp_enqueue_script( 'sfw-finder', SFW_URL . 'assets/js/finder.js', array( 'sfw-engine' ), SFW_VERSION, true );

		$privacy = function_exists( 'get_privacy_policy_url' ) ? get_privacy_policy_url() : '';
		wp_localize_script(
			'sfw-finder',
			'SFW_GLOBAL',
			array(
				'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
				'units'      => $s['units'],
				'accentMode' => $s['accent_mode'],
				'btnRadiusMode' => $s['button_radius_mode'],
				'flow'       => $s['flow'],
				'share'      => ! empty( $s['share'] ),
				'between'    => ! empty( $s['between'] ),
				'analytics'  => (bool) $s['analytics'],
				'texts'      => $s['texts'],
				'svgs'       => sfw_get_illustrations(),
				'privacyUrl' => $privacy ? esc_url_raw( $privacy ) : '',
				'profilesEnabled' => ! empty( $s['profiles'] ),
				'loggedIn'   => is_user_logged_in(),
				'loginUrl'   => function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : wp_login_url(),
				'nonce'      => is_user_logged_in() ? wp_create_nonce( 'sfw_profile' ) : '',
				'profiles'   => is_user_logged_in() && ! empty( $s['profiles'] ) ? SFW_Profiles::for_js( get_current_user_id() ) : array(),
			)
		);
	}

	/**
	 * Anonymous counters. Stores event totals and recommended sizes only.
	 */
	public static function track() {
		$s = sfw_get_settings();
		if ( empty( $s['analytics'] ) ) {
			wp_send_json_success();
		}
		$event = isset( $_POST['event'] ) ? sanitize_key( wp_unslash( $_POST['event'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! in_array( $event, array( 'open', 'complete', 'apply' ), true ) ) {
			wp_send_json_success();
		}
		$stats = get_option( 'sfw_stats', array() );
		$stats = is_array( $stats ) ? $stats : array();
		$stats[ $event ] = isset( $stats[ $event ] ) ? (int) $stats[ $event ] + 1 : 1;

		if ( in_array( $event, array( 'complete', 'apply' ), true ) && ! empty( $_POST['size'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$size = substr( preg_replace( '/[^A-Za-z0-9 x.\-]/', '', wp_unslash( $_POST['size'] ) ), 0, 24 ); // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput
			if ( '' !== $size ) {
				if ( ! isset( $stats['sizes'] ) || ! is_array( $stats['sizes'] ) ) {
					$stats['sizes'] = array();
				}
				$stats['sizes'][ $size ] = isset( $stats['sizes'][ $size ] ) ? (int) $stats['sizes'][ $size ] + 1 : 1;
				if ( 'complete' === $event && ! empty( $_POST['pid'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
					$pid = absint( $_POST['pid'] ); // phpcs:ignore WordPress.Security.NonceVerification
					if ( $pid && 'product' === get_post_type( $pid ) ) {
						if ( ! isset( $stats['products'] ) || ! is_array( $stats['products'] ) ) {
							$stats['products'] = array();
						}
						if ( ! isset( $stats['products'][ $pid ][ $size ] ) ) {
							$stats['products'][ $pid ][ $size ] = array( 'n' => 0, 'oos' => 0 );
						}
						$stats['products'][ $pid ][ $size ]['n']++;
						if ( ! empty( $_POST['oos'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
							$stats['products'][ $pid ][ $size ]['oos']++;
						}
						if ( count( $stats['products'] ) > 400 ) {
							$stats['products'] = array_slice( $stats['products'], -300, null, true );
						}
					}
				}
				if ( count( $stats['sizes'] ) > 300 ) {
					arsort( $stats['sizes'] );
					$stats['sizes'] = array_slice( $stats['sizes'], 0, 200, true );
				}
			}
		}
		update_option( 'sfw_stats', $stats, false );
		wp_send_json_success();
	}
}
