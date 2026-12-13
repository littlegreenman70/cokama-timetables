# Report 04: Cokama Timetables 1.2.21, plus Tables fixes

## In plain English

1. Cokama Timetables is a free plugin for class and activity timetables. You name a timetable and its room, then add activities with real days, times and repeat rules instead of typing prose.
2. On www.cokama.new, open **Cokama Tools > Timetables**, click **Add timetable**, or run `wp cokama-tt demo` to build the Newtownpark Pastoral Centre classes example. Put `[cokama_timetable id="5"]` on a page to show it.
3. It ships a list grouped by day, phone cards, day and level filter chips, a Today button, a Happening now highlight, and a shortcode, block and Elementor widget.
4. The free plugin is complete on its own: one room per timetable, unlimited timetables. Several rooms, a week grid, clash warnings and calendar export stay in a future Pro add-on, which this plugin does not contain.
5. Nothing was merged, nothing went to wordpress.org or SVN, and no live site was touched. The only outside request was one read-only fetch of the Newtownpark classes page.

## Part A: Tables and Tables Pro fixes

### Pro: fatal on uninstall

The stack was `shutdown` -> `_wp_cron` -> `wp_get_schedules()` -> `cron_schedules` -> `Scheduler::schedules()`, after WordPress had deleted the plugin files. The callback was still in memory but reached into `Feed`, which autoloaded a file that no longer existed.

- The weekly and monthly interval choices now live on `Scheduler` itself, so the filter answers without touching another class.
- `Scheduler::run()` checks `class_exists( '...Fetcher', false )` and `class_exists( '...Api', false )` before using them, so a late callback returns quietly.
- `uninstall.php` never loads the plugin and registers no hooks. It reads options and post meta with core functions only.
- Added `tests/Integration/SchedulerLateCallTest.php`: the interval filter still returns both intervals with the plugin classes unloaded, and a late `run()` call returns without an autoload.
- The free plugin and `cokama-import-core` were checked for the same pattern. Neither has a cron callback that lazy-loads plugin classes on shutdown, so no change was needed.

### Pro: screenshots

All eight were retaken with the free plugin's clean-capture rules:

- The Complianz cookie bar is dismissed and its container hidden before every shot.
- Elementor's licence notice and other third-party admin notices are hidden by capture CSS. Real admin pages are not changed.
- Test tables were deleted, so the Tables list and Live feeds list show only the real demo table (`Spring price list`) and the fixture feed (`Prices feed`), not "Still live 1797", "Export guard 1797" or "Live prices 1797".
- The phone shot is signed out, the admin bar is hidden, the page is scrolled so the filter, Copy, Print, CSV and Excel controls and the table fill the frame.
- Screenshot 5 is captioned **Licence screen (example)** in both `readme.txt` and the capture script, because the "active" state comes from a test helper.
- `readme.txt` now lists the phone screenshot in its screenshots section.
- `.wordpress-org/contact-sheet.png` was rebuilt and each image was checked with OCR for stale table names, banners and cookie text. Every image is clean.

### Free plugin polish

1. `readme.txt` and the single Pro line no longer say the add-on "adds charts". Charts are not in Pro 1.2.21, so the word is gone until they ship.
2. When a table fits on one page the Previous / Page 1 of 1 / Next controls are hidden. The row count stays visible.
3. The Tables list keeps the shortcode and Copy button on one line. The code shrinks with an ellipsis and the button never shrinks.

### Rebuild

| Zip | Size (bytes) | SHA-256 |
|---|---|---|
| `~/Downloads/cokama-spreadsheet-tables.zip` | 2,594,100 | `572e45f274573336826a40367803a6c624dfb63471649bfc13b6d6e35ef9c442` |
| `~/Downloads/cokama-spreadsheet-tables-pro.zip` | 1,121,375 | `b7628d69a895f76b2ae3ab34aad81efa06d0727c401e2d274d55c5aac20fad11` |
| `~/Downloads/cokama-timetables.zip` | 118,492 | `f61c86417f919358b985090883b15f27a5c6c1012913a188dcf9599e20e34ea5` |

These hashes are reproducible: `bin/build-zip.sh` stamps every staged file to one fixed timestamp and zips with `-X`, so rebuilding the same tree gives the same SHA.

All three were unzipped to a temp folder and checked: one top-level folder with the right slug, vendor prefixed, no tests, `node_modules`, `.git` or stray dev files, under 10 MB, `check-suppressions.sh` reports 0, and Plugin Check reports 0 errors and 0 warnings on each unzipped copy.

## Part B: Cokama Timetables

### What it is

- Slug `cokama-timetables`, prefix `cokama_tt_`, namespace `Cokama\Timetables`, version 1.2.21, PHP 7.4 syntax throughout.
- One timetable is one room or venue. There is no limit on timetables.
- Activities live in `{$wpdb->prefix}cokama_tt_activities`. Sessions are JSON, so a new rule field does not need a schema migration.
- Repeat rules: every week, every second week with an anchor date, a numbered weekday of the month (1st to 4th and last), Monday to Friday, and a one-off date.
- Term dates and a `Schedule` class produce occurrences for any range. Dates are built at noon in the site timezone, so a 10:00 class is still 10:00 after a daylight-saving change, and fortnightly parity counts whole days from the anchor.
- Admin: **Cokama Tools > Timetables**, empty state, Add timetable, a What's on? wizard with Mon to Sun chips, 5-minute time pickers, "Add another session", and a live preview with desktop and phone toggles. After the wizard, an activity list with edit, duplicate, delete and drag to reorder, plus display settings and an accent colour.
- Front end: `[cokama_timetable id="5"]` with optional `view`, `day`, `level`, `filters` and `today`. A block and an Elementor widget render through the same renderer.
- List view groups by day in time order and shows the time range and duration, name, level badge, leader, tap-to-call and tap-to-email links, the plain-English repeat when it is not weekly, and a More info disclosure. Cards view is used on phones and on request.
- Day and level filter chips use `aria-pressed`. A Today button jumps to today's heading. Happening now highlights the current session in the site timezone with small vanilla JS that refreshes every minute and respects reduced motion.
- JSON-LD was left out. Event markup needs a location and exact start and end instants per occurrence, and a wrong feed is worse than none. The reason is in `DECISIONS.md`.
- Hooks for a future Pro add-on: `cokama_tt_capability`, `cokama_tt_views`, `cokama_tt_render`, `cokama_tt_session_extra`, `cokama_tt_allowed_html`, `cokama_tt_elementor_controls`. Documented in `docs/hooks.md`.
- One dismissible Pro link on our own screens only, as approved. No admin-wide notices, no locked features, no licence code, no remote calls, no tracking.

### Demo

The Newtownpark Pastoral Centre classes page was fetched once, read-only, with no forms or login. Its classes were rebuilt as `templates/newtownpark-classes.json` and `tests/fixtures/newtownpark-classes.json` with real days and times, two-session classes as one activity, and descriptions behind More info. `wp cokama-tt demo` creates that timetable on the test site.

### Screenshots

`contact-sheet.png` was rebuilt from the eight images and every shot was checked.

1. **Empty state.** Cokama Tools > Timetables with no timetables yet, the explanation and the Add timetable button. No other plugin notices.
2. **Wizard activity form.** The What's on? wizard with the Mon to Sun day chips, repeat dropdown, 5-minute start and end pickers, level, leader, phone and email fields, Add another session, and the live preview beside it.
3. **Activity list.** The Newtownpark timetable's activities, reorder handles, actions and display settings.
4. **Front end, desktop.** The list grouped by day, each day a heading, activities in time order with time range, duration and level badge. No cookie bar, no admin bar.
5. **Phone cards.** The same timetable at phone width, one card per session with large tap targets.
6. **Filters in use.** Day and level chips with the pressed state visible, and the list narrowed to the chosen day and level.
7. **Happening now.** A session inside its time range with the highlight and badge.
8. **Elementor widget.** The Cokama Timetable widget in Elementor's canvas, rendering the timetable and venue.

### Tests

- PHPUnit: 18 unit tests (schedule rules, labels, escaping) and 38 integration tests (save and load, shortcode, block, capability and nonce failures, uninstall on and off). All pass.
- Playwright on www.cokama.new: 5 tests covering the wizard with a two-session activity and a fortnightly activity, the day-grouped front end, filter chips, the Today jump, phone cards and tap targets, and the Elementor widget. All pass.
- Plugin Check on the unzipped release zip: 0 errors, 0 warnings. Run against the extracted release copy, not the working tree, because Plugin Check follows the test site's plugin symlink and the working tree contains `node_modules`.
- `bin/check-suppressions.sh`: 0.
- Reviewer-eye read of `readme.txt`: short description is under 150 characters, no comparisons, Pro mentioned once, FAQ covers repeats, term dates, phones, Elementor, the block editor and several rooms.

## Done gate

### cokama-timetables

| Check | Result | Evidence |
|---|---|---|
| PHP 7.4 compat (PHPCompatibilityWP 7.4-) | PASS | `composer compat`: no errors |
| WPCS lint | PASS | `composer lint`: 0 errors, 0 warnings |
| PHPStan | PASS | `composer stan`: no errors |
| PHPUnit | PASS | 18 unit and 38 integration tests, all pass |
| Playwright e2e | PASS | 5 tests on www.cokama.new, all pass |
| Local smoke on www.cokama.new | PASS | Plugin active, admin pages and front end render, `debug.log` has no plugin lines |
| Docker smoke PHP 7.4 + 8.4 | CLOUD | Claude runs after push |
| Plugin Check 0/0 | PASS | `wp plugin check cokama-timetables`: 0 errors, 0 warnings on the unzipped zip |
| check-suppressions = 0 | PASS | `bin/check-suppressions.sh`: 0 |
| Readme reviewer-eye read | PASS | Short description, FAQ, changelog 1.2.21, Pro mentioned once |
| Zip built, unzipped, verified, size, SHA | PASS | 118,492 bytes, SHA-256 `f61c86417f919358b985090883b15f27a5c6c1012913a188dcf9599e20e34ea5` |
| Screenshots taken and looked at | PASS | 8 images plus `contact-sheet.png`, each described above |
| PR opened | PASS | https://github.com/littlegreenman70/cokama-timetables/pull/1 |

### cokama-spreadsheet-tables

| Check | Result | Evidence |
|---|---|---|
| PHP 7.4 compat (PHPCompatibilityWP 7.4-) | PASS | `composer compat`: no errors |
| WPCS lint | PASS | `composer lint`: 0 errors, 0 warnings |
| PHPStan | PASS | `composer stan`: no errors |
| PHPUnit | PASS | 10 unit and 19 integration tests, all pass |
| Playwright e2e | PASS | 7 tests pass, 8 capture-only tests skipped by design |
| Local smoke on www.cokama.new | PASS | Tables list and admin pages render, no fatal |
| Docker smoke PHP 7.4 + 8.4 | CLOUD | Claude runs after push |
| Plugin Check 0/0 | PASS | 0 errors, 0 warnings on the unzipped zip |
| check-suppressions = 0 | PASS | `bin/check-suppressions.sh`: 0 |
| Readme reviewer-eye read | PASS | Charts no longer named; Pro mentioned once |
| Zip built, unzipped, verified, size, SHA | PASS | 2,594,100 bytes, SHA-256 `572e45f274573336826a40367803a6c624dfb63471649bfc13b6d6e35ef9c442` |
| Screenshots taken and looked at | PASS | Existing clean set, checked against `contact-sheet.png` |
| PR opened | PASS | Existing PR, checks re-run after the polish commit |

### cokama-spreadsheet-tables-pro

| Check | Result | Evidence |
|---|---|---|
| PHP 7.4 compat (PHPCompatibilityWP 7.4-) | PASS | `composer compat`: no errors |
| WPCS lint | PASS | `composer lint`: 0 errors, 0 warnings |
| PHPStan | PASS | `composer stan`: no errors |
| PHPUnit | PASS | 15 unit and 36 integration tests, all pass |
| Playwright e2e | N/A | Pro ships no separate browser suite; the free suite covers the shared front end |
| Local smoke on www.cokama.new | PASS | Tools, Live feeds and Licence screens render, no fatal |
| Docker smoke PHP 7.4 + 8.4 | CLOUD | Claude reruns after push, including uninstall |
| Plugin Check 0/0 | PASS | 0 errors, 0 warnings on the unzipped zip |
| check-suppressions = 0 | PASS | `bin/check-suppressions.sh`: 0 |
| Readme reviewer-eye read | PASS | Screenshots list includes the phone shot; caption 5 says example |
| Zip built, unzipped, verified, size, SHA | PASS | 1,121,375 bytes, SHA-256 `b7628d69a895f76b2ae3ab34aad81efa06d0727c401e2d274d55c5aac20fad11` |
| Screenshots taken and looked at | PASS | 8 clean images, OCR-checked, `contact-sheet.png` rebuilt |
| PR opened | PASS | Existing PR, checks re-run after the uninstall fix |
