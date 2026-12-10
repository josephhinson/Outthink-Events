# Changelog

## 1.6.0
- Updates now arrive from GitHub: new versions appear on the WordPress Updates and Plugins screens of every site.
- Optional `OT_EVENTS_GITHUB_TOKEN` and `OT_EVENTS_DISABLE_UPDATES` settings for `wp-config.php`.

## 1.5.0
- Selectable list layouts: `[events layout="slug"]`, a Layout setting on the block, theme files named `list-{slug}.php`.

## 1.4.0
- "No link" option for events without a details page.

## 1.3.0
- Venue field.
- Two-column Event Details box in the editor.
- Private events (category `private`) are hidden from their own pages, search, feeds, sitemaps and the REST API.

## 1.2.0
- "Details link to" choice: local details page or venue link.
- `limit` and `category` options on the shortcode.
- Lists stay current on cached pages: past events roll off in the browser and fresh data loads from a REST endpoint.
- "Upcoming Events" block.

## 1.1.1
- Modernized for current PHP and WordPress.
- Plain-text dates (e.g. "March 14", "next Friday"); dates without a year roll forward.
- Removed the dashboard promo, the old updater and the settings page.
