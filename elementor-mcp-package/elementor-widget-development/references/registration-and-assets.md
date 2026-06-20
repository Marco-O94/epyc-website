# Registration & Assets

How the host plugin boots, registers a custom panel category, auto-discovers and
registers widgets, and loads per-widget CSS/JS only when needed.

## Why a shared plugin (not the theme, not per-widget plugins)

- **Not the theme** — widgets must survive theme switches; a theme `functions.php` ties
  them to one theme and is wiped on theme update.
- **One shared plugin** — a single `elementor/widgets/register` hook, one panel category,
  one place for shared assets. Adding a widget is dropping a file in `widgets/`.

Plugin layout:

```
custom-elementor-widgets/
├── custom-elementor-widgets.php      # bootstrap: guards + hooks
├── includes/
│   └── class-cew-loader.php          # category + asset + widget auto-registration
├── widgets/
│   └── class-<slug>-widget.php       # one Widget_Base subclass per file
└── assets/
    ├── css/<slug>.css                # optional, handle = cew-<slug>
    └── js/<slug>.js                  # optional, handle = cew-<slug>
```

## Bootstrap (main plugin file)

Guard everything on Elementor being loaded — if Elementor is inactive, fail quietly with
an admin notice instead of fataling.

```php
<?php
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
	// Minimum Elementor version (optional but recommended).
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

// If Elementor is missing entirely, tell the admin.
add_action( 'admin_notices', function () {
	if ( did_action( 'elementor/loaded' ) ) {
		return;
	}
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	echo '<div class="notice notice-warning"><p>' .
		esc_html__( 'Custom Elementor Widgets requires Elementor to be installed and active.', 'custom-elementor-widgets' ) .
		'</p></div>';
} );
```

## The loader: category + auto-discovery

The loader does three things on the right hooks. Auto-discovery means **you never edit
this file when adding a widget** — drop the file in `widgets/`, drop assets in `assets/`.

```php
<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class CEW_Loader {

	const CATEGORY = 'custom-widgets';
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
	}

	/** Custom panel category so the widgets group together. */
	public function register_category( $elements_manager ) {
		$elements_manager->add_category( self::CATEGORY, [
			'title' => esc_html__( 'Custom Widgets', 'custom-elementor-widgets' ),
			'icon'  => 'eicon-flash',
		] );
	}

	/**
	 * Register a style handle "cew-<file>" for every assets/css/*.css.
	 * Registering (not enqueuing) means Elementor only loads it when a widget
	 * that lists it in get_style_depends() is actually on the page.
	 */
	public function register_styles() {
		foreach ( glob( CEW_PATH . 'assets/css/*.css' ) as $file ) {
			$slug = basename( $file, '.css' );
			wp_register_style(
				'cew-' . $slug,
				CEW_URL . 'assets/css/' . basename( $file ),
				[],
				CEW_VERSION
			);
		}
	}

	/** Same for JS: handle "cew-<file>", depends on elementor-frontend. */
	public function register_scripts() {
		foreach ( glob( CEW_PATH . 'assets/js/*.js' ) as $file ) {
			$slug = basename( $file, '.js' );
			wp_register_script(
				'cew-' . $slug,
				CEW_URL . 'assets/js/' . basename( $file ),
				[ 'elementor-frontend' ],
				CEW_VERSION,
				true
			);
		}
	}

	/**
	 * Require every widgets/*.php and register any newly declared class that
	 * extends \Elementor\Widget_Base. No manual list to maintain.
	 */
	public function register_widgets( $widgets_manager ) {
		$before = get_declared_classes();

		foreach ( glob( CEW_PATH . 'widgets/*.php' ) as $file ) {
			require_once $file;
		}

		$new = array_diff( get_declared_classes(), $before );
		foreach ( $new as $class ) {
			if ( is_subclass_of( $class, '\Elementor\Widget_Base' ) ) {
				$widgets_manager->register( new $class() );
			}
		}
	}
}
```

### Why register on `after_register_styles/scripts`

Elementor maintains its own asset registry. Registering your handles on
`elementor/frontend/after_register_styles` and `..._scripts` lets a widget declare them as
dependencies and have Elementor enqueue them **only on pages where that widget is used** —
the per-widget performance win. Do not `wp_enqueue_*` globally on `wp_enqueue_scripts`;
that loads assets on every page whether the widget is present or not.

### A widget consumes its assets like this

```php
public function get_style_depends(): array {
	return [ 'cew-pricing-card' ]; // matches assets/css/pricing-card.css
}

public function get_script_depends(): array {
	return [ 'cew-pricing-card' ]; // matches assets/js/pricing-card.js
}
```

## Registering a custom category — the gotcha

`get_categories()` on the widget must return the **same slug** you registered
(`'custom-widgets'`). If the slug does not match a registered category, the widget falls
back to "General" or may not surface where you expect.

```php
public function get_categories(): array {
	return [ 'custom-widgets' ];
}
```

## Alternative hooks reference (for context)

- `elementor/widgets/register` — current hook (Elementor 3.5+). The manager arg exposes
  `->register( $widget_instance )`.
- Deprecated: `elementor/widgets/widgets_registered` + `register_widget_type()` — do not
  use in new code.
- `elementor/elements/categories_registered` — add panel categories.
- `elementor/frontend/after_register_styles` / `after_register_scripts` — register handles
  for per-widget dependency loading.
- `elementor/editor/after_enqueue_styles` — enqueue editor-only panel styling if needed.
