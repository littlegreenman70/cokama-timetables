# Decisions

- **Activities live in a custom table, not child posts.** A timetable is one ordered list, saved and reordered together, and the front end reads all rows for one timetable in one query. Child posts would add post meta and term tables for no gain.
- **One timetable is one room or venue.** This matches the free scope Cormac approved. Several rooms in one schedule stays a Pro feature and is named in one line in the readme.
- **Sessions are JSON in one column.** A session is a small value object (days, rule, times, term dates). Keeping it in one column means a new rule field does not need a schema migration, and the sanitiser is the single gatekeeper.
- **The engine stores dates, not UTC timestamps.** A class at 10:00 is 10:00 before and after a daylight-saving change. Dates are built at noon in the site timezone, so adding a day never falls over a missing or repeated hour.
- **Fortnightly parity counts days from the anchor.** Week numbers and timestamps both drift at a DST boundary. A whole-day difference modulo 14 does not.
- **`cokama_tt` is the database and shortcode prefix; `cokama-timetables` is the plugin and menu slug.** Both were approved. Keeping them distinct follows the suite convention.
- **The admin menu registers at priority 9.** The shared core queues submenus until `admin_menu` priority 10. Registering the page at 10 as well let the queue close before the page was added, so the Timetables item was missing. This was found and fixed during browser testing.
- **Request values are read through `filter_input`.** Direct `$_GET` and `$_POST` needed security suppressions. Reading, unslashing and sanitising through the helpers keeps the suppression audit at zero.
- **`uninstall.php` never loads the plugin.** It reads one option, deletes posts, drops its own table and deletes its options. No hooks are registered, so nothing can run on shutdown after WordPress has removed the files.
- **The free plugin uses `cokama-tools-core`, not `cokama-import-core`.** The only shared value parsing needed is day and time validation, which is small and specific to this plugin. Bundling the import engine would add weight for no benefit.
- **No JSON-LD in 1.2.21.** Event markup needs a location, a start instant and an end instant per occurrence, and a wrong feed is worse than no feed. The dead setting was removed rather than shipped unused. It can be added when the semantics are settled.
- **A Pro view is an extension point, not hidden UI.** `cokama_tt_views` adds a key and label; `cokama_tt_render` lets an add-on take over output after the free plugin has worked out the rows. The free plugin itself only ships list and cards.
- **The Playwright tests own their content.** They delete all timetables at the start, create their own, and leave the site ready for `wp cokama-tt demo`. Screenshots are captured by a separate script so a test run cannot overwrite the gallery.
- **The demo page is repointed by the capture script.** The WP-CLI command creates the timetable; the page is a normal WordPress page. The capture script updates its shortcode to the new id so repeated captures never point at a deleted timetable.
- **Screenshots hide only other plugins' notices.** A capture-only stylesheet hides Elementor's licence banner and the Complianz cookie bar. Real admin pages are not changed.

- **Zips are stamped before they are written.** `bin/build-zip.sh` sets every staged file to one fixed timestamp and zips with `-X`, so two builds of the same tree produce the same SHA. Before this, every rebuild changed the hash and made the reported SHA unverifiable.
- **Theme gallery shots use a local harness.** JupiterX sometimes renders the page with a zero-width content column right after load, which made element screenshots blank and flaky. The six theme images are the real shortcode output and the real `frontend.css`, rendered into a bare HTML page, so the pixels show the plugin, not the theme.
- **Screenshot 04's white box was the theme's scroll-to-top button.** `.jupiterx-corner-buttons` is hidden by the capture-only stylesheet now; the WordPress admin menu and bar are untouched.
- **Screenshot 08 shows the phone view with a day filter.** It was nearly identical to 04 before; it now proves the sticky filter bar and a filtered day on a 390 px viewport.
- **CI drops the Microsoft apt index before installing Subversion.** Same runner apt 403 as the other 1.2.21 repos.
- 2026-12-14: Bold's whole day band is accent ink, so the day heading uses `accent-text` rather than the accent heading token.
- 2026-12-14: Dark contact buttons use the theme's dark surface ink and border tokens, raising contrast to 13:1.
- 2026-12-14: Demo phone numbers are shown with spaces so the 10-digit timestamp guard does not confuse a realistic phone number with an E2E artefact.
- 2026-12-14: Theme screenshots are clipped to the top 1000 px of the real timetable page so the gallery stays readable instead of showing an 8000 px page.
