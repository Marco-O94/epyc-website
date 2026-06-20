# Handoff: Elementor AI tooling for wp-dummy (widget skill + custom widgets plugin + MCP page-builder server)

## 1. Goal
Give an AI agent the ability to build WordPress/Elementor pages out of **real Elementor widgets** (not HTML blobs), and to author new widget *types* when none exist. Three deliverables, all in the `wp-dummy` repo:
- A Claude Code **skill** that authors real `\Elementor\Widget_Base` widgets (with controls, render, live preview, animations).
- A **custom widgets plugin** holding those widgets (+ one worked example).
- An **MCP server plugin** exposing Elementor page-building as MCP tools (read structure, list widget types/schemas, create/assemble/edit pages).
- The paid `emcp-tools` plugin (which previously did this) was removed at the user's request.

**Success criteria (all met this session):** plugins lint-clean + activate with no fatals; the 10 `elementor-mcp/*` abilities register and list over MCP STDIO; pages assemble from built-in + custom widgets and render on the front end; the example animated widget appears in the Elementor panel and animates; a code review's findings are all fixed and re-verified.

## 2. Current State
**Done and verified this session.** The task is effectively complete; what remains is optional polish / using it.

- `emcp-tools` plugin: **deleted** (deactivated+deleted via WP-CLI, dir removed, orphan options purged). `.mcp.json` + `.claude/settings.local.json` scrubbed of its `elementor-mcp` (old) entry. WP boots clean (HTTP 200, only `elementor` + our two plugins active).
- `elementor-widget-development` skill: complete (SKILL.md + 5 references + 2 scripts + 5 templates). DRY/"reuse-first" guidance added (description + body section).
- `custom-elementor-widgets` plugin: active. Example widget **Count-Up Stat** (`cew-countup-stat`) renders + animates on the front end (verified in browser, pages 61 & 62) and shows correct value in the **editor** preview (verified).
- `elementor-mcp` plugin: active. 10 abilities register; STDIO `tools/list` returns all 10. Functional + edge tests pass via `wp eval`. Author = **Marco Oliveri**.
- **Code review done** (multi-agent adversarial, 21 confirmed findings, 0 false positives) — **all 21 fixed and re-tested** (lint, abilities still 10, move-guard, editor preview shows 500, frontend 500, console clean).
- Standalone package `elementor-mcp-package/` (plugin incl. `vendor/` + skill + README) created.
- **The `elementor-mcp` MCP server is now reconnected and its tools are live in THIS Claude Code session** (`mcp__elementor-mcp__elementor-mcp-*`).

**Untested / not yet done:**
- The live MCP tools have **not** been exercised through the actual MCP tool interface this session — verification so far used `wp eval` (calling `wp_get_ability(...)->execute(...)`) and a piped STDIO `tools/list` smoke test. Calling e.g. `mcp__elementor-mcp__elementor-mcp-list-widget-types` directly would be the final end-to-end confirmation.
- Per-post read authorization and create-page publish-cap gates were added but only reasoned about for a low-privileged user (couldn't create a test Contributor — provisioning an admin/user was denied by the permission classifier). Admin-path behavior is verified.

## 3. Files in Play
All paths relative to repo root `/Users/marcooliveri/Desktop/Repositories/wp-dummy/`.

**MCP plugin (modified/created):**
- `wordpress/wp-content/plugins/elementor-mcp/elementor-mcp.php` — bootstrap; loads `vendor/autoload.php`, attaches abilities listener at file scope, boots `McpAdapter::instance()` on `plugins_loaded(20)`, disables the adapter's default server. `Author: Marco Oliveri`.
- `wordpress/wp-content/plugins/elementor-mcp/includes/class-emcp-elementor.php` — Elementor helper: tree find/insert/update/remove, `build_node()` (collision-safe ids via `unique_id`/`collect_ids`), schema extraction, `save_elements()` (via `documents->save()`), readiness guards, per-post read cap in `get_structure()`, `list_pages()` scoped `perm=editable`.
- `wordpress/wp-content/plugins/elementor-mcp/includes/class-emcp-abilities.php` — registers the 10 abilities on `wp_abilities_api_init` + category on `wp_abilities_api_categories_init`. `can_read`/`can_write` are **public static** (required — see §4). Handlers `exec_*`.
- `wordpress/wp-content/plugins/elementor-mcp/includes/class-emcp-server.php` — `create_server('elementor-mcp', …, [HttpTransport::class], …, EMCP_Abilities::ability_names())` on `mcp_adapter_init`.
- `wordpress/wp-content/plugins/elementor-mcp/vendor/` — bundled `wordpress/mcp-adapter` v0.5.0 + `wordpress/php-mcp-schema`. **Do not review/edit.**

**Custom widgets plugin (modified/created):**
- `wordpress/wp-content/plugins/custom-elementor-widgets/custom-elementor-widgets.php` — bootstrap (hooks `elementor/loaded`).
- `.../includes/class-cew-loader.php` — auto-discovery loader (category `custom-widgets`; assets handle `cew-<filename>`; widget classes via `get_declared_classes()` diff + `ReflectionClass::isInstantiable()` guard).
- `.../widgets/class-countup-stat-widget.php` — the example animated widget (`CEW_CountupStat_Widget`, `get_name()` = `cew-countup-stat`).
- `.../assets/css/countup-stat.css`, `.../assets/js/countup-stat.js` — scoped CSS + IntersectionObserver count-up handler.

**Skill (modified/created):**
- `.claude/skills/elementor-widget-development/SKILL.md` + `references/{widget-anatomy,rendering,animations,registration-and-assets,verification}.md` + `scripts/{scaffold-widget.php,wp.sh}` + `assets/templates/{plugin-main,class-loader,widget-class}.php.tmpl, widget.{css,js}.tmpl`.

**Package + config (created/modified):**
- `elementor-mcp-package/` — `README.md` + copies of `elementor-mcp/` and `elementor-widget-development/`.
- `.mcp.json` — server `elementor-mcp` (docker `wordpress:cli` `wp mcp-adapter serve --server=elementor-mcp --user=Admin`).
- `.claude/settings.local.json` — `enabledMcpjsonServers: ["elementor-mcp"]` + read tools allowed.

**Review artifact (read-only reference):** full findings JSON at `/private/tmp/claude-501/-Users-marcooliveri-Desktop-Repositories-wp-dummy/c5c49c3c-cddf-4e8f-a479-35f09db07c5d/tasks/wkp801r8h.output` (may be ephemeral).

## 4. What I Tried That Failed
- **Abilities silently not registering (count=0).** Root cause: `can_read`/`can_write` were declared `private static`; passed as `[__CLASS__,'can_read']` they fail `is_callable()` from outside the class, so `WP_Ability`'s constructor rejects the ability and `register()` returns `null` with no fatal. **Fix:** make them `public static`. (Core's own abilities use public callbacks, which is why only ours failed.)
- **Earlier dead-end on the same bug:** first suspected an `EMCP_Elementor::ready()` gate skipping registration (Elementor not "loaded" when `wp_abilities_api_init` fires) and listener-timing. Removing the gate + attaching at file scope was *correct and kept*, but was **not** the actual cause — the public-callback fix was. `wp_abilities_api_init` fires lazily on first registry access (no earlier than `init`); register only inside that action.
- **`timeout` not found (macOS).** The first STDIO smoke test produced no output because `timeout` isn't on macOS. The serve loop exits on stdin EOF, so just pipe input and **omit `timeout`**.
- **Test-script noise (not product bugs):** a `count($x.")")` typo fataled one test tail; and feeding the `children`-shaped `get-page-structure` output to `EMCP_Elementor::collect_ids()` (which keys on `elements`) gave a misleading `ids=1`. Product logic was fine.

## 5. Correct Edits & Key Logic (preserve these)
- **Ability `permission_callback` must be a PUBLIC callable** or the Abilities API silently drops the ability. Non-negotiable.
- **Register abilities only inside `wp_abilities_api_init`**, and attach the listener at plugin **file scope** (before `init`) so it's subscribed before the lazy registry init fires.
- **All writes go through `\Elementor\Plugin::instance()->documents->get($id)->save(['elements'=>...])`** — this sanitizes (wp_kses_post unless `unfiltered_html`), stamps version/edit-mode, and regenerates per-page CSS. Don't write `_elementor_data` meta directly.
- **Element ids** via `\Elementor\Utils::generate_random_string()` but always through `EMCP_Elementor::unique_id($taken)` with `collect_ids()` of the existing/in-batch tree to avoid CSS-selector collisions.
- **Count-Up parity:** `render()` and `content_template()` must emit the **same** `data-target/-duration/-separator` on `.cew-countup-stat__value`, and `get_thousands_sep()` returns `''` when the locale has no separator (single source of truth) so server + JS agree. The JS handler reads those data attrs; it guards `isEditMode()` + `prefers-reduced-motion`.
- **Scaffolder title escaping:** `$title` is escaped per output context — `addcslashes($title, "\\'")` after neutralizing `*/`/newlines for PHP literals + docblock; comment-safe variant for CSS/JS. Never substitute a raw title into generated PHP (it's later `require`d → was an RCE).
- **Loader auto-discovery** must keep the `ReflectionClass::isInstantiable()` guard so an abstract `Widget_Base` subclass doesn't fatal `new $class()`.

## 6. Next Step
**The single most useful next action:** exercise the now-live MCP server through the real tool interface to close the last verification gap. Concretely, call (the schemas are deferred — load with `ToolSearch` `select:<name>` first):
1. `mcp__elementor-mcp__elementor-mcp-list-widget-types` → confirm it returns built-in + `cew-countup-stat` (`is_custom:true`).
2. `mcp__elementor-mcp__elementor-mcp-build-page` on a fresh page (use `create-page` first) with a container holding a built-in `heading` + `cew-countup-stat`.
3. `mcp__elementor-mcp__elementor-mcp-get-page-structure` to read it back, then view the page at `http://localhost:8084/?page_id=<id>`.

Otherwise the task is complete; remaining items are optional (test the per-post auth gates with a real low-privileged user; delete throwaway test pages 61/62/67/76).

## 7. Do's and Don'ts
- **Run WP-CLI via Docker** (no local `wp`). Wrapper:
  ```bash
  docker run --rm -i --network wp-dummy_default \
    -v /Users/marcooliveri/Desktop/Repositories/wp-dummy/wordpress:/var/www/html \
    -e WORDPRESS_DB_HOST=db -e WORDPRESS_DB_USER=wordpress -e WORDPRESS_DB_PASSWORD=wordpress -e WORDPRESS_DB_NAME=wordpress \
    wordpress:cli wp <subcommand> --allow-root
  ```
  (or `bash .claude/skills/elementor-widget-development/scripts/wp.sh <subcommand>`).
- **For write/edit `wp eval` tests, pass `--user=Admin`** — `save()` checks `is_editable_by_current_user()`; user 0 fails. (Admin login user is `Admin`.)
- **Lint before activating:** `php -l` every PHP file (local PHP 8.5 works; or via the cli container PHP 8.3). A parse error white-screens the site.
- **STDIO smoke test** (no `timeout`):
  ```bash
  printf '%s\n%s\n' \
   '{"jsonrpc":"2.0","id":1,"method":"initialize","params":{"protocolVersion":"2024-11-05","capabilities":{},"clientInfo":{"name":"s","version":"1"}}}' \
   '{"jsonrpc":"2.0","id":2,"method":"tools/list","params":{}}' \
   | docker run --rm -i -u www-data --network wp-dummy_default -v /Users/marcooliveri/Desktop/Repositories/wp-dummy/wordpress:/var/www/html \
     -e WORDPRESS_DB_HOST=db -e WORDPRESS_DB_USER=wordpress -e WORDPRESS_DB_PASSWORD=wordpress -e WORDPRESS_DB_NAME=wordpress \
     wordpress:cli wp mcp-adapter serve --server=elementor-mcp --user=Admin --path=/var/www/html
  ```
- **Scaffold a new widget:** `php .claude/skills/elementor-widget-development/scripts/scaffold-widget.php "Name" --plugins-dir=wordpress/wp-content/plugins --with-css --with-js`.
- **WP-CLI `wp eval` prints harmless `[ERROR] WordPress ability 'elementor-mcp/...' does not exist` / `RegisterAbilityAsMcpTool` lines** during boot ordering — filter them with `grep -viE 'RegisterAbilityAsMcpTool|does not exist'`. They are not failures.
- **Environment:** WordPress is **7.0** (Abilities API in core, `wp-includes/abilities-api.php`), Elementor **4.1.3** (free, no Pro). Site `http://localhost:8084`, docker network `wp-dummy_default`, code mounted `./wordpress` → `/var/www/html`.
- **DRY for page assembly:** reuse a built-in Elementor widget (Heading/Text Editor/Button/…) or an existing custom widget before authoring a new one; only create a new widget type for what's genuinely missing.
- **Don't** re-introduce `emcp-tools` (paid, removed) and **don't** edit `elementor-mcp/vendor/`.
