<?php
/**
 * Auto-discovery loader: registers the panel category, per-widget assets, and every
 * Widget_Base subclass dropped into widgets/. Adding a widget needs no edits here.
 *
 * Asset naming: name CSS/JS files WITHOUT the "cew-" prefix (e.g. countup-stat.css). The
 * registered handle is "cew-" + filename, which must equal the widget's get_name() that
 * get_style_depends()/get_script_depends() return.
 *
 * @package custom-elementor-widgets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class CEW_Loader {

	const CATEGORY = 'custom-widgets';
	const HANDLE_PREFIX = 'cew-';

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'elementor/elements/categories_registered', [ $this, 'register_category' ] );
		add_action( 'elementor/frontend/after_register_styles',  [ $this, 'register_styles' ] );
		add_action( 'elementor/frontend/after_register_scripts', [ $this, 'register_scripts' ] );
		add_action( 'elementor/widgets/register', [ $this, 'register_widgets' ] );
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_site_assets' ] );
	}

	public function register_category( $elements_manager ) {
		$elements_manager->add_category( self::CATEGORY, [
			'title' => esc_html__( 'Custom Widgets', 'custom-elementor-widgets' ),
			'icon'  => 'eicon-flash',
		] );
	}

	public function register_styles() {
		foreach ( glob( CEW_PATH . 'assets/css/*.css' ) as $file ) {
			wp_register_style(
				self::HANDLE_PREFIX . basename( $file, '.css' ),
				CEW_URL . 'assets/css/' . basename( $file ),
				[],
				CEW_VERSION
			);
		}
	}

	public function register_scripts() {
		foreach ( glob( CEW_PATH . 'assets/js/*.js' ) as $file ) {
			wp_register_script(
				self::HANDLE_PREFIX . basename( $file, '.js' ),
				CEW_URL . 'assets/js/' . basename( $file ),
				[ 'elementor-frontend' ],
				CEW_VERSION,
				true
			);
		}
	}

	/**
	 * Site-wide assets (fonts, :root vars, .epyc-* utility classes used by native Elementor
	 * widgets across the page, and the scroll-reveal script). These are not tied to any one
	 * widget, so they are enqueued globally on the front end — replacing the raw HTML/CSS/JS
	 * blocks that previously carried them.
	 */
	public function enqueue_site_assets() {
		if ( file_exists( CEW_PATH . 'assets/site/epyc-theme.css' ) ) {
			wp_enqueue_style( 'epyc-theme', CEW_URL . 'assets/site/epyc-theme.css', [], CEW_VERSION );
		}
		if ( file_exists( CEW_PATH . 'assets/site/epyc-theme.js' ) ) {
			wp_enqueue_script( 'epyc-theme', CEW_URL . 'assets/site/epyc-theme.js', [], CEW_VERSION, true );
		}
	}

	public function register_widgets( $widgets_manager ) {
		$before = get_declared_classes();

		foreach ( glob( CEW_PATH . 'widgets/*.php' ) as $file ) {
			require_once $file;
		}

		foreach ( array_diff( get_declared_classes(), $before ) as $class ) {
			if ( is_subclass_of( $class, '\Elementor\Widget_Base' ) ) {
				// Skip abstract / non-instantiable base classes a widget file may declare.
				$ref = new \ReflectionClass( $class );
				if ( $ref->isInstantiable() ) {
					$widgets_manager->register( new $class() );
				}
			}
		}
	}
}
