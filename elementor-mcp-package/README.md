# Elementor MCP

**Build and assemble WordPress pages with Elementor from an AI agent — using real Elementor widgets, never HTML blobs.**

Elementor MCP is a WordPress plugin that exposes Elementor page‑building operations as
[Model Context Protocol](https://modelcontextprotocol.io) tools. An MCP‑capable client
(Claude Code, Claude Desktop, etc.) can then read what's on a page, list the available
widget types, and create / assemble / edit pages by placing **genuine Elementor widgets**
(built‑in *and* custom) with structured settings — the same element tree Elementor's own
editor saves. No pasting markup into HTML widgets.

This package contains two complementary pieces:

| Folder | What it is |
|--------|-----------|
| `elementor-mcp/` | The WordPress plugin: registers the page‑building abilities + the MCP server. |
| `elementor-widget-development/` | A Claude Code **skill** for authoring new custom Elementor widgets (PHP `Widget_Base` classes) when no existing widget fits. |

Author: **Marco Oliveri**

---

## How it works

- WordPress 7.0+ ships the **Abilities API** in core (`wp_register_ability`). The plugin
  registers a set of Elementor abilities under the `elementor-mcp/*` namespace.
- The official **[`wordpress/mcp-adapter`](https://github.com/WordPress/mcp-adapter)**
  Composer package (bundled in `elementor-mcp/vendor/`) turns those abilities into MCP
  tools and provides a `wp mcp-adapter serve` STDIO command.
- Every write goes through Elementor's own document API
  (`\Elementor\Plugin::instance()->documents->get($id)->save([...])`), so content is
  sanitized and per‑page CSS is regenerated exactly as if edited in the panel.
- The tools operate on Elementor's **element tree** (containers + widgets + settings).
  Both built‑in Elementor widgets and any custom widgets you create show up in
  `list-widget-types`, so the agent assembles pages from real, controllable widgets.

### Tools exposed (`elementor-mcp/*`)

Read: `list-pages`, `get-page-structure`, `list-widget-types`, `get-widget-schema`.
Write: `create-page`, `add-element`, `update-element`, `move-element`, `remove-element`,
`build-page`.

In an MCP client they appear as `mcp__elementor-mcp__elementor-mcp-<name>` (slashes become
dashes), e.g. `mcp__elementor-mcp__elementor-mcp-build-page`.

> **DRY when assembling pages:** the agent should reuse a built‑in Elementor widget
> (Heading for a title, Text Editor for a paragraph, Button for a CTA, …) or an existing
> custom widget wherever one fits, and only create a new widget type for what's genuinely
> missing. The bundled skill enforces this.

---

## Install the plugin

1. Copy `elementor-mcp/` into your site's `wp-content/plugins/` directory.
2. Dependencies are already vendored. If `elementor-mcp/vendor/` is missing, run inside the
   plugin folder:
   ```bash
   composer install
   ```
3. Activate it (Elementor must be active — the plugin declares `Requires Plugins: elementor`):
   ```bash
   wp plugin activate elementor-mcp
   ```

Requirements: WordPress **7.0+** (Abilities API in core), Elementor **3.5+ / 4.x** (the
free edition is enough), PHP **7.4+**.

---

## Connect the MCP server

The server is served over **STDIO** via WP‑CLI. Add it to your client's MCP config
(`.mcp.json` for Claude Code). Pass `--server=elementor-mcp` and a WordPress user with
edit rights via `--user`.

### Dockerized WordPress (this project's setup)

```json
{
  "mcpServers": {
    "elementor-mcp": {
      "type": "stdio",
      "command": "docker",
      "args": [
        "run", "--rm", "-i", "-u", "www-data",
        "--network", "epyc_default",
        "-v", "/absolute/path/to/wordpress:/var/www/html",
        "-e", "WORDPRESS_DB_HOST=db",
        "-e", "WORDPRESS_DB_USER=wordpress",
        "-e", "WORDPRESS_DB_PASSWORD=wordpress",
        "-e", "WORDPRESS_DB_NAME=wordpress",
        "wordpress:cli",
        "wp", "mcp-adapter", "serve",
        "--server=elementor-mcp", "--user=Admin", "--path=/var/www/html"
      ]
    }
  }
}
```

### Native WP‑CLI install

```json
{
  "mcpServers": {
    "elementor-mcp": {
      "type": "stdio",
      "command": "wp",
      "args": ["mcp-adapter", "serve", "--server=elementor-mcp", "--user=admin", "--path=/path/to/wordpress"]
    }
  }
}
```

In Claude Code, also enable it in `.claude/settings.local.json`:
```json
{ "enabledMcpjsonServers": ["elementor-mcp"] }
```

### Smoke‑test the connection

```bash
printf '%s\n%s\n' \
  '{"jsonrpc":"2.0","id":1,"method":"initialize","params":{"protocolVersion":"2024-11-05","capabilities":{},"clientInfo":{"name":"smoke","version":"1"}}}' \
  '{"jsonrpc":"2.0","id":2,"method":"tools/list","params":{}}' \
  | wp mcp-adapter serve --server=elementor-mcp --user=admin
```
You should see the 10 `elementor-mcp-*` tools in the `tools/list` response.

---

## The widget‑authoring skill

`elementor-widget-development/` is a Claude Code skill that teaches the agent to build
**real** Elementor widgets — `\Elementor\Widget_Base` PHP classes with controls, escaped
rendering, live editor preview, scoped CSS/JS, and animations — bundled into one shared
`custom-elementor-widgets` plugin. It includes a deterministic scaffolder
(`scripts/scaffold-widget.php`) and reference docs (anatomy, rendering, animations,
registration, verification).

Use it together with the MCP server:

1. The agent assembles a page with the MCP tools, **reusing** built‑in / existing widgets
   (DRY — it checks `list-widget-types` first).
2. Only when a genuinely new component is needed does it invoke this skill to author a new
   widget type. Once created, that widget automatically appears in `list-widget-types` and
   can be placed like any other.

Install it by copying `elementor-widget-development/` into a Claude Code skills directory
(project `./.claude/skills/` or global `~/.claude/skills/`).
```
~/.claude/skills/elementor-widget-development/
└── SKILL.md, references/, scripts/, assets/
```

---

## License

The bundled `wordpress/mcp-adapter` and `wordpress/php-mcp-schema` packages are GPL‑2.0‑or‑later
(WordPress ecosystem). This plugin and skill follow the same.
