# Out:Think Events — how the plugin works

WordPress plugin (v1.11.0) for managing upcoming events. It shows them through a shortcode, a block and a widget, and adds a details box to single event pages. Lists stay correct even when pages are served from a cache: past events disappear in the browser, and fresh data is loaded from a REST endpoint.

Use this guide when designing the front end. It describes the data each template receives, the exact HTML produced today, the markers that must stay for roll-off to work, and the CSS hooks.

## Files

| File | Purpose |
|---|---|
| `ot_events.php` | Plugin header and loader |
| `includes/class-outthink-events.php` | Post type, taxonomy, meta, editor box, date parsing, queries, `prepare_event()` |
| `includes/class-outthink-events-display.php` | Rendering, shortcodes, block registration, single-page details, REST endpoint |
| `includes/class-outthink-events-privacy.php` | Events without a page: private and "No link" (see §2a) |
| `includes/class-ot-events-widget.php` | Classic widget |
| `includes/class-outthink-events-admin-list.php` | Admin Events list: columns, sorting, Upcoming/Past views, Quick Edit |
| `templates/list-table.php` | **Table layout** (the default list): one row per event |
| `templates/list-cards.php` | **Cards layout** |
| `templates/list-classic.php` | **Classic layout**: the month-grouped table used before 1.10.0 |
| `templates/widget.php` | Widget body markup |
| `templates/single.php` | Details box on single event pages |
| `assets/css/ot-events.css` | Default styles |
| `assets/js/ot-events-front.js` | Roll-off + refresh on the front end |
| `assets/js/ot-events-admin.js` | Live date preview in the editor (admin only) |
| `blocks/events/` | "Upcoming Events" block (`block.json`, editor script; no build step) |
| `includes/class-abilities.php` | Abilities API / MCP: create, update, list and trash events (see §10) |
| `includes/updater.php` | Update checks against GitHub (see §9) |
| `lib/plugin-update-checker/` | Bundled Plugin Update Checker library (MIT); don't edit |
| `CHANGELOG.md` | Version history, shown in WordPress's "View details" popup |

**Redesigning = editing the three templates and the CSS.** All the data is prepared in PHP before the templates run, so a template is plain HTML with variables. A theme can also override any template by copying it to `yourtheme/outthink-events/{list|widget|single}.php`, and can add extra list designs as **layouts** (§2b).

---

## 1. Data model

Each event is a post of type **`event`** (admin menu: **Events**), edited in the block editor with an **Event Details** box.

| Field | Storage | Notes |
|---|---|---|
| Title | Post title | |
| Description | Post content | Full editor HTML |
| Excerpt | Post excerpt | Optional |
| Venue | Meta `ot_e_venue` | Plain text name of the place, e.g. `The Fox Theatre` |
| Location | Meta `ot_e_location` | Plain text city/area, e.g. `St Louis, MO` |
| Date (end date) | Meta `ot_e_date` | Unix timestamp, midnight UTC of the event day, or the **last** day of a multi-day event. This date decides when an event leaves the upcoming list. Typed as freeform text ("March 1", "3/1/27", "next Friday") with a live preview; a year-less date that has passed rolls to next year |
| Start date | Meta `ot_e_start_date` | Same format. The first day of a multi-day event; for single-day events it equals `ot_e_date`. Kept in step automatically (see below) |
| Time | Meta `ot_e_time` | Freeform text, e.g. `12pm ET`, `9–5pm` (not parsed) |
| Venue link | Meta `ot_e_link` | Optional external URL |
| Details link to | Meta `ot_e_link_to` | `local` (the event's own page), `venue` (the venue link) or `none` (no link, and **no event page**, see §2a). Defaults to `venue` when a venue link exists; `venue` falls back to `local` without one |
| Categories | Taxonomy `event-category` | Hierarchical; used for filtering lists. The `private` category makes an event private (§2a) |

**Which events appear in lists:** published, with an (end) date of today or later (site timezone), sorted by **start date**, soonest first (ties by title). An event in progress stays upcoming until its last day ends. Undated events never appear in lists.

**Multi-day events.** The editor box has a **Multi-day event** checkbox. Ticking it shows a **Start Date** field and relabels the date **End Date**. Whether an event is multi-day isn't stored separately: it is multi-day when its start date is before its end date. Unticking the box makes it a single-day event again. A start date after the end date is swapped. Every dated event has a start date: when only the date changes (Quick Edit, code, imports), a single-day event's start date follows it, while a multi-day event keeps its start date unless the new end date falls before it. Events created before 1.9.0 were given a start date equal to their date by a one-time update.

### Events list in the admin

**Events → All Events** shows every field as a column: Event Date (the date or range, e.g. "Jan 12–15, 2027", with "Past", the number of days, or the weekday), Event, Time, Venue, Location, Details Link (event page, venue link with its host, "No link" or "Private: no link"), Event Categories and Published.

- Sorted by start date by default (newest first). Click Event Date, Venue or Location to sort by them.
- **Upcoming** (soonest first) and **Past** views sit next to All / Published / Drafts, and a category dropdown filters the list.
- **Quick Edit** includes start date (leave empty for a single-day event), date (the last day), time, venue, location, link and "Link to". Dates can be typed in any format the editor box accepts; an unreadable date keeps the saved one.

---

## 2. Where events appear

| Output | How to place it | Options |
|---|---|---|
| Event list | Shortcode `[events]` | `limit="5"` (0 or omitted = all), `category="speaking,workshops"` (slugs; any match), `layout="tour"` (see §2b; omitted = default), `heading="Upcoming Events"` (see below), `content="excerpt"` or `content="full"` (show each event's description; see below) |
| Past events | Shortcode `[past_events]` | `timeframe="1 year"` or `timeframe="2026"`, `heading="Past Events"`, plus `limit`, `category`, `layout` and `content` as above (see below) |
| Event list | Block **Upcoming Events** (`outthink/events`) | Sidebar: Layout dropdown, number of events (0 = all), **Event details** dropdown (None / Excerpt / Full description), category checkboxes. Supports wide/full alignment, margin, padding |
| Event list (compact) | Widget **Upcoming Events Widget** | Title, number of events, category slugs |
| Event details box | Automatically above the content on single event pages | Or place it manually with `[event_details]` (current event) or `[event_details id="123"]`. Manual placement turns off the automatic box on that page |

### Event details in the list

The `content` option shows a description for each event in the list, below the venue and title. Without it, no description shows.

| Value | Shows |
|---|---|
| `content="excerpt"` | The event's **Excerpt** field. If an event has no excerpt, the first 55 words of its description (plain text, ending in "…") |
| `content="full"` | The full description (the post content), with its formatting. `content="true"` means the same |

It works in `[events]`, `[past_events]` and the block (the **Event details** dropdown), with the Table and Cards layouts. Private events and events with no description show nothing extra. The Classic layout always shows the full description in its own column.

```
[events heading="Upcoming Events" content="excerpt"]
[past_events heading="2026 Appearances" timeframe="2026" layout="cards" content="full"]
```

The description is in `<div class="ot-row__content">` (Table) or `<div class="ot-card__content">` (Cards). Custom layouts can print `$event['summary']`: the HTML to show for the chosen option, or empty. `$args['content']` holds `''`, `'excerpt'` or `'full'`.

An `[events]` or `[past_events]` list placed inside an event's own description is left out of the list, so it can't repeat itself endlessly.

### Headings and past events

`heading="…"` puts an `<h2 class="ot-events-section__heading">` above the list, and the heading and list are wrapped in `<section class="ot-events-section ot-events-section--upcoming|past" data-ot-events-section>`. **When there are no events, the whole section, heading included, is hidden**, both when the page is built and when the last event rolls off in the browser. Without `heading`, `[events]` works exactly as before: no `<h2>`, and the template's "no events" message shows when the list is empty.

`[past_events]` lists events dated before today, **newest first**. An event moves from the upcoming list to the past list once its day ends. It always uses the section wrapper (hidden when empty), with an `<h2>` only when `heading` is given.

- `timeframe` limits the list in one of two ways:
  - **A length of time back from today:** `"90 days"`, `"2 weeks"`, `"6 months"`, `"1 year"` (a number plus day/week/month/year). Each event rolls off once it is older than the timeframe, including on cached pages.
  - **A calendar year:** `"2026"` shows the past events that started between January 1 and December 31 of that year. They never roll off; during the current year, events join the list as each one passes. A future year shows nothing (the section stays hidden).

  Omit it to show all past events. An unrecognized value shows all past events and leaves an HTML comment for editors.
- `limit`, `category` and `layout` work as for `[events]`. The same templates and layouts are used. Templates can check `$args['when']` (`'upcoming'` or `'past'`) to vary wording, e.g. "Recap" instead of "Event Details".

```
[events heading="Upcoming Events" layout="cards"]
[past_events heading="Past Events" timeframe="1 year" limit="6" layout="table"]
[past_events heading="2026 Appearances" timeframe="2026"]
```

An empty section stays in the page source with the `hidden` attribute (invisible to visitors and screen readers) so that, on a cached page, the refresh can reveal it when events appear.

**Beaver Builder:** use the shortcode in a Shortcode/HTML module. On Beaver Themer single-event layouts, the details box appears in the Post Content module automatically. You can also put `[event_details]` anywhere in the layout.

Single event pages live at `/event/{slug}/`, categories at `/event-category/{slug}/`. Both use the theme's normal templates. There is no `/event/` archive; the list shortcode/block is the listing.

---

## 2a. Events without a page: private and "No link"

Two kinds of event have no page of their own:

- **No link:** "Details link to" set to **No link**. The event shows in lists in full (title, venue, city, time), just without a details link.
- **Private:** in the **`private`** event category. Lists show only the date and city.

Both still appear in upcoming lists. Nothing else on the site reveals them to visitors (anyone who can't edit posts):

- Their `/event/{slug}/` page returns a 404.
- They're left out of search, feeds, category archives, other front-end post queries and WordPress core sitemaps.
- They're left out of the Yoast SEO sitemap.
- Previous/next links on other event pages skip them.
- The public `/wp/v2/event` REST API hides them.
- In templates, `$event['has_page']` is false and `details_url` is empty for both kinds.
- For private events specifically, `$event['is_private']` is true and `details_url` is empty. The plugin's list and widget templates show "Private Event" with the date and location only (row/card class `is-private`). The theme's list override does the same.

Editors still see and can preview these events everywhere. To use different category slugs:

```php
add_filter( 'ot_events_private_categories', fn() => array( 'private', 'closed-door' ) );
```

---

## 2b. Layouts: more than one list design

A site can have several list designs and choose one per placement:

Built in:

| Layout | Shortcode | Look |
|---|---|---|
| **Table** (default) | `[events]` or `[events layout="table"]` | One row per event: big day number and month, then city, then venue · title · time, and an "Event details" link. Stacks on phones |
| **Cards** | `[events layout="cards"]` | A card per event: big date, title, venue, city, time and an "Event Details →" link. One column on phones |
| **Classic** | `[events layout="classic"]` | The month-grouped 4-column table that was the default before 1.10.0 |

Table and Cards both show multi-day ranges ("JAN 12–15", "JAN 30 – FEB 2") and private events (date, "Private Event" and the city only, with no link). They are neutral: they inherit the theme's fonts and text color and can be restyled with CSS variables (§6).

**The default layout** is Table, with two exceptions:
- If the theme has its own `outthink-events/list.php`, that stays the default, so a site with a custom list doesn't change.
- A site can pick another default in `wp-config.php`: `define( 'OT_EVENTS_DEFAULT_LAYOUT', 'cards' );` (or `'classic'`), or with the `ot_events_default_layout` filter.

**Theme versions win:** a theme's `outthink-events/list-table.php` or `list-cards.php` replaces the plugin's. Chip Bergh's branded copies work this way. Copy the plugin's file into the theme as a starting point.

```
[events]                              → the default layout (Table)
[events layout="tour"]                → outthink-events/list-tour.php
[events layout="tour" limit="3"]      → combines with limit and category
```

**Adding a layout:** create `list-{slug}.php` in the theme's `outthink-events/` folder. The slug is the part after `list-`: lowercase letters, numbers, `-` and `_`. It receives the same `$events` and `$args` as `list.php` (`$args['layout']` holds the slug) and must keep the roll-off markers in §4. Give it a readable name for the block's Layout dropdown with a header comment:

```php
<?php
/**
 * Layout Name: Tour Dates
 */
```

**Where layouts are found**, highest priority first:

1. Registered with the `ot_events_layouts` filter (any path, e.g. from another plugin)
2. Child theme: `outthink-events/list-{slug}.php`
3. Parent theme: `outthink-events/list-{slug}.php`
4. Plugin: `templates/list-{slug}.php`

```php
add_filter( 'ot_events_layouts', function ( $layouts, $view ) {
	if ( 'list' === $view ) {
		$layouts['compact'] = array( 'label' => 'Compact', 'file' => __DIR__ . '/compact.php' );
	}
	return $layouts;
}, 10, 2 );
```

**Behavior:**
- `layout="default"` or no layout uses the default layout above.
- An unknown slug falls back to the default layout. Logged-in editors get an HTML comment in the page source saying which file was looked for.
- The cached-page refresh requests the same layout, so a list never switches design after loading.
- The wrapper carries `data-layout="{slug}"` and the class `ot-events--layout-{slug}` for layout-specific CSS.
- Layouts also work for the widget view (`widget-{slug}.php`) through the same lookup, though the widget settings don't offer a picker yet.

---

## 3. Template data

List templates (`list.php` / `list-{slug}.php`) and `templates/widget.php` receive:

- `$events` — array of prepared events (below), already filtered and sorted
- `$args` — `['limit' => int, 'category' => string[], 'view' => 'list'|'widget']`

`templates/single.php` receives `$event`, one prepared event.

Each prepared event is an array (escape on output; `content` is already-rendered HTML):

| Key | Example | Notes |
|---|---|---|
| `id` | `123` | |
| `title` | `Local Event` | |
| `content` | `<p>Hangin with my homies.</p>` | Rendered post content. **List view only**; empty in widget and single |
| `excerpt` | `''` | Manual excerpt or empty |
| `venue` | `The Fox Theatre` | May be empty |
| `location` | `St Louis, MO` | May be empty |
| `time` | `12pm ET` | May be empty |
| `timestamp` | `1803945600` | Midnight UTC of the event day (the **last** day for multi-day events; `day`, `month` … `date_label` below are that day too) |
| `iso_date` | `2027-03-01` | For `<time datetime>` |
| `day` | `1` | Day of month, no leading zero |
| `weekday` | `Monday` | |
| `month` | `March` | |
| `month_short` | `Mar` | |
| `month_slug` | `march` | For CSS classes |
| `month_key` | `2027-03` | For grouping by month |
| `year` | `2027` | |
| `date_label` | `Monday, March 1st, 2027` | |
| `is_multiday` | `true` | Start date before end date |
| `summary` | `<p>…</p>` | Lists only: the description chosen with `content="excerpt"` / `"full"`, or empty |
| `start_timestamp`, `start_iso_date`, `start_day`, `start_weekday`, `start_month`, `start_month_short`, `start_month_slug`, `start_month_key`, `start_year` | `2027-01-12`, `12`, … | Same as the values above, for the first day. For single-day events they equal them. Group lists by `start_month_key` |
| `day_range` | `12–15` · `30–2` | Day, or day range for multi-day events (across months: start day–end day) |
| `month_range` | `Jan` · `Jan–Feb` | Month, or month range when the event crosses months |
| `date_range_label` | `Jan 12–15, 2027` · `Jan 30 – Feb 2, 2027` · `Dec 30, 2026 – Jan 2, 2027` | Short date or range |
| `date_range_long` | `Tuesday, January 12 – Friday, January 15, 2027` | Long date or range |
| `is_past` | `false` | True on single pages for past events, and for every event in `[past_events]` |
| `expires` | `1803967200` | Unix time the event's day ends (site timezone) |
| `permalink` | `https://site/event/local-event/` | Event's own page |
| `venue_url` | `https://theplace.com` | May be empty |
| `link_to` | `venue` | `local`, `venue` or `none` (resolved, see data model) |
| `details_url` | `https://theplace.com` | **Use this for "More Info" links**: the venue link or the event page, per the editor's choice. Empty for "No link" and private events, so print no link |
| `details_external` | `true` | True when `details_url` is the venue link (open in new tab) |
| `is_private` | `false` | True for events in a private category. Show only the date and location; `details_url` is empty |
| `has_page` | `true` | False for private and "No link" events: their `/event/{slug}/` page 404s for visitors, so never link to `permalink` |
| `categories` | `[['name'=>'Speaking','slug'=>'speaking']]` | |
| `edit_url` | `''` | Admin edit link; only set for logged-in users who can edit |
| `attributes` | ` data-ot-expires="1803967200"` | Must be printed on the element for each event (see §4) |

---

## 4. Roll-off markers (required in list and widget templates)

`assets/js/ot-events-front.js` keeps lists current on cached pages:

1. **Roll-off:** on load and every minute, it removes any element whose `data-ot-expires` time has passed. It also removes now-empty groups, re-applies the `even` class to the remaining events (1st, 3rd, 5th…), and swaps in the empty state when nothing is left.
2. **Refresh:** it fetches the list again from `GET /wp-json/outthink-events/v1/events?view=list&limit=5&category=a,b` (past lists add `&when=past&timeframe=1+year`; sent with no-cache headers plus an hourly cache-busting parameter) and replaces the wrapper's contents. That picks up events added or edited since the page was cached.

The plugin outputs the wrapper itself. Templates render only what goes inside it:

```html
<div class="ot-events ot-events--list ot-events--layout-default" data-ot-events data-view="list" data-layout="default" data-limit="5" data-category="speaking">
  <!-- template output -->
</div>
```

(The block adds `wp-block-outthink-events` plus alignment/spacing classes to the same wrapper. Past lists add `ot-events--past data-when="past" data-timeframe="…"`. With a heading, or for past events, the wrapper sits inside the `data-ot-events-section` section described in §2, which the script hides when the list is empty.)

A template **must keep** these markers or roll-off breaks:

| Marker | Put it on | Effect |
|---|---|---|
| `<?php echo $event['attributes']; ?>` | The element for each event | Removed when the event's day ends (past lists: when it falls outside the timeframe; `"0"` = never) |
| `data-ot-group` | Any element grouping events (e.g. a month) | Removed when it no longer contains events |
| `data-ot-empty` | The "no events" message (render it always; add `hidden` when there are events) | Shown when no events remain |
| `data-ot-hide-when-empty` | Anything to hide when empty (e.g. the table and its header) | Hidden when no events remain |

The script fires a bubbling `ot-events:updated` event on the wrapper after each change, so design JS can re-run if needed.

---

## 5. Current markup

### Classic list (`templates/list-classic.php`)

```html
<p class="ot-events__empty" data-ot-empty hidden>No upcoming events.</p>
<table class="ot_event_list" data-ot-hide-when-empty>
  <thead>
    <tr><th>Date</th><th>Location</th><th>Event</th><th class="e_details">Details</th></tr>
  </thead>

  <tbody class="ot-month" data-ot-group>                  <!-- one per month -->
    <tr class="month month-march"><td colspan="4">March</td></tr>

    <tr class="ot_e_data even" data-ot-expires="1803967200">  <!-- one per event -->
      <td class="e_date">1</td>
      <td class="e_location">
        <span class="event_venue">The Fox Theatre</span>   <!-- only if venue -->
        <span class="event_location">St Louis, MO</span>   <!-- only if location -->
      </td>
      <td class="e_event">Local Event</td>
      <td class="e_details">
        <p>Hangin with my homies.</p>
        <span class="event_details">                       <!-- only if time and/or link -->
          <span class="event_time">12pm ET</span> -
          <span class="event_link"><a href="…" target="_blank" rel="noopener">More Info →</a></span>
        </span>
        <span class="edit_link"><a href="…">Edit This Event</a></span>  <!-- editors only -->
      </td>
    </tr>
  </tbody>
</table>
```

- The date column shows only the day number; the month heading shows the month name. **The year isn't shown** (data is available as `year`).
- `target="_blank"` is only added when the link goes to the venue.
- When there are no events, only the `<p>` renders (visible).
- No responsive rules yet: it's a 4-column table at every width.

### Widget (`templates/widget.php`)

```html
<p class="ot-events__empty" data-ot-empty hidden>No upcoming events.</p>
<div class="ot-event-post" data-ot-expires="1803967200">
  <h4>Local Event</h4>
  <p>
    <span class="venue">The Fox Theatre</span><br>      <!-- only if venue -->
    <span class="location">St Louis, MO</span><br>      <!-- only if location -->
    <span class="date">Monday, March 1st, 2027</span><br>
    <span class="time">12pm ET</span>
    <br><strong><a href="…">Learn More »</a></strong>
  </p>
</div>
```

The theme supplies the widget wrapper and title. The widget has no CSS of its own.

### Single event details (`templates/single.php`)

```html
<div class="ot-event-details">                <!-- adds "is-past" class after the date -->
  <p class="ot-event-details__notice">This event has already taken place.</p>  <!-- past only -->
  <dl>
    <dt>Date</dt>     <dd class="ot-event-details__date"><time datetime="2027-03-01">Monday, March 1st, 2027</time></dd>
    <dt>Time</dt>     <dd class="ot-event-details__time">12pm ET</dd>
    <dt>Venue</dt>    <dd class="ot-event-details__venue">The Fox Theatre</dd>
    <dt>Location</dt> <dd class="ot-event-details__location">St Louis, MO</dd>
  </dl>
  <p class="ot-event-details__link"><a href="…" target="_blank" rel="noopener">Event Website →</a></p>
</div>
```

Rows without data are omitted, and the box isn't printed at all if the event has no date, time, venue, location or link. It appears above the post content; the theme still prints the title and content.

---

## 6. Default CSS (`assets/css/ot-events.css`)

Style handle `ot-events`. It's loaded wherever a list or the details box appears (not for the widget).

- **Table and Cards:** see the variables below. Rows have 1px dividers, a 200px date column and a 42px gap; they stack below 700px. Cards are 290–324px wide with a light background and wrap to one column below 600px. Dates read month first ("JAN 8", "JAN 12–15", "JAN 30 – FEB 2") with 38px day numbers.
- **Classic table:** full width, horizontal rules only (`1px solid #434343`), theme vertical borders removed. 13px body, 14px headers, 24px day number and month headings, zebra rows `tr.even td { background: #f5f5f5 }`. Column widths: date 10%, location 15%, event 20%, details 40%. In the location column, venue and city sit on separate lines with the venue in semibold.
- **Empty state:** italic paragraph.
- **Details box:** light grey panel with a dark left border, label/value grid.
- `.ot-events [hidden] { display: none !important }` so themes can't un-hide rolled-off parts.

**Restyling Table and Cards.** Set any of these on `.ot-events` (or a more specific wrapper) in the theme:

| Variable | Default | Used for |
|---|---|---|
| `--ot-events-accent` | text color | Month labels, arrows, link underline and hover |
| `--ot-events-muted` | text color at 65% | City, time, title under the venue, "Private Event" |
| `--ot-events-line` | text color at 18% | Row dividers |
| `--ot-events-card-bg` | text color at 4% | Card background |
| `--ot-events-date-font` | inherited | The big day numbers |

```css
.ot-events {
	--ot-events-accent: #b33340;
	--ot-events-date-font: "Playfair Display", Georgia, serif;
}
```

The theme's own fonts, colors and link styles apply on top. To fully replace the defaults, rewrite this file, or dequeue it with `wp_dequeue_style( 'ot-events' )` and style from the theme.

---

## 7. Developer hooks

| Hook | Type | Use |
|---|---|---|
| `ot_events_query_args` | filter | Change the `get_posts()` query (`$query, $args`) |
| `ot_events_prepare_event` | filter | Add/alter template data (`$event, $post`) |
| `ot_events_template` | filter | Point a template at another file (`$file, $name, $layout`) |
| `ot_events_default_layout` | filter | Slug of the default list layout (default `table`, or `OT_EVENTS_DEFAULT_LAYOUT`) |
| `ot_events_layouts` | filter | Add, relabel or remove layouts (`$layouts, $view`); each is `slug => ['label' => …, 'file' => …]` |
| `ot_events_auto_single_details` | filter | Return `false` to stop the automatic details box (`$show, $post`) |
| `ot_events_private_categories` | filter | Category slugs that make an event private (default `['private']`) |
| `ot_events_update_repository` | filter | GitHub URL the plugin checks for updates (§9) |

`Outthink_Events::get_upcoming_events( ['limit' => 5, 'category' => ['speaking']] )` and `Outthink_Events::prepare_event( $post )` can be used directly in custom code.

---

## 8. Open for design

- Mobile layout (e.g. stacked cards instead of a table)
- Showing the year, weekday or categories in the list
- Linking the event title to `details_url`
- Styling for the widget
- Single event page beyond the details box (hero, map, etc.)

---

## 9. Updates across sites

The plugin updates itself from the GitHub repository [josephhinson/Outthink-Events](https://github.com/josephhinson/Outthink-Events). Every site with the plugin installed shows new versions on **Dashboard → Updates** and **Plugins**, like a wordpress.org plugin, and per-site auto-updates work too. Sites check about every 12 hours; **Check again** on the Updates screen checks immediately.

### Releasing a new version

1. Make the change and bump the version in **both** places in `ot_events.php`: the `Version:` header and `OT_EVENTS_VERSION`. Also bump `blocks/events/block.json` and `blocks/events/index.asset.php` so browsers load fresh assets.
2. Add an entry to `CHANGELOG.md`.
3. Commit and push to `master`.
4. On GitHub, go to **Releases → Draft a new release**, create a tag matching the version (e.g. `v1.7.0`) on `master`, and publish. Release notes are optional; if written, they show in the "View details" popup. (Pushing just the tag also works, without the release notes.)

The tag's version must match the `Version:` header in that commit, or sites will keep offering the update. Don't mark the release as a pre-release; those are ignored.

### Site-specific options (`wp-config.php`)

| Constant | Effect |
|---|---|
| `OT_EVENTS_GITHUB_TOKEN` | A read-only GitHub token. Only needed if the repository is made private; also raises GitHub's rate limit. |
| `OT_EVENTS_DISABLE_UPDATES` | `true` turns update checks off, e.g. on a site deployed from git. |
| `OT_EVENTS_DEFAULT_LAYOUT` | Layout used by a plain `[events]`, e.g. `'cards'` or `'classic'` (default `'table'`). |

The repository URL can be changed with the `ot_events_update_repository` filter (for a fork).

Keep site-specific designs in the theme (`yourtheme/outthink-events/`), never in the plugin folder: an update replaces the whole plugin folder.

---

## 10. MCP / Abilities

On WordPress 6.9+ the plugin registers four [Abilities API](https://developer.wordpress.org/apis/abilities-api/) abilities in the **`outthink-events`** category. With the [MCP Adapter](https://github.com/WordPress/mcp-adapter) plugin active they appear in its default server (`mcp-adapter-discover-abilities`), so an AI agent can manage events. They are also callable over REST at `/wp-json/wp-abilities/v1/abilities/{name}/run`. On older WordPress versions nothing is registered.

| Ability | Input | Permission |
|---|---|---|
| `outthink-events/create-event` | `title`*, `date`* (`YYYY-MM-DD`; the last day for multi-day events), `start_date` (`YYYY-MM-DD`, first day of a multi-day event; omit or `""` for single-day), `description` (HTML → post content), `excerpt`, `venue`, `location`, `time` (free text), `link` (URL), `link_to` (`local`/`venue`/`none`), `categories` (slugs; missing ones are created), `status` (`publish`/`draft`, default **`draft`**) | `edit_posts`; publishing needs `publish_posts`, new categories need the term-editing capability |
| `outthink-events/update-event` | `id`* plus any create field; only fields passed change. `categories` replaces the list; an empty string clears venue/location/time/link | `edit_post` on that event |
| `outthink-events/list-events` | `upcoming_only` (default `true`), `category` (slug or comma list), `status` (`publish`/`draft`/`any`, default `any`), `limit` (1–200, default 50). Read-only | `edit_posts` |
| `outthink-events/delete-event` | `id`*. Moves the event to the trash (restorable). Destructive | `edit_post` and `delete_post` on that event |

\* required

Create and update return the event: `id`, `title`, `status`, `start_date` (equals `date` for single-day events), `date`, `time`, `venue`, `location`, `link`, `link_to`, `categories`, `permalink`, `description`, `excerpt`. List returns `count` and `events` with the same fields minus description and excerpt.

Fields go through the same sanitizing as the editor box (`Outthink_Events::sanitize_fields()` / `save_fields()`), and dates are stored the same way (midnight-UTC timestamp in `ot_e_date`). Impossible dates (`2027-02-30`) and invalid URLs are rejected rather than saved.

Only **published** events appear in `[events]`, the block, the widget and `/wp-json/outthink-events/v1/events`, so an agent must pass `status: "publish"` (or a person publishes the draft) for an event to go live. Agents should call `list-events` first to avoid creating duplicates.
