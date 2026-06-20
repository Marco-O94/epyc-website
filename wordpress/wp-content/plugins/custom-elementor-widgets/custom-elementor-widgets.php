<?php
/**
 * Plugin Name: Custom Elementor Widgets
 * Description: Custom Elementor widgets (real Widget_Base classes) for this site.
 * Version: 1.0.0
 * Author: Custom Elementor Widgets
 * Text Domain: custom-elementor-widgets
 * Requires Plugins: elementor
 *
 * @package custom-elementor-widgets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CEW_VERSION', '1.0.0' );
define( 'CEW_PATH', plugin_dir_path( __FILE__ ) );
define( 'CEW_URL', plugin_dir_url( __FILE__ ) );

/**
 * Boot only after Elementor is loaded, so \Elementor\Widget_Base exists.
 */
function cew_bootstrap() {
	if ( defined( 'ELEMENTOR_VERSION' ) && version_compare( ELEMENTOR_VERSION, '3.5.0', '<' ) ) {
		add_action( 'admin_notices', function () {
			echo '<div class="notice notice-warning"><p>' .
				esc_html__( 'Custom Elementor Widgets needs Elementor 3.5 or newer.', 'custom-elementor-widgets' ) .
				'</p></div>';
		} );
		return;
	}

	require_once CEW_PATH . 'includes/class-cew-loader.php';
	CEW_Loader::instance();
}
add_action( 'elementor/loaded', 'cew_bootstrap' );

/**
 * If Elementor is missing entirely, tell the admin instead of failing silently.
 */
add_action( 'admin_notices', function () {
	if ( did_action( 'elementor/loaded' ) || ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	echo '<div class="notice notice-warning"><p>' .
		esc_html__( 'Custom Elementor Widgets requires Elementor to be installed and active.', 'custom-elementor-widgets' ) .
		'</p></div>';
} );
