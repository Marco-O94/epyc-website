# Widget Anatomy & Controls

The shape of a `\Elementor\Widget_Base` subclass and the control catalog you build inside
`register_controls()`.

## Class skeleton

```php
<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CEW_Example_Widget extends \Elementor\Widget_Base {

	// --- Identity (required) ---
	public function get_name(): string {
		return 'cew-example';                       // unique machine name; matches JS hook
	}
	public function get_title(): string {
		return esc_html__( 'Example', 'custom-elementor-widgets' );
	}
	public function get_icon(): string {
		return 'eicon-code';                        // any eicon-* (Elementor icon font)
	}
	public function get_categories(): array {
		return [ 'custom-widgets' ];                // must match a registered category slug
	}
	public function get_keywords(): array {
		return [ 'example', 'custom' ];             // panel search terms
	}

	// --- Assets (optional; only if the widget has its own CSS/JS) ---
	public function get_style_depends(): array  { return [ 'cew-example' ]; }
	public function get_script_depends(): array { return [ 'cew-example' ]; }

	// --- Controls (required) ---
	protected function register_controls(): void { /* sections + controls */ }

	// --- Output ---
	protected function render(): void { /* PHP front-end HTML */ }
	protected function content_template(): void { /* JS editor preview (optional) */ }
}
```

`get_name()` is load-bearing: it is the panel id, the `data-widget_type` value
(`<name>.default`), and the suffix of the JS handler hook. Keep it stable; renaming it
orphans existing placements in saved pages.

### Optional behavior flags

```php
public function has_widget_inner_wrapper(): bool { return false; } // leaner DOM; you own the wrapper
protected function is_dynamic_content(): bool   { return false; }  // allow output caching (true if per-request)
```

## Sections and tabs

Controls live inside sections. Each section is pinned to a tab:

- `\Elementor\Controls_Manager::TAB_CONTENT` — what the user types/picks (the data).
- `\Elementor\Controls_Manager::TAB_STYLE` — appearance; these should drive CSS via
  `selectors`, not PHP.
- `\Elementor\Controls_Manager::TAB_ADVANCED` — Elementor already injects margin/padding,
  motion effects, entrance animation, custom CSS classes here automatically.

```php
protected function register_controls(): void {
	$this->start_controls_section( 'section_content', [
		'label' => esc_html__( 'Content', 'custom-elementor-widgets' ),
		'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
	] );
	// add_control(...) calls here
	$this->end_controls_section();

	$this->start_controls_section( 'section_style', [
		'label' => esc_html__( 'Style', 'custom-elementor-widgets' ),
		'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
	] );
	// style add_control(...) calls here
	$this->end_controls_section();
}
```

## Control catalog (the ones you actually use)

All via `\Elementor\Controls_Manager::`. Common args: `label`, `default`, `description`,
`placeholder`, `label_block`, `separator`, `condition`, `dynamic`, `selectors`.

```php
// TEXT — short string. input_type can be 'url', 'email', 'tel', 'number'.
$this->add_control( 'title', [
	'label' => esc_html__( 'Title', 'custom-elementor-widgets' ),
	'type'  => \Elementor\Controls_Manager::TEXT,
	'default' => esc_html__( 'Hello', 'custom-elementor-widgets' ),
	'label_block' => true,
] );

// TEXTAREA / WYSIWYG — multi-line / rich text (render with wp_kses_post).
$this->add_control( 'desc', [ 'label' => 'Text', 'type' => \Elementor\Controls_Manager::TEXTAREA ] );
$this->add_control( 'body', [ 'label' => 'Body', 'type' => \Elementor\Controls_Manager::WYSIWYG ] );

// NUMBER — numeric with bounds.
$this->add_control( 'count', [
	'label' => 'Count', 'type' => \Elementor\Controls_Manager::NUMBER,
	'min' => 0, 'max' => 100000, 'step' => 1, 'default' => 100,
] );

// SELECT — dropdown.
$this->add_control( 'tag', [
	'label' => 'HTML Tag', 'type' => \Elementor\Controls_Manager::SELECT,
	'options' => [ 'h2' => 'H2', 'h3' => 'H3', 'div' => 'div' ], 'default' => 'h2',
] );

// CHOOSE — icon button group (great for alignment).
$this->add_control( 'align', [
	'label' => 'Alignment', 'type' => \Elementor\Controls_Manager::CHOOSE,
	'options' => [
		'left'   => [ 'title' => 'Left',   'icon' => 'eicon-text-align-left' ],
		'center' => [ 'title' => 'Center', 'icon' => 'eicon-text-align-center' ],
		'right'  => [ 'title' => 'Right',  'icon' => 'eicon-text-align-right' ],
	],
	'default' => 'center',
	'selectors' => [ '{{WRAPPER}} .cew-example' => 'text-align: {{VALUE}};' ],
] );

// SWITCHER — yes/'' toggle. Read as $settings['x'] === 'yes'.
$this->add_control( 'show_icon', [
	'label' => 'Show icon', 'type' => \Elementor\Controls_Manager::SWITCHER,
	'default' => 'yes', 'return_value' => 'yes',
] );

// COLOR — pairs with selectors.
$this->add_control( 'color', [
	'label' => 'Color', 'type' => \Elementor\Controls_Manager::COLOR,
	'selectors' => [ '{{WRAPPER}} .cew-example' => 'color: {{VALUE}};' ],
] );

// SLIDER — value + unit. Use {{SIZE}}{{UNIT}} in selectors.
$this->add_control( 'size', [
	'label' => 'Size', 'type' => \Elementor\Controls_Manager::SLIDER,
	'size_units' => [ 'px', 'em', 'rem', '%' ],
	'range' => [ 'px' => [ 'min' => 8, 'max' => 200 ] ],
	'default' => [ 'unit' => 'px', 'size' => 48 ],
	'selectors' => [ '{{WRAPPER}} .cew-number' => 'font-size: {{SIZE}}{{UNIT}};' ],
] );

// DIMENSIONS — 4-side box (margin/padding/radius). {{TOP}}{{RIGHT}}{{BOTTOM}}{{LEFT}}.
$this->add_control( 'padding', [
	'label' => 'Padding', 'type' => \Elementor\Controls_Manager::DIMENSIONS,
	'size_units' => [ 'px', 'em', '%' ],
	'selectors' => [ '{{WRAPPER}} .cew-example' =>
		'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
] );

// MEDIA / URL / ICONS — pickers.
$this->add_control( 'image', [ 'label' => 'Image', 'type' => \Elementor\Controls_Manager::MEDIA,
	'default' => [ 'url' => \Elementor\Utils::get_placeholder_image_src() ] ] );
$this->add_control( 'link', [ 'label' => 'Link', 'type' => \Elementor\Controls_Manager::URL,
	'placeholder' => 'https://…', 'default' => [ 'url' => '' ] ] );
$this->add_control( 'icon', [ 'label' => 'Icon', 'type' => \Elementor\Controls_Manager::ICONS,
	'default' => [ 'value' => 'fas fa-star', 'library' => 'fa-solid' ] ] );
```

### Responsive controls

Use `add_responsive_control()` (same args) for anything that should differ per
breakpoint — Elementor generates the device tabs and the responsive selectors for you.

```php
$this->add_responsive_control( 'gap', [
	'label' => 'Gap', 'type' => \Elementor\Controls_Manager::SLIDER,
	'selectors' => [ '{{WRAPPER}} .cew-grid' => 'gap: {{SIZE}}{{UNIT}};' ],
] );
```

### Repeater — variable-length lists

```php
$repeater = new \Elementor\Repeater();
$repeater->add_control( 'text', [ 'label' => 'Text', 'type' => \Elementor\Controls_Manager::TEXT,
	'default' => 'Item', 'label_block' => true ] );
$repeater->add_control( 'link', [ 'label' => 'Link', 'type' => \Elementor\Controls_Manager::URL ] );

$this->add_control( 'items', [
	'label'   => 'Items',
	'type'    => \Elementor\Controls_Manager::REPEATER,
	'fields'  => $repeater->get_controls(),
	'default' => [ [ 'text' => 'Item #1' ], [ 'text' => 'Item #2' ] ],
	'title_field' => '{{{ text }}}', // panel row label (Underscore syntax)
] );
```

## Group controls — typography, border, shadow, background

These add a whole cluster of fields and target one `selector` (string, not array). Prefer
them over hand-rolling font/border controls.

```php
$this->add_group_control( \Elementor\Group_Control_Typography::get_type(), [
	'name' => 'title_typo', 'selector' => '{{WRAPPER}} .cew-title',
] );
$this->add_group_control( \Elementor\Group_Control_Border::get_type(), [
	'name' => 'box_border', 'selector' => '{{WRAPPER}} .cew-box',
] );
$this->add_group_control( \Elementor\Group_Control_Box_Shadow::get_type(), [
	'name' => 'box_shadow', 'selector' => '{{WRAPPER}} .cew-box',
] );
$this->add_group_control( \Elementor\Group_Control_Background::get_type(), [
	'name' => 'bg', 'types' => [ 'classic', 'gradient' ], 'selector' => '{{WRAPPER}} .cew-box',
] );
// Also: Group_Control_Text_Shadow, Group_Control_Css_Filter, Group_Control_Image_Size.
```

## Selectors — the mechanism that makes styling code-free

A control with `selectors` writes CSS directly; you do **not** read it in `render()`.
Elementor scopes `{{WRAPPER}}` to this widget instance, so styles never leak.

- `{{VALUE}}` — the raw value (color, choose value…).
- `{{SIZE}}{{UNIT}}` — slider value + unit.
- `{{TOP}}{{RIGHT}}{{BOTTOM}}{{LEFT}}{{UNIT}}` — dimensions.
- Multiple props in one rule, and multiple selectors per control, are allowed:

```php
'selectors' => [
	'{{WRAPPER}} .cew-title' => 'color: {{VALUE}}; border-color: {{VALUE}};',
	'{{WRAPPER}} .cew-title a' => 'color: {{VALUE}};',
],
```

Rule of thumb: **if a control only changes appearance, give it `selectors` and don't touch
it in `render()`.** Only read a setting in `render()` when it changes the markup/content.

## Conditional controls

Show a control only when another control has a given value:

```php
$this->add_control( 'custom_text', [
	'label' => 'Custom', 'type' => \Elementor\Controls_Manager::TEXT,
	'condition' => [ 'mode' => 'custom' ], // shows only when the 'mode' SELECT === 'custom'
] );
```

For values stored as objects (e.g. a CHOOSE used as a toggle), use `'mode[value]' => '…'`.
