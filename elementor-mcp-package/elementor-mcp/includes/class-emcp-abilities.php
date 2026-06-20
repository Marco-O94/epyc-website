<?php
/**
 * Registers the `elementor-mcp` ability category and all page-building abilities
 * (read + assemble/edit) via the WordPress Abilities API. Each ability's execute
 * callback delegates to EMCP_Elementor and operates on Elementor's element tree.
 *
 * @package elementor-mcp
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class EMCP_Abilities {

	const CATEGORY = 'elementor-mcp';

	/** Ability names exposed as MCP tools (consumed by EMCP_Server). */
	public static function ability_names(): array {
		return [
			'elementor-mcp/list-pages',
			'elementor-mcp/get-page-structure',
			'elementor-mcp/list-widget-types',
			'elementor-mcp/get-widget-schema',
			'elementor-mcp/create-page',
			'elementor-mcp/add-element',
			'elementor-mcp/update-element',
			'elementor-mcp/move-element',
			'elementor-mcp/remove-element',
			'elementor-mcp/build-page',
		];
	}

	public static function init(): void {
		add_action( 'wp_abilities_api_categories_init', [ __CLASS__, 'register_category' ] );
		add_action( 'wp_abilities_api_init', [ __CLASS__, 'register_abilities' ] );
	}

	public static function register_category(): void {
		if ( ! function_exists( 'wp_register_ability_category' ) ) {
			return;
		}
		wp_register_ability_category( self::CATEGORY, [
			'label'       => __( 'Elementor MCP', 'elementor-mcp' ),
			'description' => __( 'Read and build Elementor pages with real widgets.', 'elementor-mcp' ),
		] );
	}

	// Public so they are valid callables when passed as [ __CLASS__, 'can_read' ] —
	// the Abilities API rejects an ability whose permission_callback is not is_callable().
	public static function can_read(): bool {
		return current_user_can( 'edit_posts' );
	}

	public static function can_write(): bool {
		return current_user_can( 'edit_posts' );
	}

	public static function register_abilities(): void {
		// Register unconditionally — abilities only need the Abilities API. Elementor
		// readiness is checked at execute time, not registration time (this action fires
		// lazily on registry init, which can precede `elementor/loaded`).
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}

		$obj = [ 'type' => 'object' ];

		/* ----------------------------------------------------------- Reads */

		wp_register_ability( 'elementor-mcp/list-pages', [
			'label'               => __( 'List Elementor Pages', 'elementor-mcp' ),
			'description'         => __( 'List posts/pages built with Elementor (id, title, status, type, edit URL).', 'elementor-mcp' ),
			'category'            => self::CATEGORY,
			'permission_callback' => [ __CLASS__, 'can_read' ],
			'meta'                => [ 'annotations' => [ 'readonly' => true, 'destructive' => false, 'idempotent' => true ] ],
			'input_schema'        => [
				'type'       => 'object',
				'properties' => [
					'post_type' => [ 'type' => 'array', 'items' => [ 'type' => 'string' ], 'description' => 'Post types to include. Default page+post.' ],
					'status'    => [ 'type' => 'array', 'items' => [ 'type' => 'string' ] ],
					'limit'     => [ 'type' => 'integer', 'default' => 50 ],
				],
			],
			'output_schema'       => $obj,
			'execute_callback'    => function ( $input = [] ) {
				return [ 'pages' => EMCP_Elementor::list_pages( is_array( $input ) ? $input : [] ) ];
			},
		] );

		wp_register_ability( 'elementor-mcp/get-page-structure', [
			'label'               => __( 'Get Page Structure', 'elementor-mcp' ),
			'description'         => __( 'Return the full element tree of a page as Elementor components/widgets (id, elType, widgetType, settings, children). Use this to see what is on a page before editing.', 'elementor-mcp' ),
			'category'            => self::CATEGORY,
			'permission_callback' => [ __CLASS__, 'can_read' ],
			'meta'                => [ 'annotations' => [ 'readonly' => true, 'destructive' => false, 'idempotent' => true ] ],
			'input_schema'        => [
				'type'       => 'object',
				'required'   => [ 'post_id' ],
				'properties' => [ 'post_id' => [ 'type' => 'integer' ] ],
			],
			'output_schema'       => $obj,
			'execute_callback'    => function ( $input = [] ) {
				return EMCP_Elementor::get_structure( (int) ( $input['post_id'] ?? 0 ) );
			},
		] );

		wp_register_ability( 'elementor-mcp/list-widget-types', [
			'label'               => __( 'List Widget Types', 'elementor-mcp' ),
			'description'         => __( 'List every registered Elementor widget type — built-in and custom — with title, icon, categories, keywords, and whether it is a custom widget. Use these names with add-element / build-page.', 'elementor-mcp' ),
			'category'            => self::CATEGORY,
			'permission_callback' => [ __CLASS__, 'can_read' ],
			'meta'                => [ 'annotations' => [ 'readonly' => true, 'destructive' => false, 'idempotent' => true ] ],
			'input_schema'        => [
				'type'       => 'object',
				'properties' => [ 'category' => [ 'type' => 'string', 'description' => 'Filter to one category slug (e.g. custom-widgets).' ] ],
			],
			'output_schema'       => $obj,
			'execute_callback'    => function ( $input = [] ) {
				$widgets = EMCP_Elementor::list_widget_types();
				if ( ! empty( $input['category'] ) ) {
					$cat     = (string) $input['category'];
					$widgets = array_values( array_filter( $widgets, function ( $w ) use ( $cat ) {
						return in_array( $cat, $w['categories'], true );
					} ) );
				}
				return [ 'widgets' => $widgets, 'count' => count( $widgets ) ];
			},
		] );

		wp_register_ability( 'elementor-mcp/get-widget-schema', [
			'label'               => __( 'Get Widget Schema', 'elementor-mcp' ),
			'description'         => __( 'Return the settings schema (control names, types, defaults, options, tab) for a widget type, so you know which settings it accepts before placing or editing it.', 'elementor-mcp' ),
			'category'            => self::CATEGORY,
			'permission_callback' => [ __CLASS__, 'can_read' ],
			'meta'                => [ 'annotations' => [ 'readonly' => true, 'destructive' => false, 'idempotent' => true ] ],
			'input_schema'        => [
				'type'       => 'object',
				'required'   => [ 'widget_type' ],
				'properties' => [ 'widget_type' => [ 'type' => 'string' ] ],
			],
			'output_schema'       => $obj,
			'execute_callback'    => function ( $input = [] ) {
				return EMCP_Elementor::get_widget_schema( (string) ( $input['widget_type'] ?? '' ) );
			},
		] );

		/* ---------------------------------------------------------- Writes */

		wp_register_ability( 'elementor-mcp/create-page', [
			'label'               => __( 'Create Elementor Page', 'elementor-mcp' ),
			'description'         => __( 'Create a new post/page marked as built with Elementor (empty canvas). Returns id and edit URL. Then use add-element / build-page to assemble it.', 'elementor-mcp' ),
			'category'            => self::CATEGORY,
			'permission_callback' => [ __CLASS__, 'can_write' ],
			'meta'                => [ 'annotations' => [ 'readonly' => false, 'destructive' => false, 'idempotent' => false ] ],
			'input_schema'        => [
				'type'       => 'object',
				'properties' => [
					'title'     => [ 'type' => 'string' ],
					'post_type' => [ 'type' => 'string', 'default' => 'page' ],
					'status'    => [ 'type' => 'string', 'enum' => [ 'draft', 'publish', 'pending', 'private' ], 'default' => 'draft' ],
				],
			],
			'output_schema'       => $obj,
			'execute_callback'    => [ __CLASS__, 'exec_create_page' ],
		] );

		wp_register_ability( 'elementor-mcp/add-element', [
			'label'               => __( 'Add Element', 'elementor-mcp' ),
			'description'         => __( 'Add a widget or container to a page. Provide either {widget_type, settings} for a widget, or {container:true, settings} for a container, or a full {element} spec. Insert under parent_id (omit for page root) at optional index. Returns the new element id.', 'elementor-mcp' ),
			'category'            => self::CATEGORY,
			'permission_callback' => [ __CLASS__, 'can_write' ],
			'meta'                => [ 'annotations' => [ 'readonly' => false, 'destructive' => false, 'idempotent' => false ] ],
			'input_schema'        => [
				'type'       => 'object',
				'required'   => [ 'post_id' ],
				'properties' => [
					'post_id'     => [ 'type' => 'integer' ],
					'parent_id'   => [ 'type' => 'string', 'description' => 'Parent element id. Omit to add at page root.' ],
					'index'       => [ 'type' => 'integer', 'description' => 'Position among siblings; omit to append.' ],
					'widget_type' => [ 'type' => 'string', 'description' => 'Widget name (from list-widget-types).' ],
					'container'   => [ 'type' => 'boolean', 'description' => 'Set true to add a container instead of a widget.' ],
					'settings'    => [ 'type' => 'object' ],
					'element'     => [ 'type' => 'object', 'description' => 'Full element spec {elType,widgetType,settings,elements} (overrides widget_type/container).' ],
				],
			],
			'output_schema'       => $obj,
			'execute_callback'    => [ __CLASS__, 'exec_add_element' ],
		] );

		wp_register_ability( 'elementor-mcp/update-element', [
			'label'               => __( 'Update Element', 'elementor-mcp' ),
			'description'         => __( 'Update an element\'s settings by id. Merges into existing settings by default; set merge:false to fully replace them (dropping any keys you do not provide). Use this to change a widget\'s content or style props.', 'elementor-mcp' ),
			'category'            => self::CATEGORY,
			'permission_callback' => [ __CLASS__, 'can_write' ],
			'meta'                => [ 'annotations' => [ 'readonly' => false, 'destructive' => false, 'idempotent' => true ] ],
			'input_schema'        => [
				'type'       => 'object',
				'required'   => [ 'post_id', 'element_id', 'settings' ],
				'properties' => [
					'post_id'    => [ 'type' => 'integer' ],
					'element_id' => [ 'type' => 'string' ],
					'settings'   => [ 'type' => 'object' ],
					'merge'      => [ 'type' => 'boolean', 'default' => true ],
				],
			],
			'output_schema'       => $obj,
			'execute_callback'    => [ __CLASS__, 'exec_update_element' ],
		] );

		wp_register_ability( 'elementor-mcp/move-element', [
			'label'               => __( 'Move Element', 'elementor-mcp' ),
			'description'         => __( 'Move an element to a new parent and/or position. Omit new_parent_id to move within the page root.', 'elementor-mcp' ),
			'category'            => self::CATEGORY,
			'permission_callback' => [ __CLASS__, 'can_write' ],
			'meta'                => [ 'annotations' => [ 'readonly' => false, 'destructive' => false, 'idempotent' => false ] ],
			'input_schema'        => [
				'type'       => 'object',
				'required'   => [ 'post_id', 'element_id' ],
				'properties' => [
					'post_id'       => [ 'type' => 'integer' ],
					'element_id'    => [ 'type' => 'string' ],
					'new_parent_id' => [ 'type' => 'string' ],
					'index'         => [ 'type' => 'integer', 'description' => 'Zero-based position among the destination\'s children, counted AFTER the element is detached (for a same-parent reorder to a higher index, the element lands one slot earlier than the pre-move index).' ],
				],
			],
			'output_schema'       => $obj,
			'execute_callback'    => [ __CLASS__, 'exec_move_element' ],
		] );

		wp_register_ability( 'elementor-mcp/remove-element', [
			'label'               => __( 'Remove Element', 'elementor-mcp' ),
			'description'         => __( 'Delete an element (and its descendants) from a page by id.', 'elementor-mcp' ),
			'category'            => self::CATEGORY,
			'permission_callback' => [ __CLASS__, 'can_write' ],
			'meta'                => [ 'annotations' => [ 'readonly' => false, 'destructive' => true, 'idempotent' => false ] ],
			'input_schema'        => [
				'type'       => 'object',
				'required'   => [ 'post_id', 'element_id' ],
				'properties' => [
					'post_id'    => [ 'type' => 'integer' ],
					'element_id' => [ 'type' => 'string' ],
				],
			],
			'output_schema'       => $obj,
			'execute_callback'    => [ __CLASS__, 'exec_remove_element' ],
		] );

		wp_register_ability( 'elementor-mcp/build-page', [
			'label'               => __( 'Build Page', 'elementor-mcp' ),
			'description'         => __( 'Assemble a whole page from a declarative tree of containers and widgets in one call. Each node: {elType:"container"|"widget", widgetType, settings, elements:[...]}. ids are generated automatically and widget types are validated. Replaces existing content by default.', 'elementor-mcp' ),
			'category'            => self::CATEGORY,
			'permission_callback' => [ __CLASS__, 'can_write' ],
			'meta'                => [ 'annotations' => [ 'readonly' => false, 'destructive' => true, 'idempotent' => false ] ],
			'input_schema'        => [
				'type'       => 'object',
				'required'   => [ 'post_id', 'elements' ],
				'properties' => [
					'post_id'  => [ 'type' => 'integer' ],
					'elements' => [ 'type' => 'array', 'items' => [ 'type' => 'object' ] ],
					'replace'  => [ 'type' => 'boolean', 'default' => true ],
				],
			],
			'output_schema'       => $obj,
			'execute_callback'    => [ __CLASS__, 'exec_build_page' ],
		] );
	}

	/* -------------------------------------------------------- Write handlers */

	public static function exec_create_page( $input = [] ) {
		$input     = is_array( $input ) ? $input : [];
		$post_type = ! empty( $input['post_type'] ) ? sanitize_key( $input['post_type'] ) : 'page';
		$status    = ! empty( $input['status'] ) ? sanitize_key( $input['status'] ) : 'draft';
		$title     = isset( $input['title'] ) && is_string( $input['title'] ) ? $input['title'] : __( 'Elementor Draft', 'elementor-mcp' );

		if ( ! post_type_exists( $post_type ) || ! post_type_supports( $post_type, 'elementor' ) ) {
			return new \WP_Error( 'invalid_post_type', 'This post type does not support Elementor.', [ 'status' => 400 ] );
		}

		// Enforce the post type's own capabilities (wp_insert_post does not): a user with
		// edit_posts but not publish_posts cannot publish — fall back to draft.
		$pto = get_post_type_object( $post_type );
		if ( ! $pto || ! current_user_can( $pto->cap->create_posts ) ) {
			return new \WP_Error( 'forbidden', 'You are not allowed to create this post type.', [ 'status' => 403 ] );
		}
		if ( in_array( $status, [ 'publish', 'private' ], true ) && ! current_user_can( $pto->cap->publish_posts ) ) {
			$status = 'draft';
		}

		$post_id = wp_insert_post( [
			'post_title'  => $title,
			'post_status' => $status,
			'post_type'   => $post_type,
		], true );
		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		$document = EMCP_Elementor::get_document( (int) $post_id );
		if ( is_wp_error( $document ) ) {
			return $document;
		}
		$document->set_is_built_with_elementor( true );

		return [
			'id'       => (int) $post_id,
			'edit_url' => $document->get_edit_url(),
			'status'   => get_post_status( $post_id ),
			'type'     => $post_type,
		];
	}

	public static function exec_add_element( $input = [] ) {
		$input   = is_array( $input ) ? $input : [];
		$post_id = (int) ( $input['post_id'] ?? 0 );

		// Resolve the node spec.
		if ( ! empty( $input['element'] ) && is_array( $input['element'] ) ) {
			$spec = $input['element'];
		} elseif ( ! empty( $input['widget_type'] ) ) {
			$spec = [ 'elType' => 'widget', 'widgetType' => (string) $input['widget_type'], 'settings' => (array) ( $input['settings'] ?? [] ) ];
		} elseif ( ! empty( $input['container'] ) ) {
			$spec = [ 'elType' => 'container', 'settings' => (array) ( $input['settings'] ?? [] ) ];
		} else {
			return new \WP_Error( 'no_element', 'Provide widget_type, container:true, or an element spec.', [ 'status' => 400 ] );
		}

		$elements = EMCP_Elementor::read_elements( $post_id );
		if ( is_wp_error( $elements ) ) {
			return $elements;
		}

		// Build with the existing ids reserved so the new element id cannot collide.
		$taken = EMCP_Elementor::collect_ids( $elements );
		$node  = EMCP_Elementor::build_node( $spec, $taken );
		if ( is_wp_error( $node ) ) {
			return $node;
		}

		$parent_id = isset( $input['parent_id'] ) && '' !== $input['parent_id'] ? (string) $input['parent_id'] : null;
		$index     = isset( $input['index'] ) ? (int) $input['index'] : null;

		$updated = EMCP_Elementor::insert_node( $elements, $parent_id, $node, $index );
		if ( is_wp_error( $updated ) ) {
			return $updated;
		}

		$saved = EMCP_Elementor::save_elements( $post_id, $updated );
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}

		return [ 'element_id' => $node['id'], 'parent_id' => $parent_id, 'elType' => $node['elType'] ];
	}

	public static function exec_update_element( $input = [] ) {
		$input    = is_array( $input ) ? $input : [];
		$post_id  = (int) ( $input['post_id'] ?? 0 );
		$id       = (string) ( $input['element_id'] ?? '' );
		$settings = (array) ( $input['settings'] ?? [] );
		$merge    = array_key_exists( 'merge', $input ) ? (bool) $input['merge'] : true;

		$elements = EMCP_Elementor::read_elements( $post_id );
		if ( is_wp_error( $elements ) ) {
			return $elements;
		}
		$updated = EMCP_Elementor::update_settings( $elements, $id, $settings, $merge );
		if ( is_wp_error( $updated ) ) {
			return $updated;
		}
		$saved = EMCP_Elementor::save_elements( $post_id, $updated );
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}
		return [ 'element_id' => $id, 'updated' => true ];
	}

	public static function exec_move_element( $input = [] ) {
		$input   = is_array( $input ) ? $input : [];
		$post_id = (int) ( $input['post_id'] ?? 0 );
		$id      = (string) ( $input['element_id'] ?? '' );

		$elements = EMCP_Elementor::read_elements( $post_id );
		if ( is_wp_error( $elements ) ) {
			return $elements;
		}
		$parent_id = isset( $input['new_parent_id'] ) && '' !== $input['new_parent_id'] ? (string) $input['new_parent_id'] : null;
		$index     = isset( $input['index'] ) ? (int) $input['index'] : null;

		// Reject moving an element into itself or one of its own descendants — otherwise the
		// destination is removed with the subtree and the move fails with a misleading error.
		if ( null !== $parent_id ) {
			$moving = EMCP_Elementor::find_node( $elements, $id );
			if ( $parent_id === $id || ( $moving && ! empty( $moving['elements'] ) && null !== EMCP_Elementor::find_node( $moving['elements'], $parent_id ) ) ) {
				return new \WP_Error( 'invalid_move', 'Cannot move an element into itself or one of its own descendants.', [ 'status' => 400 ] );
			}
		}

		$result = EMCP_Elementor::remove_node( $elements, $id );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		list( $without, $node ) = $result;

		$updated = EMCP_Elementor::insert_node( $without, $parent_id, $node, $index );
		if ( is_wp_error( $updated ) ) {
			return $updated;
		}
		$saved = EMCP_Elementor::save_elements( $post_id, $updated );
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}
		return [ 'element_id' => $id, 'new_parent_id' => $parent_id, 'moved' => true ];
	}

	public static function exec_remove_element( $input = [] ) {
		$input   = is_array( $input ) ? $input : [];
		$post_id = (int) ( $input['post_id'] ?? 0 );
		$id      = (string) ( $input['element_id'] ?? '' );

		$elements = EMCP_Elementor::read_elements( $post_id );
		if ( is_wp_error( $elements ) ) {
			return $elements;
		}
		$result = EMCP_Elementor::remove_node( $elements, $id );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		list( $without, ) = $result;
		$saved = EMCP_Elementor::save_elements( $post_id, $without );
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}
		return [ 'element_id' => $id, 'removed' => true ];
	}

	public static function exec_build_page( $input = [] ) {
		$input    = is_array( $input ) ? $input : [];
		$post_id  = (int) ( $input['post_id'] ?? 0 );
		$specs    = isset( $input['elements'] ) && is_array( $input['elements'] ) ? $input['elements'] : [];
		$replace  = array_key_exists( 'replace', $input ) ? (bool) $input['replace'] : true;

		$existing = [];
		if ( ! $replace ) {
			$existing = EMCP_Elementor::read_elements( $post_id );
			if ( is_wp_error( $existing ) ) {
				return $existing;
			}
		}

		// Reserve existing + intra-batch ids so generated ids stay unique across the tree.
		$taken = EMCP_Elementor::collect_ids( $existing );
		$built = [];
		foreach ( $specs as $spec ) {
			if ( ! is_array( $spec ) ) {
				continue;
			}
			$node = EMCP_Elementor::build_node( $spec, $taken );
			if ( is_wp_error( $node ) ) {
				return $node;
			}
			$built[] = $node;
		}

		$built = array_merge( $existing, $built );

		$saved = EMCP_Elementor::save_elements( $post_id, $built );
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}
		return [ 'post_id' => $post_id, 'top_level' => count( $built ), 'built' => true ];
	}
}
