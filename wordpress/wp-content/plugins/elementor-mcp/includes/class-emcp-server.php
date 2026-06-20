<?php
/**
 * Registers the `elementor-mcp` MCP server with the WordPress MCP Adapter and attaches
 * our abilities as tools. Served over STDIO via `wp mcp-adapter serve --server=elementor-mcp`
 * and over HTTP at /wp-json/elementor-mcp/mcp.
 *
 * @package elementor-mcp
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class EMCP_Server {

	const SERVER_ID = 'elementor-mcp';

	public static function init(): void {
		add_action( 'mcp_adapter_init', [ __CLASS__, 'register_server' ] );
	}

	/**
	 * @param \WP\MCP\Core\McpAdapter $adapter
	 */
	public static function register_server( $adapter ): void {
		if ( ! $adapter instanceof \WP\MCP\Core\McpAdapter ) {
			return;
		}

		$result = $adapter->create_server(
			self::SERVER_ID,
			self::SERVER_ID, // REST route namespace -> /wp-json/elementor-mcp/mcp
			'mcp',
			'Elementor MCP',
			'Create and assemble Elementor pages with real widgets (built-in + custom). Read page structure, list widget types and their schemas, then add/update/move/remove widgets and containers.',
			'v1.0.0',
			[ \WP\MCP\Transport\HttpTransport::class ],
			\WP\MCP\Infrastructure\ErrorHandling\ErrorLogMcpErrorHandler::class,
			\WP\MCP\Infrastructure\Observability\NullMcpObservabilityHandler::class,
			EMCP_Abilities::ability_names(),
			[],
			[]
		);

		if ( is_wp_error( $result ) ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			error_log( sprintf( '[elementor-mcp] Server registration failed: %s', $result->get_error_message() ) );
		}
	}
}
