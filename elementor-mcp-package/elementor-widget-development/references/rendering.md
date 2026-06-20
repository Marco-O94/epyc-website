# Rendering & Editor Preview

Two output methods: `render()` (PHP, front end + editor fallback) and `content_template()`
(JS, instant editor preview). Escaping is mandatory in both.

## render() — the front end

```php
protected function render(): void {
	$settings = $this->get_settings_for_display();

	if ( '' === $settings['title'] ) {
		return; // nothing to show
	}

	$tag = in_array( $settings['tag'], [ 'h1','h2','h3','h4','div','span' ], true )
		? $settings['tag'] : 'h2';

	// Build attributes on a named element handle, then print them.
	$this->add_render_attribute( 'wrapper', 'class', 'cew-example' );
	$this->add_render_attribute( 'wrapper', 'data-mode', $settings['mode'] );
	?>
	<div <?php $this->print_render_attribute_string( 'wrapper' ); ?>>
		<<?php echo esc_attr( $tag ); ?> class="cew-title">
			<?php echo esc_html( $settings['title'] ); ?>
		</<?php echo esc_attr( $tag ); ?>>
	</div>
	<?php
}
```

- `get_settings_for_display()` (not `get_settings()`) resolves dynamic tags and is the
  correct accessor in `render()`.
- `add_render_attribute( $handle, $key, $value )` accumulates attributes; classes append,
  so you can call it repeatedly. `print_render_attribute_string( $handle )` echoes them
  already escaped. `get_render_attribute_string( $handle )` returns the string instead.
- You do **not** add the outer Elementor wrapper or entrance-animation classes — Elementor
  wraps the widget for you. Your markup is the inner content.

## Escaping — never skip it

| Context                         | Function                        |
|---------------------------------|---------------------------------|
| Visible text                    | `esc_html()`                    |
| Attribute value                 | `esc_attr()`                    |
| URL (href/src)                  | `esc_url()`                     |
| Rich text (WYSIWYG/TEXTAREA html)| `wp_kses_post()`               |
| Inline JSON for a data-attr     | `wp_json_encode()` + `esc_attr` |

A user-controlled value that lands in the DOM unescaped is a stored-XSS hole. Treat every
`$settings[...]` as untrusted.

## Links

`URL` controls return `{ url, is_external, nofollow }`. Use Elementor's helper so target
and rel are handled:

```php
if ( ! empty( $settings['link']['url'] ) ) {
	$this->add_link_attributes( 'link', $settings['link'] );
	echo '<a ' . $this->get_render_attribute_string( 'link' ) . '>' . esc_html( $settings['cta'] ) . '</a>';
}
```

## Media (images)

```php
// Quick: just the URL.
if ( ! empty( $settings['image']['url'] ) ) {
	echo '<img src="' . esc_url( $settings['image']['url'] ) . '" alt="' .
		esc_attr( $settings['image']['alt'] ?? '' ) . '">';
}
// Better: responsive srcset honoring the chosen image size group control.
echo \Elementor\Group_Control_Image_Size::get_attachment_image_html( $settings, 'image_size', 'image' );
```

## Repeaters

```php
protected function render(): void {
	$settings = $this->get_settings_for_display();
	if ( empty( $settings['items'] ) ) {
		return;
	}
	echo '<ul class="cew-list">';
	foreach ( $settings['items'] as $index => $item ) {
		$key = $this->get_repeater_setting_key( 'text', 'items', $index );
		$this->add_render_attribute( $key, 'class', 'cew-list-item' );
		$this->add_inline_editing_attributes( $key ); // lets the user edit text in-canvas
		echo '<li ' . $this->get_render_attribute_string( $key ) . '>' . esc_html( $item['text'] ) . '</li>';
	}
	echo '</ul>';
}
```

## content_template() — instant editor preview

Without `content_template()`, the editor re-renders via PHP over AJAX on every change —
correct, but laggy. With it, the panel updates instantly client-side. It is an
Underscore.js template mirroring `render()`.

```php
protected function content_template(): void {
	?>
	<#
	var tag = [ 'h1','h2','h3','h4','div','span' ].indexOf( settings.tag ) !== -1 ? settings.tag : 'h2';
	view.addRenderAttribute( 'wrapper', 'class', 'cew-example' );
	#>
	<div {{{ view.getRenderAttributeString( 'wrapper' ) }}}>
		<{{{ tag }}} class="cew-title">{{{ settings.title }}}</{{{ tag }}}>
	</div>
	<?php
}
```

- `{{ value }}` escapes; `{{{ value }}}` prints raw (use only for trusted markup).
- `settings` is the JS settings object; `view` mirrors the PHP render-attribute helpers
  (`addRenderAttribute`, `getRenderAttributeString`, `getRepeaterSettingKey`,
  `addInlineEditingAttributes`).
- Keep the two in sync. If the markup is complex or output depends on PHP/WordPress
  functions (e.g. `wp_oembed_get`, shortcodes), it is fine to **omit `content_template()`**
  and let Elementor fall back to the PHP `render()` — simpler and guaranteed consistent.

## When the markup is identical in both: render in PHP only

For widgets whose output needs server data, skip `content_template()` entirely. The editor
will call `render()`. The tradeoff is a slightly slower live preview, not correctness.
