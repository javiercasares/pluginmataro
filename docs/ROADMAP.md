# ROADMAP — Fishing Log Plugin

## Rules

- **No step may be started until all previous steps in its phase are complete and tested.**
- Each step has a concrete, testable deliverable.
- Steps are intentionally small: one class, one table, one form, one shortcode.
- If the order of any step changes, document the reason at the bottom of this file in the [Order changes log](#order-changes-log).
- Mark completed steps with `[x]`.

---

## PHASE 2 — Plugin base structure

Goal: an installable, activatable plugin with empty DB tables and no errors.

- [ ] 2.01 Create `pluginmataro.php` with correct plugin headers, `ABSPATH` guard, and constants (`FISHING_LOG_VERSION`, `FISHING_LOG_PLUGIN_DIR`, `FISHING_LOG_PLUGIN_URL`). No logic yet.
- [ ] 2.02 Add `spl_autoload_register` in `pluginmataro.php` that maps class names (`Fishing_Log_*`) to files in `includes/`, `admin/`, and `public/`.
- [ ] 2.03 Create `includes/class-activator.php` (`Fishing_Log_Activator`) with an empty `activate()` static method. Register it with `register_activation_hook`.
- [ ] 2.04 Create `includes/class-deactivator.php` (`Fishing_Log_Deactivator`) with an empty `deactivate()` static method. Register it with `register_deactivation_hook`.
- [ ] 2.05 Create `includes/class-fishing-log.php` (`Fishing_Log`) as a singleton with an `init()` static method. Call it from `pluginmataro.php`. No hooks yet.
- [ ] 2.06 Add `Robotstxt_Updater::init( __FILE__ )` call in `pluginmataro.php` after the plugin headers. Verify no PHP errors.
- [ ] 2.07 Create `uninstall.php` with `ABSPATH`/`WP_UNINSTALL_PLUGIN` guard. No logic yet.
- [ ] 2.08 Add `{prefix}fl_species` table creation to `Fishing_Log_Activator::activate()` using `dbDelta`. Store DB version in option `pluginmataro_db_version`.
- [ ] 2.09 Add `{prefix}fl_fishing_types` table creation to `activate()`.
- [ ] 2.10 Add `{prefix}fl_gear_categories` table creation to `activate()`.
- [ ] 2.11 Add `{prefix}fl_locations` table creation to `activate()`.
- [ ] 2.12 Add `{prefix}fl_gear` table creation to `activate()`.
- [ ] 2.13 Add `{prefix}fl_sessions` table creation to `activate()`.
- [ ] 2.14 Add `{prefix}fl_session_catches` table creation to `activate()`.
- [ ] 2.15 Add `{prefix}fl_session_gear` table creation to `activate()`.
- [ ] 2.16 Add data cleanup logic to `uninstall.php`: if option `pluginmataro_delete_on_uninstall` is true, drop all plugin tables and delete all plugin options. Use `$wpdb` only.

**Phase 2 gate:** Plugin activates without errors. All 8 tables exist in the DB. Deactivation produces no errors. Uninstall with the flag enabled drops all tables. Uninstall with the flag disabled leaves data intact. PHPCS passes on all modified files.

---

## PHASE 3 — Admin module skeleton

Goal: admin menu appears, pages load without errors, no functionality yet.

- [ ] 3.01 Create `admin/class-fishing-log-admin.php` (`Fishing_Log_Admin`) with a `register()` method hooked to `admin_menu`. Add top-level menu item "Fishing Log" with no subpages yet.
- [ ] 3.02 Load `Fishing_Log_Admin` from `Fishing_Log::init()` when `is_admin()`.
- [ ] 3.03 Add "Dashboard" submenu page (static placeholder view).
- [ ] 3.04 Add "Sessions" submenu page (static placeholder view).
- [ ] 3.05 Add "Species" submenu page (static placeholder view).
- [ ] 3.06 Add "Gear" submenu page (static placeholder view).
- [ ] 3.07 Add "Gear Categories" submenu page (static placeholder view).
- [ ] 3.08 Add "Locations" submenu page (static placeholder view).
- [ ] 3.09 Add "Fishing Types" submenu page (static placeholder view).
- [ ] 3.10 Add "Settings" submenu page (static placeholder view).
- [ ] 3.11 Register admin CSS (`admin/assets/css/admin.css`) and JS (`admin/assets/js/admin.js`) enqueued only on plugin pages.

**Phase 3 gate:** All menu items appear. All pages load without PHP errors or warnings. Assets enqueue only on plugin pages. PHPCS passes.

---

## PHASE 4 — Settings page

Goal: the delete-on-uninstall setting can be saved and read.

- [ ] 4.01 Create `admin/class-settings-controller.php` (`Fishing_Log_Settings_Controller`) with `register()` method.
- [ ] 4.02 Create `admin/views/settings/settings.php` with the settings form (one checkbox: delete on uninstall). Form uses a nonce field.
- [ ] 4.03 Implement save logic in `Fishing_Log_Settings_Controller`: nonce check, capability check (`manage_options`), sanitize, `update_option`.
- [ ] 4.04 Display admin notice on successful save.

**Phase 4 gate:** Setting saves correctly. Capability check blocks unauthorized users. Nonce check blocks CSRF. PHPCS passes.

---

## PHASE 5 — Species CRUD (admin)

Goal: admins can create, read, update, and delete species.

- [ ] 5.01 Create `admin/class-species-controller.php` (`Fishing_Log_Species_Controller`) with `register()` method.
- [ ] 5.02 Create `admin/views/species/list.php` using `WP_List_Table`. Displays all species with Name, Description, Created columns. Includes "Add New" button.
- [ ] 5.03 Wire the Species submenu page to `Fishing_Log_Species_Controller`.
- [ ] 5.04 Create `admin/views/species/form.php`: add/edit form with Name (required, max 100), Description (textarea). Includes nonce field.
- [ ] 5.05 Implement `save()` in controller: nonce check, `manage_options` capability check, validate Name (not empty, max length), sanitize, `$wpdb->insert` for new / `$wpdb->update` for edit.
- [ ] 5.06 Implement `delete()` in controller: nonce check, `manage_options` capability check, `$wpdb->delete`. Show error if species has existing catches.
- [ ] 5.07 Add success/error admin notices for all actions.
- [ ] 5.08 Add `updated_at` auto-update on save (set to current time in the query).

**Phase 5 gate:** Full CRUD works. Validation rejects empty names and names over 100 chars. Unauthorized users cannot save or delete. Nonces validated on every action. PHPCS passes.

---

## PHASE 6 — Fishing Types CRUD (admin)

Same structure as Phase 5.

- [ ] 6.01 Create `admin/class-fishing-types-controller.php` (`Fishing_Log_Fishing_Types_Controller`).
- [ ] 6.02 Create `admin/views/fishing-types/list.php` (WP_List_Table).
- [ ] 6.03 Create `admin/views/fishing-types/form.php`.
- [ ] 6.04 Implement save: nonce, capability (`manage_options`), validate Name (required, max 100), sanitize, insert/update.
- [ ] 6.05 Implement delete: nonce, capability, check no sessions reference this type, then delete.
- [ ] 6.06 Admin notices.

**Phase 6 gate:** Same criteria as Phase 5. Delete blocked if type is in use. PHPCS passes.

---

## PHASE 7 — Gear Categories CRUD (admin)

- [ ] 7.01 Create `admin/class-gear-categories-controller.php` (`Fishing_Log_Gear_Categories_Controller`).
- [ ] 7.02 Create `admin/views/gear-categories/list.php` (WP_List_Table).
- [ ] 7.03 Create `admin/views/gear-categories/form.php`.
- [ ] 7.04 Implement save: nonce, `manage_options`, validate, sanitize, insert/update.
- [ ] 7.05 Implement delete: nonce, capability, check no gear references this category, then delete.
- [ ] 7.06 Admin notices.

**Phase 7 gate:** Same criteria as Phase 5. PHPCS passes.

---

## PHASE 8 — Locations CRUD (admin)

- [ ] 8.01 Create `admin/class-locations-controller.php` (`Fishing_Log_Locations_Controller`).
- [ ] 8.02 Create `admin/views/locations/list.php` (WP_List_Table).
- [ ] 8.03 Create `admin/views/locations/form.php`: Name (required, max 150), Description, Notes.
- [ ] 8.04 Implement save: nonce, `manage_options`, validate, sanitize, insert/update.
- [ ] 8.05 Implement delete: nonce, capability, check no sessions reference this location, then delete.
- [ ] 8.06 Admin notices.

**Phase 8 gate:** Same criteria as Phase 5. PHPCS passes.

---

## PHASE 9 — Gear CRUD (admin, per user)

- [ ] 9.01 Create `admin/class-gear-controller.php` (`Fishing_Log_Gear_Controller`).
- [ ] 9.02 Create `admin/views/gear/list.php` (WP_List_Table, scoped to current user unless admin).
- [ ] 9.03 Create `admin/views/gear/form.php`: Name (required, max 150), Category (select, nullable), Brand (max 100), Model (max 100), Notes.
- [ ] 9.04 Implement save: nonce, `read` capability, assign `user_id = get_current_user_id()`, validate, sanitize, insert/update.
- [ ] 9.05 Implement delete: nonce, ownership check (user must own the gear or have `manage_options`), check no sessions reference this gear, then delete.
- [ ] 9.06 Admin notices. Populate category select from `fl_gear_categories`.

**Phase 9 gate:** Users can only see/edit their own gear. Admins see all gear. Ownership check prevents editing another user's gear. PHPCS passes.

---

## PHASE 10 — Sessions CRUD (admin)

This is the most complex entity.

- [ ] 10.01 Create `admin/class-sessions-controller.php` (`Fishing_Log_Sessions_Controller`).
- [ ] 10.02 Create `admin/views/sessions/list.php` (WP_List_Table, scoped to current user unless admin). Columns: Date, Location, Fishing Type, Total Catches, Actions.
- [ ] 10.03 Create `admin/views/sessions/form.php` — base fields: Date (required), Location (select, nullable), Fishing Type (select, nullable), Weather, Tide, Moon, Notes.
- [ ] 10.04 Add species multi-selector to the session form: dynamic rows (add/remove) with Species (select), Quantity (number, min 1), Weight (decimal, optional), Notes.
- [ ] 10.05 Add gear multi-selector to the session form: checkboxes listing the current user's gear items.
- [ ] 10.06 Implement `save()` for the session base fields: nonce, `read` capability, validate Date (required, valid date), sanitize all fields, insert/update `fl_sessions`.
- [ ] 10.07 Implement save for catches: delete existing catches for the session, then re-insert all submitted catch rows. Validate species_id exists, quantity ≥ 1, weight is valid decimal if provided.
- [ ] 10.08 Implement save for gear: delete existing `fl_session_gear` rows for the session, then re-insert selected gear. Validate each gear_id belongs to the current user.
- [ ] 10.09 Implement `delete()`: nonce, ownership or `manage_options`, delete catches, delete session gear, delete session.
- [ ] 10.10 Add advanced filters to the list: by date range, location, species, fishing type (filter form + URL params).
- [ ] 10.11 Admin notices.

**Phase 10 gate:** Full session CRUD. Multi-species and multi-gear rows save and reload correctly. Users cannot edit/delete other users' sessions. Filters work. PHPCS passes.

---

## PHASE 11 — Admin dashboard (statistics summary)

- [ ] 11.01 Create `admin/views/dashboard.php` with static layout (placeholder cards).
- [ ] 11.02 Wire the Dashboard submenu page to render `dashboard.php`.
- [ ] 11.03 Add DB query: total sessions for current user.
- [ ] 11.04 Add DB query: total catches for current user.
- [ ] 11.05 Add DB query: top 5 species for current user.
- [ ] 11.06 Add DB query: most recent 5 sessions for current user.
- [ ] 11.07 Display all dashboard data. No charts yet (those are in Phase 14).

**Phase 11 gate:** Dashboard loads with accurate data. No raw SQL without prepared statements. PHPCS passes.

---

## PHASE 12 — CSV export (admin)

- [ ] 12.01 Add "Export CSV" button to the Sessions list page.
- [ ] 12.02 Implement export action in `Fishing_Log_Sessions_Controller`: nonce, `read` capability, query all sessions for current user (or all if admin), stream CSV headers, output rows.
- [ ] 12.03 CSV columns: Date, Location, Fishing Type, Weather, Tide, Moon, Notes, Species (joined), Total Catches, Total Weight.

**Phase 12 gate:** CSV downloads correctly. No extra output before headers. Unauthorized users blocked. PHPCS passes.

---

## PHASE 13 — Public module skeleton and shortcodes registration

- [ ] 13.01 Create `public/class-fishing-log-public.php` (`Fishing_Log_Public`) with `register()` method. Load from `Fishing_Log::init()` always (not just admin).
- [ ] 13.02 Enqueue public CSS (`public/assets/css/public.css`) and JS (`public/assets/js/public.js`) on the frontend.
- [ ] 13.03 Create `public/class-shortcodes.php` (`Fishing_Log_Shortcodes`) with a `register()` method. Call from `Fishing_Log_Public`. Register all 4 shortcodes (`fishing_log_sessions`, `fishing_log_species`, `fishing_log_stats`, `fishing_log_profile`) — return empty strings for now.

**Phase 13 gate:** Shortcodes exist and produce no errors when placed on a page. PHPCS passes.

---

## PHASE 14 — `[fishing_log_species]` shortcode

- [ ] 14.01 Create `public/views/species-list.php`.
- [ ] 14.02 Implement shortcode: query all species, pass to view. Support `limit` attribute (default 0 = all).
- [ ] 14.03 View displays species name, description, and total catch count (aggregate query).
- [ ] 14.04 Output escaped with `esc_html` / `esc_attr`.

**Phase 14 gate:** Shortcode renders species with catch counts. SQL uses prepared statements. PHPCS passes.

---

## PHASE 15 — `[fishing_log_sessions]` shortcode

- [ ] 15.01 Create `public/views/sessions-list.php` and `public/views/session-single.php`.
- [ ] 15.02 Implement shortcode with attributes: `user_id`, `location`, `species`, `fishing_type`, `limit` (default 10), `page` (for pagination).
- [ ] 15.03 View displays session list: Date, Location, Fishing Type, Species caught (names), Total catches.
- [ ] 15.04 Clicking a session shows the single view: all fields, catches table (species, qty, weight), gear list.
- [ ] 15.05 Implement pagination (previous/next links).
- [ ] 15.06 Implement filter form in the view (date range, species, type, location) submitted via GET.
- [ ] 15.07 Sanitize all GET parameters before use in queries.

**Phase 15 gate:** List and single views render correctly. Filters work. Pagination works. No SQL injection possible. PHPCS passes.

---

## PHASE 16 — `[fishing_log_profile]` shortcode

- [ ] 16.01 Create `public/views/profile.php`.
- [ ] 16.02 Implement shortcode: requires `user_id` attribute; query user's totals (sessions count, total catches, top species, first/last session date).
- [ ] 16.03 View displays fisher profile card with those metrics.
- [ ] 16.04 If `user_id` is invalid or user does not exist, display a neutral "Profile not found" message.

**Phase 16 gate:** Profile renders correctly. Invalid user_id handled gracefully. PHPCS passes.

---

## PHASE 17 — Statistics class and `[fishing_log_stats]` shortcode

- [ ] 17.01 Create `public/class-stats.php` (`Fishing_Log_Stats`) with methods for each metric (total catches, catches per species, catches per month, catches per fishing type, top species ranking, average per session). Each method accepts an optional `$user_id` parameter.
- [ ] 17.02 Add transient caching (1-hour TTL) to each stats method. Cache key includes `user_id` when scoped.
- [ ] 17.03 Add cache invalidation: hook to `save_post`-equivalent custom action fired on session save/delete to clear relevant transients.
- [ ] 17.04 Bundle `chart.min.js` in `public/assets/js/chart.min.js`. Enqueue only when `[fishing_log_stats]` shortcode is present on the page.
- [ ] 17.05 Create `public/views/stats.php`: layout with placeholder `<canvas>` elements.
- [ ] 17.06 Implement bar chart: catches per species (top 10). Pass data as localized JS variable via `wp_localize_script`.
- [ ] 17.07 Implement line chart: catches per month (last 12 months).
- [ ] 17.08 Implement doughnut chart: catches by fishing type.
- [ ] 17.09 Add summary metrics above charts: total catches, total sessions, avg catches/session, most caught species.
- [ ] 17.10 Implement shortcode: accepts `user_id` attribute (default: all users / global stats).

**Phase 17 gate:** All charts render with real data. Stats are accurate. Transient cache is invalidated on data changes. Chart.js only loads when shortcode is present. PHPCS passes.

---

## PHASE 18 — i18n

- [ ] 18.01 Audit all user-facing strings across all PHP files. Wrap with `__()`, `_e()`, `esc_html__()`, or `esc_html_e()` using text domain `pluginmataro`.
- [ ] 18.02 Load text domain in `Fishing_Log::init()` with `load_plugin_textdomain`.
- [ ] 18.03 Generate `.pot` file at `languages/pluginmataro.pot` using WP-CLI or equivalent tool.
- [ ] 18.04 Verify no hardcoded user-facing strings remain.

**Phase 18 gate:** All strings translatable. `.pot` file generated. PHPCS passes.

---

## PHASE 19 — Performance and optimization

- [ ] 19.01 Add database indexes review: verify indexes on `fl_sessions.user_id`, `fl_sessions.session_date`, `fl_session_catches.session_id`, `fl_session_catches.species_id`, `fl_gear.user_id`.
- [ ] 19.02 Review all `$wpdb` queries for N+1 problems. Refactor any list queries that execute per-row queries into JOINs.
- [ ] 19.03 Add `COUNT` and aggregate queries to stats so they don't load full result sets.
- [ ] 19.04 Verify Multisite compatibility: all table references use `$wpdb->prefix`. Test activation on a Multisite network (both network-activate and per-site).

**Phase 19 gate:** No N+1 queries in list views. Multisite activation creates tables per site. PHPCS passes.

---

## PHASE 20 — `bin/deploy.sh`

- [ ] 20.01 Create `bin/deploy.sh`. Read plugin version from `pluginmataro.php` headers using `grep`.
- [ ] 20.02 Script copies plugin files to a temp directory, excluding: `vendor/`, `.git/`, `bin/`, `docs/`, `tests/`, `composer.json`, `composer.lock`, `*.md`, `AGENTS.md`, `CLAUDE.md`, `phpcs.xml`, `.gitignore`.
- [ ] 20.03 Script runs `composer install --no-dev --optimize-autoloader` in the temp directory if a `composer.json` is present (currently not needed, but future-proof).
- [ ] 20.04 Script generates a ZIP named `pluginmataro-{version}.zip` in the parent directory (`wp-content/plugins/`).
- [ ] 20.05 Script prints the path to the generated ZIP on completion.

**Phase 20 gate:** Running `bash bin/deploy.sh` produces a clean, distributable ZIP. ZIP contains no dev files. Version in ZIP filename matches plugin header. PHPCS passes on the script (shell lint with `shellcheck` if available).

---

## PHASE 21 — Security audit

- [ ] 21.01 Review all form fields: correct `input type`, `maxlength`, pattern constraints where applicable.
- [ ] 21.02 Review all `$wpdb` calls: every query with dynamic data uses `$wpdb->prepare()`.
- [ ] 21.03 Review all output: every variable output uses appropriate `esc_*` function.
- [ ] 21.04 Review all nonces: every state-changing action (form submit, delete link, export) has a nonce.
- [ ] 21.05 Review all capability checks: every admin action checks the appropriate capability.
- [ ] 21.06 Review direct file access: every PHP file has `defined( 'ABSPATH' ) || exit;`.
- [ ] 21.07 Review `uninstall.php`: uses `WP_UNINSTALL_PLUGIN` guard, no `require`/`include` of plugin files, uses `$wpdb` only.
- [ ] 21.08 Produce a written checklist (as a comment block in `docs/`) mapping each OWASP Top 10 item to the mitigations implemented.

**Phase 21 gate:** All audit items resolved. Written checklist produced. PHPCS passes on all files.

---

## PHASE 22 — Documentation and CHANGELOG

- [ ] 22.01 Write `README.md` following the structure in `docs/DOCUMENTATION-readme.txt.md`.
- [ ] 22.02 Write `readme.txt` (WordPress.org format) following `docs/DOCUMENTATION-readme.txt.md`.
- [ ] 22.03 Write `CHANGELOG.md` following standard format (Added, Changed, Fixed, Security).
- [ ] 22.04 Write `changelog.txt` (WordPress.org format) following `docs/DOCUMENTATION-changelog.txt.md`.
- [ ] 22.05 Add phpDoc blocks to all public methods, classes, hooks, and filters.
- [ ] 22.06 Update `CLAUDE.md` to reflect the final structure.

**Phase 22 gate:** All documentation complete. phpDoc on all public API. PHPCS (`WordPress-Docs` standard) passes.

---

## Order changes log

_No changes yet. Document any reordering here with date and reason._

---

## Summary table

| Phase | Goal | Gate |
|---|---|---|
| 2 | Plugin base + DB tables | Activates cleanly, all tables created |
| 3 | Admin menu skeleton | All pages load, no errors |
| 4 | Settings page | Save/read option works |
| 5 | Species CRUD | Full CRUD + validation |
| 6 | Fishing Types CRUD | Full CRUD + in-use check |
| 7 | Gear Categories CRUD | Full CRUD + in-use check |
| 8 | Locations CRUD | Full CRUD + in-use check |
| 9 | Gear CRUD (per user) | Ownership checks work |
| 10 | Sessions CRUD | Multi-species, multi-gear, filters |
| 11 | Admin dashboard | Accurate stats summary |
| 12 | CSV export | Clean download, no unauthorized access |
| 13 | Public module skeleton | Shortcodes registered, no errors |
| 14 | Species shortcode | Renders species list |
| 15 | Sessions shortcode | List + single + filters + pagination |
| 16 | Profile shortcode | Fisher profile card |
| 17 | Stats shortcode + Chart.js | All charts + metrics + cache |
| 18 | i18n | All strings translatable |
| 19 | Performance + Multisite | No N+1, Multisite compatible |
| 20 | deploy.sh | Clean distributable ZIP |
| 21 | Security audit | All OWASP items addressed |
| 22 | Documentation | All docs + phpDoc complete |
