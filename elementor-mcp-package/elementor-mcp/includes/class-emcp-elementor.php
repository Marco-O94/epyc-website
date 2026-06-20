<?php
/**
 * Elementor helper: read/mutate/save the element tree, list widget types, extract control
 * schemas, and generate ids. All operations work on Elementor's native element tree
 * (containers/widgets) — never raw HTML.
 *
 * @package elementor-mcp
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EMCP_Elementor {

	/** Control types that carry no settable value (panel UI only) — skipped in schemas. */
	const UI_ONLY_CONTROLS = [
		'heading', 'divider', 'section', 'tab', 'tabs', 'raw_html', 'button',
		'notice', 'deprecated_notice', 'alert',
	];

	/** Is Elementor available? */
	public static function ready(): bool {
		return did_action( 'elementor/loaded' ) && class_exists( '\Elementor\Plugin' );
	}

	public static function generate_id(): string {
		return \Elementor\Utils::generate_random_string();
	}

	/** Generate an id not already present in $taken (Elementor ids key per-element CSS selectors). */
	public static function unique_id( array $taken = [] ): string {
		do {
			$id = self::generate_id();
		} while ( in_array( $id, $taken, true ) );
		return $id;
	}

	/** Collect every element id in a tree (recursive). */
	public static function collect_ids( array $elements ): array {
		$ids = [];
		foreach ( $elements as $n ) {
			if ( ! empty( $n['id'] ) ) {
				$ids[] = $n['id'];
			}
			if ( ! empty( $n['elements'] ) && is_array( $n['elements'] ) ) {
				$ids = array_merge( $ids, self::collect_ids( $n['elements'] ) );
			}
		}
		return $ids;
	}

	/** True when the modern Container layout experiment is active. */
	public static function container_active(): bool {
		try {
			return \Elementor\Plugin::instance()->experiments->is_feature_active( 'container' );
		} catch ( \Throwable $e ) {
			return true;
		}
	}

	/**
	 * Get the Elementor document for a post, or WP_Error.
	 *
	 * @return \Elementor\Core\Base\Document|\WP_Error
	 */
	public static function get_document( int $post_id ) {
		if ( ! self::ready() ) {
			return new \WP_Error( 'elementor_unavailable', 'Elementor is not loaded.', [ 'status' => 503 ] );
		}
		if ( ! get_post( $post_id ) ) {
			return new \WP_Error( 'not_found', 'Post not found.', [ 'status' => 404 ] );
		}
		$document = \Elementor\Plugin::instance()->documents->get( $post_id );
		if ( ! $document ) {
			return new \WP_Error( 'no_document', 'No Elementor document for this post.', [ 'status' => 400 ] );
		}
		return $document;
	}

	/* ----------------------------------------------------------------- Reads */

	/** List Elementor-built posts/pages. */
	public static function list_pages( array $args = [] ): array {
		if ( ! self::ready() ) {
			return [];
		}
		$query = new \WP_Query( [
			'post_type'      => $args['post_type'] ?? [ 'page', 'post' ],
			'post_status'    => $args['status'] ?? [ 'publish', 'draft', 'pending', 'private' ],
			'posts_per_page' => (int) ( $args['limit'] ?? 50 ),
			'perm'           => 'editable',
			'meta_key'       => '_elementor_edit_mode',
			'meta_value'     => 'builder',
			'orderby'        => 'modified',
			'order'          => 'DESC',
			'no_found_rows'  => true,
		] );

		$pages = [];
		foreach ( $query->posts as $post ) {
			$document = \Elementor\Plugin::instance()->documents->get( $post->ID );
			$pages[] = [
				'id'       => $post->ID,
				'title'    => get_the_title( $post ),
				'status'   => $post->post_status,
				'type'     => $post->post_type,
				'url'      => get_permalink( $post ),
				'edit_url' => $document ? $document->get_edit_url() : '',
			];
		}
		return $pages;
	}

	/** Get the page element tree as components/widgets (recursive). */
	public static function get_structure( int $post_id ) {
		$document = self::get_document( $post_id );
		if ( is_wp_error( $document ) ) {
			return $document;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return new \WP_Error( 'forbidden', 'You are not allowed to read this post.', [ 'status' => 403 ] );
		}
		$elements = $document->get_elements_data();
		return [
			'post_id'  => $post_id,
			'title'    => get_the_title( $post_id ),
			'elements' => self::map_tree( is_array( $elements ) ? $elements : [] ),
		];
	}

	private static function map_tree( array $elements ): array {
		$out = [];
		foreach ( $elements as $el ) {
			if ( ! is_array( $el ) || empty( $el['elType'] ) ) {
				continue;
			}
			$node = [
				'id'     => $el['id'] ?? '',
				'elType' => $el['elType'],
			];
			if ( 'widget' === $el['elType'] && ! empty( $el['widgetType'] ) ) {
				$node['widgetType'] = $el['widgetType'];
				$node['title']      = self::widget_title( $el['widgetType'] );
			}
			$node['settings'] = isset( $el['settings'] ) && is_array( $el['settings'] ) ? $el['settings'] : [];
			$children         = isset( $el['elements'] ) && is_array( $el['elements'] ) ? $el['elements'] : [];
			$node['children'] = self::map_tree( $children );
			$out[]            = $node;
		}
		return $out;
	}

	private static function widget_title( string $type ): string {
		$widget = \Elementor\Plugin::instance()->widgets_manager->get_widget_types( $type );
		return $widget ? $widget->get_title() : $type;
	}

	/** All registered widget types (built-in + custom). */
	public static function list_widget_types(): array {
		if ( ! self::ready() ) {
			return [];
		}
		$types = \Elementor\Plugin::instance()->widgets_manager->get_widget_types();
		$out   = [];
		foreach ( (array) $types as $name => $widget ) {
			$categories = (array) $widget->get_categories();
			$out[]      = [
				'name'       => $name,
				'title'      => $widget->get_title(),
				'icon'       => $widget->get_icon(),
				'categories' => $categories,
				'keywords'   => (array) $widget->get_keywords(),
				'is_custom'  => in_array( 'custom-widgets', $categories, true ),
			];
		}
		usort( $out, function ( $a, $b ) {
			return strcmp( $a['name'], $b['name'] );
		} );
		return $out;
	}

	/** Extract a settings schema for one widget type. */
	public static function get_widget_schema( string $type ) {
		if ( ! self::ready() ) {
			return new \WP_Error( 'elementor_unavailable', 'Elementor is not loaded.', [ 'status' => 503 ] );
		}
		$widget = \Elementor\Plugin::instance()->widgets_manager->get_widget_types( $type );
		if ( ! $widget ) {
			return new \WP_Error( 'unknown_widget', "Unknown widget type: {$type}", [ 'status' => 404 ] );
		}

		$controls = $widget->get_controls();
		$schema   = [];
		foreach ( (array) $controls as $name => $control ) {
			$ctype = $control['type'] ?? '';
			if ( in_array( $ctype, self::UI_ONLY_CONTROLS, true ) ) {
				continue;
			}
			$entry = [
				'name' => $name,
				'type' => $ctype,
			];
			if ( isset( $control['label'] ) && '' !== $control['label'] ) {
				$entry['label'] = wp_strip_all_tags( (string) $control['label'] );
			}
			if ( array_key_exists( 'default', $control ) ) {
				$entry['default'] = $control['default'];
			}
			if ( ! empty( $control['options'] ) && is_array( $control['options'] ) ) {
				$entry['options'] = array_keys( $control['options'] );
			}
			if ( ! empty( $control['tab'] ) ) {
				$entry['tab'] = $control['tab'];
			}
			if ( ! empty( $control['responsive'] ) ) {
				$entry['responsive'] = true;
			}
			$schema[] = $entry;
		}

		return [
			'name'       => $type,
			'title'      => $widget->get_title(),
			'categories' => (array) $widget->get_categories(),
			'controls'   => $schema,
		];
	}

	/* --------------------------------------------------------------- Writes */

	/** Persist an element tree to a document (runs Elementor sanitization + CSS regen). */
	public static function save_elements( int $post_id, array $elements ) {
		$document = self::get_document( $post_id );
		if ( is_wp_error( $document ) ) {
			return $document;
		}
		if ( ! $document->is_editable_by_current_user() ) {
			return new \WP_Error( 'forbidden', 'Current user cannot edit this document.', [ 'status' => 403 ] );
		}
		$document->set_is_built_with_elementor( true );
		$saved = $document->save( [ 'elements' => $elements ] );
		if ( ! $saved || is_wp_error( $saved ) ) {
			return is_wp_error( $saved ) ? $saved : new \WP_Error( 'save_failed', 'Document save failed.', [ 'status' => 500 ] );
		}
		return true;
	}

	public static function read_elements( int $post_id ) {
		$document = self::get_document( $post_id );
		if ( is_wp_error( $document ) ) {
			return $document;
		}
		$elements = $document->get_elements_data();
		return is_array( $elements ) ? $elements : [];
	}

	/** Build a fresh node from a declarative spec; assigns ids recursively. Validates widget types. */
	public static function build_node( array $spec, array &$taken = [] ) {
		$el_type = $spec['elType'] ?? ( ! empty( $spec['widgetType'] ) ? 'widget' : 'container' );

		$id      = self::unique_id( $taken );
		$taken[] = $id;
		$node    = [
			'id'       => $id,
			'elType'   => $el_type,
			'settings' => isset( $spec['settings'] ) && is_array( $spec['settings'] ) ? $spec['settings'] : [],
			'elements' => [],
		];

		if ( 'widget' === $el_type ) {
			$type = $spec['widgetType'] ?? '';
			if ( ! self::widget_exists( $type ) ) {
				return new \WP_Error( 'unknown_widget', "Unknown widget type: {$type}", [ 'status' => 400 ] );
			}
			$node['widgetType'] = $type;
		}

		$children = isset( $spec['elements'] ) && is_array( $spec['elements'] ) ? $spec['elements']
			: ( isset( $spec['children'] ) && is_array( $spec['children'] ) ? $spec['children'] : [] );
		foreach ( $children as $child_spec ) {
			$child = self::build_node( $child_spec, $taken );
			if ( is_wp_error( $child ) ) {
				return $child;
			}
			$node['elements'][] = $child;
		}

		return $node;
	}

	public static function widget_exists( string $type ): bool {
		return (bool) \Elementor\Plugin::instance()->widgets_manager->get_widget_types( $type );
	}

	/** Insert $node under $parent_id (null/'' = root) at optional $index. Returns new tree or WP_Error. */
	public static function insert_node( array $elements, ?string $parent_id, array $node, ?int $index = null ) {
		if ( empty( $parent_id ) ) {
			$elements = self::splice_in( $elements, $node, $index );
			return $elements;
		}
		$found = false;
		$walk  = function ( array $nodes ) use ( &$walk, $parent_id, $node, $index, &$found ) {
			foreach ( $nodes as &$n ) {
				if ( ( $n['id'] ?? '' ) === $parent_id ) {
					$children      = isset( $n['elements'] ) && is_array( $n['elements'] ) ? $n['elements'] : [];
					$n['elements'] = self::splice_in( $children, $node, $index );
					$found         = true;
					return $nodes;
				}
				if ( ! empty( $n['elements'] ) && is_array( $n['elements'] ) ) {
					$n['elements'] = $walk( $n['elements'] );
				}
			}
			unset( $n );
			return $nodes;
		};
		$elements = $walk( $elements );
		if ( ! $found ) {
			return new \WP_Error( 'parent_not_found', "Parent element not found: {$parent_id}", [ 'status' => 404 ] );
		}
		return $elements;
	}

	private static function splice_in( array $children, array $node, ?int $index ): array {
		if ( null === $index || $index < 0 || $index >= count( $children ) ) {
			$children[] = $node;
		} else {
			array_splice( $children, $index, 0, [ $node ] );
		}
		return $children;
	}

	/** Find a node by id (returns the node array or null). */
	public static function find_node( array $elements, string $id ): ?array {
		foreach ( $elements as $n ) {
			if ( ( $n['id'] ?? '' ) === $id ) {
				return $n;
			}
			if ( ! empty( $n['elements'] ) && is_array( $n['elements'] ) ) {
				$hit = self::find_node( $n['elements'], $id );
				if ( null !== $hit ) {
					return $hit;
				}
			}
		}
		return null;
	}

	/** Merge (or replace) settings on the node with $id. */
	public static function update_settings( array $elements, string $id, array $settings, bool $merge = true ) {
		$found = false;
		$walk  = function ( array $nodes ) use ( &$walk, $id, $settings, $merge, &$found ) {
			foreach ( $nodes as &$n ) {
				if ( ( $n['id'] ?? '' ) === $id ) {
					$current      = isset( $n['settings'] ) && is_array( $n['settings'] ) ? $n['settings'] : [];
					$n['settings'] = $merge ? array_merge( $current, $settings ) : $settings;
					$found        = true;
				} elseif ( ! empty( $n['elements'] ) && is_array( $n['elements'] ) ) {
					$n['elements'] = $walk( $n['elements'] );
				}
			}
			unset( $n );
			return $nodes;
		};
		$elements = $walk( $elements );
		if ( ! $found ) {
			return new \WP_Error( 'element_not_found', "Element not found: {$id}", [ 'status' => 404 ] );
		}
		return $elements;
	}

	/** Remove the node with $id (and its descendants). Returns [tree, removedNode]. */
	public static function remove_node( array $elements, string $id ) {
		$removed = null;
		$walk    = function ( array $nodes ) use ( &$walk, $id, &$removed ) {
			$result = [];
			foreach ( $nodes as $n ) {
				if ( ( $n['id'] ?? '' ) === $id ) {
					$removed = $n;
					continue;
				}
				if ( ! empty( $n['elements'] ) && is_array( $n['elements'] ) ) {
					$n['elements'] = $walk( $n['elements'] );
				}
				$result[] = $n;
			}
			return $result;
		};
		$elements = $walk( $elements );
		if ( null === $removed ) {
			return new \WP_Error( 'element_not_found', "Element not found: {$id}", [ 'status' => 404 ] );
		}
		return [ $elements, $removed ];
	}
}
