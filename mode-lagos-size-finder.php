<?php
/**
 * Plugin Name:       Mode Lagos Size Finder
 * Description:       A guided "What's my size?" popup for variable products. Shoppers answer a few questions and the matching size is pre-selected. No account and no third-party service.
 * Version:           1.13.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * License:           GPL-2.0-or-later
 * Text Domain:       mode-lagos-size-finder
 *
 * @package SizeFinderWoo
 */

defined( 'ABSPATH' ) || exit;

define( 'SFW_VERSION', '1.13.0' );
define( 'SFW_FILE', __FILE__ );
define( 'SFW_DIR', plugin_dir_path( __FILE__ ) );
define( 'SFW_URL', plugin_dir_url( __FILE__ ) );

require_once SFW_DIR . 'includes/functions.php';
require_once SFW_DIR . 'includes/class-sfw-frontend.php';
require_once SFW_DIR . 'includes/class-sfw-profiles.php';
require_once SFW_DIR . 'includes/class-sfw-admin.php';
require_once SFW_DIR . 'includes/class-sfw-charts.php';
require_once SFW_DIR . 'includes/class-sfw-fit.php';
require_once SFW_DIR . 'includes/class-sfw-demand.php';

register_activation_hook(
	__FILE__,
	function () {
		if ( false === get_option( 'sfw_rule_sets', false ) ) {
			add_option( 'sfw_rule_sets', array( sfw_default_rule_set() ) );
		}
		if ( false === get_option( 'sfw_settings', false ) ) {
			add_option( 'sfw_settings', sfw_defaults() );
		}
	}
);

register_deactivation_hook(
	__FILE__,
	function () {
		wp_clear_scheduled_hook( 'sfw_cleanup' );
	}
);

add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', SFW_FILE, true );
		}
	}
);

add_action(
	'plugins_loaded',
	function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action(
				'admin_notices',
				function () {
					echo '<div class="notice notice-error"><p>' . esc_html__( 'Mode Lagos Size Finder needs WooCommerce to be installed and active.', 'mode-lagos-size-finder' ) . '</p></div>';
				}
			);
			return;
		}
		SFW_Frontend::init();
		SFW_Profiles::init();
		SFW_Fit::init();
		if ( is_admin() ) {
			SFW_Admin::init();
			SFW_Charts_Admin::init();
		}
	}
);
