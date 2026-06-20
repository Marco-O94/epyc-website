<?php
/**
 * Plugin Name: Elementor MCP
 * Description: MCP server that lets an AI build WordPress pages with Elementor — read components, and create/assemble/edit pages using real built-in and custom widgets (not HTML blobs).
 * Version: 1.0.0
 * Author: Marco Oliveri
 * Text Domain: elementor-mcp
 * Requires Plugins: elementor
 *
 * @package elementor-mcp
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'EMCP_VERSION', '1.0.0' );
define( 'EMCP_PATH', plugin_dir_path( __FILE__ ) );

// Composer (provides the WP\MCP\* MCP Adapter + the `wp mcp-adapter` WP-CLI command).
if ( is_readable( EMCP_PATH . 'vendor/autoload.php' ) ) {
	require_once EMCP_PATH . 'vendor/autoload.php';
}

require_once EMCP_PATH . 'includes/class-emcp-elementor.php';
require_once EMCP_PATH . 'includes/class-emcp-abilities.php';
require_once EMCP_PATH . 'includes/class-emcp-server.php';

// Attach the abilities/category listeners during plugin load (before `init`). The
// `wp_abilities_api_init` action fires lazily on first registry access, which happens no
// earlier than `init`; the Abilities API only allows registration while that action is
// firing, so subscribing now guarantees we are hooked in before it fires.
if ( function_exists( 'wp_register_ability' ) ) {
	EMCP_Abilities::init();
}

/**
 * Boot after all plugins load so Elementor, the Abilities API (WP core), and the MCP
 * Adapter are available. Hooks are registered here (before `init`), then fire in order:
 * wp_abilities_api_init (abilities) and mcp_adapter_init (server + WP-CLI command).
 */
add_action( 'plugins_loaded', function () {
	if ( ! function_exists( 'wp_register_ability' ) ) {
		add_action( 'admin_notices', function () {
			if ( current_user_can( 'activate_plugins' ) ) {
				echo '<div class="notice notice-warning"><p>' .
					esc_html__( 'Elementor MCP needs the WordPress Abilities API (WordPress 7.0+).', 'elementor-mcp' ) .
					'</p></div>';
			}
		} );
		return;
	}

	if ( ! class_exists( '\WP\MCP\Core\McpAdapter' ) ) {
		add_action( 'admin_notices', function () {
			if ( current_user_can( 'activate_plugins' ) ) {
				echo '<div class="notice notice-error"><p>' .
					esc_html__( 'Elementor MCP: the MCP Adapter is missing. Run `composer install` in the plugin directory.', 'elementor-mcp' ) .
					'</p></div>';
			}
		} );
		return;
	}

	// Only our server should be exposed (skip the adapter's bundled default server).
	add_filter( 'mcp_adapter_create_default_server', '__return_false' );

	EMCP_Server::init();

	// Boot the adapter: schedules init on `init`/`rest_api_init`, which fires
	// mcp_adapter_init and registers the `wp mcp-adapter` WP-CLI command.
	\WP\MCP\Core\McpAdapter::instance();
}, 20 );
