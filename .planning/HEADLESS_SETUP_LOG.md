# Headless WordPress Setup Log & Architecture

This document tracks the steps taken to transform the base `docker-wordpress-sqlite` image into an aggressively minified, API-first headless backend (`docker-wordpress-headless`).

## Core Architecture
- **Base:** Alpine Linux + Nginx 1.28 + PHP-FPM 8.5 + SQLite Database (No MySQL container needed).
- **Core Version:** WordPress 7.0
- **API Protocol:** WPGraphQL (automatically loaded via MU-plugin).
- **Frontend State:** Completely disabled. A custom blank theme forces redirects to `/wp-admin`.
- **Bloat Removal:** Core root files deleted during build. Aggressive unhooking of frontend scripts/CSS via `debloat.php`.

## Implementation Steps Taken

### 1. Dockerfile Optimizations
- Upgraded the `WORDPRESS_VERSION` to `7.0`.
- Upgraded PHP from `8.4` to `8.5`.
- Added `unzip` to the `apk` packages.
- Added automated download and extraction of the **WPGraphQL** plugin during the image build.
- **Plugin Updates:** Updated `sqlite-database-integration` to `v2.2.23`. Switched object caching to the more stable **ATEC Cache APCu** plugin (`v2.3.75`). Both plugins are configured to automatically install their respective `db.php` and `object-cache.php` drop-ins into `wp-content/` during the build so they are active out-of-the-box.
- **Security Hardening (Database):** The SQLite database file has been moved from `wp-content/database/` to a dedicated secure directory at `/var/www/database/`, which is outside the public web root. This is enforced via the `DB_DIR` constant in `wp-config.php`. A separate Docker volume (`db-data`) has been added to persist this directory.
- **Aggressive File Deletion:** Added `RUN` commands to permanently delete default themes (`twentytwenty*`), default plugins (`hello.php`, `akismet`), and unnecessary core root files (`readme.html`, `license.txt`, `wp-config-sample.php`, `xmlrpc.php`).

### 2. The "Headless" Theme
- Location: `content/themes/headless`
- Files created:
  - `style.css`: Basic theme header to register it with WordPress.
  - `index.php`: Contains a single PHP script: `<?php wp_redirect(admin_url()); exit;`.
- **Purpose:** Prevents WordPress from rendering a frontend. Anyone hitting the root URL is instantly redirected to the admin dashboard.

### 3. Aggressive Debloat MU-Plugin
- Location: `content/mu-plugins/debloat.php`
- **Purpose:** A Must-Use plugin that cannot be deactivated from the dashboard. It aggressively hooks into WordPress to disable:
  - Emojis (scripts, styles, TinyMCE, DNS prefetch).
  - XML-RPC and Pingbacks.
  - RSS, RDF, and Atom Feeds (returns a hard stop message).
  - Unnecessary `<head>` metadata (generator tags, RSD, shortlinks, REST discovery links).
  - oEmbed discovery and REST API routes.
  - Gutenberg/Block frontend assets (`wp-block-library`, global styles).
  - Dashicons (deregistered for non-logged-in users).

### 4. Auto-Load WPGraphQL MU-Plugin
- Location: `content/mu-plugins/force-wpgraphql.php`
- **Purpose:** Ensures the GraphQL API is available immediately upon container boot. It uses a `require_once` to load the plugin file directly, bypassing the need for manual activation in the database.
- **Safety Check:** Includes a check `if (defined('WP_SETUP_CONFIG') || defined('WP_INSTALLING')) { return; }` to prevent database errors when booting a fresh, empty SQLite database for the very first time.

### 5. Entrypoint Bugfix
- Location: `entrypoint.sh`
- Fixed a bug where the script attempted to `chmod` the SQLite database directory before the WordPress installation process had actually created it. Added `if [ -d ... ]` checks.

## How to Resume Development
1. Clone this repository on the new machine.
2. Run `docker compose up -d --build`.
3. Open `http://localhost:8123` in your browser. You will be redirected to the famous 5-minute WordPress installation screen.
4. Complete the installation via the web interface.
5. Access the admin dashboard at `http://localhost:8123/wp-admin`.
6. Access the GraphQL endpoint at `http://localhost:8123/graphql`.
