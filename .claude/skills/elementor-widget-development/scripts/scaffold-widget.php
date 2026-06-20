#!/usr/bin/env php
<?php
/**
 * Scaffold a real Elementor widget into a shared "custom widgets" plugin.
 *
 * Creates the host plugin (bootstrap + auto-discovery loader + dirs) on first run,
 * then stamps a Widget_Base subclass and optional CSS/JS stubs from the templates in
 * ../assets/templates. Purely additive: it never edits existing files and refuses to
 * overwrite a widget that already exists.
 *
 * Usage:
 *   php scaffold-widget.php "Pricing Card" --plugins-dir=wordpress/wp-content/plugins \
 *       [--slug=pricing-card] [--category=custom-widgets] [--icon=eicon-price-table] \
 *       [--with-css] [--with-js] [--plugin=custom-elementor-widgets]
 *
 * Or point straight at the plugin root with --plugin-path=/abs/path/to/plugin
 * (overrides --plugins-dir/--plugin).
 */

error_reporting( E_ALL );

$argv0 = $argv[0];
$args  = array_slice( $argv, 1 );

$opts  = [];
$pos   = [];
foreach ( $args as $a ) {
	if ( substr( $a, 0, 2 ) === '--' ) {
		$kv = explode( '=', substr( $a, 2 ), 2 );
		$opts[ $kv[0] ] = isset( $kv[1] ) ? $kv[1] : true;
	} else {
		$pos[] = $a;
	}
}

function fail( $msg ) {
	fwrite( STDERR, "scaffold-widget: $msg\n" );
	exit( 1 );
}

function studly( $slug ) {
	return str_replace( ' ', '', ucwords( str_replace( [ '-', '_' ], ' ', $slug ) ) );
}

// ---- Resolve inputs -------------------------------------------------------
$title = isset( $pos[0] ) ? trim( $pos[0] ) : '';
if ( '' === $title ) {
	fail( 'missing widget title (first positional arg). Example: php scaffold-widget.php "Pricing Card" --plugins-dir=wordpress/wp-content/plugins' );
}

$slug = isset( $opts['slug'] ) && is_string( $opts['slug'] )
	? $opts['slug']
	: preg_replace( '/-+/', '-', trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( $title ) ), '-' ) );
$slug = trim( preg_replace( '/[^a-z0-9\-]/', '', strtolower( $slug ) ), '-' );
if ( '' === $slug ) {
	fail( 'could not derive a slug; pass --slug=' );
}

$category       = isset( $opts['category'] ) && is_string( $opts['category'] ) ? $opts['category'] : 'custom-widgets';
$category_title = isset( $opts['category-title'] ) && is_string( $opts['category-title'] ) ? $opts['category-title'] : 'Custom Widgets';
$icon           = isset( $opts['icon'] ) && is_string( $opts['icon'] ) ? $opts['icon'] : 'eicon-code';
$plugin_slug    = isset( $opts['plugin'] ) && is_string( $opts['plugin'] ) ? $opts['plugin'] : 'custom-elementor-widgets';
// If pointed at an existing plugin root without --plugin, name the slug after that dir
// (avoids stamping a duplicate, differently-named main file into it).
if ( ! isset( $opts['plugin'] ) && isset( $opts['plugin-path'] ) && is_string( $opts['plugin-path'] ) ) {
	$plugin_slug = basename( rtrim( $opts['plugin-path'], '/' ) );
}
// Sanitize: the slug becomes a directory name and a PHP filename, so keep it path-safe.
$plugin_slug = trim( preg_replace( '/[^a-z0-9\-]/', '', strtolower( $plugin_slug ) ), '-' );
if ( '' === $plugin_slug ) {
	$plugin_slug = 'custom-elementor-widgets';
}
$plugin_name    = isset( $opts['plugin-name'] ) && is_string( $opts['plugin-name'] ) ? $opts['plugin-name'] : ucwords( str_replace( '-', ' ', $plugin_slug ) );
$const_prefix   = isset( $opts['const-prefix'] ) && is_string( $opts['const-prefix'] ) ? strtoupper( $opts['const-prefix'] ) : 'CEW';
$handle_prefix  = isset( $opts['handle-prefix'] ) && is_string( $opts['handle-prefix'] ) ? strtolower( $opts['handle-prefix'] ) : 'cew';
$with_css       = isset( $opts['with-css'] );
$with_js        = isset( $opts['with-js'] );

$studly      = studly( $slug );
$name        = $handle_prefix . '-' . $slug;          // get_name() + JS hook suffix + asset handle
$class_name  = $const_prefix . '_' . str_replace( '-', '_', studly( $slug ) ) . '_Widget';
$loader_cls  = $const_prefix . '_Loader';
$const_lower = strtolower( $const_prefix );

// The title is human-provided (often from an AI/user request) and lands inside generated
// PHP that is later require()'d. Escape it per output context so it can never break out of
// its literal / comment and inject code.
// The PHP template uses the title in BOTH a /* */ docblock and single-quoted string
// literals, so make it safe for both: neutralize '*/' and newlines, then escape \ and '.
$title_php     = addcslashes( str_replace( [ '*/', "\r", "\n" ], [ '* /', ' ', ' ' ], $title ), "\\'" );
$title_comment = str_replace( [ '*/', "\r", "\n" ], [ '* /', ' ', ' ' ], $title ); // /* ... */ CSS/JS comment

// Plugin root
if ( isset( $opts['plugin-path'] ) && is_string( $opts['plugin-path'] ) ) {
	$plugin_path = rtrim( $opts['plugin-path'], '/' );
} else {
	if ( ! isset( $opts['plugins-dir'] ) || ! is_string( $opts['plugins-dir'] ) ) {
		fail( 'pass --plugins-dir=<path to wp-content/plugins> (or --plugin-path=<plugin root>)' );
	}
	$plugin_path = rtrim( $opts['plugins-dir'], '/' ) . '/' . $plugin_slug;
}

$tpl_dir = dirname( __DIR__ ) . '/assets/templates';
if ( ! is_dir( $tpl_dir ) ) {
	fail( "templates dir not found: $tpl_dir" );
}

function render_tpl( $tpl_dir, $file, array $map ) {
	$path = $tpl_dir . '/' . $file;
	$raw  = file_get_contents( $path );
	if ( false === $raw ) {
		fail( "cannot read template: $path" );
	}
	return strtr( $raw, $map );
}

function put( $path, $contents ) {
	$dir = dirname( $path );
	if ( ! is_dir( $dir ) && ! mkdir( $dir, 0755, true ) && ! is_dir( $dir ) ) {
		fail( "cannot create dir: $dir" );
	}
	if ( false === file_put_contents( $path, $contents ) ) {
		fail( "cannot write: $path" );
	}
}

$created = [];

// ---- Create the plugin scaffold if missing --------------------------------
$main_file = $plugin_path . '/' . $plugin_slug . '.php';
if ( ! file_exists( $main_file ) ) {
	$plugin_map = [
		'%%PLUGIN_NAME%%'    => $plugin_name,
		'%%PLUGIN_SLUG%%'    => $plugin_slug,
		'%%CONST_PREFIX%%'   => $const_prefix,
		'%%CONST_LOWER%%'    => $const_lower,
		'%%LOADER_CLASS%%'   => $loader_cls,
		'%%CATEGORY_SLUG%%'  => $category,
		'%%CATEGORY_TITLE%%' => $category_title,
		'%%HANDLE_PREFIX%%'  => $handle_prefix,
	];
	put( $main_file, render_tpl( $tpl_dir, 'plugin-main.php.tmpl', $plugin_map ) );
	put( $plugin_path . '/includes/class-' . $const_lower . '-loader.php', render_tpl( $tpl_dir, 'class-loader.php.tmpl', $plugin_map ) );
	// Ensure asset dirs exist so the loader's glob() never warns.
	@mkdir( $plugin_path . '/assets/css', 0755, true );
	@mkdir( $plugin_path . '/assets/js', 0755, true );
	@mkdir( $plugin_path . '/widgets', 0755, true );
	$created[] = $main_file;
	$created[] = $plugin_path . '/includes/class-' . $const_lower . '-loader.php';
}

// ---- Widget file (refuse overwrite) ---------------------------------------
$widget_file = $plugin_path . '/widgets/class-' . $slug . '-widget.php';
if ( file_exists( $widget_file ) ) {
	fail( "widget already exists: $widget_file (edit it directly, or pick a different --slug)" );
}

$style_depends  = $with_css ? "'" . $name . "'" : '';
$script_depends = $with_js ? "'" . $name . "'" : '';

$widget_map = [
	'%%TITLE%%'          => $title_php,
	'%%NAME%%'           => $name,
	'%%CLASS%%'          => $class_name,
	'%%SLUG%%'           => $slug,
	'%%STUDLY%%'         => $studly,
	'%%ICON%%'           => $icon,
	'%%CATEGORY%%'       => $category,
	'%%PLUGIN_SLUG%%'    => $plugin_slug,
	'%%TEXTDOMAIN%%'     => $plugin_slug,
	'%%STYLE_DEPENDS%%'  => $style_depends,
	'%%SCRIPT_DEPENDS%%' => $script_depends,
];
put( $widget_file, render_tpl( $tpl_dir, 'widget-class.php.tmpl', $widget_map ) );

// CSS/JS templates only embed the title inside a comment header — use the comment-safe form.
$asset_map = array_merge( $widget_map, [ '%%TITLE%%' => $title_comment ] );
$created[] = $widget_file;

if ( $with_css ) {
	$css_file = $plugin_path . '/assets/css/' . $slug . '.css';
	if ( ! file_exists( $css_file ) ) {
		put( $css_file, render_tpl( $tpl_dir, 'widget.css.tmpl', $asset_map ) );
		$created[] = $css_file;
	}
}
if ( $with_js ) {
	$js_file = $plugin_path . '/assets/js/' . $slug . '.js';
	if ( ! file_exists( $js_file ) ) {
		put( $js_file, render_tpl( $tpl_dir, 'widget.js.tmpl', $asset_map ) );
		$created[] = $js_file;
	}
}

// ---- Report ---------------------------------------------------------------
echo "Scaffolded widget '{$title}'\n";
echo "  get_name():  {$name}\n";
echo "  class:       {$class_name}\n";
echo "  category:    {$category}\n";
echo "  JS hook:     frontend/element_ready/{$name}.default\n";
echo "Files created:\n";
foreach ( $created as $f ) {
	echo "  + {$f}\n";
}
echo "\nNext: edit the widget file's register_controls()/render(); then activate & verify\n";
echo "(see the skill's references/verification.md).\n";
