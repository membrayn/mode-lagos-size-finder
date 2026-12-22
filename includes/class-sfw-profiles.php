<?php
/**
 * Saved size profiles on a customer account (Phase 2).
 *
 * Stored in user meta. Requires explicit consent when saving, can be deleted by
 * the customer, exported/erased through WordPress privacy tools, and expires
 * after the retention period set in the plugin settings.
 *
 * @package ModeLagosSizeFinder
 */

defined( 'ABSPATH' ) || exit;

class SFW_Profiles {

	const META     = '_sfw_profiles';
	const MAX      = 10;
	const ENDPOINT = 'size-profiles';

	public static function init() {
		add_action( 'wp_ajax_sfw_profile_save', array( __CLASS__, 'ajax_save' ) );
		add_action( 'wp_ajax_sfw_profile_delete', array( __CLASS__, 'ajax_delete' ) );
		add_action( 'admin_post_sfw_account_delete', array( __CLASS__, 'account_delete' ) );

		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ) );

		add_action( 'init', array( __CLASS__, 'register_endpoint' ) );
		add_filter( 'woocommerce_account_menu_items', array( __CLASS__, 'menu_item' ) );
		add_action( 'woocommerce_account_' . self::ENDPOINT . '_endpoint', array( __CLASS__, 'account_content' ) );
		add_filter( 'woocommerce_endpoint_' . self::ENDPOINT . '_title', array( __CLASS__, 'endpoint_title' ) );

		add_action( 'sfw_cleanup', array( __CLASS__, 'cleanup' ) );
		if ( ! wp_next_scheduled( 'sfw_cleanup' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'sfw_cleanup' );
		}
	}

	/* ---------------- data ---------------- */

	public static function enabled() {
		$s = sfw_get_settings();
		return ! empty( $s['profiles'] );
	}

	public static function clean_answers( $a ) {
		$a = is_array( $a ) ? $a : array();
		$enum = function ( $v, $allowed ) {
			return in_array( $v, $allowed, true ) ? $v : null;
		};
		$num = function ( $v, $min, $max, $default ) {
			return is_numeric( $v ) ? max( $min, min( $max, (float) $v ) ) : $default;
		};
		$known = function ( $v ) {
			return is_numeric( $v ) && (float) $v > 0 && (float) $v < 200 ? (string) ( (float) $v + 0 ) : '';
		};
		return array(
			'h'    => $num( isset( $a['h'] ) ? $a['h'] : 173, 100, 250, 173 ),
			'w'    => $num( isset( $a['w'] ) ? $a['w'] : 73, 20, 300, 73 ),
			'a'    => (int) $num( isset( $a['a'] ) ? $a['a'] : 30, 10, 100, 30 ),
			's'    => $enum( isset( $a['s'] ) ? $a['s'] : null, array( 'narrow', 'average', 'broad' ) ),
			'b'    => $enum( isset( $a['b'] ) ? $a['b'] : null, array( 'flat', 'average', 'fuller' ) ),
			'f'    => $enum( isset( $a['f'] ) ? $a['f'] : null, array( 'slim', 'regular', 'relaxed' ) ),
			'ft'   => $num( isset( $a['ft'] ) ? $a['ft'] : 0, 0, 40, 0 ),
			'hu'   => $enum( isset( $a['hu'] ) ? $a['hu'] : 'ft', array( 'ft', 'cm' ) ) ?: 'ft',
			'wu'   => $enum( isset( $a['wu'] ) ? $a['wu'] : 'lbs', array( 'lbs', 'kg' ) ) ?: 'lbs',
			'mode' => $enum( isset( $a['mode'] ) ? $a['mode'] : 'quiz', array( 'quiz', 'known' ) ) ?: 'quiz',
			'kp'   => $known( isset( $a['kp'] ) ? $a['kp'] : '' ),
			'ks'   => $known( isset( $a['ks'] ) ? $a['ks'] : '' ),
		);
	}

	public static function get( $user_id ) {
		$list = get_user_meta( $user_id, self::META, true );
		if ( ! is_array( $list ) ) {
			return array();
		}
		$out = array();
		foreach ( $list as $p ) {
			if ( ! is_array( $p ) || empty( $p['id'] ) ) {
				continue;
			}
			$out[] = array(
				'id'      => sanitize_key( $p['id'] ),
				'name'    => isset( $p['name'] ) ? sanitize_text_field( $p['name'] ) : '',
				'ans'     => self::clean_answers( isset( $p['ans'] ) ? $p['ans'] : array() ),
				'updated' => isset( $p['updated'] ) ? (int) $p['updated'] : 0,
			);
		}
		return $out;
	}

	private static function put( $user_id, $list ) {
		if ( $list ) {
			update_user_meta( $user_id, self::META, array_values( $list ) );
		} else {
			delete_user_meta( $user_id, self::META );
		}
	}

	/** Profiles in the shape the browser expects. */
	public static function for_js( $user_id ) {
		return array_map(
			function ( $p ) {
				return array(
					'id'    => $p['id'],
					'name'  => $p['name'],
					'ans'   => $p['ans'],
					'saved' => true,
				);
			},
			self::get( $user_id )
		);
	}

	/* ---------------- AJAX ---------------- */

	private static function guard() {
		if ( ! check_ajax_referer( 'sfw_profile', 'nonce', false ) ) {
			wp_send_json_error( array( 'code' => 'nonce' ), 403 );
		}
		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'code' => 'login' ), 401 );
		}
	}

	public static function ajax_save() {
		self::guard();
		if ( ! self::enabled() ) {
			wp_send_json_error( array( 'code' => 'disabled' ), 403 );
		}
		if ( empty( $_POST['consent'] ) || '1' !== $_POST['consent'] ) {
			wp_send_json_error( array( 'code' => 'consent' ), 400 );
		}
		$id   = isset( $_POST['id'] ) ? sanitize_key( wp_unslash( $_POST['id'] ) ) : '';
		$name = isset( $_POST['name'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['name'] ) ), 0, 40 ) : '';
		$ans  = isset( $_POST['ans'] ) ? json_decode( wp_unslash( $_POST['ans'] ), true ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( '' === $id || '' === $name || ! is_array( $ans ) ) {
			wp_send_json_error( array( 'code' => 'invalid' ), 400 );
		}

		$uid   = get_current_user_id();
		$list  = self::get( $uid );
		$entry = array(
			'id'      => $id,
			'name'    => $name,
			'ans'     => self::clean_answers( $ans ),
			'updated' => time(),
		);
		$found = false;
		foreach ( $list as $i => $p ) {
			if ( $p['id'] === $id ) {
				$list[ $i ] = $entry;
				$found      = true;
			}
		}
		if ( ! $found ) {
			if ( count( $list ) >= self::MAX ) {
				wp_send_json_error( array( 'code' => 'limit' ), 400 );
			}
			$list[] = $entry;
		}
		self::put( $uid, $list );
		wp_send_json_success( array( 'profiles' => self::for_js( $uid ) ) );
	}

	public static function ajax_delete() {
		self::guard();
		$id  = isset( $_POST['id'] ) ? sanitize_key( wp_unslash( $_POST['id'] ) ) : '';
		$uid = get_current_user_id();
		$out = array_filter(
			self::get( $uid ),
			function ( $p ) use ( $id ) {
				return $p['id'] !== $id;
			}
		);
		self::put( $uid, $out );
		wp_send_json_success( array( 'profiles' => self::for_js( $uid ) ) );
	}

	/* ---------------- My Account ---------------- */

	public static function register_endpoint() {
		add_rewrite_endpoint( self::ENDPOINT, EP_ROOT | EP_PAGES );
		if ( get_option( 'sfw_rewrite_v' ) !== SFW_VERSION ) {
			flush_rewrite_rules( false );
			update_option( 'sfw_rewrite_v', SFW_VERSION, false );
		}
	}

	public static function menu_item( $items ) {
		if ( ! self::enabled() ) {
			return $items;
		}
		$s   = sfw_get_settings();
		$new = array();
		foreach ( $items as $k => $label ) {
			if ( 'customer-logout' === $k ) {
				$new[ self::ENDPOINT ] = $s['texts']['account_title'];
			}
			$new[ $k ] = $label;
		}
		if ( ! isset( $new[ self::ENDPOINT ] ) ) {
			$new[ self::ENDPOINT ] = $s['texts']['account_title'];
		}
		return $new;
	}

	public static function endpoint_title() {
		$s = sfw_get_settings();
		return $s['texts']['account_title'];
	}

	public static function account_content() {
		$s    = sfw_get_settings();
		$t    = $s['texts'];
		$list = self::get( get_current_user_id() );
		echo '<h3>' . esc_html( $t['account_title'] ) . '</h3>';
		echo '<p>' . esc_html( $t['account_intro'] ) . '</p>';
		if ( ! $list ) {
			echo '<p><em>' . esc_html( $t['account_empty'] ) . '</em></p>';
			return;
		}
		echo '<table class="shop_table shop_table_responsive"><thead><tr><th>' . esc_html__( 'Name', 'mode-lagos-size-finder' ) . '</th><th>' . esc_html__( 'Details', 'mode-lagos-size-finder' ) . '</th><th>' . esc_html__( 'Updated', 'mode-lagos-size-finder' ) . '</th><th></th></tr></thead><tbody>';
		foreach ( $list as $p ) {
			$a = $p['ans'];
			if ( 'known' === $a['mode'] ) {
				$detail = trim( $a['kp'] . ' / ' . $a['ks'], ' /' );
			} else {
				$detail = sprintf( '%d cm, %d kg, %d', round( $a['h'] ), round( $a['w'] ), $a['a'] );
			}
			echo '<tr><td data-title="' . esc_attr__( 'Name', 'mode-lagos-size-finder' ) . '">' . esc_html( $p['name'] ) . '</td>';
			echo '<td data-title="' . esc_attr__( 'Details', 'mode-lagos-size-finder' ) . '">' . esc_html( $detail ) . '</td>';
			echo '<td data-title="' . esc_attr__( 'Updated', 'mode-lagos-size-finder' ) . '">' . esc_html( $p['updated'] ? wp_date( get_option( 'date_format' ), $p['updated'] ) : '' ) . '</td>';
			echo '<td><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			echo '<input type="hidden" name="action" value="sfw_account_delete"><input type="hidden" name="id" value="' . esc_attr( $p['id'] ) . '">';
			wp_nonce_field( 'sfw_account_delete' );
			echo '<button type="submit" class="button">' . esc_html( $t['remove'] ) . '</button></form></td></tr>';
		}
		echo '</tbody></table>';
	}

	public static function account_delete() {
		if ( ! is_user_logged_in() || ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'sfw_account_delete' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'mode-lagos-size-finder' ) );
		}
		$id  = isset( $_POST['id'] ) ? sanitize_key( wp_unslash( $_POST['id'] ) ) : '';
		$uid = get_current_user_id();
		self::put(
			$uid,
			array_filter(
				self::get( $uid ),
				function ( $p ) use ( $id ) {
					return $p['id'] !== $id;
				}
			)
		);
		wp_safe_redirect( function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( self::ENDPOINT ) : home_url( '/' ) );
		exit;
	}

	/* ---------------- privacy tools ---------------- */

	public static function register_exporter( $exporters ) {
		$exporters['mode-lagos-size-finder'] = array(
			'exporter_friendly_name' => __( 'Saved size profiles', 'mode-lagos-size-finder' ),
			'callback'               => array( __CLASS__, 'export_data' ),
		);
		return $exporters;
	}

	public static function export_data( $email ) {
		$user  = get_user_by( 'email', $email );
		$items = array();
		if ( $user ) {
			foreach ( self::get( $user->ID ) as $p ) {
				$a      = $p['ans'];
				$items[] = array(
					'group_id'    => 'sfw-profiles',
					'group_label' => __( 'Saved size profiles', 'mode-lagos-size-finder' ),
					'item_id'     => 'sfw-' . $p['id'],
					'data'        => array(
						array( 'name' => __( 'Name', 'mode-lagos-size-finder' ), 'value' => $p['name'] ),
						array( 'name' => __( 'Height (cm)', 'mode-lagos-size-finder' ), 'value' => round( $a['h'] ) ),
						array( 'name' => __( 'Weight (kg)', 'mode-lagos-size-finder' ), 'value' => round( $a['w'] ) ),
						array( 'name' => __( 'Age', 'mode-lagos-size-finder' ), 'value' => $a['a'] ),
						array( 'name' => __( 'Stomach', 'mode-lagos-size-finder' ), 'value' => (string) $a['b'] ),
						array( 'name' => __( 'Shoulders', 'mode-lagos-size-finder' ), 'value' => (string) $a['s'] ),
						array( 'name' => __( 'Fit preference', 'mode-lagos-size-finder' ), 'value' => (string) $a['f'] ),
					),
				);
			}
		}
		return array( 'data' => $items, 'done' => true );
	}

	public static function register_eraser( $erasers ) {
		$erasers['mode-lagos-size-finder'] = array(
			'eraser_friendly_name' => __( 'Saved size profiles', 'mode-lagos-size-finder' ),
			'callback'             => array( __CLASS__, 'erase_data' ),
		);
		return $erasers;
	}

	public static function erase_data( $email ) {
		$user    = get_user_by( 'email', $email );
		$removed = false;
		if ( $user && get_user_meta( $user->ID, self::META, true ) ) {
			delete_user_meta( $user->ID, self::META );
			$removed = true;
		}
		return array( 'items_removed' => $removed, 'items_retained' => false, 'messages' => array(), 'done' => true );
	}

	/* ---------------- retention ---------------- */

	public static function cleanup() {
		$s      = sfw_get_settings();
		$months = (int) $s['retention_months'];
		if ( $months < 1 ) {
			return;
		}
		$cutoff = time() - $months * MONTH_IN_SECONDS;
		$users  = get_users( array( 'meta_key' => self::META, 'fields' => 'ID', 'number' => 1000 ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		foreach ( $users as $uid ) {
			$keep = array_filter(
				self::get( $uid ),
				function ( $p ) use ( $cutoff ) {
					return $p['updated'] >= $cutoff;
				}
			);
			self::put( $uid, $keep );
		}
	}
}
