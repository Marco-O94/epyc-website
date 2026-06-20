# Verification (this repo)

No MCP server is required. Verify with WP-CLI (dockerized), PHP lint, and the
`chrome-devtools` MCP browser. The local stack: WordPress at `http://localhost:8084`, code
mounted from `./wordpress` → `/var/www/html`, DB service `db` on docker network
`epyc_default` (`wordpress`/`wordpress`/`wordpress`).

## WP-CLI wrapper

`scripts/wp.sh` wraps a throwaway `wordpress:cli` container on the right network/volume.
Run any `wp` subcommand through it:

```bash
bash .claude/skills/elementor-widget-development/scripts/wp.sh plugin list --status=active
```

If `wp.sh` is not handy, the raw form is:

```bash
docker run --rm -i --network epyc_default \
  -v "$PWD/wordpress:/var/www/html" \
  -e WORDPRESS_DB_HOST=db -e WORDPRESS_DB_USER=wordpress \
  -e WORDPRESS_DB_PASSWORD=wordpress -e WORDPRESS_DB_NAME=wordpress \
  wordpress:cli wp <subcommand> --allow-root
```

## 1. Lint every generated PHP file

A parse error fatals the whole site, so lint before activating:

```bash
for f in $(find wordpress/wp-content/plugins/custom-elementor-widgets -name '*.php'); do
  docker run --rm -v "$PWD/wordpress:/var/www/html" -w /var/www/html wordpress:cli \
    php -l "${f#wordpress/}" || echo "LINT FAILED: $f"
done
```

Expect `No syntax errors detected` for each.

## 2. Activate and check for fatals

```bash
bash .claude/skills/elementor-widget-development/scripts/wp.sh plugin activate custom-elementor-widgets
bash .claude/skills/elementor-widget-development/scripts/wp.sh plugin list --status=active --field=name
# Confirm no fatal was logged:
bash .claude/skills/elementor-widget-development/scripts/wp.sh eval 'echo "boot ok\n";'
```

`eval` printing `boot ok` means PHP loaded all active plugins without fataling. Also check
`wordpress/wp-content/debug.log` if `WP_DEBUG_LOG` is on.

## 3. Confirm Elementor sees the widget

```bash
bash .claude/skills/elementor-widget-development/scripts/wp.sh eval '
$wm = \Elementor\Plugin::instance()->widgets_manager;
$w  = $wm->get_widget_types( "cew-countup-stat" );
echo $w ? ( "FOUND: " . $w->get_title() . " / cat=" . implode(",", $w->get_categories()) . "\n" ) : "NOT REGISTERED\n";
'
```

`FOUND: … / cat=custom-widgets` confirms registration + category without opening a browser.

## 4. Browser check (chrome-devtools MCP)

The editor needs an authenticated admin session. Reuse the existing logged-in browser
session from this project; if not logged in, sign in at
`http://localhost:8084/wp-admin/` first.

1. `new_page` / `navigate_page` → an Elementor editor URL, e.g.
   `http://localhost:8084/wp-admin/post.php?post=12&action=elementor` (post 12 is the EPYC
   front page used previously; any Elementor page works).
2. In the panel search box type the widget title; `take_screenshot` to confirm it appears
   under **Custom Widgets** with its icon.
3. Drag it onto the canvas (or insert) and screenshot the rendered result.
4. `list_console_messages` — there must be no JS errors from the widget's handler.

### Front-end + animation

1. Publish/preview the page, `navigate_page` to the front-end URL.
2. For a scroll-triggered animation, scroll the element into view
   (`evaluate_script`: `document.querySelector('.cew-countup-stat').scrollIntoView()`),
   wait, then `take_screenshot` — confirm the motion ran (e.g. the number reached its
   target).
3. `list_console_messages` again — clean.

## Common failures

| Symptom | Cause |
|---------|-------|
| Widget missing from panel | `get_name()` not unique, or `get_categories()` slug not registered, or PHP fatal in the widget file (check lint/debug.log) |
| Widget under "General" not "Custom Widgets" | category slug mismatch with `CEW_Loader::CATEGORY` |
| CSS/JS not loading | handle in `get_*_depends()` ≠ `cew-<filename>`, or file not in `assets/css|js/` |
| JS handler never runs | hook suffix ≠ `get_name()`, or not registered inside `elementor/frontend/init` |
| Animation replays / breaks in editor | missing `elementorFrontend.isEditMode()` guard |
| White screen after activate | PHP parse/fatal — you skipped step 1 |
