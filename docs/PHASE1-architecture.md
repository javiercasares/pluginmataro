# Phase 1 — Functional Analysis & Architecture

## Final technical decisions

| Decision | Choice | Reason |
|---|---|---|
| Data storage | Custom database tables | N:M relationships between sessions, species, and gear are too complex for CPT + meta |
| Multi-user | Yes — each session belongs to a WordPress user | Confirmed requirement |
| Frontend | Shortcodes | Confirmed |
| Charts | Chart.js (bundled, no CDN) | Lightweight, no external dependency, widely supported |
| Autoloading | `spl_autoload_register` (no Composer autoload in production) | No production Composer dependency |
| Update mechanism | `robotstxt-updater.php` (already in repo) | Confirmed |
| Architecture | Classes, no namespace, KISS | Per AGENTS.md |
| License | GPLv3.0 or later | Per AGENTS.md |

---

## Entities and their scope

| Entity | Scope | Managed by |
|---|---|---|
| Session (Jornada) | Per user | Each user |
| Species (Especie) | Global catalog | Admin |
| Fishing type (Tipo de pesca) | Global catalog | Admin |
| Location (Lugar) | Global catalog | Admin |
| Gear (Equipo) | Per user (personal inventory) | Each user |
| Gear category | Global catalog | Admin |
| Session catch | Per session | Each user (via session form) |
| Session gear | Per session | Each user (via session form) |

---

## Entity relationship diagram

```
wp_users (ID)
    │ 1
    │
    ├──────────────────────────────────┐
    │ N                                │ N
fl_sessions                        fl_gear
    │ (user_id, location_id,           │ (user_id, category_id,
    │  fishing_type_id,                │  name, brand, model, notes)
    │  session_date, weather,          │
    │  tide, moon, notes)              │ N
    │                                  │
    │ N          M                  fl_gear_categories (id, name)
    ├────────────────────────────────┐
    │               fl_session_gear  │
    │               (session_id,     │
    │                gear_id)        │
    │ N          M                   │
    ├────────────────────────┐       │
                fl_session_catches   │
                (session_id,         │
                 species_id,         │
                 quantity,           │
                 weight_kg,          │
                 notes)              │
                    │ M              │
                fl_species           │
                (id, name,           │
                 description)        │

fl_locations (id, name, description, notes)
    └── referenced by fl_sessions.location_id

fl_fishing_types (id, name)
    └── referenced by fl_sessions.fishing_type_id
```

---

## Database schema

All tables use the WordPress `$wpdb->prefix` (e.g., `wp_`). Prefix for plugin tables: `fl_`.

### `{prefix}fl_species`

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED NOT NULL AUTO_INCREMENT` | Primary key |
| `name` | `VARCHAR(100) NOT NULL` | |
| `description` | `TEXT` | |
| `created_at` | `DATETIME NOT NULL` | |
| `updated_at` | `DATETIME NOT NULL` | |

### `{prefix}fl_fishing_types`

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED NOT NULL AUTO_INCREMENT` | Primary key |
| `name` | `VARCHAR(100) NOT NULL` | e.g. Surfcasting, Spinning, Embarcación |
| `created_at` | `DATETIME NOT NULL` | |

### `{prefix}fl_gear_categories`

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED NOT NULL AUTO_INCREMENT` | Primary key |
| `name` | `VARCHAR(100) NOT NULL` | e.g. Caña, Carrete, Señuelo, Cebo |

### `{prefix}fl_locations`

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED NOT NULL AUTO_INCREMENT` | Primary key |
| `name` | `VARCHAR(150) NOT NULL` | |
| `description` | `TEXT` | |
| `notes` | `TEXT` | |
| `created_at` | `DATETIME NOT NULL` | |
| `updated_at` | `DATETIME NOT NULL` | |

### `{prefix}fl_gear`

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED NOT NULL AUTO_INCREMENT` | Primary key |
| `user_id` | `BIGINT UNSIGNED NOT NULL` | FK → `wp_users.ID` |
| `category_id` | `BIGINT UNSIGNED` | FK → `fl_gear_categories.id`, nullable |
| `name` | `VARCHAR(150) NOT NULL` | |
| `brand` | `VARCHAR(100)` | |
| `model` | `VARCHAR(100)` | |
| `notes` | `TEXT` | |
| `created_at` | `DATETIME NOT NULL` | |
| `updated_at` | `DATETIME NOT NULL` | |

Index: `user_id`

### `{prefix}fl_sessions`

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED NOT NULL AUTO_INCREMENT` | Primary key |
| `user_id` | `BIGINT UNSIGNED NOT NULL` | FK → `wp_users.ID` |
| `location_id` | `BIGINT UNSIGNED` | FK → `fl_locations.id`, nullable |
| `fishing_type_id` | `BIGINT UNSIGNED` | FK → `fl_fishing_types.id`, nullable |
| `session_date` | `DATE NOT NULL` | |
| `weather` | `VARCHAR(100)` | Optional free text |
| `tide` | `VARCHAR(100)` | Optional free text |
| `moon` | `VARCHAR(100)` | Optional free text |
| `notes` | `TEXT` | |
| `created_at` | `DATETIME NOT NULL` | |
| `updated_at` | `DATETIME NOT NULL` | |

Indexes: `user_id`, `session_date`, `location_id`, `fishing_type_id`

### `{prefix}fl_session_catches`

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED NOT NULL AUTO_INCREMENT` | Primary key |
| `session_id` | `BIGINT UNSIGNED NOT NULL` | FK → `fl_sessions.id` |
| `species_id` | `BIGINT UNSIGNED NOT NULL` | FK → `fl_species.id` |
| `quantity` | `SMALLINT UNSIGNED NOT NULL DEFAULT 1` | |
| `weight_kg` | `DECIMAL(6,3)` | Nullable |
| `notes` | `VARCHAR(255)` | |

Index: `session_id`, `species_id`

### `{prefix}fl_session_gear`

| Column | Type | Notes |
|---|---|---|
| `session_id` | `BIGINT UNSIGNED NOT NULL` | FK → `fl_sessions.id` |
| `gear_id` | `BIGINT UNSIGNED NOT NULL` | FK → `fl_gear.id` |

Primary key: `(session_id, gear_id)`

---

## Plugin file structure

```
pluginmataro/
├── pluginmataro.php               ← Main plugin file (headers + bootstrap)
├── robotstxt-updater.php          ← Update mechanism (existing)
├── uninstall.php                  ← Data cleanup on uninstall
├── composer.json                  ← Dev dependencies only
├── bin/
│   └── deploy.sh                  ← Distribution ZIP generator
├── docs/
├── languages/
│   └── pluginmataro.pot
├── includes/
│   ├── class-fishing-log.php      ← Main plugin class (singleton, registers modules)
│   ├── class-activator.php        ← Creates DB tables on activation
│   └── class-deactivator.php      ← Hook cleanup on deactivation
├── admin/
│   ├── class-fishing-log-admin.php          ← Admin init, menu, assets
│   ├── class-sessions-controller.php        ← CRUD: sessions
│   ├── class-species-controller.php         ← CRUD: species
│   ├── class-gear-controller.php            ← CRUD: gear
│   ├── class-locations-controller.php       ← CRUD: locations
│   ├── class-fishing-types-controller.php   ← CRUD: fishing types
│   ├── class-gear-categories-controller.php ← CRUD: gear categories
│   ├── class-settings-controller.php        ← Plugin settings
│   ├── views/
│   │   ├── sessions/
│   │   │   ├── list.php
│   │   │   └── form.php
│   │   ├── species/
│   │   │   ├── list.php
│   │   │   └── form.php
│   │   ├── gear/
│   │   │   ├── list.php
│   │   │   └── form.php
│   │   ├── locations/
│   │   │   ├── list.php
│   │   │   └── form.php
│   │   ├── fishing-types/
│   │   │   ├── list.php
│   │   │   └── form.php
│   │   └── settings/
│   │       └── settings.php
│   └── assets/
│       ├── css/admin.css
│       └── js/admin.js
└── public/
    ├── class-fishing-log-public.php    ← Public init, assets
    ├── class-shortcodes.php            ← Shortcode registration
    ├── class-stats.php                 ← Statistics queries
    ├── views/
    │   ├── sessions-list.php
    │   ├── session-single.php
    │   ├── species-list.php
    │   └── stats.php
    └── assets/
        ├── css/public.css
        ├── js/public.js
        └── js/chart.min.js            ← Chart.js bundled
```

---

## Main class responsibilities

| Class | Responsibility |
|---|---|
| `Fishing_Log` | Singleton bootstrap. Loads admin or public module depending on context. Registers autoloader. |
| `Fishing_Log_Activator` | Creates all DB tables (using `dbDelta`). Stores DB version option. |
| `Fishing_Log_Deactivator` | Placeholder for future cleanup hooks. |
| `Fishing_Log_Admin` | Registers admin menus, enqueues admin CSS/JS, instantiates all admin controllers. |
| `Fishing_Log_Admin_*_Controller` | One per entity. Handles list display (using `WP_List_Table`) and add/edit/delete form processing. Validates, sanitizes, applies nonces and capability checks. |
| `Fishing_Log_Settings_Controller` | Manages plugin options (e.g., delete-on-uninstall flag). |
| `Fishing_Log_Public` | Enqueues public CSS/JS (including Chart.js). Instantiates shortcodes and stats. |
| `Fishing_Log_Shortcodes` | Registers all shortcodes. Each shortcode loads the corresponding view. |
| `Fishing_Log_Stats` | Executes optimized aggregate queries. Results cached with transients. |

---

## Admin menu structure

```
Fishing Log (dashicons-palmtree)
├── Dashboard          → summary stats
├── Sessions           → fl_sessions CRUD
├── Species            → fl_species CRUD
├── Gear               → fl_gear CRUD (user-scoped for non-admins)
├── Gear Categories    → fl_gear_categories CRUD
├── Locations          → fl_locations CRUD
├── Fishing Types      → fl_fishing_types CRUD
└── Settings           → delete-on-uninstall option
```

Admins (`manage_options`) can manage all data. Regular users can only manage their own sessions and gear (`read` capability + ownership check).

---

## Shortcodes

| Shortcode | Description | Key attributes |
|---|---|---|
| `[fishing_log_sessions]` | Paginated session list | `user_id`, `location`, `species`, `fishing_type`, `limit` |
| `[fishing_log_species]` | Species catalog with catch counts | `limit` |
| `[fishing_log_stats]` | Stats dashboard with Chart.js charts | `user_id` |
| `[fishing_log_profile]` | Public fisher profile | `user_id` (required) |

---

## Statistics module

Metrics computed by `Fishing_Log_Stats`:

- Total catches (all time, per user)
- Catches per species
- Catches per month
- Catches per fishing type
- Top species ranking
- Average catches per session

All results cached as transients (1-hour TTL). Cache invalidated on session save/delete.

Charts (Chart.js): bar chart (catches per species), line chart (monthly evolution), doughnut (by fishing type).

---

## Security model

- All state-changing actions protected with nonces.
- All inputs validated and sanitized via WordPress APIs.
- All outputs escaped with appropriate `esc_*` functions.
- Capability checks:
  - `manage_options` for global catalog management (species, locations, fishing types, gear categories).
  - `read` + ownership check for personal data (sessions, gear).
- No direct DB access without `$wpdb` prepared statements.
- Direct file access blocked with `defined( 'ABSPATH' ) || exit;` in all files.

---

## Plugin header (pluginmataro.php)

```
Plugin Name:       Fishing Log
Plugin URI:        https://git.robotstxt.es/pluginmataro
Description:       Log and manage fishing sessions, gear, species, and statistics.
Version:           1.0.0
Requires at least: 6.7
Requires PHP:      8.2
Author:            ROBOTSTXT
Author URI:        https://robotstxt.es
License:           GPL-3.0-or-later
License URI:       https://www.gnu.org/licenses/gpl-3.0.html
Text Domain:       pluginmataro
Domain Path:       /languages
Network:           true
```

---

## Settings

One option stored via Options API:

| Option key | Type | Default | Description |
|---|---|---|---|
| `pluginmataro_delete_on_uninstall` | `bool` | `false` | Whether to drop all tables and options on uninstall |

---

## Phase 1 sign-off checklist

- [x] Entities defined
- [x] Relations defined
- [x] Architecture decided (custom tables, classes, no namespace)
- [x] DB schema defined (all tables, columns, indexes)
- [x] File/class structure defined
- [x] Security model defined
- [x] Shortcodes defined
- [x] Admin menu defined
- [x] Statistics metrics defined

**Ready to proceed to Phase 2.**
