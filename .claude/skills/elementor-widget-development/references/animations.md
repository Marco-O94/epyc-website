# Animations

Three tiers, lightest first. Pick the lowest tier that satisfies the request — do not reach
for JS when CSS suffices, and do not write CSS for what Elementor already gives free.
Every tier must respect `prefers-reduced-motion`.

| Tier | Mechanism | Use when | Cost |
|------|-----------|----------|------|
| 1 | Built-in entrance / hover | "fade/slide in", standard hover lift | none (free) |
| 2 | Scoped CSS `@keyframes` | bespoke looping/transition motion, no logic | one CSS file |
| 3 | JS frontend handler | scroll-triggered counters, parallax, anything stateful/interactive | CSS + JS |

---

## Tier 1 — Built-in entrance & hover animations (free)

Any widget extending `Widget_Base` automatically gets **Advanced → Motion Effects →
Entrance Animation** and Elementor handles the `animated`/`elementor-invisible` classes and
`data-settings`. The user picks fade/slide/zoom/etc. and a delay — no code at all. Mention
this first; it covers most "make it animate in" asks.

If you want a dedicated animation control inside your own Content/Style section (rather than
the Advanced tab), Elementor ships the control types:

```php
$this->add_control( 'entrance', [
	'label' => esc_html__( 'Entrance Animation', 'custom-elementor-widgets' ),
	'type'  => \Elementor\Controls_Manager::ANIMATION, // dropdown of Animate.css entrances
] );
$this->add_control( 'hover_fx', [
	'label' => esc_html__( 'Hover Animation', 'custom-elementor-widgets' ),
	'type'  => \Elementor\Controls_Manager::HOVER_ANIMATION, // applies elementor-animation-* class
] );
```

`HOVER_ANIMATION` outputs an `elementor-animation-<value>` class — add it to your element:

```php
if ( $settings['hover_fx'] ) {
	$this->add_render_attribute( 'wrapper', 'class', 'elementor-animation-' . $settings['hover_fx'] );
}
```

---

## Tier 2 — Scoped CSS animations

For motion that is purely declarative (a pulse, a gradient shift, a continuous float, a
hover transition beyond the presets). Put `@keyframes` and rules in the widget's CSS file
(`assets/css/<slug>.css`, loaded via `get_style_depends()`), scoped under a class you own so
nothing leaks.

```css
/* assets/css/badge.css */
@keyframes cew-badge-pulse {
	0%, 100% { transform: scale(1); }
	50%      { transform: scale(1.06); }
}

.cew-badge { animation: cew-badge-pulse 2s ease-in-out infinite; }

/* Expose timing to controls via selectors (see below) */
.cew-badge { transition: transform .25s ease, box-shadow .25s ease; }
.cew-badge:hover { transform: translateY(-4px); }

@media (prefers-reduced-motion: reduce) {
	.cew-badge { animation: none; transition: none; }
}
```

Wire duration/delay/easing to controls so the editor stays code-free — a `SLIDER` whose
`selectors` write the CSS custom property or the `animation-duration`:

```php
$this->add_control( 'anim_duration', [
	'label' => esc_html__( 'Animation Duration', 'custom-elementor-widgets' ),
	'type'  => \Elementor\Controls_Manager::SLIDER,
	'size_units' => [ 's', 'ms' ],
	'range' => [ 's' => [ 'min' => 0.2, 'max' => 6, 'step' => 0.1 ] ],
	'default' => [ 'unit' => 's', 'size' => 2 ],
	'selectors' => [ '{{WRAPPER}} .cew-badge' => 'animation-duration: {{SIZE}}{{UNIT}};' ],
] );
```

Always include the `prefers-reduced-motion` block — it is the accessibility floor.

---

## Tier 3 — JS frontend handler (scroll-triggered / interactive)

For animations driven by logic: count-ups, scroll reveals with `IntersectionObserver`,
typed text, parallax, anything that reacts to events. Use Elementor's handler system so it
initializes the same way on the front end **and inside the editor**, and re-inits when the
user edits the widget.

### The hook contract

```js
// assets/js/badge.js
( function () {
	'use strict';

	var reduceMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	function initBadge( $scope ) {
		// $scope is the widget's jQuery element. Find your inner node.
		var el = $scope[0].querySelector( '.cew-badge' );
		if ( ! el ) { return; }

		if ( reduceMotion ) {
			el.classList.add( 'is-done' ); // jump to final state, no motion
			return;
		}

		var io = new IntersectionObserver( function ( entries, obs ) {
			entries.forEach( function ( entry ) {
				if ( entry.isIntersecting ) {
					el.classList.add( 'is-animating' );
					obs.unobserve( entry.target ); // run once
				}
			} );
		}, { threshold: 0.4 } );

		io.observe( el );
	}

	// Runs on the front end AND in the editor; <name> must equal get_name().
	jQuery( window ).on( 'elementor/frontend/init', function () {
		elementorFrontend.hooks.addAction( 'frontend/element_ready/cew-badge.default', initBadge );
	} );
} )();
```

- The hook name is `frontend/element_ready/<get_name()>.default`. If it does not match
  `get_name()`, the handler never fires — the #1 Tier-3 bug.
- `elementorFrontend.hooks.addAction` must be registered inside the
  `elementor/frontend/init` event so `elementorFrontend` exists.
- Register the script with `[ 'elementor-frontend' ]` as a dependency (the auto-discovery
  loader in `references/registration-and-assets.md` does this) and declare it from the
  widget via `get_script_depends()`.

### Editor-aware behavior

In the editor, widgets re-render on every control change, so a "run once" animation will
replay — usually fine. When replaying is wrong, or when the animation would fight the
editor (e.g. moving the element), guard it:

```js
if ( elementorFrontend.isEditMode() ) {
	el.classList.add( 'is-done' ); // show final state in editor, skip the motion
	return;
}
```

### Reading widget settings in JS

If the animation needs control values (duration, target number…), read them from the
element settings rather than hardcoding:

```js
var $widget = $scope.find( '.elementor-widget-container' );
// Preferred: expose values you need as data-attributes from render() and read them:
var duration = parseInt( el.getAttribute( 'data-duration' ), 10 ) || 2000;
```

Emit those data-attributes in `render()` (escaped) so the JS has what it needs without an
Elementor settings round-trip:

```php
$this->add_render_attribute( 'badge', 'data-duration', (int) $settings['anim_duration']['size'] );
```

### CSS still does the visual part

Tier 3 JS toggles a class; the actual motion lives in CSS (with the reduced-motion guard):

```css
.cew-badge { opacity: 0; transform: translateY(16px); }
.cew-badge.is-animating { animation: cew-rise .6s ease forwards; }
.cew-badge.is-done { opacity: 1; transform: none; }
@keyframes cew-rise { to { opacity: 1; transform: none; } }
@media (prefers-reduced-motion: reduce) {
	.cew-badge { opacity: 1; transform: none; animation: none; }
}
```

---

## Accessibility checklist for any animation

- [ ] `@media (prefers-reduced-motion: reduce)` neutralizes motion (final visual state still correct).
- [ ] No animation traps focus or blocks interaction.
- [ ] Looping/auto motion is subtle; nothing flashes > 3×/sec (seizure safety).
- [ ] Content is fully readable with JS disabled (don't leave it `opacity:0` if JS never runs — gate the `opacity:0` behind a class the JS adds, or use a `no-js`/IntersectionObserver-absent fallback).
