---
name: elementor-widget-development
description: >-
  Build real, native Elementor widgets from scratch — PHP classes extending
  \Elementor\Widget_Base that show up in the Elementor editor panel with their own
  controls, style options, and optional animations. USE THIS whenever the user wants to
  "create / build / add an Elementor widget", a "custom Elementor element", a "reusable
  Elementor component / block", or an "animated Elementor widget", and whenever they
  want something added to the Elementor panel rather than to one single page. This is
  the correct path INSTEAD of pasting markup into Elementor's HTML/Code widget or a
  Shortcode/Custom-HTML block — if you find yourself about to deliver reusable UI by
  stuffing HTML into an HTML widget, stop and use this skill to make a proper widget.
  Covers controls, frontend rendering, live editor preview, per-widget CSS/JS assets,
  custom panel categories, registration, and animations (entrance, CSS keyframes, and
  JS frontend handlers). Also use it to add controls/animations to a widget that already
  exists in a custom widgets plugin. IMPORTANT — apply DRY first: before creating any new
  widget (especially while assembling a page), check whether a built-in Elementor widget
  (Heading for a title, Text Editor for a paragraph, Button for a CTA, Image, Icon Box,
  Tabs, Counter…) or an already-created custom widget already fits, and reuse it; only
  build a NEW widget type when nothing existing covers the need.
compatibility: >-
  WordPress + Elementor (free is enough) 3.5+ or 4.x, classic Widget_Base API, PHP 7.4+.
  The widget code is environment-agnostic. The verification helpers assume the local
  Docker WordPress in this repo (http://localhost:8084) — see references/verification.md.
---

# Elementor Widget Development

Create genuine Elementor widgets: PHP classes that register into the editor, expose
typed controls (text, color, slider, repeater, typography…), render escaped HTML on the
front end, preview live in the editor, and ship their own scoped CSS/JS — including
animations when asked.

## The rule that defines this skill

Deliver a **widget**, not an HTML dump. The whole point is that the user (or their
client) can drop the element from the Elementor panel, then tweak its text, colors,
spacing, and motion through real controls — no code touching. So:

- ✅ A PHP class extending `\Elementor\Widget_Base`, with `register_controls()` for the
  options and `render()` for the output, living in a plugin and appearing in the panel.
- ❌ Markup pasted into the **HTML widget**, a **Shortcode**, or `add-custom-js`/raw
  `<script>` blocks. Those are page content, not reusable widgets, and have no controls.

If a request sounds like "put this section/animation on the page", first ask whether it
should be a reusable widget (almost always yes here) — then build the widget.

## Before building anything: reuse first (DRY)

Creating a new widget type is the **last** resort, not the first move. Before scaffolding
anything — especially while assembling a page — confirm the need isn't already met:

1. **Is there a built-in Elementor widget for it?** Elementor ships dozens: a page title →
   the **Heading** widget; a paragraph → **Text Editor**; a CTA → **Button**; plus Image,
   Icon, Icon Box, Image Box, Tabs, Accordion, Counter, Progress Bar, Star Rating,
   Testimonial, Social Icons, Divider, Spacer, Google Maps, Video, HTML, and more. Do
   **not** rebuild these from scratch.
2. **Does a custom widget already exist for it?** Check the registered custom widgets
   (category `custom-widgets`) before making a near-duplicate. If one is close, add a
   control/variation to it rather than cloning.
3. **Only build a new widget when nothing existing fits** — a genuinely novel component,
   bespoke layout, or an interaction/animation no built-in provides.

**How to check** — when the `elementor-mcp` server is connected, call `list-widget-types`
(returns built-in **and** custom widgets, each flagged `is_custom`) and `get-widget-schema`
to confirm a candidate exposes the settings you need. Without the MCP, inspect Elementor's
widget panel or the `custom-elementor-widgets/widgets/` folder.

So when assembling a page: place existing widgets (via the MCP `add-element` / `build-page`)
wherever one fits, and reach for the rest of this skill **only** for the parts that truly
need a new widget type. Reuse a built-in or existing custom widget before you ever scaffold.

## Workflow

Widgets live together in one shared plugin so there is a single registration hook and one
panel category. The plugin auto-discovers widgets and assets (drop a file in `widgets/`
or `assets/`, no wiring edits), so adding a widget is purely additive.

1. **Ensure the host plugin exists.** Target `wp-content/plugins/custom-elementor-widgets/`.
   If it is missing, the scaffolder creates it (bootstrap + loader + dirs + category) on
   first run. Architecture and the auto-discovery loader are in
   `references/registration-and-assets.md`.

2. **Scaffold the widget skeleton** with the bundled script — it writes a ready-to-edit
   `Widget_Base` subclass plus optional CSS/JS stubs from the templates in
   `assets/templates/`, so you never retype boilerplate:

   ```bash
   php .claude/skills/elementor-widget-development/scripts/scaffold-widget.php \
     "Pricing Card" \
     --plugins-dir=wordpress/wp-content/plugins \
     --icon=eicon-price-table --with-css --with-js
   ```

   Flags: `--slug` (default derived from the title), `--category` (default
   `custom-widgets`), `--icon`, `--with-css`, `--with-js`, `--plugin=<slug>`. Re-running
   with the same slug refuses to overwrite — edit the file instead.

3. **Define the controls.** Add content controls (`TAB_CONTENT`) for the editable data
   and style controls (`TAB_STYLE`) that map to CSS through `selectors`, so design changes
   need no render code. Control catalog, group controls, tabs, conditions, responsive:
   `references/widget-anatomy.md`.

4. **Render + live preview.** Implement `render()` (PHP, front end) and, for instant
   editor feedback, `content_template()` (JS/Underscore mirror). Always escape output.
   Patterns, repeaters, media, render attributes, escaping: `references/rendering.md`.

5. **Add animation if asked.** Three tiers — built-in entrance animation (free), scoped
   CSS `@keyframes`, or a JS frontend handler (scroll-triggered / interactive) that also
   runs inside the editor. Pick the lightest tier that meets the request and respect
   `prefers-reduced-motion`. Full guide + copy-paste code: `references/animations.md`.

6. **Verify it works.** Lint, activate, then open the editor and front end in the browser
   to confirm the widget appears with working controls and that animation fires. Exact
   commands for this repo: `references/verification.md`.

## Naming conventions (keep these consistent)

The scaffolder and the loader rely on them; match them when hand-writing:

| Thing            | Convention                          | Example                          |
|------------------|-------------------------------------|----------------------------------|
| Widget file      | `widgets/class-<slug>-widget.php`   | `class-pricing-card-widget.php`  |
| Class name       | `CEW_<Studly>_Widget`               | `CEW_Pricing_Card_Widget`        |
| `get_name()`     | `cew-<slug>`                        | `cew-pricing-card`               |
| CSS file/handle  | `assets/css/<slug>.css` → `cew-<slug>` | `cew-pricing-card`            |
| JS file/handle   | `assets/js/<slug>.js` → `cew-<slug>`   | `cew-pricing-card`            |
| Text domain      | the plugin slug                     | `custom-elementor-widgets`       |

The JS handler must hook `frontend/element_ready/<get_name>.default`, i.e.
`frontend/element_ready/cew-pricing-card.default` — the name must match `get_name()` or the
handler never runs.

## A worked, end-to-end example ships in this repo

`wp-content/plugins/custom-elementor-widgets/widgets/class-countup-stat-widget.php` is a
complete animated widget (a stat number that counts up when scrolled into view). Read it
as the reference for "what good looks like": content + style controls, escaped `render()`,
`content_template()`, and a Tier-3 JS animation that is reduced-motion-aware and
editor-guarded. Copy its structure for new widgets.

## Checklist before calling it done

- [ ] Class extends `\Elementor\Widget_Base`; `get_name()` is unique and matches the JS hook.
- [ ] `register_controls()` exposes every editable thing; style controls use `selectors` (no inline styles in `render()` for things a control should own).
- [ ] `render()` escapes all output (`esc_html` / `esc_attr` / `esc_url` / `wp_kses_post`).
- [ ] Assets declared via `get_style_depends()` / `get_script_depends()` (loaded only when the widget is on the page) — never `wp_enqueue` unconditionally.
- [ ] Animation respects `prefers-reduced-motion` and does not misbehave in the editor.
- [ ] `php -l` clean; plugin activates with no fatals; widget appears under its category and renders on the front end (`references/verification.md`).
