# Changelog

## 1.11.0
- `content="excerpt"` or `content="full"` on `[events]` and `[past_events]` (and an **Event details** dropdown on the block) shows each event's description under its venue and title in the Table and Cards layouts. Excerpt falls back to the first 55 words of the description. Off by default; skipped for private events. New template value `summary`.
- An `[events]` list inside an event's own description no longer repeats itself endlessly.

## 1.10.1
- Table and Cards: dates read month first ("JAN 8", "JAN 12–15", "JAN 30 – FEB 2"), days have no leading zero, and day numbers are 38px everywhere (single and multi-day, desktop and mobile). The Table date column is 200px.

## 1.10.0
- New built-in **Table** and **Cards** layouts, based on the Chip Bergh designs but neutral: they inherit the theme's fonts and colors, with `--ot-events-*` CSS variables for accents. Both show multi-day ranges and private events.
- **Table is now the default** for `[events]` and the block. The old table is `layout="classic"`. Themes with their own `outthink-events/list.php` keep it as the default.
- Choose another default with `OT_EVENTS_DEFAULT_LAYOUT` or the `ot_events_default_layout` filter.

## 1.9.0
- Multi-day events: a "Multi-day event" checkbox adds a Start Date; the date becomes the End Date and still controls roll-off.
- Lists sort by start date; events in progress stay upcoming until their last day; year timeframes go by start date.
- New template data: `is_multiday`, `start_*`, `day_range`, `month_range`, `date_range_label`, `date_range_long`. Plugin templates, the admin list, Quick Edit and the abilities (`start_date`) support ranges.
- One-time update gives existing events a start date.

## 1.8.2
- `[past_events timeframe="2026"]`: a four-digit year shows that calendar year's past events.

## 1.8.1
- Admin Events list shows date, time, venue, location and details link as columns; sorts by event date (or venue/location); adds Upcoming and Past views and a category filter.
- Quick Edit includes all event fields.
- Saving only changes the event fields that were submitted.

## 1.8.0
- `[past_events]` shortcode: past events, newest first, with an optional `timeframe` ("1 year", "6 months"…); events roll off as they age out, even on cached pages.
- `heading` option for `[events]` and `[past_events]`: an `<h2>` above the list; heading and list disappear entirely when there are no events.

## 1.7.0
- WordPress Abilities API support (WordPress 6.9+): create, update, list and trash events, exposed to AI agents through the MCP Adapter.
- The editor box and the abilities share one sanitizing routine.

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
