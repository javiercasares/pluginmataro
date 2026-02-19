# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

First: Read AGENTS.md

This file (CLAUDE.md) should contain project-specific details that extend or clarify those general guidelines.

---

## Project overview

This plugin provides a generic JSON-based update mechanism for ROBOTSTXT-family WordPress plugins. It is designed to be copied into any ROBOTSTXT plugin as a drop-in updater utility, not used standalone.

## Linting

PHPCS and WordPress Coding Standards are installed as dev dependencies via Composer (no global installation required).

Run PHPCS on a file:
```bash
vendor/bin/phpcs --standard=WordPress <file.php>
```

Auto-fix violations:
```bash
vendor/bin/phpcbf --standard=WordPress <file.php>
```

Check PHP version compatibility (adjust `--runtime-set testVersion` to the supported range):
```bash
vendor/bin/phpcs --standard=PHPCompatibilityWP --runtime-set testVersion 8.2- <file.php>
```

There is no `phpcs.xml` config file yet; the standard must be passed explicitly.

## Tests

No automated test suite exists. Testing must be done manually on a real WordPress installation covering supported WordPress, PHP, and MariaDB versions (see AGENTS.md for the version matrix).

## Architecture

The plugin consists of a single class, `Robotstxt_Updater`, in `robotstxt-updater.php`. There is no namespace.

**Entry point:** `Robotstxt_Updater::init( __FILE__ )` — called from the host plugin's main file (not from within this file itself).

**Instantiation pattern:** Private constructor + static `init()` factory. The constructor resolves the plugin basename, slug, cache key, and remote JSON URL from the host plugin's headers.

**Update URL resolution** (`build_json_url()`): reads the `Gitea Plugin URI` header first; falls back to `Plugin URI`; defaults to `https://git.robotstxt.es/<slug>/raw/branch/main/update.json`.

**Remote data flow:**
1. `inject_update_info()` — hooked to `pre_set_site_transient_update_plugins` — calls `get_remote_data()`.
2. `get_remote_data()` fetches via `fetch_json()` and stores the result as a transient (6-hour TTL, HMAC-SHA256 signed with `AUTH_KEY`).
3. `provide_plugin_details()` — hooked to `plugins_api` — returns the cached data for the "View Details" modal.
4. `handle_cache_clear()` — hooked to `admin_init` — clears the transient when `robotstxt_clear_update_cache=1` is in the URL (nonce + `update_plugins` cap required).

**`update.json` schema** (served from the remote Gitea repo):
```json
{
  "name", "slug", "version", "download_url",
  "requires", "requires_php", "tested", "last_updated",
  "author", "author_profile", "homepage",
  "description", "changelog",
  "sections": { "description": "", "changelog": "" },
  "banners": { "low": "", "high": "" },
  "icons":   { "1x": "",  "2x": "" }
}
```

## Build / deploy

No `bin/deploy.sh` script exists yet. Per AGENTS.md it must be created before distribution: it should read the version from the plugin headers and produce a distributable ZIP in the parent directory (`wp-content/plugins/`), excluding dev files, tests, CI config, and `vendor/` dev dependencies.

## Documentation templates

`docs/DOCUMENTATION-readme.txt.md` and `docs/DOCUMENTATION-changelog.txt.md` define the required structure for `readme.txt` and `changelog.txt` (WordPress.org format). Follow them when creating or updating those files.
